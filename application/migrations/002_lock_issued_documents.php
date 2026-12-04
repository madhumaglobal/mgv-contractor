<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * QA round 1 (CI-001/002/003):
 * - buyer + place-of-supply snapshot on quotations and invoices, taken when
 *   a document leaves draft, so later client/site edits never change an
 *   issued document;
 * - cancel reason / time / user on invoices;
 * - payments.site_id re-synced from its invoice (payments always follow the
 *   invoice's site; reports derive the site from the invoice).
 */
class Migration_Lock_issued_documents extends CI_Migration
{
	private function snapshot_fields($invoice)
	{
		$f = array(
			'bill_name' => array('type' => 'VARCHAR', 'constraint' => 150, 'null' => TRUE),
			'bill_company' => array('type' => 'VARCHAR', 'constraint' => 191, 'null' => TRUE),
			'bill_gstin' => array('type' => 'VARCHAR', 'constraint' => 15, 'null' => TRUE),
			'bill_address' => array('type' => 'TEXT', 'null' => TRUE),
			'bill_city' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE),
			'bill_state' => array('type' => 'VARCHAR', 'constraint' => 2, 'null' => TRUE),
			'bill_pincode' => array('type' => 'VARCHAR', 'constraint' => 10, 'null' => TRUE),
			'issued_at' => array('type' => 'DATETIME', 'null' => TRUE),
		);
		if ($invoice)
		{
			$f += array(
				'cancel_reason' => array('type' => 'TEXT', 'null' => TRUE),
				'cancelled_at' => array('type' => 'DATETIME', 'null' => TRUE),
				'cancelled_by' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE),
			);
		}
		return $f;
	}

	public function up()
	{
		$this->load->dbforge();
		$this->dbforge->add_column('quotations', $this->snapshot_fields(FALSE));
		$this->dbforge->add_column('invoices', $this->snapshot_fields(TRUE));

		// Backfill the snapshot for documents already out of draft.
		foreach (array('quotations', 'invoices') as $t)
		{
			$rows = $this->db->select('d.id, d.created_at, c.name, c.company, c.gstin, c.billing_address, c.city, c.state_code, c.pincode')
				->from($t.' d')->join('clients c', 'c.id = d.client_id')->where('d.status !=', 'draft')->get()->result_array();
			foreach ($rows as $r)
			{
				$this->db->where('id', (int) $r['id'])->update($t, array(
					'bill_name' => $r['name'], 'bill_company' => $r['company'], 'bill_gstin' => $r['gstin'],
					'bill_address' => $r['billing_address'], 'bill_city' => $r['city'], 'bill_state' => $r['state_code'],
					'bill_pincode' => $r['pincode'], 'issued_at' => $r['created_at'] ?: date('Y-m-d H:i:s'),
				));
			}
		}

		// Payments follow their invoice's site.
		$rows = $this->db->select('p.id, i.site_id')->from('payments p')->join('invoices i', 'i.id = p.invoice_id')
			->where('p.site_id != i.site_id', NULL, FALSE)->get()->result_array();
		foreach ($rows as $r)
		{
			$this->db->where('id', (int) $r['id'])->update('payments', array('site_id' => (int) $r['site_id']));
		}
	}

	public function down()
	{
		$this->load->dbforge();
		foreach (array_keys($this->snapshot_fields(FALSE)) as $c)
		{
			$this->dbforge->drop_column('quotations', $c);
		}
		foreach (array_keys($this->snapshot_fields(TRUE)) as $c)
		{
			$this->dbforge->drop_column('invoices', $c);
		}
	}
}
