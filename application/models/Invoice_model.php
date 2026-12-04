<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH.'models/Doc_model.php';

class Invoice_model extends Doc_model
{
	/** Statuses counted as issued (in revenue, outstanding and GST). */
	const ISSUED = array('unpaid', 'partially_paid', 'paid', 'overdue');

	protected $table = 'invoices';
	protected $items_table = 'invoice_items';
	protected $item_fk = 'invoice_id';
	protected $date_field = 'invoice_date';
	protected $doc_type = 'invoice';
	protected $prefix_setting = 'invoice_prefix';
	protected $default_prefix = 'INV';

	public static $statuses = array('draft', 'unpaid', 'partially_paid', 'paid', 'overdue', 'cancelled');

	protected function after_save($id)
	{
		// Payments always carry their invoice's site (CI-002).
		$inv = $this->db->select('site_id')->where('id', (int) $id)->get('invoices')->row_array();
		if ($inv)
		{
			$this->db->where('invoice_id', (int) $id)->update('payments', array('site_id' => (int) $inv['site_id']));
		}
		$this->refresh_status($id);
	}

	public function paid_total($id)
	{
		return round((float) $this->db->select('COALESCE(SUM(amount),0) AS t', FALSE)->where('invoice_id', (int) $id)
			->where('deleted_at IS NULL', NULL, FALSE)->get('payments')->row()->t, 2);
	}

	/** Recompute paid, balance and payment-driven status. */
	public function refresh_status($id)
	{
		$inv = $this->db->select('id, status, total, due_date')->where('id', (int) $id)->get('invoices')->row_array();
		if ( ! $inv) return;
		$paid = $this->paid_total($id);
		$balance = round((float) $inv['total'] - $paid, 2);
		$status = $inv['status'];
		if ( ! in_array($status, array('draft', 'cancelled'), TRUE))
		{
			if ($balance <= 0)
			{
				$status = 'paid';
			}
			elseif ( ! empty($inv['due_date']) && $inv['due_date'] < date('Y-m-d'))
			{
				$status = 'overdue';
			}
			elseif ($paid > 0)
			{
				$status = 'partially_paid';
			}
			else
			{
				$status = 'unpaid';
			}
		}
		$this->db->where('id', (int) $id)->update('invoices', array(
			'amount_paid' => $paid,
			'balance_due' => $status === 'cancelled' ? 0 : max(0, $balance),
			'status' => $status,
		));
	}

	/** Draft → issued: refresh buyer/GST type from the site's current client, then freeze it. */
	public function issue($id)
	{
		$this->db->trans_start();
		$this->resave($id);
		$this->db->where('id', (int) $id)->where('status', 'draft')->update('invoices', array('status' => 'unpaid', 'updated_at' => $this->now()));
		$this->refresh_status($id);
		$this->snapshot_if_issued($id);
		$this->db->trans_complete();
	}

	public function cancel($id, $reason, $user_id)
	{
		$this->db->where('id', (int) $id)->update('invoices', array('status' => 'cancelled', 'balance_due' => 0,
			'cancel_reason' => (string) $reason, 'cancelled_at' => $this->now(), 'cancelled_by' => $user_id ? (int) $user_id : NULL,
			'updated_at' => $this->now()));
	}

	/** Copy an invoice into a new draft (the correction path for issued invoices). */
	public function duplicate($id)
	{
		$d = $this->find_full($id);
		if ( ! $d) return 0;
		$days = (int) setting('invoice_due_days', '15');
		return $this->save(0, array(
			'site_id' => $d['site_id'], 'invoice_date' => date('Y-m-d'),
			'due_date' => date('Y-m-d', strtotime('+'.$days.' days')), 'status' => 'draft',
			'discount' => $d['discount'], 'terms' => $d['terms'],
			'notes' => trim($d['notes'].($d['status'] === 'cancelled' ? "\nReplaces cancelled invoice ".$d['number'] : '')),
		), $this->plain_items($d));
	}

	/** Cron/daily: flag overdue invoices. Returns rows changed. */
	public function mark_overdue()
	{
		$ids = $this->db->select('id')->where_in('status', array('unpaid', 'partially_paid'))
			->where('due_date <', date('Y-m-d'))->where('balance_due >', 0)
			->where('deleted_at IS NULL', NULL, FALSE)->get('invoices')->result_array();
		foreach ($ids as $r)
		{
			$this->refresh_status($r['id']);
		}
		return count($ids);
	}

	public function for_site($site_id)
	{
		return $this->list_filtered(array('site_id' => $site_id), 200);
	}
}
