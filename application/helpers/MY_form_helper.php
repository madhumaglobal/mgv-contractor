<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
 * Loaded before system/helpers/form_helper.php, so this definition wins.
 *
 * CI 3.1.13 writes array attribute values (form_open, form_label,
 * form_fieldset, ...) into the tag unescaped. That let a stored value in a
 * data-confirm attribute break out of the attribute (CI-004). Here every
 * array value is HTML-escaped and attribute names are restricted to safe
 * characters. String attributes are passed through as before; the app only
 * uses literal strings there.
 */
if ( ! function_exists('_attributes_to_string'))
{
	function _attributes_to_string($attributes)
	{
		if (empty($attributes))
		{
			return '';
		}
		if (is_object($attributes))
		{
			$attributes = (array) $attributes;
		}
		if (is_array($attributes))
		{
			$atts = '';
			foreach ($attributes as $key => $val)
			{
				$key = preg_replace('/[^A-Za-z0-9_\-:]/', '', (string) $key);
				if ($key === '')
				{
					continue;
				}
				$atts .= ' '.$key.'="'.htmlspecialchars((string) $val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"';
			}
			return $atts;
		}
		if (is_string($attributes))
		{
			return ' '.$attributes;
		}
		return FALSE;
	}
}
