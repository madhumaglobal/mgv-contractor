<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Admin-managed project / site types (hotel-industry defaults).
 * sites.site_type continues to store the stable code string.
 */
class Migration_Site_types extends CI_Migration
{
	public function up()
	{
		$this->load->dbforge();
		$this->dbforge->add_field(array(
			'id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'code' => array('type' => 'VARCHAR', 'constraint' => 40, 'null' => FALSE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => FALSE),
			'description' => array('type' => 'VARCHAR', 'constraint' => 255, 'null' => TRUE),
			'is_active' => array('type' => 'TINYINT', 'constraint' => 1, 'default' => 1),
			'sort_order' => array('type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => TRUE, 'default' => 0),
			'created_at' => array('type' => 'DATETIME', 'null' => TRUE),
			'updated_at' => array('type' => 'DATETIME', 'null' => TRUE),
			'deleted_at' => array('type' => 'DATETIME', 'null' => TRUE),
		));
		$this->dbforge->add_key('id', TRUE);
		$this->dbforge->create_table('site_types', TRUE);

		if (in_array($this->db->dbdriver, array('mysqli', 'pdo'), TRUE))
		{
			$this->db->query('ALTER TABLE site_types ADD UNIQUE KEY uq_site_types_code (code)');
		}

		$now = date('Y-m-d H:i:s');
		$defaults = array(
			array('guest_rooms', 'Guest rooms / suites', 10),
			array('lobby_reception', 'Lobby / reception', 20),
			array('fnb_outlet', 'F&B outlet (restaurant / cafe / bar)', 30),
			array('banquet_ballroom', 'Banquet / ballroom / meeting rooms', 40),
			array('spa_wellness', 'Spa / wellness / gym', 50),
			array('pool_leisure', 'Pool / leisure / outdoor', 60),
			array('back_of_house', 'Back of house / kitchen / staff areas', 70),
			array('facade_entrance', 'Facade / entrance / porte-cochère', 80),
			array('corridor_public', 'Corridors / public areas', 90),
			array('full_property', 'Full property / hotel turnkey', 100),
			array('renovation', 'Renovation / soft refurb', 110),
			array('other', 'Other', 120),
		);
		foreach ($defaults as $i => $row)
		{
			$this->db->insert('site_types', array(
				'code' => $row[0],
				'name' => $row[1],
				'description' => '',
				'is_active' => 1,
				'sort_order' => $row[2],
				'created_at' => $now,
				'updated_at' => $now,
			));
		}
	}

	public function down()
	{
		$this->load->dbforge();
		$this->dbforge->drop_table('site_types', TRUE);
	}
}
