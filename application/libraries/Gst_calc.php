<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pure GST arithmetic shared by quotations and invoices.
 *
 * - line amount = qty x rate
 * - document discount (flat) is spread over lines in proportion to amount
 * - tax per line = taxable x gst% ; intra-state splits into CGST + SGST
 *   (half each), inter-state is IGST.
 * All money rounded to 2 decimals (paise).
 * Intra-state tax is split in half per GST rate; an odd paisa goes to SGST (CI-010).
 */
class Gst_calc
{
	/** Split intra-state tax into [CGST, SGST]; an odd paisa goes to SGST. */
	public static function split($tax)
	{
		$paise = (int) round($tax * 100);
		$cgst = intdiv($paise, 2);
		return array((float) ($cgst / 100), (float) (($paise - $cgst) / 100));
	}

	/** Subtotal of raw items, rounded as compute() does. */
	public function subtotal(array $items)
	{
		$s = 0.0;
		foreach ($items as $it)
		{
			$s += round(round((float) $it['qty'], 3) * round((float) $it['rate'], 2), 2);
		}
		return round($s, 2);
	}

	/** Validation message when the discount is larger than the subtotal (CI-008), else ''. */
	public function discount_error(array $items, $discount)
	{
		$sub = $this->subtotal($items);
		return round((float) $discount, 2) > $sub
			? 'Discount ('.number_format((float) $discount, 2, '.', '').') cannot be more than the subtotal ('.number_format($sub, 2, '.', '').').'
			: '';
	}

	public function compute(array $items, $discount, $interstate)
	{
		$lines = array();
		$subtotal = 0.0;
		foreach ($items as $it)
		{
			$qty = round((float) $it['qty'], 3);
			$rate = round((float) $it['rate'], 2);
			$amount = round($qty * $rate, 2);
			$subtotal += $amount;
			$it['qty'] = $qty;
			$it['rate'] = $rate;
			$it['gst_rate'] = round((float) $it['gst_rate'], 2);
			$it['amount'] = $amount;
			$lines[] = $it;
		}
		$subtotal = round($subtotal, 2);
		$discount = max(0.0, min(round((float) $discount, 2), $subtotal));

		// Spread the discount pro rata (rounded to paise); the rounding
		// remainder goes to the largest line, so no line goes negative.
		$shares = array();
		$largest = 0;
		foreach ($lines as $i => $l)
		{
			$shares[$i] = $subtotal > 0 ? round($discount * $l['amount'] / $subtotal, 2) : 0.0;
			if ($l['amount'] > $lines[$largest]['amount']) $largest = $i;
		}
		if ($lines)
		{
			$shares[$largest] = round($shares[$largest] + $discount - array_sum($shares), 2);
		}

		$taxable_total = 0.0;
		$tax_total = 0.0;
		foreach ($lines as $i => &$l)
		{
			$l['taxable_amount'] = max(0.0, round($l['amount'] - $shares[$i], 2));
			$l['tax_amount'] = round($l['taxable_amount'] * $l['gst_rate'] / 100, 2);
			$taxable_total += $l['taxable_amount'];
			$tax_total += $l['tax_amount'];
		}
		unset($l);

		$tax_total = round($tax_total, 2);
		if ($interstate)
		{
			$cgst = $sgst = 0.0;
			$igst = $tax_total;
		}
		else
		{
			// Split per GST rate so the header agrees with the printed tax breakup.
			$cgst = $sgst = 0.0;
			foreach ($this->tax_breakup($lines, FALSE) as $b)
			{
				$cgst += $b['cgst'];
				$sgst += $b['sgst'];
			}
			$cgst = round($cgst, 2);
			$sgst = round($tax_total - $cgst, 2);
			$igst = 0.0;
		}
		$taxable_total = round($taxable_total, 2);

		return array(
			'lines' => $lines,
			'totals' => array(
				'subtotal' => $subtotal,
				'discount' => $discount,
				'taxable_amount' => $taxable_total,
				'cgst' => $cgst,
				'sgst' => $sgst,
				'igst' => $igst,
				'tax_total' => $tax_total,
				'total' => round($taxable_total + $tax_total, 2),
			),
		);
	}

	/** Group tax by rate for the printed tax summary. */
	public function tax_breakup(array $lines, $interstate)
	{
		$out = array();
		foreach ($lines as $l)
		{
			$k = number_format((float) $l['gst_rate'], 2, '.', '');
			if ( ! isset($out[$k]))
			{
				$out[$k] = array('rate' => (float) $l['gst_rate'], 'taxable' => 0.0, 'tax' => 0.0);
			}
			$out[$k]['taxable'] += (float) $l['taxable_amount'];
			$out[$k]['tax'] += (float) $l['tax_amount'];
		}
		foreach ($out as &$r)
		{
			$r['taxable'] = round($r['taxable'], 2);
			$r['tax'] = round($r['tax'], 2);
			list($r['cgst'], $r['sgst']) = $interstate ? array(0.0, 0.0) : self::split($r['tax']);
			$r['igst'] = $interstate ? $r['tax'] : 0.0;
		}
		unset($r);
		ksort($out, SORT_NUMERIC);
		return array_values($out);
	}
}
