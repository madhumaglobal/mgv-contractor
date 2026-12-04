<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Expenses extends Auth_Controller
{
	const PER_PAGE = 25;
	const MAX_KB = 5120;
	const RECEIPT_DIR = 'writable/uploads/receipts/';

	public function __construct()
	{
		parent::__construct();
		$this->load->model(array('Expense_model', 'Category_model', 'Site_model', 'Client_model'));
	}

	/** Real limit: the app's 5 MB or PHP's upload_max_filesize/post_max_size, whichever is smaller (CI-011). */
	private function receipt_limit()
	{
		return Billing_rules::upload_limit(self::MAX_KB * 1024, ini_get('upload_max_filesize'), ini_get('post_max_size'));
	}

	private function receipt_path($file = '')
	{
		return FCPATH.'../'.self::RECEIPT_DIR.$file;
	}

	public function index()
	{
		$f = array(
			'q' => trim((string) $this->input->get('q', TRUE)),
			'client_id' => (int) $this->input->get('client_id'),
			'site_id' => (int) $this->input->get('site_id'),
			'category_id' => (int) $this->input->get('category_id'),
			'from' => valid_ymd($this->input->get('from'), ''),
			'to' => valid_ymd($this->input->get('to'), ''),
		);
		$total = $this->Expense_model->count_filtered($f);
		$pages = max(1, (int) ceil($total / self::PER_PAGE));
		$page = min($pages, max(1, (int) $this->input->get('page')));
		$this->render('expenses/index', array(
			'page_title' => 'Expenses', 'f' => $f,
			'rows' => $this->Expense_model->list_filtered($f, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
			'sum' => $this->Expense_model->sum_filtered($f),
			'clients' => $this->Client_model->options(), 'sites' => $this->Site_model->options(),
			'categories' => $this->Category_model->options(),
			'total' => $total, 'page' => $page, 'pages' => $pages,
		));
	}

	public function view($id)
	{
		$x = $this->Expense_model->find_full($id) OR show_404();
		$this->render('expenses/view', array('page_title' => 'Expense', 'x' => $x));
	}

	public function create()
	{
		$this->form(NULL);
	}

	public function edit($id)
	{
		$x = $this->Expense_model->find($id) OR show_404();
		$this->form($x);
	}

	private $editing;

	private function form($x)
	{
		$this->editing = $x;
		$upload_error = NULL;
		$rules = array(
			array('field' => 'site_id', 'label' => 'Site', 'rules' => 'required|is_natural_no_zero|callback__site_exists|callback__site_change'),
			array('field' => 'category_id', 'label' => 'Category', 'rules' => 'required|is_natural_no_zero|callback__cat_exists'),
			array('field' => 'expense_date', 'label' => 'Date', 'rules' => 'required|callback__date_req'),
			array('field' => 'vendor', 'label' => 'Vendor', 'rules' => 'trim|max_length[150]'),
			array('field' => 'vendor_gstin', 'label' => 'Vendor GSTIN', 'rules' => 'trim|strtoupper|max_length[15]|callback__gstin_opt'),
			array('field' => 'amount', 'label' => 'Amount (before GST)', 'rules' => 'trim|required|numeric|greater_than[0]|less_than[1000000000000]'),
			array('field' => 'gst_rate', 'label' => 'GST rate', 'rules' => 'required|numeric|callback__gst_rate'),
			array('field' => 'payment_mode', 'label' => 'Payment mode', 'rules' => 'required|in_list['.implode(',', array_keys(payment_modes())).']'),
			array('field' => 'reference', 'label' => 'Reference', 'rules' => 'trim|max_length[100]'),
			array('field' => 'notes', 'label' => 'Notes', 'rules' => 'trim|max_length[2000]'),
		);
		if ($this->input->method() === 'post' && $this->validate($rules))
		{
			$receipt = NULL;
			if ( ! empty($_FILES['receipt']['name']))
			{
				list($receipt, $upload_error) = $this->handle_upload();
			}
			if ( ! $upload_error)
			{
				$data = Expense_model::compute($this->input->post('amount'), $this->input->post('gst_rate')) + array(
					'site_id' => (int) $this->input->post('site_id'),
					'category_id' => (int) $this->input->post('category_id'),
					'expense_date' => $this->input->post('expense_date'),
					'vendor' => (string) $this->input->post('vendor'),
					'vendor_gstin' => (string) $this->input->post('vendor_gstin'),
					'payment_mode' => (string) $this->input->post('payment_mode'),
					'reference' => (string) $this->input->post('reference'),
					'notes' => (string) $this->input->post('notes'),
				);
				if ($receipt)
				{
					$data += $receipt;
				}
				elseif ($x && $this->input->post('remove_receipt') === '1')
				{
					$data += array('receipt_file' => NULL, 'receipt_name' => NULL, 'receipt_mime' => NULL);
				}
				if ($x)
				{
					if (($receipt OR $this->input->post('remove_receipt') === '1') && $x['receipt_file'])
					{
						@unlink($this->receipt_path(basename($x['receipt_file'])));
					}
					$this->Expense_model->update($x['id'], $data);
					$this->log_activity('update', 'expense', $x['id'], 'Updated expense '.inr($data['total'], 'Rs.'));
					$this->flash('success', 'Expense updated.');
					redirect('expenses/'.$x['id']);
				}
				$data['created_by'] = current_user('id');
				$id = $this->Expense_model->insert($data);
				$site = $this->Site_model->find($data['site_id']);
				$this->log_activity('create', 'expense', $id, 'Added expense '.inr($data['total'], 'Rs.').' on '.$site['name']);
				$this->flash('success', 'Expense saved.');
				redirect('expenses/'.$id);
			}
		}
		$defaults = array('site_id' => (int) $this->input->get('site_id'), 'expense_date' => date('Y-m-d'), 'gst_rate' => '0', 'payment_mode' => 'bank_transfer');
		$this->render('expenses/form', array(
			'page_title' => $x ? 'Edit expense' : 'New expense',
			'x' => $x ?: $defaults,
			'sites' => $this->Site_model->options(),
			'categories' => $this->Category_model->options(),
			'upload_error' => $upload_error,
			'max_bytes' => $this->receipt_limit(),
		));
	}

	/** Validates by extension AND real MIME (finfo); stores with a random name outside the web root. */
	private function handle_upload()
	{
		$allowed = array('jpg' => array('image/jpeg'), 'jpeg' => array('image/jpeg'), 'png' => array('image/png'),
			'webp' => array('image/webp'), 'pdf' => array('application/pdf'));
		$f = $_FILES['receipt'];
		if ($f['error'] !== UPLOAD_ERR_OK)
		{
			return array(NULL, $f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE
				? 'Receipt is too large. The limit on this server is '.Billing_rules::human_bytes($this->receipt_limit()).'.' : 'Receipt upload failed.');
		}
		if ($f['size'] > $this->receipt_limit())
		{
			return array(NULL, 'Receipt is too large. The limit on this server is '.Billing_rules::human_bytes($this->receipt_limit()).'.');
		}
		$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
		$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
		if ( ! isset($allowed[$ext]) OR ! in_array($mime, $allowed[$ext], TRUE))
		{
			return array(NULL, 'Receipt must be a JPG, PNG, WEBP or PDF file.');
		}
		if (strpos($mime, 'image/') === 0 && @getimagesize($f['tmp_name']) === FALSE)
		{
			return array(NULL, 'The image file appears to be damaged.');
		}
		$name = date('Ym').'_'.bin2hex(random_bytes(12)).'.'.($ext === 'jpeg' ? 'jpg' : $ext);
		if ( ! is_dir($this->receipt_path()))
		{
			mkdir($this->receipt_path(), 0750, TRUE);
		}
		if ( ! move_uploaded_file($f['tmp_name'], $this->receipt_path($name)))
		{
			return array(NULL, 'Could not store the receipt.');
		}
		@chmod($this->receipt_path($name), 0640);
		return array(array('receipt_file' => $name, 'receipt_name' => mb_substr(basename($f['name']), 0, 191), 'receipt_mime' => $mime), NULL);
	}

	/** Streams the receipt to signed-in users only. */
	public function receipt($id)
	{
		$x = $this->Expense_model->find($id) OR show_404();
		$path = $x['receipt_file'] ? realpath($this->receipt_path(basename($x['receipt_file']))) : FALSE;
		if ( ! $path OR strpos($path, realpath($this->receipt_path())) !== 0) show_404();
		$inline = in_array($x['receipt_mime'], array('image/jpeg', 'image/png', 'image/webp', 'application/pdf'), TRUE) && $this->input->get('download') !== '1';
		$safe = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $x['receipt_name'] ?: $x['receipt_file']);
		$this->output->set_content_type($x['receipt_mime'])
			->set_header('Content-Disposition: '.($inline ? 'inline' : 'attachment').'; filename="'.$safe.'"')
			->set_header('Cache-Control: private, no-store')
			->set_output(file_get_contents($path));
	}

	public function delete($id)
	{
		$this->require_post();
		$this->require_admin();
		$x = $this->Expense_model->find($id) OR show_404();
		$this->Expense_model->soft_delete($id);
		$this->log_activity('delete', 'expense', $id, 'Deleted expense '.inr($x['total'], 'Rs.'));
		$this->flash('success', 'Expense deleted. The receipt file is kept for audit.');
		redirect('sites/'.$x['site_id']);
	}

	public function _site_exists($id)
	{
		if ( ! $this->Site_model->find($id)) { $this->form_validation->set_message('_site_exists', 'Choose a valid site.'); return FALSE; }
		return TRUE;
	}

	/** CI-002: an expense stays on a site once that site has issued invoices or payments. */
	public function _site_change($id)
	{
		if ( ! $this->editing OR (int) $id === (int) $this->editing['site_id'])
		{
			return TRUE;
		}
		$msg = Billing_rules::site_change_block_reason('expense', $this->Site_model->move_counts($this->editing['site_id']));
		if ($msg !== '')
		{
			$this->form_validation->set_message('_site_change', $msg);
			return FALSE;
		}
		return TRUE;
	}

	public function _cat_exists($id)
	{
		if ( ! $this->Category_model->find($id)) { $this->form_validation->set_message('_cat_exists', 'Choose a valid category.'); return FALSE; }
		return TRUE;
	}

	public function _date_req($v)
	{
		if ( ! valid_ymd($v)) { $this->form_validation->set_message('_date_req', 'The {field} must be a valid date.'); return FALSE; }
		return TRUE;
	}

	public function _gst_rate($v)
	{
		if ( ! in_array((float) $v, gst_rates(), TRUE)) { $this->form_validation->set_message('_gst_rate', 'Choose a GST rate from the list.'); return FALSE; }
		return TRUE;
	}

	public function _gstin_opt($v)
	{
		if ($v !== '' && $v !== NULL && ! is_valid_gstin($v)) { $this->form_validation->set_message('_gstin_opt', 'The vendor GSTIN format is not valid.'); return FALSE; }
		return TRUE;
	}
}
