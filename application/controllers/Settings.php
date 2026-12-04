<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Settings extends Auth_Controller
{
	private $fields = array(
		'company_name' => array('Company name', 'trim|required|max_length[150]'),
		'company_address' => array('Address', 'trim|max_length[500]'),
		'company_city' => array('City', 'trim|max_length[100]'),
		'company_state' => array('State', 'trim|required'),
		'company_pincode' => array('PIN code', 'trim|max_length[10]|alpha_numeric_spaces'),
		'company_gstin' => array('GSTIN', 'trim|strtoupper|max_length[15]|callback__gstin'),
		'company_pan' => array('PAN', 'trim|strtoupper|max_length[10]|regex_match[/^([A-Z]{5}[0-9]{4}[A-Z])?$/]'),
		'company_email' => array('Email', 'trim|valid_email|max_length[191]'),
		'company_phone' => array('Phone', 'trim|max_length[30]|regex_match[/^[0-9+\-\s()]*$/]'),
		'company_website' => array('Website', 'trim|max_length[191]'),
		'bank_name' => array('Bank name', 'trim|max_length[100]'),
		'bank_account_name' => array('Account name', 'trim|max_length[150]'),
		'bank_account_number' => array('Account number', 'trim|max_length[30]|alpha_numeric'),
		'bank_ifsc' => array('IFSC', 'trim|strtoupper|max_length[11]|regex_match[/^([A-Z]{4}0[A-Z0-9]{6})?$/]'),
		'bank_branch' => array('Branch', 'trim|max_length[100]'),
		'upi_id' => array('UPI ID', 'trim|max_length[100]|regex_match[/^([A-Za-z0-9.\-_]+@[A-Za-z0-9]+)?$/]'),
		'currency_symbol' => array('Currency symbol', 'trim|required|max_length[5]'),
		'pdf_currency_symbol' => array('PDF currency symbol', 'trim|required|max_length[5]'),
		'quotation_prefix' => array('Quotation prefix', 'trim|required|max_length[10]|alpha_dash'),
		'invoice_prefix' => array('Invoice prefix', 'trim|required|max_length[10]|alpha_dash'),
		'number_padding' => array('Number digits', 'trim|required|is_natural_no_zero|less_than_equal_to[8]'),
		'gst_rates' => array('GST rates', 'trim|required|max_length[60]|regex_match[/^\d{1,2}(\.\d{1,2})?(\s*,\s*\d{1,2}(\.\d{1,2})?)*$/]'),
		'default_gst_rate' => array('Default GST rate', 'trim|required|numeric|callback__in_rates'),
		'invoice_due_days' => array('Invoice due days', 'trim|required|is_natural|less_than_equal_to[365]'),
		'quotation_validity_days' => array('Quotation validity days', 'trim|required|is_natural_no_zero|less_than_equal_to[365]'),
		'quotation_terms' => array('Quotation terms', 'trim|max_length[5000]'),
		'invoice_terms' => array('Invoice terms', 'trim|max_length[5000]'),
	);

	public function __construct()
	{
		parent::__construct();
		$this->require_admin();
	}

	public function index()
	{
		$extra = array();
		if ($this->input->method() === 'post')
		{
			$rules = array();
			foreach ($this->fields as $k => $f)
			{
				$rules[] = array('field' => $k, 'label' => $f[0], 'rules' => $f[1]);
			}
			$rules[] = array('field' => 'company_state', 'label' => 'State', 'rules' => 'in_list['.implode(',', array_keys(gst_states())).']');
			if ($this->validate($rules))
			{
				$values = array();
				foreach (array_keys($this->fields) as $k)
				{
					$values[$k] = (string) $this->input->post($k);
				}
				$values['gst_rates'] = implode(',', array_map(function ($x) { return (string) (float) trim($x); }, explode(',', $values['gst_rates'])));
				if ( ! empty($_FILES['logo']['name']))
				{
					list($logo, $err) = $this->upload_logo();
					if ($err) $extra[] = $err; else $values['company_logo'] = $logo;
				}
				if ($this->input->post('remove_logo') === '1')
				{
					$values['company_logo'] = '';
				}
				if ( ! $extra)
				{
					$this->Setting_model->set_many($values);
					$this->log_activity('update', 'settings', NULL, 'Updated settings');
					$this->flash('success', 'Settings saved.');
					redirect('settings');
				}
			}
		}
		$this->render('settings/index', array('page_title' => 'Settings', 's' => $this->Setting_model->all(), 'extra_errors' => $extra));
	}

	public function _gstin($v)
	{
		if ($v !== '' && $v !== NULL && ! is_valid_gstin($v))
		{
			$this->form_validation->set_message('_gstin', 'The GSTIN format is not valid.');
			return FALSE;
		}
		return TRUE;
	}

	public function _in_rates($v)
	{
		$rates = array_map('floatval', explode(',', (string) $this->input->post('gst_rates')));
		if ( ! in_array((float) $v, $rates, TRUE))
		{
			$this->form_validation->set_message('_in_rates', 'The default GST rate must be one of the GST rates.');
			return FALSE;
		}
		return TRUE;
	}

	private function upload_logo()
	{
		$f = $_FILES['logo'];
		if ($f['error'] !== UPLOAD_ERR_OK) return array(NULL, 'Logo upload failed.');
		if ($f['size'] > 1024 * 1024) return array(NULL, 'Logo must be 1 MB or smaller.');
		$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
		$map = array('image/png' => 'png', 'image/jpeg' => 'jpg');
		if ( ! isset($map[$mime]) OR @getimagesize($f['tmp_name']) === FALSE) return array(NULL, 'Logo must be a PNG or JPG image.');
		$dir = FCPATH.'../writable/uploads/logo/';
		if ( ! is_dir($dir)) mkdir($dir, 0750, TRUE);
		$name = 'logo_'.bin2hex(random_bytes(6)).'.'.$map[$mime];
		if ( ! move_uploaded_file($f['tmp_name'], $dir.$name)) return array(NULL, 'Could not store the logo.');
		return array($name, NULL);
	}
}
