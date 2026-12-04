<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Shared logic for quotations and invoices (header + line items + GST).
 */
abstract class Doc_model extends MY_Model
{
	protected $items_table;
	protected $item_fk;
	protected $date_field;
	protected $doc_type;
	protected $prefix_setting;
	protected $default_prefix;

	public function __construct()
	{
		parent::__construct();
		$this->load->library('gst_calc');
		$this->load->model('Sequence_model');
	}

	public function find_full($id)
	{
		$t = $this->table;
		$doc = $this->db->select($t.'.*, s.name AS site_name, s.domain AS site_domain, s.address AS site_address,
				c.name AS client_name, c.company AS client_company, c.email AS client_email, c.phone AS client_phone,
				c.gstin AS client_gstin, c.billing_address AS client_address, c.city AS client_city,
				c.state_code AS client_state, c.pincode AS client_pincode')
			->from($t)->join('sites s', 's.id = '.$t.'.site_id')->join('clients c', 'c.id = '.$t.'.client_id')
			->where($t.'.id', (int) $id)->where($t.'.deleted_at IS NULL', NULL, FALSE)->get()->row_array();
		if ($doc)
		{
			$doc['items'] = $this->items($id);
		}
		return $doc;
	}

	public function items($id)
	{
		return $this->db->where($this->item_fk, (int) $id)->order_by('sort_order')->order_by('id')
			->get($this->items_table)->result_array();
	}

	/** Intra-state when client's state equals company state (or client state unknown). */
	public function is_interstate($client_state)
	{
		$company = setting('company_state', '');
		if ($client_state === '' OR $client_state === NULL OR $company === '')
		{
			return FALSE;
		}
		return $client_state !== $company;
	}

	/**
	 * Create or update header + items in one transaction. $header must
	 * include site_id; client_id/place of supply are derived from the site.
	 */
	public function save($id, array $header, array $items)
	{
		if ($id)
		{
			$cur = $this->db->select('status'.($this->table === 'quotations' ? ', converted_invoice_id' : ''))->where('id', (int) $id)->get($this->table)->row_array();
			if ( ! $cur OR $cur['status'] !== 'draft' OR ! empty($cur['converted_invoice_id']))
			{
				// Defence in depth: controllers already refuse this (CI-003).
				throw new RuntimeException('Issued documents are locked and cannot be changed.');
			}
		}
		$site = $this->db->select('s.id, s.client_id, c.state_code')->from('sites s')
			->join('clients c', 'c.id = s.client_id')->where('s.id', (int) $header['site_id'])->get()->row_array();
		if ( ! $site)
		{
			throw new InvalidArgumentException('Unknown site');
		}
		$interstate = $this->is_interstate($site['state_code']);
		$calc = $this->gst_calc->compute($items, isset($header['discount']) ? $header['discount'] : 0, $interstate);

		$header['client_id'] = (int) $site['client_id'];
		$header['place_of_supply'] = $site['state_code'] ?: setting('company_state', '');
		$header['is_interstate'] = $interstate ? 1 : 0;
		$header = array_merge($header, $calc['totals']);

		$this->db->trans_start();
		if ($id)
		{
			$this->update($id, $this->before_save($id, $header));
			$this->db->where($this->item_fk, (int) $id)->delete($this->items_table);
		}
		else
		{
			$prefix = setting($this->prefix_setting, $this->default_prefix);
			$header['number'] = $this->Sequence_model->next($this->doc_type, $prefix, $header[$this->date_field], $this->table);
			$header['created_by'] = current_user('id');
			$id = $this->insert($this->before_save(0, $header));
		}
		foreach ($calc['lines'] as $i => $l)
		{
			$this->db->insert($this->items_table, array(
				$this->item_fk => (int) $id,
				'sort_order' => $i,
				'description' => $l['description'],
				'qty' => $l['qty'],
				'unit' => isset($l['unit']) ? $l['unit'] : '',
				'rate' => $l['rate'],
				'gst_rate' => $l['gst_rate'],
				'amount' => $l['amount'],
				'taxable_amount' => $l['taxable_amount'],
				'tax_amount' => $l['tax_amount'],
			));
		}
		$this->after_save($id);
		$this->snapshot_if_issued($id);
		$this->db->trans_complete();
		if ($this->db->trans_status() === FALSE)
		{
			throw new RuntimeException('Could not save the document');
		}
		return (int) $id;
	}

	/**
	 * Freeze buyer + place of supply on the document when it leaves draft, so
	 * later client or site edits never change what was issued.
	 */
	public function snapshot_if_issued($id)
	{
		$d = $this->db->select('d.status, d.issued_at, c.name, c.company, c.gstin, c.billing_address, c.city, c.state_code, c.pincode, s.name AS site_name, s.domain AS site_domain, s.address AS site_address')
			->from($this->table.' d')->join('clients c', 'c.id = d.client_id')->join('sites s', 's.id = d.site_id', 'left')
			->where('d.id', (int) $id)->get()->row_array();
		if ( ! $d OR $d['status'] === 'draft' OR ! empty($d['issued_at']))
		{
			return;
		}
		// CI-016: seller side (company, GSTIN, bank, logo, title) and site are frozen too.
		$this->load->model('Setting_model');
		$seller = Billing_rules::seller_from_settings($this->Setting_model->all());
		$this->db->where('id', (int) $id)->update($this->table, array(
			'bill_name' => $d['name'], 'bill_company' => $d['company'], 'bill_gstin' => $d['gstin'],
			'bill_address' => $d['billing_address'], 'bill_city' => $d['city'], 'bill_state' => $d['state_code'],
			'bill_pincode' => $d['pincode'], 'issued_at' => $this->now(),
			'seller_snapshot' => json_encode($seller, JSON_UNESCAPED_UNICODE),
			'seller_gstin' => $seller['company_gstin'],
			'doc_title' => Billing_rules::doc_title($this->table === 'invoices', $seller['company_gstin']),
			'site_snapshot' => json_encode(array('name' => (string) $d['site_name'], 'domain' => (string) $d['site_domain'], 'address' => (string) $d['site_address']), JSON_UNESCAPED_UNICODE),
		));
	}

	/** Re-save a draft from its own data (refreshes client, place of supply and GST type). */
	public function resave($id)
	{
		$d = $this->find_full($id);
		if ( ! $d OR $d['status'] !== 'draft') return;
		$this->save($id, array('site_id' => $d['site_id'], 'discount' => $d['discount']), $this->plain_items($d));
	}

	/** Items of a document in the shape save() expects. */
	protected function plain_items(array $doc)
	{
		return array_map(function ($i) {
			return array('description' => $i['description'], 'qty' => $i['qty'], 'unit' => $i['unit'], 'rate' => $i['rate'], 'gst_rate' => $i['gst_rate']);
		}, $doc['items']);
	}

	protected function before_save($id, array $header)
	{
		return $header;
	}

	protected function after_save($id)
	{
	}

	/** Parse line items posted as parallel arrays; returns [items, errors]. */
	public function parse_items_post(array $post)
	{
		$items = array();
		$errors = array();
		$desc = isset($post['item_description']) ? (array) $post['item_description'] : array();
		$allowed = gst_rates();
		foreach ($desc as $i => $d)
		{
			$d = trim((string) $d);
			$qty = isset($post['item_qty'][$i]) ? trim((string) $post['item_qty'][$i]) : '';
			$rate = isset($post['item_rate'][$i]) ? trim((string) $post['item_rate'][$i]) : '';
			$unit = isset($post['item_unit'][$i]) ? trim((string) $post['item_unit'][$i]) : '';
			$gst = isset($post['item_gst'][$i]) ? trim((string) $post['item_gst'][$i]) : '0';
			if ($d === '' && $qty === '' && $rate === '')
			{
				continue;
			}
			$row = $i + 1;
			if ($d === '' OR mb_strlen($d) > 500)
			{
				$errors[] = "Line $row: description is required (max 500 characters).";
			}
			if ( ! is_numeric($qty) OR (float) $qty <= 0 OR (float) $qty > 999999)
			{
				$errors[] = "Line $row: quantity must be a positive number.";
			}
			if ( ! is_numeric($rate) OR (float) $rate < 0 OR (float) $rate > 999999999)
			{
				$errors[] = "Line $row: rate must be zero or more.";
			}
			if ( ! is_numeric($gst) OR ! in_array((float) $gst, $allowed, TRUE))
			{
				$errors[] = "Line $row: choose a GST rate from the list.";
			}
			$items[] = array('description' => $d, 'qty' => (float) $qty, 'unit' => mb_substr($unit, 0, 20),
				'rate' => (float) $rate, 'gst_rate' => (float) $gst);
		}
		if ( ! $items)
		{
			$errors[] = 'Add at least one line item.';
		}
		return array($items, $errors);
	}

	protected function list_base(array $f)
	{
		$t = $this->table;
		$this->db->from($t)->join('sites s', 's.id = '.$t.'.site_id')->join('clients c', 'c.id = '.$t.'.client_id')
			->where($t.'.deleted_at IS NULL', NULL, FALSE);
		if ( ! empty($f['site_id'])) $this->db->where($t.'.site_id', (int) $f['site_id']);
		if ( ! empty($f['client_id'])) $this->db->where($t.'.client_id', (int) $f['client_id']);
		if ( ! empty($f['status'])) $this->db->where($t.'.status', $f['status']);
		if ( ! empty($f['from'])) $this->db->where($t.'.'.$this->date_field.' >=', $f['from']);
		if ( ! empty($f['to'])) $this->db->where($t.'.'.$this->date_field.' <=', $f['to']);
		if ( ! empty($f['q']))
		{
			$this->db->group_start()->like($t.'.number', $f['q'])->or_like('c.name', $f['q'])->or_like('s.name', $f['q'])->group_end();
		}
	}

	public function count_filtered(array $f)
	{
		$this->list_base($f);
		return $this->db->count_all_results();
	}

	public function list_filtered(array $f, $limit = 25, $offset = 0)
	{
		$t = $this->table;
		$this->list_base($f);
		return $this->db->select($t.'.*, s.name AS site_name, c.name AS client_name')
			->order_by($t.'.'.$this->date_field, 'DESC')->order_by($t.'.id', 'DESC')
			->limit((int) $limit, (int) $offset)->get()->result_array();
	}
}
