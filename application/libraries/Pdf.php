<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use Dompdf\Dompdf;
use Dompdf\Options;

/** Thin Dompdf wrapper. Remote resources are disabled; only local files. */
class Pdf
{
	public function available()
	{
		return class_exists('Dompdf\\Dompdf');
	}

	public function render($html, $filename, $inline = TRUE)
	{
		$opt = new Options();
		$opt->set('isRemoteEnabled', FALSE);
		$opt->set('isPhpEnabled', FALSE);
		$opt->set('defaultFont', 'DejaVu Sans');
		$opt->set('chroot', array(realpath(FCPATH.'..')));
		$opt->set('tempDir', realpath(FCPATH.'../writable/cache'));
		$opt->set('fontCache', realpath(FCPATH.'../writable/cache'));
		$pdf = new Dompdf($opt);
		$pdf->loadHtml($html, 'UTF-8');
		$pdf->setPaper('A4', 'portrait');
		$pdf->render();
		$CI =& get_instance();
		$safe = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $filename);
		$CI->output->set_content_type('application/pdf')
			->set_header('Content-Disposition: '.($inline ? 'inline' : 'attachment').'; filename="'.$safe.'"')
			->set_header('Cache-Control: private, no-store')
			->set_output($pdf->output());
	}
}
