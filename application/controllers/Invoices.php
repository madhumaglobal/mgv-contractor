<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH.'core/Doc_Controller.php';

class Invoices extends Doc_Controller
{
	protected $kind = 'invoices';
	protected $label = 'Invoice';
	protected $model = 'Invoice_model';
	protected $date_field = 'invoice_date';
	protected $second_date = 'due_date';
	protected $second_label = 'Due date';

	public function __construct()
	{
		parent::__construct();
		$this->Invoice_model->mark_overdue();
	}

	protected function editable(array $doc)
	{
		return Billing_rules::invoice_editable($doc['status']);
	}

	protected function lock_message(array $doc)
	{
		return $doc['status'] === 'cancelled'
			? 'Invoice '.$doc['number'].' is cancelled and cannot be edited. Use Duplicate to start a new draft.'
			: 'Invoice '.$doc['number'].' has been issued and is locked: its client, site, items, amounts, GST and dates cannot change. To correct it, an admin cancels it (with a reason) and you issue a new one from Duplicate.';
	}

	protected function defaults()
	{
		return array('site_id' => (int) $this->input->get('site_id'), 'invoice_date' => date('Y-m-d'),
			'due_date' => date('Y-m-d', strtotime('+'.(int) setting('invoice_due_days', '15').' days')),
			'discount' => '0', 'terms' => setting('invoice_terms', ''), 'notes' => '', 'status' => 'draft');
	}

	protected function extra_header(array $doc = NULL)
	{
		if ($doc)
		{
			return array();
		}
		// New invoices: save as draft or issue straight away.
		return array('status' => $this->input->post('issue_now') === '1' ? 'unpaid' : 'draft');
	}

	protected function validate_extra($doc, array $items)
	{
		$errors = parent::validate_extra($doc, $items);
		// Only drafts reach here and drafts cannot take payments, but never let
		// an invoice with payments change site (CI-002).
		if ($doc && (int) $this->input->post('site_id') !== (int) $doc['site_id'])
		{
			$msg = Billing_rules::site_change_block_reason('invoice', array('payments' => $this->Invoice_model->paid_total($doc['id']) > 0 ? 1 : 0));
			if ($msg !== '') $errors[] = $msg;
		}
		return $errors;
	}

	protected function view_data(array $doc)
	{
		$d = parent::view_data($doc);
		$d['payments'] = $this->Payment_model->for_invoice($doc['id']);
		$d['quotation'] = $doc['quotation_id'] ? $this->Quotation_model->find($doc['quotation_id']) : NULL;
		return $d;
	}

	public function issue($id)
	{
		$this->require_post();
		$doc = $this->find_or_404($id);
		if ($doc['status'] !== 'draft')
		{
			redirect('invoices/'.$id);
		}
		$this->Invoice_model->issue($id);
		$this->log_activity('status', 'invoice', $id, 'Issued invoice '.$doc['number']);
		$this->flash('success', 'Invoice '.$doc['number'].' issued.');
		redirect('invoices/'.$id);
	}

	/** Admin only, with a reason; refused while payments exist (delete them first). */
	public function cancel($id)
	{
		$this->require_post();
		$this->require_admin();
		$doc = $this->find_or_404($id);
		if (in_array($doc['status'], array('draft', 'cancelled'), TRUE))
		{
			$this->flash('warning', $doc['status'] === 'draft' ? 'Drafts are not cancelled; delete the draft instead.' : 'This invoice is already cancelled.');
			redirect('invoices/'.$id);
		}
		if ($this->Invoice_model->paid_total($id) > 0)
		{
			$this->flash('warning', 'Delete the recorded payments before cancelling this invoice.');
			redirect('invoices/'.$id);
		}
		$reason = trim((string) $this->input->post('reason'));
		if (mb_strlen($reason) < 5 OR mb_strlen($reason) > 500)
		{
			$this->flash('danger', 'Give a reason for cancelling (5 to 500 characters).');
			redirect('invoices/'.$id.'#cancel');
		}
		$this->Invoice_model->cancel($id, $reason, current_user('id'));
		$this->log_activity('status', 'invoice', $id, mb_substr('Cancelled invoice '.$doc['number'].': '.$reason, 0, 255));
		$this->flash('success', 'Invoice '.$doc['number'].' cancelled. Use Duplicate to issue a corrected invoice.');
		redirect('invoices/'.$id);
	}

