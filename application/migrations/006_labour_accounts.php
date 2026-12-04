<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Multiple bank / UPI accounts per labourer; advances can target an account.
 */
class Migration_Labour_accounts extends CI_Migration
{
	public function up()
	{
		$this->load->dbforge();

		$this->dbforge->add_field(array(
			'id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'labourer_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => FALSE),
			'type' => array('type' => 'VARCHAR', 'constraint' => 10, 'null' => FALSE, 'default' => 'bank'),
			'label' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE),
			'account_holder' => array('type' => 'VARCHAR', 'constraint' => 150, 'null' => TRUE),
			'bank_name' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE),
			'account_number' => array('type' => 'VARCHAR', 'constraint' => 40, 'null' => TRUE),
			'ifsc' => array('type' => 'VARCHAR', 'constraint' => 20, 'null' => TRUE),
			'branch' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE),
			'upi_id' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE),
			'is_primary' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 0),
			'is_active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1),
			'created_at' => array('type' => 'DATETIME', 'null' => TRUE),
			'updated_at' => array('type' => 'DATETIME', 'null' => TRUE),
			'deleted_at' => array('type' => 'DATETIME', 'null' => TRUE),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('labourer_id');
		$this->dbforge->add_key('deleted_at');
		$this->dbforge->create_table('labour_accounts', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		$this->dbforge->add_column('labour_advances', array(
			'account_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE, 'after' => 'site_id'),
		));

		if (in_array($this->db->dbdriver, array('mysqli', 'pdo'), TRUE))
		{
			$this->db->query('ALTER TABLE labour_accounts ADD CONSTRAINT fk_lacc_labourer FOREIGN KEY (labourer_id) REFERENCES labourers (id)');
			$this->db->query('ALTER TABLE labour_advances ADD KEY account_id (account_id)');
		}

		// Move single bank fields from labourers into labour_accounts.
		$now = date('Y-m-d H:i:s');
		foreach ($this->db->where('deleted_at IS NULL', NULL, FALSE)->get('labourers')->result_array() as $l)
		{
			$has_bank = trim((string) $l['bank_account_number']) !== '' OR trim((string) $l['bank_name']) !== '' OR trim((string) $l['bank_ifsc']) !== '';
			if ( ! $has_bank)
			{
				continue;
			}
			$this->db->insert('labour_accounts', array(
				'labourer_id' => (int) $l['id'],
				'type' => 'bank',
				'label' => $l['bank_name'] ?: 'Bank account',
				'account_holder' => $l['bank_account_name'] ?: $l['name'],
				'bank_name' => $l['bank_name'],
				'account_number' => $l['bank_account_number'],
				'ifsc' => $l['bank_ifsc'],
				'branch' => $l['bank_branch'],
				'upi_id' => NULL,
				'is_primary' => 1,
				'is_active' => 1,
				'created_at' => $now,
				'updated_at' => $now,
			));
		}
	}

	public function down()
	{
		$this->load->dbforge();
		if ($this->db->field_exists('account_id', 'labour_advances'))
		{
			$this->dbforge->drop_column('labour_advances', 'account_id');
		}
		$this->dbforge->drop_table('labour_accounts', TRUE);
	}
}
