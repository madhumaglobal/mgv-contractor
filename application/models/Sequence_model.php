<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Gap-free yearly numbering per document type, e.g. QT-2026-0001.
 * Must be called inside a transaction (InnoDB row lock on UPDATE).
 */
class Sequence_model extends CI_Model
{
	public function next($doc_type, $prefix, $date, $table)
	{
		$year = (int) date('Y', strtotime($date));
		$where = array('doc_type' => $doc_type, 'year' => $year);
		if ($this->db->where($where)->count_all_results('number_sequences') === 0)
		{
			$this->db->insert('number_sequences', $where + array('last_number' => 0));
		}
		$pad = max(1, (int) setting('number_padding', '4'));
		for ($i = 0; $i < 1000; $i++)
		{
			$this->db->set('last_number', 'last_number + 1', FALSE)->where($where)->update('number_sequences');
			$n = (int) $this->db->select('last_number')->where($where)->get('number_sequences')->row()->last_number;
			$number = $prefix.'-'.$year.'-'.str_pad((string) $n, $pad, '0', STR_PAD_LEFT);
			// Skip numbers already used (e.g. after a prefix change back).
			if ($this->db->where('number', $number)->count_all_results($table) === 0)
			{
				return $number;
			}
		}
		throw new RuntimeException('Could not allocate a document number');
	}
}
