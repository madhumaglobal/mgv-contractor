<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH.'models/Doc_model.php';

class Quotation_model extends Doc_model
{
	protected $table = 'quotations';
	protected $items_table = 'quotation_items';
	protected $item_fk = 'quotation_id';
	protected $date_field = 'quote_date';
	protected $doc_type = 'quotation';
	protected $prefix_setting = 'quotation_prefix';
	protected $default_prefix = 'QT';

	public static $statuses = array('draft', 'sent', 'accepted', 'rejected', 'expired');

	public function set_status($id, $status)
	{
		$ok = $this->update($id, array('status' => $status));
		$this->snapshot_if_issued($id);
		return $ok;
	}

	public function duplicate($id)
	{
		$q = $this->find_full($id);
		if ( ! $q) return 0;
		$items = $this->plain_items($q);
		$days = (int) setting('quotation_validity_days', '30');
		return $this->save(0, array(
			'site_id' => $q['site_id'], 'quote_date' => date('Y-m-d'),
			'valid_until' => date('Y-m-d', strtotime('+'.$days.' days')),
			'status' => 'draft', 'discount' => $q['discount'], 'terms' => $q['terms'], 'notes' => $q['notes'],
		), $items);
	}

	/** Convert an accepted quotation into a draft invoice. Returns invoice id. */
	public function convert_to_invoice($id)
	{
		$this->load->model('Invoice_model');
		$q = $this->find_full($id);
		if ( ! $q OR $q['status'] !== 'accepted' OR ! empty($q['converted_invoice_id']))
		{
			return 0;
		}
		$items = $this->plain_items($q);
		$this->db->trans_start();
		$days = (int) setting('invoice_due_days', '15');
		$inv_id = $this->Invoice_model->save(0, array(
			'site_id' => $q['site_id'], 'invoice_date' => date('Y-m-d'),
			'due_date' => date('Y-m-d', strtotime('+'.$days.' days')), 'status' => 'draft',
			'quotation_id' => $q['id'], 'discount' => $q['discount'],
			'terms' => setting('invoice_terms', ''), 'notes' => 'Against quotation '.$q['number'],
		), $items);
		$this->update($id, array('converted_invoice_id' => $inv_id));
		$this->db->trans_complete();
		return $this->db->trans_status() ? $inv_id : 0;
	}

	/** Sent quotations past their validity date become expired. */
	public function expire_old()
	{
		$this->db->where('status', 'sent')->where('valid_until <', date('Y-m-d'))
			->where('valid_until IS NOT NULL', NULL, FALSE)->where('deleted_at IS NULL', NULL, FALSE)
			->update('quotations', array('status' => 'expired', 'updated_at' => $this->now()));
		return $this->db->affected_rows();
	}

	public function for_site($site_id)
	{
		return $this->list_filtered(array('site_id' => $site_id), 200);
	}
}
