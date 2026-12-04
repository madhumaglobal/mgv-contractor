<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends Auth_Controller
{
	public function index()
	{
		$this->load->model(array('Report_model', 'Quotation_model'));
		// Keep statuses fresh even without cron.
		$this->Invoice_model->mark_overdue();
		$this->Quotation_model->expire_old();

		$overdue = $this->Invoice_model->list_filtered(array('status' => 'overdue'), 6);
		$recent_inv = $this->Invoice_model->list_filtered(array(), 6);
		$this->render('dashboard/index', array(
			'page_title' => 'Dashboard',
			'kpi' => $this->Report_model->kpis(),
			'monthly' => $this->Report_model->monthly(6),
			'overdue' => $overdue,
			'recent_invoices' => $recent_inv,
			'activity' => $this->Activity_model->recent(10),
			'use_charts' => TRUE,
		));
	}
}
