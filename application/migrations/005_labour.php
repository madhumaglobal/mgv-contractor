<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Day labour: labourer profiles, monthly site work (days × rate → expense), advances.
 */
class Migration_Labour extends CI_Migration
{
	public function up()
	{
		$this->load->dbforge();

		$this->dbforge->add_field(array(
			'id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 150, 'null' => FALSE),
			'mobile' => array('type' => 'VARCHAR', 'constraint' => 30, 'null' => FALSE),
			'address' => array('type' => 'TEXT', 'null' => TRUE),
			'bank_name' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE),
			'bank_account_name' => array('type' => 'VARCHAR', 'constraint' => 150, 'null' => TRUE),
			'bank_account_number' => array('type' => 'VARCHAR', 'constraint' => 40, 'null' => TRUE),
			'bank_ifsc' => array('type' => 'VARCHAR', 'constraint' => 20, 'null' => TRUE),
			'bank_branch' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE),
			'notes' => array('type' => 'TEXT', 'null' => TRUE),
			'is_active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1),
			'created_by' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE),
			'created_at' => array('type' => 'DATETIME', 'null' => TRUE),
			'updated_at' => array('type' => 'DATETIME', 'null' => TRUE),
			'deleted_at' => array('type' => 'DATETIME', 'null' => TRUE),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('is_active');
		$this->dbforge->add_key('deleted_at');
		$this->dbforge->create_table('labourers', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		$this->dbforge->add_field(array(
			'id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'labourer_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => FALSE),
			'site_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => FALSE),
			'work_month' => array('type' => 'DATE', 'null' => FALSE),
			'days_worked' => array('type' => 'DECIMAL', 'constraint' => '5,2', 'null' => FALSE, 'default' => '0.00'),
			'daily_rate' => array('type' => 'DECIMAL', 'constraint' => '14,2', 'null' => FALSE, 'default' => '0.00'),
			'total_amount' => array('type' => 'DECIMAL', 'constraint' => '14,2', 'null' => FALSE, 'default' => '0.00'),
			'expense_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE),
			'notes' => array('type' => 'TEXT', 'null' => TRUE),
			'created_by' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE),
			'created_at' => array('type' => 'DATETIME', 'null' => TRUE),
			'updated_at' => array('type' => 'DATETIME', 'null' => TRUE),
			'deleted_at' => array('type' => 'DATETIME', 'null' => TRUE),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('labourer_id');
		$this->dbforge->add_key('site_id');
		$this->dbforge->add_key('work_month');
		$this->dbforge->add_key('deleted_at');
		$this->dbforge->create_table('labour_work', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		$this->dbforge->add_field(array(
			'id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'labourer_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => FALSE),
			'site_id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => FALSE),
			'advance_date' => array('type' => 'DATE', 'null' => FALSE),
			'amount' => array('type' => 'DECIMAL', 'constraint' => '14,2', 'null' => FALSE, 'default' => '0.00'),
			'mode' => array('type' => 'VARCHAR', 'constraint' => 20, 'null' => TRUE),
			'reference' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE),
			'notes' => array('type' => 'TEXT', 'null' => TRUE),
			'created_by' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'null' => TRUE),
			'created_at' => array('type' => 'DATETIME', 'null' => TRUE),
			'updated_at' => array('type' => 'DATETIME', 'null' => TRUE),
			'deleted_at' => array('type' => 'DATETIME', 'null' => TRUE),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->add_key('labourer_id');
		$this->dbforge->add_key('site_id');
		$this->dbforge->add_key('advance_date');
		$this->dbforge->add_key('deleted_at');
		$this->dbforge->create_table('labour_advances', TRUE, array('ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'));

		if (in_array($this->db->dbdriver, array('mysqli', 'pdo'), TRUE))
		{
			foreach (array(
				'ALTER TABLE labour_work ADD CONSTRAINT fk_lwork_labourer FOREIGN KEY (labourer_id) REFERENCES labourers (id)',
				'ALTER TABLE labour_work ADD CONSTRAINT fk_lwork_site FOREIGN KEY (site_id) REFERENCES sites (id)',
				'ALTER TABLE labour_advances ADD CONSTRAINT fk_ladv_labourer FOREIGN KEY (labourer_id) REFERENCES labourers (id)',
				'ALTER TABLE labour_advances ADD CONSTRAINT fk_ladv_site FOREIGN KEY (site_id) REFERENCES sites (id)',
			) as $sql)
			{
				$this->db->query($sql);
			}
		}
	}

	public function down()
	{
		$this->load->dbforge();
		$this->dbforge->drop_table('labour_advances', TRUE);
		$this->dbforge->drop_table('labour_work', TRUE);
		$this->dbforge->drop_table('labourers', TRUE);
	}
}
