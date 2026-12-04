<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Labour_account_model extends MY_Model
{
	protected $table = 'labour_accounts';

	public static function types()
	{
		return array('bank' => 'Bank account', 'upi' => 'UPI ID');
	}

	public function for_labourer($labourer_id, $active_only = FALSE)
	{
		$this->scope();
		if ($active_only)
		{
			$this->db->where('is_active', 1);
		}
		return $this->db->where('labourer_id', (int) $labourer_id)
			->order_by('is_primary', 'DESC')->order_by('type', 'ASC')->order_by('id', 'ASC')
			->get('labour_accounts')->result_array();
	}

	public function belongs_to($account_id, $labourer_id)
	{
		$row = $this->find($account_id);
		return $row && (int) $row['labourer_id'] === (int) $labourer_id;
	}

	public function usage_count($account_id)
	{
		return (int) $this->db->where('account_id', (int) $account_id)
			->where('deleted_at IS NULL', NULL, FALSE)->count_all_results('labour_advances');
	}

	public function clear_primary($labourer_id, $except = 0)
	{
		$this->db->where('labourer_id', (int) $labourer_id)->where('id !=', (int) $except)
			->where('deleted_at IS NULL', NULL, FALSE)
			->update('labour_accounts', array('is_primary' => 0, 'updated_at' => $this->now()));
	}

	/** Short label for selects / lists. */
	public static function display(array $a)
	{
		$label = trim((string) (isset($a['label']) ? $a['label'] : ''));
		if ($a['type'] === 'upi')
		{
			$detail = (string) $a['upi_id'];
			return ($label !== '' ? $label.' · ' : 'UPI · ').$detail;
		}
		$detail = trim(implode(' · ', array_filter(array(
			$a['bank_name'],
			$a['account_number'] ? '****'.substr((string) $a['account_number'], -4) : '',
			$a['ifsc'],
		))));
		return ($label !== '' ? $label.' · ' : '').($detail !== '' ? $detail : 'Bank account');
	}
}
