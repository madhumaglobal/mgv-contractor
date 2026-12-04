<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Shared CRUD for quotations and invoices.
 */
abstract class Doc_Controller extends Auth_Controller
{
	const PER_PAGE = 25;
	protected $kind;        // 'quotations' | 'invoices'
	protected $label;       // 'Quotation' | 'Invoice'
	protected $model;       // model property name
	protected $date_field;
	protected $second_date; // valid_until | due_date
	protected $second_label;

	public function __construct()
	{
		parent::__construct();
		$this->load->model(array('Client_model', 'Site_model', 'Quotation_model', 'Payment_model'));
		$this->load->library('gst_calc');
	}

	protected function m()
	{
		return $this->{$this->model};
	}

	protected function filters()
	{
		$status = (string) $this->input->get('status', TRUE);
		$cls = get_class($this->m());
		return array(
			'q' => trim((string) $this->input->get('q', TRUE)),
			'status' => in_array($status, $cls::$statuses, TRUE) ? $status : '',
			'client_id' => (int) $this->input->get('client_id'),
			'site_id' => (int) $this->input->get('site_id'),
			'from' => valid_ymd($this->input->get('from'), ''),
			'to' => valid_ymd($this->input->get('to'), ''),
		);
	}

	public function index()
	{
		$f = $this->filters();
		$total = $this->m()->count_filtered($f);
		$pages = max(1, (int) ceil($total / self::PER_PAGE));
		$page = min($pages, max(1, (int) $this->input->get('page')));
		$cls = get_class($this->m());
		$this->render('docs/index', array(
			'page_title' => $this->label.'s', 'kind' => $this->kind, 'label' => $this->label, 'date_field' => $this->date_field,
			'statuses' => $cls::$statuses, 'f' => $f,
			'rows' => $this->m()->list_filtered($f, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
			'clients' => $this->Client_model->options(), 'sites' => $this->Site_model->options(),
			'total' => $total, 'page' => $page, 'pages' => $pages,
		));
	}

	protected function find_or_404($id)
	{
		$doc = $this->m()->find_full($id);
		if ( ! $doc) show_404();
		return $doc;
	}

	public function create()
	{
		$this->form(NULL);
	}

	public function edit($id)
	{
		$doc = $this->find_or_404($id);
		if ( ! $this->editable($doc))
		{
			$this->flash('warning', $this->lock_message($doc));
			redirect($this->kind.'/'.$id);
		}
		$this->form($doc);
	}

	abstract protected function editable(array $doc);
	abstract protected function lock_message(array $doc);
	abstract protected function defaults();
	abstract protected function extra_header(array $doc = NULL);

	protected function rules()
	{
		return array(
			array('field' => 'site_id', 'label' => 'Site', 'rules' => 'required|is_natural_no_zero|callback__site_exists'),
			array('field' => $this->date_field, 'label' => 'Date', 'rules' => 'required|callback__date_req'),
			array('field' => $this->second_date, 'label' => $this->second_label, 'rules' => 'required|callback__date_req|callback__after_date'),
			array('field' => 'discount', 'label' => 'Discount', 'rules' => 'trim|numeric|greater_than_equal_to[0]'),
			array('field' => 'terms', 'label' => 'Terms', 'rules' => 'trim|max_length[5000]'),
			array('field' => 'notes', 'label' => 'Notes', 'rules' => 'trim|max_length[2000]'),
		);
	}

	public function _site_exists($id)
	{
		if ( ! $this->Site_model->find($id))
		{
			$this->form_validation->set_message('_site_exists', 'Choose a valid site.');
			return FALSE;
		}
		return TRUE;
	}

	public function _date_req($v)
	{
		if ( ! valid_ymd($v))
		{
			$this->form_validation->set_message('_date_req', 'The {field} must be a valid date.');
			return FALSE;
		}
		return TRUE;
	}

	public function _after_date($v)
	{
		$d = (string) $this->input->post($this->date_field);
		if (valid_ymd($v) && valid_ymd($d) && $v < $d)
		{
			$this->form_validation->set_message('_after_date', 'The {field} cannot be before the document date.');
			return FALSE;
		}
		return TRUE;
	}

	protected function form($doc)
	{
		$item_errors = array();
		$items = $doc ? $doc['items'] : array();
		if ($this->input->method() === 'post')
		{
			list($items, $item_errors) = $this->m()->parse_items_post($this->input->post());
			$ok = $this->validate($this->rules());
			$extra = $ok && ! $item_errors ? $this->validate_extra($doc, $items) : array();
			$item_errors = array_merge($item_errors, $extra);
			if ($ok && ! $item_errors)
			{
				$header = array(
					'site_id' => (int) $this->input->post('site_id'),
					$this->date_field => $this->input->post($this->date_field),
					$this->second_date => $this->input->post($this->second_date),
					'discount' => round((float) $this->input->post('discount'), 2),
					'terms' => (string) $this->input->post('terms'),
					'notes' => (string) $this->input->post('notes'),
				) + $this->extra_header($doc);
				$id = $this->m()->save($doc ? (int) $doc['id'] : 0, $header, $items);
				$saved = $this->m()->find($id);
				$this->log_activity($doc ? 'update' : 'create', strtolower($this->label), $id, ($doc ? 'Updated ' : 'Created ').strtolower($this->label).' '.$saved['number'].' ('.inr($saved['total'], 'Rs.').')');
				$this->flash('success', $this->label.' '.$saved['number'].' saved.');
				redirect($this->kind.'/'.$id);
			}
		}
		$base = $doc ?: $this->defaults();
		if ( ! $items)
		{
			$items = array(array('description' => '', 'qty' => 1, 'unit' => '', 'rate' => '', 'gst_rate' => setting('default_gst_rate', '18')));
		}
		$sites = $this->Site_model->options();
		$states = array();
		foreach ($this->db->select('id, state_code')->where('deleted_at IS NULL', NULL, FALSE)->get('clients')->result_array() as $c)
		{
			$states[$c['id']] = $c['state_code'];
		}
		$this->render('docs/form', array(
			'page_title' => ($doc ? 'Edit ' : 'New ').strtolower($this->label),
			'kind' => $this->kind, 'label' => $this->label, 'doc' => $base, 'items' => $items,
			'date_field' => $this->date_field, 'second_date' => $this->second_date, 'second_label' => $this->second_label,
			'sites' => $sites, 'client_states' => $states, 'extra_errors' => $item_errors,
		));
	}

	/** Checks that need the parsed items or the stored document. */
	protected function validate_extra($doc, array $items)
	{
		$errors = array();
		$msg = $this->gst_calc->discount_error($items, $this->input->post('discount'));
		if ($msg !== '') $errors[] = $msg; // CI-008
		if ($doc)
		{
			$msg = Billing_rules::number_year_error($doc['number'], (string) $this->input->post($this->date_field));
			if ($msg !== '') $errors[] = $msg;
		}
		return $errors;
	}

	public function view($id)
	{
		$doc = $this->find_or_404($id);
		$this->render($this->kind.'/view', $this->view_data($doc));
	}

	protected function view_data(array $doc)
	{
		return array(
			'page_title' => $this->label.' '.$doc['number'],
			'doc' => $doc, 'kind' => $this->kind, 'label' => $this->label,
			'breakup' => $this->gst_calc->tax_breakup($doc['items'], (bool) $doc['is_interstate']),
		);
	}

	public function print_view($id)
	{
		$doc = $this->find_or_404($id);
		$this->load->view('docs/print', $this->print_data($doc, FALSE));
	}

	public function pdf($id)
	{
		$doc = $this->find_or_404($id);
		$this->load->library('pdf');
		if ( ! $this->pdf->available())
		{
			redirect($this->kind.'/print-view/'.$id);
		}
		$html = $this->load->view('docs/print', $this->print_data($doc, TRUE), TRUE);
		$this->pdf->render($html, $doc['number'].'.pdf', $this->input->get('download') !== '1');
	}

	protected function print_data(array $doc, $pdf)
	{
		list($seller) = Billing_rules::print_identity($doc, $this->kind === 'invoices', $this->Setting_model->all());
		$logo = basename($seller['company_logo']);
		$logo_path = $logo ? realpath(FCPATH.'../writable/uploads/logo/'.$logo) : FALSE;
		return array(
			'doc' => $doc, 'kind' => $this->kind, 'label' => $this->label, 'pdf' => $pdf,
			'breakup' => $this->gst_calc->tax_breakup($doc['items'], (bool) $doc['is_interstate']),
			'payments' => $this->kind === 'invoices' ? $this->Payment_model->for_invoice($doc['id']) : array(),
			'logo_src' => $logo_path ? ($pdf ? 'data:'.mime_content_type($logo_path).';base64,'.base64_encode(file_get_contents($logo_path)) : site_url('media/logo/'.rawurlencode($logo))) : NULL,
			'sym' => $pdf ? setting('pdf_currency_symbol', 'Rs.') : setting('currency_symbol', '₹'),
		);
	}

	public function delete($id)
	{
		$this->require_post();
		$doc = $this->find_or_404($id);
		if ( ! is_admin() && $doc['status'] !== 'draft')
		{
			show_error('Only administrators can delete non-draft documents.', 403);
		}
		if ( ! $this->deletable($doc))
		{
			redirect($this->kind.'/'.$id);
		}
		$this->m()->soft_delete($id);
		$this->log_activity('delete', strtolower($this->label), $id, 'Deleted '.strtolower($this->label).' '.$doc['number']);
		$this->flash('success', $this->label.' '.$doc['number'].' deleted.');
		redirect('sites/'.$doc['site_id']);
	}

	protected function deletable(array $doc)
	{
		return TRUE;
	}
}
