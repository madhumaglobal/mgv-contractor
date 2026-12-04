<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH.'core/Doc_Controller.php';

class Quotations extends Doc_Controller
{
	protected $kind = 'quotations';
	protected $label = 'Quotation';
	protected $model = 'Quotation_model';
	protected $date_field = 'quote_date';
	protected $second_date = 'valid_until';
	protected $second_label = 'Valid until';

	public function __construct()
	{
		parent::__construct();
		$this->Quotation_model->expire_old();
	}

	protected function editable(array $doc)
	{
		return Billing_rules::quotation_editable($doc['status'], $doc['converted_invoice_id']);
	}

	protected function lock_message(array $doc)
	{
		return 'Quotation '.$doc['number'].' is '.(empty($doc['converted_invoice_id']) ? str_replace('_', ' ', $doc['status']) : 'converted to an invoice')
			.' and is locked. Only its status can change; use Duplicate to make a changed copy.';
	}

	protected function defaults()
	{
		$site_id = (int) $this->input->get('site_id');
		return array('site_id' => $site_id, 'quote_date' => date('Y-m-d'),
			'valid_until' => date('Y-m-d', strtotime('+'.(int) setting('quotation_validity_days', '30').' days')),
			'discount' => '0', 'terms' => setting('quotation_terms', ''), 'notes' => '', 'status' => 'draft');
	}

	protected function extra_header(array $doc = NULL)
	{
		$status = (string) $this->input->post('status');
		if ( ! in_array($status, Quotation_model::$statuses, TRUE))
		{
			$status = $doc ? $doc['status'] : 'draft';
		}
		return array('status' => $status);
	}

	public function status($id)
	{
		$this->require_post();
		$doc = $this->find_or_404($id);
		$status = (string) $this->input->post('status');
		if ( ! Billing_rules::quotation_status_allowed($doc['status'], $status, $doc['converted_invoice_id'], Quotation_model::$statuses))
		{
			$this->flash('danger', $status === 'accepted' && empty($doc['converted_invoice_id'])
				? 'Only a sent quotation can be marked accepted. Duplicate it and send the new one instead.'
				: 'That status change is not allowed.');
			redirect('quotations/'.$id);
		}
		$this->Quotation_model->set_status($id, $status);
		$this->log_activity('status', 'quotation', $id, 'Quotation '.$doc['number'].' marked '.$status);
		$this->flash('success', 'Quotation marked '.str_replace('_', ' ', $status).'.');
		redirect('quotations/'.$id);
	}

	public function duplicate($id)
	{
		$this->require_post();
		$doc = $this->find_or_404($id);
		$new = $this->Quotation_model->duplicate($id);
		$n = $this->Quotation_model->find($new);
		$this->log_activity('create', 'quotation', $new, 'Duplicated '.$doc['number'].' as '.$n['number']);
		$this->flash('success', 'Copied to new draft '.$n['number'].'.');
		redirect('quotations/edit/'.$new);
	}

	public function convert($id)
	{
		$this->require_post();
		$doc = $this->find_or_404($id);
		if ($doc['status'] !== 'accepted' OR ! empty($doc['converted_invoice_id']))
		{
			$this->flash('warning', 'Only accepted quotations that are not yet invoiced can be converted.');
			redirect('quotations/'.$id);
		}
		$inv = $this->Quotation_model->convert_to_invoice($id);
		$n = $this->Invoice_model->find($inv);
		$this->log_activity('convert', 'invoice', $inv, 'Converted '.$doc['number'].' to invoice '.$n['number']);
		$this->flash('success', 'Draft invoice '.$n['number'].' created from '.$doc['number'].'. Review it and click Issue.');
		redirect('invoices/'.$inv);
	}

	protected function deletable(array $doc)
	{
		if ( ! empty($doc['converted_invoice_id']))
		{
			$inv = $this->Invoice_model->find($doc['converted_invoice_id']);
			if ($inv)
			{
				$this->flash('warning', 'This quotation was converted to invoice '.$inv['number'].' and cannot be deleted.');
				return FALSE;
			}
		}
		return TRUE;
	}
}
