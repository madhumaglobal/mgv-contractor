<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Labourer profile photo + payment screenshot attachments (private uploads).
 */
class Migration_Labour_media extends CI_Migration
{
	public function up()
	{
		$this->load->dbforge();

		$this->dbforge->add_column('labourers', array(
			'photo_file' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE, 'after' => 'notes'),
			'photo_name' => array('type' => 'VARCHAR', 'constraint' => 191, 'null' => TRUE, 'after' => 'photo_file'),
			'photo_mime' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE, 'after' => 'photo_name'),
		));

		$this->dbforge->add_column('labour_advances', array(
			'screenshot_file' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE, 'after' => 'notes'),
			'screenshot_name' => array('type' => 'VARCHAR', 'constraint' => 191, 'null' => TRUE, 'after' => 'screenshot_file'),
			'screenshot_mime' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE, 'after' => 'screenshot_name'),
		));
	}

	public function down()
	{
		$this->load->dbforge();
		foreach (array('photo_file', 'photo_name', 'photo_mime') as $col)
		{
			if ($this->db->field_exists($col, 'labourers'))
			{
				$this->dbforge->drop_column('labourers', $col);
			}
		}
		foreach (array('screenshot_file', 'screenshot_name', 'screenshot_mime') as $col)
		{
			if ($this->db->field_exists($col, 'labour_advances'))
			{
				$this->dbforge->drop_column('labour_advances', $col);
			}
		}
	}
}
