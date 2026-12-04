<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Seeds default settings, expense categories, the first admin user and
 * (optionally) clearly-labelled DEMO data. Safe to re-run: each part is
 * skipped if it already exists.
 */
class Seeder
{
	protected $CI;

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->model(array('User_model', 'Client_model', 'Site_model', 'Quotation_model', 'Payment_model', 'Category_model', 'Expense_model'));
	}

	/**
	 * First-run setup: default settings, categories, project types, and the
	 * administrator from the installer. Does not add demo clients or documents.
	 */
	public function install_site($company_name, $admin_name, $admin_email, $admin_password)
	{
		$this->settings();
		$this->CI->Setting_model->set_many(array(
			'company_name' => $company_name,
			'company_email' => $admin_email,
		));
		$this->categories();
		$this->site_types();

		if ($this->CI->db->count_all('users') > 0)
		{
			throw new RuntimeException('That database already has users.');
		}

		$this->CI->User_model->insert(array(
			'name' => $admin_name,
			'email' => strtolower(trim($admin_email)),
			'password_hash' => password_hash($admin_password, PASSWORD_DEFAULT),
			'role' => 'admin',
			'is_active' => 1,
		));
	}

	/** Returns the generated admin password, or NULL if admin existed. */
	public function run($demo = TRUE)
	{
		$this->settings();
		$this->categories();
		$this->site_types();
		$pw = $this->admin();
		if ($demo && $this->CI->db->count_all('clients') === 0)
		{
			$this->demo();
		}
		return $pw;
	}

	private function settings()
	{
		$defaults = array(
			// Company facts: only what the owner gave. Everything else is filled in Settings.
			'company_name' => 'Madhuma Global',
			'company_address' => '',
			'company_city' => 'Indore',
			'company_state' => '23',
			'company_pincode' => '',
			'company_gstin' => '',
			'company_pan' => '',
			'company_email' => '',
			'company_phone' => '',
			'company_website' => '',
			'company_logo' => '',
			'bank_name' => '',
			'bank_account_name' => '',
			'bank_account_number' => '',
			'bank_ifsc' => '',
			'bank_branch' => '',
			'upi_id' => '',
			'currency_symbol' => '₹',
			'pdf_currency_symbol' => 'Rs.',
			'quotation_prefix' => 'QT',
			'invoice_prefix' => 'INV',
			'number_padding' => '4',
			'gst_rates' => '0,5,12,18,28',
			'default_gst_rate' => '18',
			'invoice_due_days' => '15',
			'quotation_validity_days' => '30',
			'quotation_terms' => "1. This quotation is valid until the date shown above.\n2. GST is charged extra at the rates shown.\n3. Edit these terms in Settings.",
			'invoice_terms' => "1. Please pay by the due date shown above.\n2. Edit these terms in Settings.",
		);
		$existing = $this->CI->Setting_model->all();
		$missing = array_diff_key($defaults, $existing);
		if ($missing)
		{
			$this->CI->Setting_model->set_many($missing);
		}
	}

	private function categories()
	{
		if ($this->CI->db->count_all('expense_categories') > 0) return;
		$now = date('Y-m-d H:i:s');
		foreach (array(
			'Materials & finishes',
			'Furniture & furnishings',
			'Hardware & fittings',
			'Electrical & plumbing',
			'Labour / workforce',
			'Subcontractor',
			'Tools & equipment hire',
			'Transport & conveyance',
			'Site overheads',
			'Design & drawings',
			'Miscellaneous',
		) as $n)
		{
			$this->CI->db->insert('expense_categories', array('name' => $n, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now));
		}
	}

	/** Hotel project types (skipped when migration 004 already seeded them). */
	private function site_types()
	{
		if ( ! $this->CI->db->table_exists('site_types') OR $this->CI->db->count_all('site_types') > 0) return;
		$now = date('Y-m-d H:i:s');
		foreach (array(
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
		) as $row)
		{
			$this->CI->db->insert('site_types', array(
				'code' => $row[0], 'name' => $row[1], 'description' => '', 'is_active' => 1,
				'sort_order' => $row[2], 'created_at' => $now, 'updated_at' => $now,
			));
		}
	}

	private function admin()
	{
		if ($this->CI->db->count_all('users') > 0) return NULL;
		$pw = rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'Xk'), '=');
		$this->CI->User_model->insert(array('name' => 'Admin (demo)', 'email' => 'admin@example.com',
			'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => 'admin', 'is_active' => 1));
		$this->CI->User_model->insert(array('name' => 'Staff (demo)', 'email' => 'staff@example.com',
			'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), 'role' => 'staff', 'is_active' => 0));
		return $pw;
	}

	private function d($offset)
	{
		return date('Y-m-d', strtotime(($offset >= 0 ? '+' : '').$offset.' days'));
	}

	private function cat($name)
	{
		return (int) $this->CI->db->select('id')->where('name', $name)->get('expense_categories')->row()->id;
	}

	private function pay($invoice_id, $offset, $amount, $mode, $ref)
	{
		$inv = $this->CI->Invoice_model->find($invoice_id);
		$this->CI->Payment_model->insert(array('invoice_id' => $invoice_id, 'site_id' => $inv['site_id'], 'payment_date' => $this->d($offset),
			'amount' => $amount, 'mode' => $mode, 'reference' => $ref, 'notes' => 'Demo payment'));
		$this->CI->Invoice_model->refresh_status($invoice_id);
	}

	private function expense($site, $offset, $cat, $vendor, $gstin, $amount, $gst, $mode, $note)
	{
		$c = Expense_model::compute($amount, $gst);
		$this->CI->Expense_model->insert($c + array('site_id' => $site, 'category_id' => $this->cat($cat), 'vendor' => $vendor,
			'vendor_gstin' => $gstin, 'expense_date' => $this->d($offset), 'payment_mode' => $mode, 'reference' => 'DEMO-'.abs($offset), 'notes' => $note));
	}

	private function convert($quote_id, $offset, $due_days)
	{
		$inv = $this->CI->Quotation_model->convert_to_invoice($quote_id);
		$this->CI->db->where('id', $inv)->update('invoices', array('invoice_date' => $this->d($offset), 'due_date' => $this->d($offset + $due_days)));
		$this->CI->Invoice_model->issue($inv);
		return $inv;
	}

	private function demo()
	{
		$CI = $this->CI;
		$qt = $CI->Setting_model->get('quotation_terms');
		$it = $CI->Setting_model->get('invoice_terms');

		$c1 = $CI->Client_model->insert(array('name' => 'Sample Hotels (DEMO)', 'company' => 'Sample Hotels Pvt Ltd — demo record',
			'email' => 'accounts@sample-hotels.example.com', 'phone' => '+91 90000 00001', 'gstin' => '23AAAAA0000A1Z5',
			'billing_address' => "Demo Hotel Corporate Office\nSample Road (placeholder)", 'city' => 'Indore', 'state_code' => '23', 'pincode' => '452001',
			'notes' => 'Fake demo hotel client for testing. Delete before real use.', 'status' => 'active'));
		$c2 = $CI->Client_model->insert(array('name' => 'Example Resorts (DEMO)', 'company' => 'Example Resorts LLP — demo record',
			'email' => 'projects@example-resorts.example.com', 'phone' => '+91 90000 00002', 'gstin' => '27BBBBB1111B1Z5',
			'billing_address' => "Test Plaza, Example Street\n(placeholder address)", 'city' => 'Pune', 'state_code' => '27', 'pincode' => '411001',
			'notes' => 'Fake demo resort client in another state (IGST). Delete before real use.', 'status' => 'active'));
		$c3 = $CI->Client_model->insert(array('name' => 'Test Lodge (DEMO)', 'company' => 'Test Lodge — demo record',
			'email' => 'owner@test-lodge.example.com', 'phone' => '+91 90000 00003', 'gstin' => '',
			'billing_address' => "Plot 0, Demo Nagar\n(placeholder address)", 'city' => 'Indore', 'state_code' => '23', 'pincode' => '452010',
			'notes' => 'Fake unregistered (no GSTIN) demo boutique hotel.', 'status' => 'active'));

		$sA = $CI->Site_model->insert(array('client_id' => $c1, 'name' => 'Demo Grand Plaza — Lobby', 'site_type' => 'lobby_reception', 'domain' => 'Ground floor lobby', 'address' => 'Demo Grand Plaza Hotel (placeholder), Indore', 'start_date' => $this->d(-150), 'status' => 'completed', 'budget' => 450000, 'notes' => 'Demo lobby & reception fit-out'));
		$sB = $CI->Site_model->insert(array('client_id' => $c1, 'name' => 'Demo Grand Plaza — Banquet Hall', 'site_type' => 'banquet_ballroom', 'domain' => 'Level 1, Hall A', 'address' => 'Demo Grand Plaza Hotel (placeholder), Indore', 'start_date' => $this->d(-90), 'status' => 'active', 'budget' => 380000, 'notes' => 'Demo banquet flooring & ceiling'));
		$sC = $CI->Site_model->insert(array('client_id' => $c2, 'name' => 'Demo Resort — All-day Dining', 'site_type' => 'fnb_outlet', 'domain' => 'Pool deck F&B', 'address' => 'Example Resort (placeholder), Pune', 'start_date' => $this->d(-40), 'status' => 'active', 'budget' => 520000, 'notes' => 'Demo restaurant fit-out, inter-state client'));
		$sD = $CI->Site_model->insert(array('client_id' => $c3, 'name' => 'Demo Lodge — Back of House', 'site_type' => 'back_of_house', 'domain' => 'Service corridor & kitchen', 'address' => 'Test Lodge (placeholder), Indore', 'start_date' => $this->d(-20), 'status' => 'active', 'budget' => 90000));
		$sE = $CI->Site_model->insert(array('client_id' => $c3, 'name' => 'Demo Lodge — Guest Rooms Phase 1', 'site_type' => 'guest_rooms', 'domain' => 'Floors 2–3, 24 keys', 'address' => 'Test Lodge (placeholder), Indore', 'start_date' => $this->d(10), 'status' => 'planned', 'budget' => 850000, 'notes' => 'Demo guest room soft refurb'));

		// Site A: accepted quote -> invoice -> paid in two parts.
		$q1 = $CI->Quotation_model->save(0, array('site_id' => $sA, 'quote_date' => $this->d(-150), 'valid_until' => $this->d(-120), 'status' => 'accepted', 'discount' => 3000, 'terms' => $qt, 'notes' => 'Demo quotation'),
			array(array('description' => 'Lobby interior design & 3D (demo line)', 'qty' => 1, 'unit' => 'job', 'rate' => 60000, 'gst_rate' => 18),
				array('description' => 'False ceiling & feature lighting (demo line)', 'qty' => 1800, 'unit' => 'sq ft', 'rate' => 85, 'gst_rate' => 18),
				array('description' => 'Reception desk & concierge counter (demo line)', 'qty' => 1, 'unit' => 'job', 'rate' => 95000, 'gst_rate' => 18)));
		$this->expense($sA, -145, 'Hardware & fittings', 'Demo Hardware Mart', '23CCCCC2222C1Z5', 18000, 18, 'card', 'Demo door hardware');
		$i1 = $this->convert($q1, -140, 15);
		$this->expense($sA, -120, 'Design & drawings', 'Demo Designer', '', 15000, 0, 'bank_transfer', 'Demo design fees');
		$this->pay($i1, -130, 80000, 'upi', 'UPI-DEMO-0001');
		$this->pay($i1, -100, (float) $CI->Invoice_model->find($i1)['balance_due'], 'bank_transfer', 'NEFT-DEMO-0002');

		// Site B: accepted -> invoice, partly paid, now overdue.
		$q2 = $CI->Quotation_model->save(0, array('site_id' => $sB, 'quote_date' => $this->d(-90), 'valid_until' => $this->d(-60), 'status' => 'accepted', 'discount' => 0, 'terms' => $qt),
			array(array('description' => 'Banquet hall carpet & underlay (demo line)', 'qty' => 3200, 'unit' => 'sq ft', 'rate' => 95, 'gst_rate' => 18),
				array('description' => 'Installation labour (demo line)', 'qty' => 1, 'unit' => 'job', 'rate' => 25000, 'gst_rate' => 18)));
		$this->expense($sB, -85, 'Materials & finishes', 'Demo Materials Supplier', '23DDDDD3333D1Z5', 32000, 18, 'bank_transfer', 'Demo carpet material');
		$i2 = $this->convert($q2, -80, 15);
		$this->expense($sB, -70, 'Transport & conveyance', 'Demo Cab', '', 2500, 5, 'cash', 'Demo site visits');
		$this->pay($i2, -60, 20000, 'cheque', 'CHQ-DEMO-0003');

		// Site C (other state => IGST): accepted -> unpaid, overdue; plus an open quote.
		$q3 = $CI->Quotation_model->save(0, array('site_id' => $sC, 'quote_date' => $this->d(-40), 'valid_until' => $this->d(-10), 'status' => 'accepted', 'discount' => 2000, 'terms' => $qt),
			array(array('description' => 'All-day dining interior fit-out (demo line)', 'qty' => 1, 'unit' => 'job', 'rate' => 180000, 'gst_rate' => 18),
				array('description' => 'Outdoor deck furniture package (demo line)', 'qty' => 40, 'unit' => 'set', 'rate' => 4500, 'gst_rate' => 18)));
		$i3 = $this->convert($q3, -35, 15);
		$this->expense($sC, -30, 'Furniture & furnishings', 'Demo Furniture Vendor (other state)', '27EEEEE4444E1Z5', 22000, 18, 'card', 'Demo lounge seating');

		// Site D: rejected quote, direct invoice partly paid (not yet due), draft quote.
		$CI->Quotation_model->save(0, array('site_id' => $sD, 'quote_date' => $this->d(-20), 'valid_until' => $this->d(10), 'status' => 'rejected', 'discount' => 0, 'terms' => $qt),
			array(array('description' => 'Kitchen / BOH partition & tiling (demo line)', 'qty' => 1, 'unit' => 'job', 'rate' => 48000, 'gst_rate' => 18)));
		$sAmaint = $CI->Invoice_model->save(0, array('site_id' => $sA, 'invoice_date' => $this->d(-12), 'due_date' => $this->d(3), 'status' => 'unpaid', 'discount' => 0, 'terms' => $it, 'notes' => 'Demo snag / touch-up'),
			array(array('description' => 'Lobby snag list & touch-up — 1 visit (demo line)', 'qty' => 1, 'unit' => 'visit', 'rate' => 5000, 'gst_rate' => 18)));
		$i4 = $CI->Invoice_model->save(0, array('site_id' => $sD, 'invoice_date' => $this->d(-8), 'due_date' => $this->d(7), 'status' => 'unpaid', 'discount' => 500, 'terms' => $it),
			array(array('description' => 'BOH survey & layout drawing (demo line)', 'qty' => 2, 'unit' => 'visit', 'rate' => 4500, 'gst_rate' => 18),
				array('description' => 'Printing of drawings (demo line)', 'qty' => 10, 'unit' => 'sheet', 'rate' => 150, 'gst_rate' => 12)));
		$this->expense($sD, -6, 'Design & drawings', 'Demo Print Shop', '', 1200, 0, 'cash', 'Demo printing');
		$this->pay($sAmaint, -4, 5900, 'upi', 'UPI-DEMO-0004');
		$this->pay($i4, -2, 5000, 'upi', 'UPI-DEMO-0005');
		$CI->Quotation_model->save(0, array('site_id' => $sD, 'quote_date' => $this->d(-5), 'valid_until' => $this->d(25), 'status' => 'draft', 'discount' => 0, 'terms' => $qt),
			array(array('description' => 'Staff locker & panelling (demo line)', 'qty' => 4, 'unit' => 'set', 'rate' => 6500, 'gst_rate' => 18)));
		$CI->Quotation_model->save(0, array('site_id' => $sC, 'quote_date' => $this->d(-4), 'valid_until' => $this->d(26), 'status' => 'sent', 'discount' => 0, 'terms' => $qt),
			array(array('description' => 'Bar counter & back-bar finishes (demo line)', 'qty' => 1, 'unit' => 'job', 'rate' => 75000, 'gst_rate' => 18)));
		$CI->Quotation_model->save(0, array('site_id' => $sE, 'quote_date' => $this->d(-3), 'valid_until' => $this->d(27), 'status' => 'sent', 'discount' => 5000, 'terms' => $qt),
			array(array('description' => 'Guest room soft refurb — 24 keys (demo line)', 'qty' => 24, 'unit' => 'room', 'rate' => 18500, 'gst_rate' => 18),
				array('description' => 'Corridor carpet & wallcovering (demo line)', 'qty' => 1, 'unit' => 'job', 'rate' => 145000, 'gst_rate' => 18)));
		$this->expense($sB, -1, 'Labour / workforce', 'Demo Labour Contractor', '', 8000, 0, 'cash', 'Demo labour advance');

		$CI->Invoice_model->mark_overdue();
		foreach ($CI->db->select('id, number, total, created_at')->get('quotations')->result_array() as $q) $CI->Activity_model->log('create', 'quotation', $q['id'], 'Created quotation '.$q['number'].' ('.inr($q['total'], 'Rs.').') [demo]');
		foreach ($CI->db->select('id, number, total')->get('invoices')->result_array() as $i) $CI->Activity_model->log('create', 'invoice', $i['id'], 'Created invoice '.$i['number'].' ('.inr($i['total'], 'Rs.').') [demo]');
		foreach ($CI->db->select('p.amount, i.number, i.id')->from('payments p')->join('invoices i', 'i.id = p.invoice_id')->get()->result_array() as $p) $CI->Activity_model->log('payment', 'invoice', $p['id'], 'Received '.inr($p['amount'], 'Rs.').' against '.$p['number'].' [demo]');
	}
}
