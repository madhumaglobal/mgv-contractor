<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Initial schema. Written with dbforge so it stays portable, plus static
 * (input-free) ALTER statements for foreign keys on MySQL/MariaDB.
 */
class Migration_Create_schema extends CI_Migration
{
	private function id()
	{
		return array('id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'auto_increment' => TRUE));
	}

	private function fk($name)
	{
		return array($name => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => FALSE));
	}

	private function fk_null($name)
	{
		return array($name => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE));
	}

	private function money($name, $null = FALSE)
	{
		return array($name => array('type' => 'DECIMAL', 'constraint' => '14,2', 'null' => $null, 'default' => $null ? NULL : '0.00'));
	}

	private function str($name, $len = 191, $null = TRUE)
	{
		return array($name => array('type' => 'VARCHAR', 'constraint' => $len, 'null' => $null));
	}

	private function text($name)
	{
		return array($name => array('type' => 'TEXT', 'null' => TRUE));
	}

	private function date($name, $null = TRUE)
	{
		return array($name => array('type' => 'DATE', 'null' => $null));
	}

	private function stamps($soft = TRUE)
	{
		$f = array(
			'created_at' => array('type' => 'DATETIME', 'null' => TRUE),
			'updated_at' => array('type' => 'DATETIME', 'null' => TRUE),
		);
		if ($soft)
		{
			$f['deleted_at'] = array('type' => 'DATETIME', 'null' => TRUE);
		}
		return $f;
	}

	private function table($name, array $fields, array $keys = array())
	{
		$this->dbforge->add_field($fields);
		$this->dbforge->add_key('id', TRUE);
		foreach ($keys as $k)
		{
			$this->dbforge->add_key($k);
		}
		$this->dbforge->create_table($name, TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));
	}

	public function up()
	{
		$this->load->dbforge();

		$this->table('users', $this->id() + $this->str('name', 120, FALSE) + $this->str('email', 191, FALSE)
			+ $this->str('password_hash', 255, FALSE)
			+ array('role' => array('type' => 'VARCHAR', 'constraint' => 10, 'default' => 'staff'))
			+ array('is_active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1))
			+ array('last_login_at' => array('type' => 'DATETIME', 'null' => TRUE))
			+ $this->stamps());

		$this->table('login_attempts', $this->id() + $this->str('ip_address', 45, FALSE) + $this->str('email', 191)
			+ array('attempted_at' => array('type' => 'DATETIME', 'null' => FALSE)), array('ip_address', 'attempted_at'));

		$this->dbforge->add_field(array(
			'name'  => array('type' => 'VARCHAR', 'constraint' => 64),
			'value' => array('type' => 'TEXT', 'null' => TRUE),
		));
		$this->dbforge->add_key('name', TRUE);
		$this->dbforge->create_table('settings', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4'));

		$this->table('number_sequences', $this->id() + $this->str('doc_type', 20, FALSE)
			+ array('year' => array('type' => 'SMALLINT', 'constraint' => 4, 'unsigned' => TRUE))
			+ array('last_number' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'default' => 0)));

		$this->table('clients', $this->id() + $this->str('name', 150, FALSE) + $this->str('company', 191)
			+ $this->str('email', 191) + $this->str('phone', 30) + $this->str('gstin', 15)
			+ $this->text('billing_address') + $this->str('city', 100) + $this->str('state_code', 2) + $this->str('pincode', 10)
			+ $this->text('notes')
			+ array('status' => array('type' => 'VARCHAR', 'constraint' => 10, 'default' => 'active'))
			+ $this->fk_null('created_by') + $this->stamps(), array('status', 'deleted_at'));

		$this->table('sites', $this->id() + $this->fk('client_id') + $this->str('name', 150, FALSE)
			+ $this->str('site_type', 40) + $this->str('domain', 191) + $this->text('address')
			+ $this->date('start_date')
			+ array('status' => array('type' => 'VARCHAR', 'constraint' => 12, 'default' => 'active'))
			+ $this->money('budget', TRUE) + $this->text('notes')
			+ $this->fk_null('created_by') + $this->stamps(), array('client_id', 'status', 'deleted_at'));

		$doc = function ($extra) {
			return $this->id() + $this->fk('site_id') + $this->fk('client_id') + $this->str('number', 40, FALSE)
				+ $extra
				+ array('status' => array('type' => 'VARCHAR', 'constraint' => 16, 'default' => 'draft'))
				+ $this->str('place_of_supply', 2)
				+ array('is_interstate' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 0))
				+ $this->money('subtotal') + $this->money('discount') + $this->money('taxable_amount')
				+ $this->money('cgst') + $this->money('sgst') + $this->money('igst') + $this->money('tax_total')
				+ $this->money('total') + $this->text('terms') + $this->text('notes')
				+ $this->fk_null('created_by') + $this->stamps();
		};

		$this->table('quotations', $doc($this->date('quote_date', FALSE) + $this->date('valid_until')
			+ $this->fk_null('converted_invoice_id')), array('site_id', 'client_id', 'status', 'quote_date', 'deleted_at'));

		$this->table('invoices', $doc($this->date('invoice_date', FALSE) + $this->date('due_date')
			+ $this->fk_null('quotation_id') + $this->money('amount_paid') + $this->money('balance_due')),
			array('site_id', 'client_id', 'status', 'invoice_date', 'due_date', 'deleted_at'));

		$item = function ($parent) {
			return $this->id() + $this->fk($parent)
				+ array('sort_order' => array('type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => TRUE, 'default' => 0))
				+ $this->str('description', 500, FALSE)
				+ array('qty' => array('type' => 'DECIMAL', 'constraint' => '12,3', 'default' => '1.000'))
				+ $this->str('unit', 20)
				+ $this->money('rate')
				+ array('gst_rate' => array('type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'))
				+ $this->money('amount') + $this->money('taxable_amount') + $this->money('tax_amount');
		};
		$this->table('quotation_items', $item('quotation_id'), array('quotation_id'));
		$this->table('invoice_items', $item('invoice_id'), array('invoice_id'));

		$this->table('payments', $this->id() + $this->fk('invoice_id') + $this->fk('site_id')
			+ $this->date('payment_date', FALSE) + $this->money('amount') + $this->str('mode', 20, FALSE)
			+ $this->str('reference', 100) + $this->text('notes')
			+ $this->fk_null('created_by') + $this->stamps(), array('invoice_id', 'site_id', 'payment_date', 'deleted_at'));

		$this->table('expense_categories', $this->id() + $this->str('name', 100, FALSE) + $this->str('description', 255)
			+ array('is_active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1))
			+ $this->stamps());

		$this->table('expenses', $this->id() + $this->fk('site_id') + $this->fk('category_id')
			+ $this->str('vendor', 150) + $this->str('vendor_gstin', 15) + $this->date('expense_date', FALSE)
			+ $this->money('amount')
			+ array('gst_rate' => array('type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '0.00'))
			+ $this->money('gst_amount') + $this->money('total')
			+ $this->str('payment_mode', 20) + $this->str('reference', 100)
			+ $this->str('receipt_file', 100) + $this->str('receipt_name', 191) + $this->str('receipt_mime', 100)
			+ $this->text('notes') + $this->fk_null('created_by') + $this->stamps(),
			array('site_id', 'category_id', 'expense_date', 'deleted_at'));

		$this->table('activity_log', $this->id() + $this->fk_null('user_id') + $this->str('action', 30, FALSE)
			+ $this->str('entity_type', 30) + $this->fk_null('entity_id') + $this->str('description', 255)
			+ array('created_at' => array('type' => 'DATETIME', 'null' => FALSE)), array('created_at'));

		if (in_array($this->db->dbdriver, array('mysqli', 'pdo'), TRUE))
		{
			// Static DDL only: unique keys and foreign keys.
			$ddl = array(
				'ALTER TABLE users ADD UNIQUE KEY uq_users_email (email)',
				'ALTER TABLE number_sequences ADD UNIQUE KEY uq_seq (doc_type, year)',
				'ALTER TABLE quotations ADD UNIQUE KEY uq_quotations_number (number)',
				'ALTER TABLE invoices ADD UNIQUE KEY uq_invoices_number (number)',
				'ALTER TABLE expense_categories ADD UNIQUE KEY uq_expcat_name (name)',
				'ALTER TABLE sites ADD CONSTRAINT fk_sites_client FOREIGN KEY (client_id) REFERENCES clients (id)',
				'ALTER TABLE quotations ADD CONSTRAINT fk_quot_site FOREIGN KEY (site_id) REFERENCES sites (id)',
				'ALTER TABLE quotations ADD CONSTRAINT fk_quot_client FOREIGN KEY (client_id) REFERENCES clients (id)',
				'ALTER TABLE quotation_items ADD CONSTRAINT fk_qitem_quot FOREIGN KEY (quotation_id) REFERENCES quotations (id) ON DELETE CASCADE',
				'ALTER TABLE invoices ADD CONSTRAINT fk_inv_site FOREIGN KEY (site_id) REFERENCES sites (id)',
				'ALTER TABLE invoices ADD CONSTRAINT fk_inv_client FOREIGN KEY (client_id) REFERENCES clients (id)',
				'ALTER TABLE invoice_items ADD CONSTRAINT fk_iitem_inv FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE CASCADE',
				'ALTER TABLE payments ADD CONSTRAINT fk_pay_inv FOREIGN KEY (invoice_id) REFERENCES invoices (id)',
				'ALTER TABLE payments ADD CONSTRAINT fk_pay_site FOREIGN KEY (site_id) REFERENCES sites (id)',
				'ALTER TABLE expenses ADD CONSTRAINT fk_exp_site FOREIGN KEY (site_id) REFERENCES sites (id)',
				'ALTER TABLE expenses ADD CONSTRAINT fk_exp_cat FOREIGN KEY (category_id) REFERENCES expense_categories (id)',
			);
			foreach ($ddl as $sql)
			{
				$this->db->query($sql);
			}
		}
	}

	public function down()
	{
		$this->load->dbforge();
		foreach (array('activity_log', 'expenses', 'expense_categories', 'payments', 'invoice_items', 'invoices',
			'quotation_items', 'quotations', 'sites', 'clients', 'number_sequences', 'settings', 'login_attempts', 'users') as $t)
		{
			$this->dbforge->drop_table($t, TRUE);
		}
	}
}
