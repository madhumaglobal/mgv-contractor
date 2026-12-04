<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Categories extends Auth_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->load->model('Category_model');
	}

	public function index()
	{
		$edit = NULL;
		if ($this->input->get('edit'))
		{
			$edit = $this->Category_model->find((int) $this->input->get('edit'));
		}
		$this->render('categories/index', array('page_title' => 'Expense categories', 'rows' => $this->Category_model->all_with_usage(), 'edit' => $edit));
	}

	public function save($id = 0)
	{
		$this->require_post();
		$id = (int) $id;
		if ($id && ! $this->Category_model->find($id)) show_404();
		$ok = $this->validate(array(
			array('field' => 'name', 'label' => 'Name', 'rules' => 'trim|required|max_length[100]|callback__unique_name['.$id.']'),
			array('field' => 'description', 'label' => 'Description', 'rules' => 'trim|max_length[255]'),
			array('field' => 'is_active', 'label' => 'Active', 'rules' => 'in_list[0,1]'),
		));
		if ( ! $ok)
		{
			$this->flash('danger', strip_tags(validation_errors(' ', ' ')));
			redirect('categories'.($id ? '?edit='.$id : ''));
		}
		$data = array('name' => $this->input->post('name'), 'description' => (string) $this->input->post('description'),
			'is_active' => $this->input->post('is_active') === '0' ? 0 : 1);
		if ($id)
		{
			$this->Category_model->update($id, $data);
			$this->log_activity('update', 'category', $id, 'Updated category '.$data['name']);
		}
		else
		{
			$id = $this->Category_model->insert($data);
			$this->log_activity('create', 'category', $id, 'Added category '.$data['name']);
		}
		$this->flash('success', 'Category saved.');
		redirect('categories');
	}

	public function _unique_name($name, $id)
	{
		if ($this->Category_model->name_taken($name, (int) $id))
		{
			$this->form_validation->set_message('_unique_name', 'A category with this name already exists.');
			return FALSE;
		}
		return TRUE;
	}

	public function delete($id)
	{
		$this->require_post();
		$this->require_admin();
		$c = $this->Category_model->find($id) OR show_404();
		$used = $this->db->where('category_id', (int) $id)->where('deleted_at IS NULL', NULL, FALSE)->count_all_results('expenses');
		if ($used > 0)
		{
			$this->flash('warning', 'This category is used by '.$used.' expense(s). Mark it inactive instead.');
			redirect('categories');
		}
		// Free the name for re-use, then soft delete.
		$this->Category_model->update($id, array('name' => mb_substr($c['name'], 0, 70).' (deleted '.$id.')'));
		$this->Category_model->soft_delete($id);
		$this->log_activity('delete', 'category', $id, 'Deleted category '.$c['name']);
		$this->flash('success', 'Category deleted.');
		redirect('categories');
	}
}
