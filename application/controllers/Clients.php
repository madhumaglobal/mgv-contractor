<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Clients extends Auth_Controller
{
	const PER_PAGE = 20;

	public function __construct()
	{
		parent::__construct();
		$this->load->model(array('Client_model', 'Site_model', 'Quotation_model'));
	}

	public function index()
	{
		$f = array(
			'q' => trim((string) $this->input->get('q', TRUE)),
			'status' => (string) $this->input->get('status', TRUE),
			'state' => (string) $this->input->get('state', TRUE),
		);
		$total = $this->Client_model->count_filtered($f);
		$pages = max(1, (int) ceil($total / self::PER_PAGE));
		$page = min($pages, max(1, (int) $this->input->get('page')));
		$this->render('clients/index', array(
			'page_title' => 'Clients',
			'f' => $f,
			'clients' => $this->Client_model->list_filtered($f, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
			'total' => $total, 'page' => $page, 'pages' => $pages,
		));
	}

	public function view($id)
	{
		$client = $this->Client_model->find($id) OR show_404();
		$this->render('clients/view', array(
			'page_title' => $client['name'],
			'client' => $client,
			'sites' => $this->Site_model->for_client($id),
			'totals' => $this->Client_model->totals($id),
			'invoices' => $this->Invoice_model->list_filtered(array('client_id' => $id), 10),
			'quotations' => $this->Quotation_model->list_filtered(array('client_id' => $id), 10),
		));
	}

	public function create()
	{
		$this->form(NULL);
	}

	public function edit($id)
	{
		$client = $this->Client_model->find($id) OR show_404();
		$this->form($client);
	}

	private function rules()
	{
		return array(
			array('field' => 'name', 'label' => 'Name', 'rules' => 'trim|required|max_length[150]'),
			array('field' => 'company', 'label' => 'Company', 'rules' => 'trim|max_length[191]'),
			array('field' => 'email', 'label' => 'Email', 'rules' => 'trim|valid_email|max_length[191]'),
			array('field' => 'phone', 'label' => 'Phone', 'rules' => 'trim|max_length[30]|regex_match[/^[0-9+\-\s()]*$/]'),
			array('field' => 'gstin', 'label' => 'GSTIN', 'rules' => 'trim|strtoupper|max_length[15]|callback__gstin'),
			array('field' => 'billing_address', 'label' => 'Billing address', 'rules' => 'trim|max_length[1000]'),
			array('field' => 'city', 'label' => 'City', 'rules' => 'trim|max_length[100]'),
			array('field' => 'state_code', 'label' => 'State', 'rules' => 'trim|required|in_list['.implode(',', array_keys(gst_states())).']'),
			array('field' => 'pincode', 'label' => 'PIN code', 'rules' => 'trim|max_length[10]|alpha_numeric_spaces'),
			array('field' => 'notes', 'label' => 'Notes', 'rules' => 'trim|max_length[2000]'),
			array('field' => 'status', 'label' => 'Status', 'rules' => 'required|in_list[active,inactive]'),
		);
	}

	public function _gstin($v)
	{
		if ($v === '' OR $v === NULL) return TRUE;
		if ( ! is_valid_gstin($v))
		{
			$this->form_validation->set_message('_gstin', 'The GSTIN format is not valid (15 characters, e.g. 23ABCDE1234F1Z5).');
			return FALSE;
		}
		$state = (string) $this->input->post('state_code');
		if ($state !== '' && substr($v, 0, 2) !== $state)
		{
			$this->form_validation->set_message('_gstin', 'The GSTIN state code (first 2 digits) does not match the selected state.');
			return FALSE;
		}
		return TRUE;
	}

	private function form($client)
	{
		if ($this->input->method() === 'post' && $this->validate($this->rules()))
		{
			$data = array();
			foreach (array('name', 'company', 'email', 'phone', 'gstin', 'billing_address', 'city', 'state_code', 'pincode', 'notes', 'status') as $k)
			{
				$data[$k] = (string) $this->input->post($k);
			}
			$data['email'] = strtolower($data['email']);
			if ($client)
			{
				$this->Client_model->update($client['id'], $data);
				$this->log_activity('update', 'client', $client['id'], 'Updated client '.$data['name']);
				$this->flash('success', 'Client updated.');
				redirect('clients/'.$client['id']);
			}
			$data['created_by'] = current_user('id');
			$id = $this->Client_model->insert($data);
			$this->log_activity('create', 'client', $id, 'Added client '.$data['name']);
			$this->flash('success', 'Client added. Now add their first site.');
			redirect('clients/'.$id);
		}
		$this->render('clients/form', array(
			'page_title' => $client ? 'Edit client' : 'New client',
			'client' => $client ?: array('status' => 'active', 'state_code' => setting('company_state', '')),
		));
	}

	public function delete($id)
	{
		$this->require_post();
		$this->require_admin();
		$client = $this->Client_model->find($id) OR show_404();
		if ($this->Client_model->has_sites($id))
		{
			$this->flash('warning', 'This client still has sites. Delete or move its sites first, or mark the client inactive.');
			redirect('clients/'.$id);
		}
		$this->Client_model->soft_delete($id);
		$this->log_activity('delete', 'client', $id, 'Deleted client '.$client['name']);
		$this->flash('success', 'Client deleted.');
		redirect('clients');
	}
}
