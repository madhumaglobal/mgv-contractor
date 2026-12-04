<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Serves the company logo (stored outside the web root) to signed-in users. */
class Media extends Auth_Controller
{
	/**
	 * /media/logo serves the current logo; /media/logo/<file> serves a logo an
	 * issued document was printed with (CI-016). Old logo files are kept on
	 * upload/removal, so snapshots keep their logo.
	 */
	public function logo($file = NULL)
	{
		$logo = $file === NULL ? basename(setting('company_logo', '')) : basename(rawurldecode($file));
		if ($logo !== '' && ! preg_match('/^[A-Za-z0-9._-]+\.(png|jpe?g|gif|webp)$/i', $logo)) show_404();
		$dir = realpath(FCPATH.'../writable/uploads/logo');
		$path = $logo ? realpath($dir.'/'.$logo) : FALSE;
		if ( ! $path OR strpos($path, $dir) !== 0) show_404();
		$this->output->set_content_type(mime_content_type($path))->set_header('Cache-Control: private, max-age=3600')->set_output(file_get_contents($path));
	}
}
