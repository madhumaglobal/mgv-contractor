<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Admin CRUD for hotel project / site types shown on the site form.
 */
class Project_types extends Auth_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_admin();
		$this->load->model('Site_type_model');
	}

	public function index()
	{
		$edit = NULL;
		if ($this->input->get('edit'))
		{
			$edit = $this->Site_type_model->find((int) $this->input->get('edit'));
		}
		$this->render('project_types/index', array(
			'page_title' => 'Project types',
			'rows' => $this->Site_type_model->all_with_usage(),
			'edit' => $edit,
		));
	}

	public function save($id = 0)
	{
		$this->require_post();
		$id = (int) $id;
		if ($id && ! $this->Site_type_model->find($id))
		{
			show_404();
		}
		$ok = $this->validate(array(
			array('field' => 'name', 'label' => 'Name', 'rules' => 'trim|required|max_length[100]|callback__unique_name['.$id.']'),
			array('field' => 'description', 'label' => 'Description', 'rules' => 'trim|max_length[255]'),
			array('field' => 'sort_order', 'label' => 'Sort order', 'rules' => 'trim|integer|greater_than_equal_to[0]|less_than[10000]'),
			array('field' => 'is_active', 'label' => 'Active', 'rules' => 'in_list[0,1]'),
		));
		if ( ! $ok)
		{
			$this->flash('danger', strip_tags(validation_errors(' ', ' ')));
			redirect('project-types'.($id ? '?edit='.$id : ''));
		}
		$data = array(
			'name' => (string) $this->input->post('name'),
			'description' => (string) $this->input->post('description'),
			'sort_order' => (int) $this->input->post('sort_order'),
			'is_active' => $this->input->post('is_active') === '0' ? 0 : 1,
		);
		if ($id)
		{
			$this->Site_type_model->update($id, $data);
			$this->log_activity('update', 'site_type', $id, 'Updated project type '.$data['name']);
		}
		else
		{
			$data['code'] = $this->Site_type_model->make_code($data['name']);
			$id = $this->Site_type_model->insert($data);
			$this->log_activity('create', 'site_type', $id, 'Added project type '.$data['name']);
		}
		$this->flash('success', 'Project type saved.');
		redirect('project-types');
	}

	public function _unique_name($name, $id)
	{
		if ($this->Site_type_model->name_taken($name, (int) $id))
		{
			$this->form_validation->set_message('_unique_name', 'A project type with this name already exists.');
			return FALSE;
		}
		return TRUE;
	}

	public function delete($id)
	{
		$this->require_post();
		$t = $this->Site_type_model->find($id) OR show_404();
		$used = $this->Site_type_model->usage_count($t['code']);
		if ($used > 0)
		{
			$this->flash('warning', 'This type is used by '.$used.' site(s). Mark it inactive instead.');
			redirect('project-types');
		}
		$this->Site_type_model->update($id, array(
			'name' => mb_substr($t['name'], 0, 70).' (deleted '.$id.')',
			'code' => mb_substr($t['code'], 0, 30).'_del'.$id,
		));
		$this->Site_type_model->soft_delete($id);
		$this->log_activity('delete', 'site_type', $id, 'Deleted project type '.$t['name']);
		$this->flash('success', 'Project type deleted.');
		redirect('project-types');
	}
}
