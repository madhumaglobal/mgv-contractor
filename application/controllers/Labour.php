<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Admin day-labour: profiles, monthly site work (→ site expense), payments.
 */
class Labour extends Auth_Controller
{
	const PER_PAGE = 25;
	const PHOTO_DIR = 'writable/uploads/labour/photos/';
	const SCREENSHOT_DIR = 'writable/uploads/labour/screenshots/';
	const MAX_KB = 5120; /* 5 MB app cap; real limit also respects PHP ini */

	public function __construct()
	{
		parent::__construct();
		$this->require_admin();
		$this->load->model(array('Labourer_model', 'Labour_work_model', 'Labour_advance_model', 'Labour_account_model', 'Site_model'));
	}

	private function upload_limit()
	{
		return Billing_rules::upload_limit(self::MAX_KB * 1024, ini_get('upload_max_filesize'), ini_get('post_max_size'));
	}

	private function media_path($dir, $file = '')
	{
		$base = realpath(FCPATH.'../'.$dir) ?: (FCPATH.'../'.$dir);
		return $file === '' ? rtrim($base, '/').'/' : rtrim($base, '/').'/'.basename($file);
	}

	/**
	 * Image-only private upload (JPG/PNG/WEBP). Returns [meta|NULL, error|NULL].
	 * $prefix keys: file, name, mime (e.g. photo_ / screenshot_).
	 */
	private function handle_image_upload($field, $subdir, $prefix, $label)
	{
		if (empty($_FILES[$field]['name']))
		{
			return array(NULL, NULL);
		}
		$allowed = array(
			'jpg' => array('image/jpeg'),
			'jpeg' => array('image/jpeg'),
			'png' => array('image/png'),
			'webp' => array('image/webp'),
		);
		$f = $_FILES[$field];
		$limit = $this->upload_limit();
		if ($f['error'] !== UPLOAD_ERR_OK)
		{
			return array(NULL, $f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE
				? $label.' is too large. The limit on this server is '.Billing_rules::human_bytes($limit).'.'
				: $label.' upload failed.');
		}
		if ($f['size'] > $limit)
		{
			return array(NULL, $label.' is too large. The limit on this server is '.Billing_rules::human_bytes($limit).'.');
		}
		$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
		$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
		if ( ! isset($allowed[$ext]) OR ! in_array($mime, $allowed[$ext], TRUE))
		{
			return array(NULL, $label.' must be a JPG, PNG or WEBP image.');
		}
		if (@getimagesize($f['tmp_name']) === FALSE)
		{
			return array(NULL, 'The '.$label.' file appears to be damaged.');
		}
		$name = date('Ym').'_'.bin2hex(random_bytes(12)).'.'.($ext === 'jpeg' ? 'jpg' : $ext);
		$dir = $this->media_path($subdir);
		if ( ! is_dir($dir))
		{
			mkdir($dir, 0750, TRUE);
		}
		$path = $dir.$name;
		if ( ! move_uploaded_file($f['tmp_name'], $path))
		{
			return array(NULL, 'Could not store the '.$label.'.');
		}
		@chmod($path, 0640);
		return array(array(
			$prefix.'file' => $name,
			$prefix.'name' => mb_substr(basename($f['name']), 0, 191),
			$prefix.'mime' => $mime,
		), NULL);
	}

	private function unlink_media($subdir, $stored_name)
	{
		if ( ! $stored_name)
		{
			return;
		}
		$dir = realpath($this->media_path($subdir));
		$path = $dir ? realpath($this->media_path($subdir, $stored_name)) : FALSE;
		if ($path && $dir && strpos($path, $dir) === 0)
		{
			@unlink($path);
		}
	}

