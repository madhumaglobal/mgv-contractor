<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Labour_work_model extends MY_Model
{
	protected $table = 'labour_work';
	const CATEGORY_NAME = 'Labour / workforce';

	public static function compute($days, $rate)
	{
		$days = round((float) $days, 2);
		$rate = round((float) $rate, 2);
		return array(
			'days_worked' => $days,
			'daily_rate' => $rate,
			'total_amount' => round($days * $rate, 2),
		);
	}

	/** Normalize YYYY-MM or YYYY-MM-DD to first day of month. */
	public static function month_start($ym)
	{
		$ym = trim((string) $ym);
		if (preg_match('/^\d{4}-\d{2}$/', $ym))
		{
			$ym .= '-01';
		}
		if ( ! valid_ymd($ym))
		{
			return NULL;
		}
		return substr($ym, 0, 7).'-01';
	}

	public static function month_end($work_month)
	{
		$ts = strtotime($work_month);
		return date('Y-m-t', $ts);
	}

	public function for_labourer($labourer_id)
	{
		return $this->db->select('w.*, s.name AS site_name, c.name AS client_name')
			->from('labour_work w')
			->join('sites s', 's.id = w.site_id')
			->join('clients c', 'c.id = s.client_id')
			->where('w.labourer_id', (int) $labourer_id)
			->where('w.deleted_at IS NULL', NULL, FALSE)
			->order_by('w.work_month', 'DESC')->order_by('w.id', 'DESC')
			->get()->result_array();
	}

	public function for_site($site_id)
	{
		return $this->db->select('w.*, l.name AS labourer_name, l.mobile')
			->from('labour_work w')
			->join('labourers l', 'l.id = w.labourer_id')
			->where('w.site_id', (int) $site_id)
			->where('w.deleted_at IS NULL', NULL, FALSE)
			->order_by('w.work_month', 'DESC')->order_by('w.id', 'DESC')
			->get()->result_array();
	}

	public function site_totals($site_id)
	{
		$wages = round((float) $this->db->select('COALESCE(SUM(total_amount),0) AS t', FALSE)
			->where('site_id', (int) $site_id)->where('deleted_at IS NULL', NULL, FALSE)
			->get('labour_work')->row()->t, 2);
		return array('wages' => $wages);
	}

	public function month_taken($labourer_id, $site_id, $work_month, $except = 0)
	{
		return $this->db->where('labourer_id', (int) $labourer_id)
			->where('site_id', (int) $site_id)
			->where('work_month', $work_month)
			->where('id !=', (int) $except)
			->where('deleted_at IS NULL', NULL, FALSE)
			->count_all_results('labour_work') > 0;
	}

	public function labour_category_id()
	{
		$row = $this->db->select('id')->where('name', self::CATEGORY_NAME)
			->where('deleted_at IS NULL', NULL, FALSE)->get('expense_categories')->row_array();
		if ($row)
		{
			return (int) $row['id'];
		}
		$now = date('Y-m-d H:i:s');
		$this->db->insert('expense_categories', array(
			'name' => self::CATEGORY_NAME,
			'description' => 'Day labour wages posted from the labour module',
			'is_active' => 1,
			'created_at' => $now,
			'updated_at' => $now,
		));
		return (int) $this->db->insert_id();
	}

	/**
	 * Save work row and upsert the linked site expense (GST 0).
	 * @return int work id
	 */
	public function save_with_expense($id, array $data, array $labourer)
	{
		$CI =& get_instance();
		$CI->load->model('Expense_model');

		$comp = self::compute($data['days_worked'], $data['daily_rate']);
		$work_month = $data['work_month'];
		$month_label = date('M Y', strtotime($work_month));
		$notes = 'Day labour: '.$labourer['name'].' · '.$month_label.' · '
			.$comp['days_worked'].' days × '.inr($comp['daily_rate'], 'Rs.');
		if ( ! empty($data['notes']))
		{
			$notes .= "\n".$data['notes'];
		}

		$expense_payload = Expense_model::compute($comp['total_amount'], 0) + array(
			'site_id' => (int) $data['site_id'],
			'category_id' => $this->labour_category_id(),
			'expense_date' => self::month_end($work_month),
			'vendor' => $labourer['name'],
			'vendor_gstin' => '',
			'payment_mode' => 'cash',
			'reference' => 'LABOUR-'.$labourer['id'].'-'.substr($work_month, 0, 7),
			'notes' => $notes,
		);

		$this->db->trans_start();
		$row = array(
			'labourer_id' => (int) $data['labourer_id'],
			'site_id' => (int) $data['site_id'],
			'work_month' => $work_month,
			'days_worked' => $comp['days_worked'],
			'daily_rate' => $comp['daily_rate'],
			'total_amount' => $comp['total_amount'],
			'notes' => (string) (isset($data['notes']) ? $data['notes'] : ''),
		);

		if ($id)
		{
			$existing = $this->find($id);
			$expense_id = $existing ? (int) $existing['expense_id'] : 0;
			if ($expense_id && $CI->Expense_model->find($expense_id))
			{
				$CI->Expense_model->update($expense_id, $expense_payload);
			}
			else
			{
				$expense_payload['created_by'] = current_user('id');
				$expense_id = $CI->Expense_model->insert($expense_payload);
			}
			$row['expense_id'] = $expense_id;
			$this->update($id, $row);
		}
		else
		{
			$expense_payload['created_by'] = current_user('id');
			$expense_id = $CI->Expense_model->insert($expense_payload);
			$row['expense_id'] = $expense_id;
			$row['created_by'] = current_user('id');
			$id = $this->insert($row);
		}
		$this->db->trans_complete();
		return (int) $id;
	}

	public function soft_delete_with_expense($id)
	{
		$CI =& get_instance();
		$CI->load->model('Expense_model');
		$row = $this->find($id);
		if ( ! $row)
		{
			return FALSE;
		}
		$this->db->trans_start();
		if ( ! empty($row['expense_id']))
		{
			$CI->Expense_model->soft_delete((int) $row['expense_id']);
		}
		$this->soft_delete($id);
		$this->db->trans_complete();
		return TRUE;
	}
}