	/** Copy into a new draft; the way to re-issue a corrected invoice. */
	public function duplicate($id)
	{
		$this->require_post();
		$doc = $this->find_or_404($id);
		$new = $this->Invoice_model->duplicate($id);
		$n = $this->Invoice_model->find($new);
		$this->log_activity('create', 'invoice', $new, 'Duplicated '.$doc['number'].' as draft '.$n['number']);
		$this->flash('success', 'Copied to new draft '.$n['number'].'. Check it, then issue it.');
		redirect('invoices/edit/'.$new);
	}

	public function add_payment($id)
	{
		$this->require_post();
		$doc = $this->find_or_404($id);
		if (in_array($doc['status'], array('draft', 'cancelled', 'paid'), TRUE))
		{
			$this->flash('warning', $doc['status'] === 'draft' ? 'Issue the invoice before recording payments.' : 'This invoice cannot take more payments.');
			redirect('invoices/'.$id);
		}
		$balance = (float) $doc['balance_due'];
		$ok = $this->validate(array(
			array('field' => 'payment_date', 'label' => 'Payment date', 'rules' => 'required|callback__payment_date['.$doc['invoice_date'].']'),
			array('field' => 'amount', 'label' => 'Amount', 'rules' => 'trim|required|numeric|greater_than[0]|less_than_equal_to['.number_format($balance, 2, '.', '').']'),
			array('field' => 'mode', 'label' => 'Mode', 'rules' => 'required|in_list['.implode(',', array_keys(payment_modes())).']'),
			array('field' => 'reference', 'label' => 'Reference', 'rules' => 'trim|max_length[100]'),
			array('field' => 'notes', 'label' => 'Notes', 'rules' => 'trim|max_length[1000]'),
		));
		if ( ! $ok)
		{
			$this->flash('danger', strip_tags(validation_errors(' ', ' ')));
			redirect('invoices/'.$id.'#payments');
		}
		$amount = round((float) $this->input->post('amount'), 2);
		$this->db->trans_start();
		$pid = $this->Payment_model->insert(array(
			'invoice_id' => (int) $id, 'site_id' => (int) $doc['site_id'],
			'payment_date' => $this->input->post('payment_date'), 'amount' => $amount,
			'mode' => $this->input->post('mode'), 'reference' => (string) $this->input->post('reference'),
			'notes' => (string) $this->input->post('notes'), 'created_by' => current_user('id'),
		));
		$this->Invoice_model->refresh_status($id);
		$this->db->trans_complete();
		$this->log_activity('payment', 'invoice', $id, 'Received '.inr($amount, 'Rs.').' against '.$doc['number']);
		$this->flash('success', 'Payment of '.inr($amount).' recorded.');
		redirect('invoices/'.$id.'#payments');
	}

	public function delete_payment($id, $payment_id)
	{
		$this->require_post();
		$this->require_admin();
		$doc = $this->find_or_404($id);
		$p = $this->Payment_model->find($payment_id);
		if ( ! $p OR (int) $p['invoice_id'] !== (int) $id) show_404();
		$this->Payment_model->soft_delete($payment_id);
		$this->Invoice_model->refresh_status($id);
		$this->log_activity('delete', 'payment', $payment_id, 'Deleted payment of '.inr($p['amount'], 'Rs.').' on '.$doc['number']);
		$this->flash('success', 'Payment deleted.');
		redirect('invoices/'.$id.'#payments');
	}

	public function _payment_date($v, $invoice_date)
	{
		$msg = Billing_rules::payment_date_error((string) $v, (string) $invoice_date, date('Y-m-d')); // CI-015
		if ($msg !== '')
		{
			$this->form_validation->set_message('_payment_date', $msg);
			return FALSE;
		}
		return TRUE;
	}

	protected function deletable(array $doc)
	{
		if ($doc['status'] !== 'draft')
		{
			$this->flash('warning', 'Issued invoices are never deleted, so the numbering stays complete. Cancel it instead.');
			return FALSE;
		}
		if ((float) $doc['amount_paid'] > 0)
		{
			$this->flash('warning', 'This invoice has payments. Delete them first, or cancel the invoice.');
			return FALSE;
		}
		// Free the quotation so it can be converted again.
		if ($doc['quotation_id'])
		{
			$this->db->where('id', (int) $doc['quotation_id'])->where('converted_invoice_id', (int) $doc['id'])
				->update('quotations', array('converted_invoice_id' => NULL));
		}
		return TRUE;
	}
}