	private function stream_media($subdir, $stored_name, $orig_name, $mime)
	{
		$dir = realpath($this->media_path($subdir));
		$path = ($stored_name && $dir) ? realpath($this->media_path($subdir, $stored_name)) : FALSE;
		if ( ! $path OR ! $dir OR strpos($path, $dir) !== 0)
		{
			show_404();
		}
		$inline = in_array($mime, array('image/jpeg', 'image/png', 'image/webp'), TRUE) && $this->input->get('download') !== '1';
		$safe = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $orig_name ?: $stored_name);
		$this->output->set_content_type($mime ?: 'application/octet-stream')
			->set_header('Content-Disposition: '.($inline ? 'inline' : 'attachment').'; filename="'.$safe.'"')
			->set_header('Cache-Control: private, no-store')
			->set_output(file_get_contents($path));
	}

	public function index()
	{
		$f = array(
			'q' => trim((string) $this->input->get('q', TRUE)),
			'is_active' => $this->input->get('is_active'),
		);
		if ($f['is_active'] === NULL OR $f['is_active'] === '')
		{
			$f['is_active'] = '1';
		}
		$filter = $f;
		if ($filter['is_active'] === 'all')
		{
			unset($filter['is_active']);
		}
		$total = $this->Labourer_model->count_filtered($filter);
		$pages = max(1, (int) ceil($total / self::PER_PAGE));
		$page = min($pages, max(1, (int) $this->input->get('page')));
		$rows = $this->Labourer_model->list_filtered($filter, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
		$this->render('labour/index', array(
			'page_title' => 'Day labour',
			'f' => $f,
			'rows' => $rows,
			'total' => $total,
			'page' => $page,
			'pages' => $pages,
		));
	}

	public function view($id)
	{
		$l = $this->Labourer_model->find($id) OR show_404();
		$this->render('labour/view', array(
			'page_title' => $l['name'],
			'l' => $l,
			'totals' => $this->Labourer_model->totals($id),
			'accounts' => $this->Labour_account_model->for_labourer($id),
			'work' => $this->Labour_work_model->for_labourer($id),
			'advances' => $this->Labour_advance_model->for_labourer($id),
		));
	}

	/** HTML statement (print-friendly) with optional from/to period. */
	public function statement($id)
	{
		$this->load->view('labour/statement', $this->statement_data($id, FALSE));
	}

	/** PDF statement of work months and payments for a labourer. */
	public function pdf($id)
	{
		$data = $this->statement_data($id, TRUE);
		$this->load->library('pdf');
		if ( ! $this->pdf->available())
		{
			redirect('labour/statement/'.$id.'?'.http_build_query(array(
				'from' => $data['from'],
				'to' => $data['to'],
			)));
		}
		$html = $this->load->view('labour/statement', $data, TRUE);
		$safe_name = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $data['l']['name']);
		$filename = 'Labour_Statement_'.$safe_name.'_'.$data['from'].'_to_'.$data['to'].'.pdf';
		$this->pdf->render($html, $filename, $this->input->get('download') !== '1');
	}

	private function statement_period()
	{
		$fy_start = (int) date('n') >= 4 ? date('Y').'-04-01' : (date('Y') - 1).'-04-01';
		$from = valid_ymd($this->input->get('from'), $fy_start);
		$to = valid_ymd($this->input->get('to'), date('Y-m-d'));
		if ($from > $to)
		{
			list($from, $to) = array($to, $from);
		}
		return array($from, $to);
	}

	private function statement_data($id, $pdf)
	{
		$l = $this->Labourer_model->find($id) OR show_404();
		list($from, $to) = $this->statement_period();
		$from_month = date('Y-m-01', strtotime($from));
		$to_month = date('Y-m-01', strtotime($to));

		$work = array();
		foreach ($this->Labour_work_model->for_labourer($id) as $w)
		{
			if ($w['work_month'] >= $from_month && $w['work_month'] <= $to_month)
			{
				$work[] = $w;
			}
		}
		// Chronological for statements
		usort($work, function ($a, $b) {
			$c = strcmp($a['work_month'], $b['work_month']);
			return $c !== 0 ? $c : ((int) $a['id'] - (int) $b['id']);
		});

		$payments = array();
		foreach ($this->Labour_advance_model->for_labourer($id) as $a)
		{
			if ($a['advance_date'] >= $from && $a['advance_date'] <= $to)
			{
				$payments[] = $a;
			}
		}
		usort($payments, function ($a, $b) {
			$c = strcmp($a['advance_date'], $b['advance_date']);
			return $c !== 0 ? $c : ((int) $a['id'] - (int) $b['id']);
		});

		$earned = 0.0;
		$days = 0.0;
		foreach ($work as $w)
		{
			$earned += (float) $w['total_amount'];
			$days += (float) $w['days_worked'];
		}
		$paid = 0.0;
		foreach ($payments as $a)
		{
			$paid += (float) $a['amount'];
		}
		$earned = round($earned, 2);
		$paid = round($paid, 2);
		$days = round($days, 2);

		$logo = basename((string) setting('company_logo', ''));
		$logo_path = $logo ? realpath(FCPATH.'../writable/uploads/logo/'.$logo) : FALSE;
		$photo_src = NULL;
		if ( ! empty($l['photo_file']))
		{
			$photo_path = realpath($this->media_path(self::PHOTO_DIR, $l['photo_file']));
			$dir = realpath($this->media_path(self::PHOTO_DIR));
			if ($photo_path && $dir && strpos($photo_path, $dir) === 0)
			{
				$photo_src = $pdf
					? 'data:'.mime_content_type($photo_path).';base64,'.base64_encode(file_get_contents($photo_path))
					: site_url('labour/photo/'.$l['id']);
			}
		}

		return array(
			'l' => $l,
			'from' => $from,
			'to' => $to,
			'work' => $work,
			'payments' => $payments,
			'totals' => array(
				'earned' => $earned,
				'paid' => $paid,
				'payable' => round($earned - $paid, 2),
				'days' => $days,
				'work_count' => count($work),
				'payment_count' => count($payments),
			),
			'accounts' => $this->Labour_account_model->for_labourer($id, TRUE),
			'pdf' => $pdf,
			'sym' => $pdf ? setting('pdf_currency_symbol', 'Rs.') : setting('currency_symbol', '₹'),
			'logo_src' => $logo_path
				? ($pdf ? 'data:'.mime_content_type($logo_path).';base64,'.base64_encode(file_get_contents($logo_path)) : site_url('media/logo/'.rawurlencode($logo)))
				: NULL,
			'photo_src' => $photo_src,
			'generated_at' => date('Y-m-d H:i'),
			'generated_by' => current_user('name'),
		);
	}

	public function create()
	{
		$this->profile_form(NULL);
	}

	public function edit($id)
	{
		$l = $this->Labourer_model->find($id) OR show_404();
		$this->profile_form($l);
	}

	private function profile_form($l)
	{
		$id = $l ? (int) $l['id'] : 0;
		$upload_error = NULL;
		$rules = array(
			array('field' => 'name', 'label' => 'Name', 'rules' => 'trim|required|max_length[150]'),
			array('field' => 'mobile', 'label' => 'Mobile', 'rules' => 'trim|required|max_length[30]'),
			array('field' => 'address', 'label' => 'Address', 'rules' => 'trim|max_length[2000]'),
			array('field' => 'notes', 'label' => 'Notes', 'rules' => 'trim|max_length[2000]'),
			array('field' => 'is_active', 'label' => 'Status', 'rules' => 'required|in_list[0,1]'),
		);
		if ($this->input->method() === 'post' && $this->validate($rules))
		{
			$photo = NULL;
			if ( ! empty($_FILES['photo']['name']))
			{
				list($photo, $upload_error) = $this->handle_image_upload('photo', self::PHOTO_DIR, 'photo_', 'Photo');
			}
			if ( ! $upload_error)
			{
				$data = array(
					'name' => (string) $this->input->post('name'),
					'mobile' => (string) $this->input->post('mobile'),
					'address' => (string) $this->input->post('address'),
					'notes' => (string) $this->input->post('notes'),
					'is_active' => (int) $this->input->post('is_active'),
				);
				if ($photo)
				{
					$data += $photo;
				}
				elseif ($l && $this->input->post('remove_photo') === '1')
				{
					$data += array('photo_file' => NULL, 'photo_name' => NULL, 'photo_mime' => NULL);
				}
				if ($l)
				{
					if (($photo OR $this->input->post('remove_photo') === '1') && ! empty($l['photo_file']))
					{
						$this->unlink_media(self::PHOTO_DIR, $l['photo_file']);
					}
					$this->Labourer_model->update($id, $data);
					$this->log_activity('update', 'labourer', $id, 'Updated labourer '.$data['name']);
				}
				else
				{
					$data['created_by'] = current_user('id');
					$id = $this->Labourer_model->insert($data);
					$this->log_activity('create', 'labourer', $id, 'Added labourer '.$data['name']);
				}
				$this->flash('success', 'Labourer saved. Add bank or UPI accounts next.');
				redirect('labour/'.$id);
			}
		}
		$this->render('labour/form', array(
			'page_title' => $l ? 'Edit labourer' : 'New labourer',
			'l' => $l ?: array('is_active' => 1),
			'upload_error' => $upload_error,
			'max_bytes' => $this->upload_limit(),
		));
	}

	/** Streams labourer photo to signed-in admins only. */
	public function photo($id)
	{
		$l = $this->Labourer_model->find($id) OR show_404();
		$this->stream_media(self::PHOTO_DIR, $l['photo_file'], $l['photo_name'], $l['photo_mime']);
	}

	/* ---------- Accounts (bank / UPI) ---------- */

	public function account($labourer_id, $account_id = 0)
	{
		$l = $this->Labourer_model->find($labourer_id) OR show_404();
		$acc = NULL;
		if ($account_id)
		{
			$acc = $this->Labour_account_model->find($account_id) OR show_404();
			if ((int) $acc['labourer_id'] !== (int) $l['id'])
			{
				show_404();
			}
		}
		$type = (string) ($this->input->post('type') ?: ($acc ? $acc['type'] : 'bank'));
		if ( ! in_array($type, array('bank', 'upi'), TRUE))
		{
			$type = 'bank';
		}
		$rules = array(
			array('field' => 'type', 'label' => 'Type', 'rules' => 'required|in_list[bank,upi]'),
			array('field' => 'label', 'label' => 'Label', 'rules' => 'trim|max_length[100]'),
			array('field' => 'account_holder', 'label' => 'Account holder', 'rules' => 'trim|max_length[150]'),
			array('field' => 'is_primary', 'label' => 'Primary', 'rules' => 'in_list[0,1]'),
			array('field' => 'is_active', 'label' => 'Active', 'rules' => 'in_list[0,1]'),
		);
		if ($type === 'upi')
		{
			$rules[] = array('field' => 'upi_id', 'label' => 'UPI ID', 'rules' => 'trim|required|max_length[100]|callback__upi_ok');
		}
		else
		{
			$rules[] = array('field' => 'bank_name', 'label' => 'Bank name', 'rules' => 'trim|required|max_length[100]');
			$rules[] = array('field' => 'account_number', 'label' => 'Account number', 'rules' => 'trim|required|max_length[40]');
			$rules[] = array('field' => 'ifsc', 'label' => 'IFSC', 'rules' => 'trim|strtoupper|required|max_length[20]|callback__ifsc_req');
			$rules[] = array('field' => 'branch', 'label' => 'Branch', 'rules' => 'trim|max_length[100]');
		}
		if ($this->input->method() === 'post' && $this->validate($rules))
		{
			$primary = $this->input->post('is_primary') === '1' ? 1 : 0;
			$data = array(
				'labourer_id' => (int) $l['id'],
				'type' => $type,
				'label' => (string) $this->input->post('label'),
				'account_holder' => (string) $this->input->post('account_holder'),
				'bank_name' => $type === 'bank' ? (string) $this->input->post('bank_name') : NULL,
				'account_number' => $type === 'bank' ? (string) $this->input->post('account_number') : NULL,
				'ifsc' => $type === 'bank' ? strtoupper((string) $this->input->post('ifsc')) : NULL,
				'branch' => $type === 'bank' ? (string) $this->input->post('branch') : NULL,
				'upi_id' => $type === 'upi' ? (string) $this->input->post('upi_id') : NULL,
				'is_primary' => $primary,
				'is_active' => $this->input->post('is_active') === '0' ? 0 : 1,
			);
			if ($acc)
			{
				if ($primary)
				{
					$this->Labour_account_model->clear_primary($l['id'], (int) $acc['id']);
				}
				$this->Labour_account_model->update($acc['id'], $data);
				$this->log_activity('update', 'labour_account', $acc['id'], 'Updated account for '.$l['name']);
			}
			else
			{
				if ($primary OR ! $this->Labour_account_model->for_labourer($l['id'], TRUE))
				{
					$data['is_primary'] = 1;
					$this->Labour_account_model->clear_primary($l['id']);
				}
				$id = $this->Labour_account_model->insert($data);
				$this->log_activity('create', 'labour_account', $id, 'Added '.$type.' account for '.$l['name']);
			}
			$this->flash('success', 'Account saved.');
			redirect('labour/'.$l['id']);
		}
		$defaults = array(
			'type' => 'bank',
			'label' => '',
			'account_holder' => $l['name'],
			'bank_name' => '',
			'account_number' => '',
			'ifsc' => '',
			'branch' => '',
			'upi_id' => '',
			'is_primary' => 0,
			'is_active' => 1,
		);
		$this->render('labour/account_form', array(
			'page_title' => $acc ? 'Edit account' : 'Add account',
			'l' => $l,
			'acc' => $acc ?: $defaults,
		));
	}

	public function delete_account($id)
	{
		$this->require_post();
		$acc = $this->Labour_account_model->find($id) OR show_404();
		if ($this->Labour_account_model->usage_count($id) > 0)
		{
			$this->flash('warning', 'This account is used on payments. Mark it inactive instead.');
			redirect('labour/'.$acc['labourer_id']);
		}
		$this->Labour_account_model->soft_delete($id);
		$this->log_activity('delete', 'labour_account', $id, 'Deleted labour account #'.$id);
		$this->flash('success', 'Account deleted.');
		redirect('labour/'.$acc['labourer_id']);
	}

	public function _ifsc_req($v)
	{
		$v = strtoupper(trim((string) $v));
		if ( ! preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $v))
		{
			$this->form_validation->set_message('_ifsc_req', 'Enter a valid IFSC (e.g. SBIN0001234).');
			return FALSE;
		}
		return TRUE;
	}

	public function _upi_ok($v)
	{
		$v = trim((string) $v);
		if ( ! preg_match('/^[a-zA-Z0-9.\-_]{2,256}@[a-zA-Z]{2,64}$/', $v))
		{
			$this->form_validation->set_message('_upi_ok', 'Enter a valid UPI ID (e.g. name@upi).');
			return FALSE;
		}
		return TRUE;
	}

	public function delete($id)
	{
		$this->require_post();
		$l = $this->Labourer_model->find($id) OR show_404();
		if ($this->Labourer_model->has_activity($id))
		{
			$this->flash('warning', 'This labourer has work or payments. Mark inactive instead, or delete those records first.');
			redirect('labour/'.$id);
		}
		$this->Labourer_model->soft_delete($id);
		$this->log_activity('delete', 'labourer', $id, 'Deleted labourer '.$l['name']);
		$this->flash('success', 'Labourer deleted.');
		redirect('labour');
	}

	/* ---------- Work months ---------- */

	public function work($labourer_id, $work_id = 0)
	{
		$l = $this->Labourer_model->find($labourer_id) OR show_404();
		$w = NULL;
		if ($work_id)
		{
			$w = $this->Labour_work_model->find($work_id) OR show_404();
			if ((int) $w['labourer_id'] !== (int) $l['id'])
			{
				show_404();
			}
		}
		$this->editing_work = $w;
		$rules = array(
			array('field' => 'site_id', 'label' => 'Site', 'rules' => 'required|is_natural_no_zero|callback__site_exists'),
			array('field' => 'work_month', 'label' => 'Month', 'rules' => 'required|callback__work_month'),
			array('field' => 'days_worked', 'label' => 'Days worked', 'rules' => 'trim|required|numeric|greater_than[0]|less_than_equal_to[31]'),
			array('field' => 'daily_rate', 'label' => 'Daily amount', 'rules' => 'trim|required|numeric|greater_than_equal_to[0]|less_than[100000000]'),
			array('field' => 'notes', 'label' => 'Notes', 'rules' => 'trim|max_length[2000]'),
		);
		if ($this->input->method() === 'post' && $this->validate($rules))
		{
			$month = Labour_work_model::month_start($this->input->post('work_month'));
			$site_id = (int) $this->input->post('site_id');
			if ($this->Labour_work_model->month_taken($l['id'], $site_id, $month, $w ? (int) $w['id'] : 0))
			{
				$this->flash('danger', 'Work for this labourer, site and month already exists.');
				redirect('labour/work/'.$l['id'].($w ? '/'.$w['id'] : ''));
			}
			$data = array(
				'labourer_id' => (int) $l['id'],
				'site_id' => $site_id,
				'work_month' => $month,
				'days_worked' => $this->input->post('days_worked'),
				'daily_rate' => $this->input->post('daily_rate'),
				'notes' => (string) $this->input->post('notes'),
			);
			$id = $this->Labour_work_model->save_with_expense($w ? (int) $w['id'] : 0, $data, $l);
			$comp = Labour_work_model::compute($data['days_worked'], $data['daily_rate']);
			$this->log_activity($w ? 'update' : 'create', 'labour_work', $id,
				($w ? 'Updated' : 'Added').' work '.$l['name'].' '.$comp['days_worked'].'d × '.inr($comp['daily_rate'], 'Rs.').' = '.inr($comp['total_amount'], 'Rs.'));
			$this->flash('success', 'Work saved. Site expense posted for '.inr($comp['total_amount']).'.');
			redirect('labour/'.$l['id']);
		}
		$defaults = array(
			'site_id' => (int) $this->input->get('site_id'),
			'work_month' => date('Y-m'),
			'days_worked' => '',
			'daily_rate' => '',
			'notes' => '',
		);
		$this->render('labour/work_form', array(
			'page_title' => $w ? 'Edit work month' : 'Add work month',
			'l' => $l,
			'w' => $w ?: $defaults,
			'sites' => $this->Site_model->options(),
		));
	}

	public function delete_work($id)
	{
		$this->require_post();
		$w = $this->Labour_work_model->find($id) OR show_404();
		$this->Labour_work_model->soft_delete_with_expense($id);
		$this->log_activity('delete', 'labour_work', $id, 'Deleted labour work #'.$id);
		$this->flash('success', 'Work month deleted (linked expense removed).');
		redirect('labour/'.$w['labourer_id']);
	}

	public function _site_exists($id)
	{
		if ( ! $this->Site_model->find($id))
		{
			$this->form_validation->set_message('_site_exists', 'Choose a valid site.');
			return FALSE;
		}
		return TRUE;
	}

	public function _work_month($v)
	{
		if ( ! Labour_work_model::month_start($v))
		{
			$this->form_validation->set_message('_work_month', 'Choose a valid month.');
			return FALSE;
		}
		return TRUE;
	}

	/* ---------- Payments (stored as labour_advances) ---------- */

	public function payment($labourer_id, $pay_id = 0)
	{
		$l = $this->Labourer_model->find($labourer_id) OR show_404();
		$a = NULL;
		$upload_error = NULL;
		if ($pay_id)
		{
			$a = $this->Labour_advance_model->find($pay_id) OR show_404();
			if ((int) $a['labourer_id'] !== (int) $l['id'])
			{
				show_404();
			}
		}
		$accounts = $this->Labour_account_model->for_labourer($l['id'], TRUE);
		$this->payment_labourer_id = (int) $l['id'];
		$rules = array(
			array('field' => 'site_id', 'label' => 'Site', 'rules' => 'required|is_natural_no_zero|callback__site_exists'),
			array('field' => 'account_id', 'label' => 'Pay to account', 'rules' => 'callback__account_opt'),
			array('field' => 'advance_date', 'label' => 'Date', 'rules' => 'required|callback__date_req'),
			array('field' => 'amount', 'label' => 'Amount', 'rules' => 'trim|required|numeric|greater_than[0]|less_than[100000000]'),
			array('field' => 'mode', 'label' => 'Mode', 'rules' => 'required|in_list['.implode(',', array_keys(payment_modes())).']'),
			array('field' => 'reference', 'label' => 'Reference', 'rules' => 'trim|max_length[100]'),
			array('field' => 'notes', 'label' => 'Notes', 'rules' => 'trim|max_length[2000]'),
		);
		if ($this->input->method() === 'post' && $this->validate($rules))
		{
			$shot = NULL;
			if ( ! empty($_FILES['screenshot']['name']))
			{
				list($shot, $upload_error) = $this->handle_image_upload('screenshot', self::SCREENSHOT_DIR, 'screenshot_', 'Screenshot');
			}
			if ( ! $upload_error)
			{
				$account_id = (int) $this->input->post('account_id');
				$data = array(
					'labourer_id' => (int) $l['id'],
					'site_id' => (int) $this->input->post('site_id'),
					'account_id' => $account_id ?: NULL,
					'advance_date' => $this->input->post('advance_date'),
					'amount' => round((float) $this->input->post('amount'), 2),
					'mode' => (string) $this->input->post('mode'),
					'reference' => (string) $this->input->post('reference'),
					'notes' => (string) $this->input->post('notes'),
				);
				if ($shot)
				{
					$data += $shot;
				}
				elseif ($a && $this->input->post('remove_screenshot') === '1')
				{
					$data += array('screenshot_file' => NULL, 'screenshot_name' => NULL, 'screenshot_mime' => NULL);
				}
				if ($a)
				{
					if (($shot OR $this->input->post('remove_screenshot') === '1') && ! empty($a['screenshot_file']))
					{
						$this->unlink_media(self::SCREENSHOT_DIR, $a['screenshot_file']);
					}
					$this->Labour_advance_model->update($a['id'], $data);
					$this->log_activity('update', 'labour_payment', $a['id'], 'Updated payment for '.$l['name'].' '.inr($data['amount'], 'Rs.'));
				}
				else
				{
					$data['created_by'] = current_user('id');
					$id = $this->Labour_advance_model->insert($data);
					$this->log_activity('create', 'labour_payment', $id, 'Payment for '.$l['name'].' '.inr($data['amount'], 'Rs.'));
				}
				$this->flash('success', 'Payment saved.');
				redirect('labour/'.$l['id']);
			}
		}
		$defaults = array(
			'site_id' => (int) $this->input->get('site_id'),
			'account_id' => '',
			'advance_date' => date('Y-m-d'),
			'amount' => '',
			'mode' => 'cash',
			'reference' => '',
			'notes' => '',
		);
		if ( ! $a)
		{
			foreach ($accounts as $acc)
			{
				if ((int) $acc['is_primary'] === 1)
				{
					$defaults['account_id'] = $acc['id'];
					$defaults['mode'] = $acc['type'] === 'upi' ? 'upi' : 'bank_transfer';
					break;
				}
			}
		}
		$this->render('labour/payment_form', array(
			'page_title' => $a ? 'Edit payment' : 'Add payment',
			'l' => $l,
			'a' => $a ?: $defaults,
			'sites' => $this->Site_model->options(),
			'accounts' => $accounts,
			'upload_error' => $upload_error,
			'max_bytes' => $this->upload_limit(),
		));
	}

	/** Streams payment screenshot to signed-in admins only. */
	public function screenshot($id)
	{
		$a = $this->Labour_advance_model->find($id) OR show_404();
		$this->stream_media(self::SCREENSHOT_DIR, $a['screenshot_file'], $a['screenshot_name'], $a['screenshot_mime']);
	}

	/** @deprecated Old URL; keep for bookmarks. */
	public function advance($labourer_id, $pay_id = 0)
	{
		$this->payment($labourer_id, $pay_id);
	}

	public function _account_opt($id)
	{
		$id = (int) $id;
		if ($id === 0)
		{
			return TRUE;
		}
		if ( ! $this->Labour_account_model->belongs_to($id, $this->payment_labourer_id))
		{
			$this->form_validation->set_message('_account_opt', 'Choose a valid account for this labourer.');
			return FALSE;
		}
		return TRUE;
	}

	public function delete_payment($id)
	{
		$this->require_post();
		$a = $this->Labour_advance_model->find($id) OR show_404();
		$this->Labour_advance_model->soft_delete($id);
		$this->log_activity('delete', 'labour_payment', $id, 'Deleted payment #'.$id);
		$this->flash('success', 'Payment deleted.');
		redirect('labour/'.$a['labourer_id']);
	}

	public function delete_advance($id)
	{
		$this->delete_payment($id);
	}

	public function _date_req($v)
	{
		if ( ! valid_ymd($v))
		{
			$this->form_validation->set_message('_date_req', 'The {field} must be a valid date.');
			return FALSE;
		}
		return TRUE;
	}
}
