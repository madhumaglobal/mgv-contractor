<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sites extends Auth_Controller
{
	const PER_PAGE = 25;

	public function __construct()
	{
		parent::__construct();
		$this->load->model(array('Client_model', 'Site_model', 'Quotation_model', 'Payment_model', 'Expense_model', 'Labour_work_model', 'Labour_advance_model'));
	}

	public function index()
	{
		$f = array(
			'q' => trim((string) $this->input->get('q', TRUE)),
			'status' => (string) $this->input->get('status', TRUE),
			'client_id' => (int) $this->input->get('client_id'),
		);
		$total = $this->Site_model->count_filtered($f);
		$pages = max(1, (int) ceil($total / self::PER_PAGE));
		$page = min($pages, max(1, (int) $this->input->get('page')));
		$sites = $this->Site_model->list_filtered($f, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
		foreach ($sites as &$s)
		{
			$s['summary'] = $this->Site_model->summary($s['id']);
		}
		$this->render('sites/index', array('page_title' => 'Sites', 'f' => $f, 'sites' => $sites,
			'clients' => $this->Client_model->options(), 'total' => $total, 'page' => $page, 'pages' => $pages));
	}

	public function view($id)
	{
		$site = $this->Site_model->find_full($id) OR show_404();
		$this->render('sites/view', array(
			'page_title' => $site['name'],
			'site' => $site,
			'm' => $this->Site_model->summary($id),
			'quotations' => $this->Quotation_model->for_site($id),
			'invoices' => $this->Invoice_model->for_site($id),
			'payments' => $this->Payment_model->for_site($id),
			'expenses' => $this->Expense_model->for_site($id),
			'labour_work' => $this->Labour_work_model->for_site($id),
			'labour_advances' => $this->Labour_advance_model->for_site($id),
			'labour_wages' => $this->Labour_work_model->site_totals($id)['wages'],
			'labour_advanced' => $this->Labour_advance_model->site_total($id),
		));
	}

	public function create()
	{
		$this->form(NULL);
	}

	public function edit($id)
	{
		$site = $this->Site_model->find($id) OR show_404();
		$this->form($site);
	}

	private $editing;

	private function form($site)
	{
		$this->editing = $site;
		$rules = array(
			array('field' => 'client_id', 'label' => 'Client', 'rules' => 'required|is_natural_no_zero|callback__client_exists|callback__client_move'),
			array('field' => 'name', 'label' => 'Site name', 'rules' => 'trim|required|max_length[150]'),
			array('field' => 'site_type', 'label' => 'Project type', 'rules' => 'required|callback__site_type_ok'),
			array('field' => 'domain', 'label' => 'Floor / wing / area ref', 'rules' => 'trim|max_length[191]'),
			array('field' => 'address', 'label' => 'Property / site address', 'rules' => 'trim|max_length[1000]'),
			array('field' => 'start_date', 'label' => 'Start date', 'rules' => 'trim|callback__date_opt'),
			array('field' => 'status', 'label' => 'Status', 'rules' => 'required|in_list['.implode(',', Site_model::$statuses).']'),
			array('field' => 'budget', 'label' => 'Budget', 'rules' => 'trim|numeric|greater_than_equal_to[0]|less_than[1000000000000]'),
			array('field' => 'notes', 'label' => 'Notes', 'rules' => 'trim|max_length[2000]'),
		);
		if ($this->input->method() === 'post' && $this->validate($rules))
		{
			$data = array(
				'client_id' => (int) $this->input->post('client_id'),
				'name' => (string) $this->input->post('name'),
				'site_type' => (string) $this->input->post('site_type'),
				'domain' => (string) $this->input->post('domain'),
				'address' => (string) $this->input->post('address'),
				'start_date' => $this->input->post('start_date') ?: NULL,
				'status' => (string) $this->input->post('status'),
				'budget' => $this->input->post('budget') === '' ? NULL : round((float) $this->input->post('budget'), 2),
				'notes' => (string) $this->input->post('notes'),
			);
			if ($site)
			{
				$this->db->trans_start();
				$this->Site_model->update($site['id'], $data);
				// Only drafts can be here (see _client_move): re-save them so their
				// client, place of supply and GST type follow the new client.
				if ((int) $site['client_id'] !== $data['client_id'])
				{
					foreach (array('Quotation_model' => 'quotations', 'Invoice_model' => 'invoices') as $m => $t)
					{
						foreach ($this->db->select('id')->where('site_id', (int) $site['id'])->where('status', 'draft')->get($t)->result_array() as $d)
						{
							$this->$m->resave($d['id']);
						}
					}
				}
				$this->db->trans_complete();
				$this->log_activity('update', 'site', $site['id'], 'Updated site '.$data['name']);
				$this->flash('success', 'Site updated.');
				redirect('sites/'.$site['id']);
			}
			$data['created_by'] = current_user('id');
			$id = $this->Site_model->insert($data);
			$this->log_activity('create', 'site', $id, 'Added site '.$data['name']);
			$this->flash('success', 'Site added.');
			redirect('sites/'.$id);
		}
		$types = site_types(TRUE, $site ? $site['site_type'] : NULL);
		$default_type = $types ? (string) array_key_first($types) : '';
		$defaults = array('status' => 'active', 'site_type' => $default_type, 'client_id' => (int) $this->input->get('client_id'), 'start_date' => date('Y-m-d'));
		$this->render('sites/form', array(
			'page_title' => $site ? 'Edit site' : 'New site',
			'site' => $site ?: $defaults,
			'clients' => $this->Client_model->options(),
			'site_type_options' => $types,
			'move_block' => $site ? Billing_rules::site_move_block_reason($this->Site_model->move_counts($site['id'])) : '',
		));
	}

	public function _site_type_ok($code)
	{
		$code = (string) $code;
		$allowed = site_types(TRUE, $this->editing ? $this->editing['site_type'] : NULL);
		if ($code === '' OR ! isset($allowed[$code]))
		{
			$this->form_validation->set_message('_site_type_ok', 'Choose a valid project type.');
			return FALSE;
		}
		return TRUE;
	}

	public function _client_exists($id)
	{
		if ( ! $this->Client_model->find($id))
		{
			$this->form_validation->set_message('_client_exists', 'Choose a valid client.');
			return FALSE;
		}
		return TRUE;
	}

	/** CI-001: a site with issued documents or payments stays with its client. */
	public function _client_move($id)
	{
		if ( ! $this->editing OR (int) $id === (int) $this->editing['client_id'])
		{
			return TRUE;
		}
		$msg = Billing_rules::site_move_block_reason($this->Site_model->move_counts($this->editing['id']));
		if ($msg !== '')
		{
			$this->form_validation->set_message('_client_move', $msg);
			return FALSE;
		}
		return TRUE;
	}

	public function _date_opt($v)
	{
		if ($v === '' OR $v === NULL) return TRUE;
		if ( ! valid_ymd($v))
		{
			$this->form_validation->set_message('_date_opt', 'The {field} must be a valid date.');
			return FALSE;
		}
		return TRUE;
	}

	public function delete($id)
	{
		$this->require_post();
		$this->require_admin();
		$site = $this->Site_model->find($id) OR show_404();
		if ($this->Site_model->has_documents($id))
		{
			$this->flash('warning', 'This site has quotations, invoices or expenses. Delete those first, or mark the site cancelled/completed.');
			redirect('sites/'.$id);
		}
		$this->Site_model->soft_delete($id);
		$this->log_activity('delete', 'site', $id, 'Deleted site '.$site['name']);
		$this->flash('success', 'Site deleted.');
		redirect('clients/'.$site['client_id']);
	}

	/** JSON for quick lookups (site state for GST preview). */
	public function options()
	{
		$this->output->set_content_type('application/json')
			->set_output(json_encode($this->Site_model->options((int) $this->input->get('client_id'))));
	}
}
