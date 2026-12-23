<?php
/**
 * includes/model/excel.php
 * The Excel functions the CCIM workbook uses, with Excel's sign conventions,
 * so the model below can follow the workbook formula by formula.
 */

/** ROUND: half away from zero; negative digits round to tens, hundreds, thousands... */
function xl_round(float $x, int $digits = 0): float
{
    return round($x, $digits, PHP_ROUND_HALF_UP);
}

/** ROUNDDOWN: toward zero. */
function xl_rounddown(float $x, int $digits = 0): float
{
    $f = 10 ** $digits;
    // The small nudge keeps 104999.99999999 (float noise for 105000) from dropping a step.
    $v = abs($x) * $f;
    $v = floor($v + 1e-9);
    return ($x < 0 ? -$v : $v) / $f;
}

/** PV(rate, nper, pmt, [fv], [type=0]) */
function xl_pv(float $rate, float $nper, float $pmt, float $fv = 0.0): float
{
    if ($rate == 0.0) {
        return -($pmt * $nper + $fv);
    }
    $g = (1 + $rate) ** $nper;
    return -($pmt * ($g - 1) / $rate + $fv) / $g;
}

/** PMT(rate, nper, pv, [fv], [type=0]). Returns 0 when there are no periods. */
function xl_pmt(float $rate, float $nper, float $pv, float $fv = 0.0): float
{
    if ($nper == 0.0) {
        return 0.0;
    }
    if ($rate == 0.0) {
        return -($pv + $fv) / $nper;
    }
    $g = (1 + $rate) ** $nper;
    return -($pv * $g + $fv) * $rate / ($g - 1);
}

/** FV(rate, nper, pmt, [pv], [type=0]) */
function xl_fv(float $rate, float $nper, float $pmt, float $pv = 0.0): float
{
    if ($rate == 0.0) {
        return -($pv + $pmt * $nper);
    }
    $g = (1 + $rate) ** $nper;
    return -($pv * $g + $pmt * ($g - 1) / $rate);
}

/** NPV(rate, values...): the first value is discounted one period, as in Excel. */
function xl_npv(float $rate, array $values): float
{
    $sum = 0.0;
    foreach (array_values($values) as $i => $v) {
        $sum += $v / (1 + $rate) ** ($i + 1);
    }
    return $sum;
}

/**
 * IRR(values): the rate where the NPV of the flows (first one at time 0) is zero.
 * Returns null where Excel would show an error (no sign change, or no answer found).
 * Newton's method from Excel's 10% guess, with bisection as the fallback.
 */
function xl_irr(array $values): ?float
{
    $values = array_values(array_map('floatval', $values));
    $pos = $neg = false;
    foreach ($values as $v) {
        if ($v > 0) $pos = true;
        if ($v < 0) $neg = true;
    }
    if (!$pos || !$neg) {
        return null;
    }
    $npv = static function (float $r) use ($values): float {
        $s = 0.0;
        foreach ($values as $t => $v) $s += $v / (1 + $r) ** $t;
        return $s;
    };
    $dnpv = static function (float $r) use ($values): float {
        $s = 0.0;
        foreach ($values as $t => $v) if ($t > 0) $s -= $t * $v / (1 + $r) ** ($t + 1);
        return $s;
    };

    $r = 0.1;
    for ($i = 0; $i < 100; $i++) {
        $f = $npv($r);
        $d = $dnpv($r);
        if ($d == 0.0) break;
        $next = $r - $f / $d;
        if (!is_finite($next) || $next <= -1) break;
        if (abs($next - $r) < 1e-12) return $next;
        $r = $next;
    }

    // Bisection over a wide range.
    $lo = -0.9999; $hi = 10.0;
    $flo = $npv($lo); $fhi = $npv($hi);
    if ($flo * $fhi > 0) {
        return null;
    }
    for ($i = 0; $i < 300; $i++) {
        $mid = ($lo + $hi) / 2;
        $fm = $npv($mid);
        if (abs($fm) < 1e-9 || ($hi - $lo) < 1e-14) return $mid;
        if ($flo * $fm < 0) { $hi = $mid; } else { $lo = $mid; $flo = $fm; }
    }
    return ($lo + $hi) / 2;
}

/** RATE(nper, 0, pv, fv) for the no-payment case the workbook uses. */
function xl_rate_lump(float $nper, float $pv, float $fv): ?float
{
    if ($nper <= 0 || $pv == 0.0 || ($fv / -$pv) <= 0) {
        return null;
    }
    return ($fv / -$pv) ** (1 / $nper) - 1;
}
