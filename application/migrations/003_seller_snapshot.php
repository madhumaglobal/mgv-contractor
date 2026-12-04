<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * QA round 2 (CI-016): freeze the seller side of a document when it is
 * issued, as 002 did for the buyer.
 * - seller_snapshot: JSON of the company profile, bank/UPI details and logo
 *   file (Billing_rules::SELLER_KEYS);
 * - seller_gstin and doc_title (TAX INVOICE / INVOICE / QUOTATION) as plain
 *   columns so they are easy to query;
 * - site_snapshot: JSON of the site name, domain and address.
 * Back-fill: documents already issued get today's settings, so documents
 * issued while the company GSTIN was empty keep "INVOICE" and no GSTIN.
 */
class Migration_Seller_snapshot extends CI_Migration
{
	private function fields()
	{
		return array(
			'seller_snapshot' => array('type' => 'TEXT', 'null' => TRUE),
			'seller_gstin' => array('type' => 'VARCHAR', 'constraint' => 15, 'null' => TRUE),
			'doc_title' => array('type' => 'VARCHAR', 'constraint' => 20, 'null' => TRUE),
			'site_snapshot' => array('type' => 'TEXT', 'null' => TRUE),
		);
	}

	public function up()
	{
		$this->load->dbforge();
		require_once APPPATH.'libraries/Billing_rules.php';
		$settings = array();
		foreach ($this->db->get('settings')->result_array() as $r)
		{
			$settings[$r['name']] = (string) $r['value'];
		}
		foreach (array('quotations' => FALSE, 'invoices' => TRUE) as $t => $is_inv)
		{
			$this->dbforge->add_column($t, $this->fields());
			$seller = Billing_rules::seller_from_settings($settings);
			$rows = $this->db->select('d.id, s.name, s.domain, s.address')->from($t.' d')->join('sites s', 's.id = d.site_id')
				->where('d.issued_at IS NOT NULL', NULL, FALSE)->get()->result_array();
			foreach ($rows as $r)
			{
				$this->db->where('id', (int) $r['id'])->update($t, array(
					'seller_snapshot' => json_encode($seller, JSON_UNESCAPED_UNICODE),
					'seller_gstin' => $seller['company_gstin'],
					'doc_title' => Billing_rules::doc_title($is_inv, $seller['company_gstin']),
					'site_snapshot' => json_encode(array('name' => $r['name'], 'domain' => $r['domain'], 'address' => $r['address']), JSON_UNESCAPED_UNICODE),
				));
			}
		}
	}

	public function down()
	{
		$this->load->dbforge();
		foreach (array('quotations', 'invoices') as $t)
		{
			foreach (array_keys($this->fields()) as $c)
			{
				$this->dbforge->drop_column($t, $c);
			}
		}
	}
}
