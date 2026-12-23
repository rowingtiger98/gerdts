<?php
/**
 * includes/model/calc.php
 * The CCIM DCF v12.2 (rjg) results, calculated from an evaluation's stored inputs.
 * Each block names the workbook rows it reproduces (tab "Cash Flows" = CF, "Sale", "MIP",
 * "Capital Accumulation" = CA). Percent inputs are stored as percent numbers (8 = 8%).
 *
 * Year arrays are keyed 1..MODEL_YEARS (end of year 1 to 11), like the workbook's columns D..N.
 * The workbook's own quirks are kept so the results match it; each is marked "WORKBOOK QUIRK"
 * and listed in docs/model/calculations.md.
 */

/** Steps that must be saved before results can be shown (capital accumulation is optional). */
const MODEL_RESULT_STEPS = [1, 2, 3, 4, 5, 6];

/** First-year (11.5 months, mid-month) and full-year cost recovery factors, as in CF D38:D39. */
const COST_RECOVERY_FACTORS = [
    'Residential'     => ['life' => 27.5, 'full' => 0.03636, 'first' => 0.03485],
    'Non-Residential' => ['life' => 39,   'full' => 0.02564, 'first' => 0.02461],
];

/** The steps still needed before results can be calculated. */
function model_missing_steps(array $inputs): array
{
    $done = array_map('intval', $inputs['completed_steps'] ?? []);
    return array_values(array_diff(MODEL_RESULT_STEPS, $done));
}

/** Blank input -> 0, as Excel treats an empty cell. */
function mn($v): float
{
    return $v === null || $v === '' ? 0.0 : (float)$v;
}

/** A percent input as a fraction. */
function mp($v): float
{
    return mn($v) / 100;
}

function model_zero_years(): array
{
    return array_fill(1, MODEL_YEARS, 0.0);
}

/**
 * Everything the workbook shows, with financing (Cash Flows / Sale / MIP) and without
 * (the "WoF" tabs), plus capital accumulation for each when its inputs are filled in.
 */
function model_results(array $inputs): array
{
    $financed   = model_calculate($inputs, true);
    $unfinanced = model_calculate($inputs, false);
    $financed['capital_accumulation']   = model_capital_accumulation($inputs, $financed);
    $unfinanced['capital_accumulation'] = model_capital_accumulation($inputs, $unfinanced);

    $lev = [];
    foreach (['bt' => 'irr_bt', 'at' => 'irr_at'] as $k => $key) {
        $u = $unfinanced['mip'][$key];
        $l = $financed['mip'][$key];
        $lev[$k] = ['unleveraged' => $u, 'leveraged' => $l,
                    'increase' => ($u === null || $l === null || $u == 0.0) ? null : -($u - $l) / $u];   // MIP WoF O44:O45
    }
    return ['financed' => $financed, 'unfinanced' => $unfinanced, 'leverage' => $lev];
}

/** One run of the model. $financed = false is the workbook's "WoF" (without financing) tabs. */
function model_calculate(array $in, bool $financed = true): array
{
    $p    = $in['property'];
    $inv  = $in['investor'];
    $hold = max(1, min(MODEL_MAX_HOLD, (int)($p['hold_years'] ?? 0)));
    $size = mn($p['size'] ?? null);
    $Y    = range(1, MODEL_YEARS);
    $live = static fn(int $t): bool => $t <= $hold + 1;   // CF rows 63-88 run one year past the hold
    $warnings = [];

    // ---------- Income and expenses (CF rows 63-88) ----------
    $pri = $vac = $eri = $oth = $goi = model_zero_years();
    $pm = $in['income']['pri']['method'];
    $pv = $in['income']['pri']['values'];
    $om = $in['income']['other']['method'];
    $ov = $in['income']['other']['values'];
    foreach ($Y as $t) {
        if (!$live($t)) continue;
        $v = mn($pv[$t - 1] ?? null);
        if ($t === 1) {
            $pri[1] = $pm === 'yr1_unit_pct' ? $v * $size : $v;
        } else {
            $pri[$t] = $pm === 'per_year' ? $v : (1 + $v / 100) * $pri[$t - 1];
        }
        $vac[$t] = -$pri[$t] * mp($in['income']['vacancy'][$t - 1] ?? null);
        $eri[$t] = $pri[$t] + $vac[$t];
        $v = mn($ov[$t - 1] ?? null);
        $oth[$t] = ($t === 1 || $om === 'per_year') ? $v : (1 + $v / 100) * $oth[$t - 1];
        $goi[$t] = $eri[$t] + $oth[$t];
    }

    // One expense row: negative amounts, as in the workbook.
    $expenseRow = static function (string $method, array $values) use ($Y, $live, $size, $goi): array {
        $row = model_zero_years();
        foreach ($Y as $t) {
            if (!$live($t)) continue;
            $v = mn($values[$t - 1] ?? null);
            switch ($method) {
                case 'pct_goi':      $row[$t] = -($v / 100) * $goi[$t]; break;
                case 'per_year':     $row[$t] = -$v; break;
                case 'yr1_pct':      $row[$t] = $t === 1 ? -$v        : $row[$t - 1] * (1 + $v / 100); break;
                case 'yr1_unit_pct': $row[$t] = $t === 1 ? -$v * $size : $row[$t - 1] * (1 + $v / 100); break;
            }
        }
        return $row;
    };

    $ex = $in['expenses'];
    $lines = [];
    $opex = model_zero_years();
    if ($ex['method'] === 'itemized') {
        foreach (array_keys(EXPENSE_LINES) as $key) {
            $line = $ex['lines'][$key] ?? ['method' => 'yr1_pct', 'values' => []];
            $lines[$key] = $expenseRow($line['method'], $line['values']);
            foreach ($Y as $t) $opex[$t] += $lines[$key][$t];
        }
    } else {
        // The workbook lists this choice with a leading space, which its formula never matches
        // (no expenses at all); here it works as intended. See docs/model/inputs.md.
        $opex = $expenseRow($ex['method'], $ex['total']['values']);
    }
    $noi = model_zero_years();
    foreach ($Y as $t) $noi[$t] = $live($t) ? $goi[$t] + $opex[$t] : 0.0;

    // ---------- Acquisition (CF K10:K14, D43:D45) ----------
    $ap = $p['acquisition_price'];
    $price = 0.0;
    if ($ap['method'] === 'cap_rate') {
        $price = mn($ap['amount']) == 0.0 ? 0.0 : xl_round($noi[1] / mp($ap['amount']), -3);
    } elseif ($ap['method'] === 'actual') {
        $price = mn($ap['amount']);
    }
    $ac = $p['acquisition_costs'];
    $acqCosts = $ac['method'] === 'pct_price' ? mp($ac['amount']) * $price : mn($ac['amount']);
    $basisTotal = $price + $acqCosts;

    // ---------- Loans (CF D21:F28) ----------
    $f = $in['financing'];
    $loans = [];
    foreach ([0, 1] as $i) {
        $l = $f['loans'][$i];
        $loan = [
            'amount' => 0.0,
            'rate' => mp($l['rate']), 'amortization_years' => mn($l['amortization_years']),
            'term_years' => (int)mn($l['term_years']), 'payments_per_year' => (int)mn($l['payments_per_year']),
            'payment' => 0.0, 'annual_debt_service' => 0.0, 'costs' => 0.0,
        ];
        if (!$financed) {
            // WoF tabs: the whole mortgage block is blank.
            $loan = array_map(static fn() => 0, $loan);
            $loans[] = $loan;
            continue;
        }
        $n = $loan['payments_per_year'];
        $periods = $loan['amortization_years'] * $n;
        if ($i === 0) {
            $byLtv = $price * mp($l['max_ltv']);
            $byDscr = 0.0;
            if (in_array($f['loan_amount_method'], ['dscr', 'min_ltv_dscr'], true)) {
                if (mn($l['min_dscr']) == 0.0 || $n === 0) {
                    $warnings[] = 'The 1st mortgage is sized by debt coverage, but the minimum coverage ratio or payments per year is missing.';
                } else {
                    $byDscr = -xl_pv($loan['rate'] / $n, $periods, $noi[1] / mn($l['min_dscr']) / $n);
                }
            }
            switch ($f['loan_amount_method']) {
                case 'dollar':       $loan['amount'] = mn($l['amount']); break;
                case 'ltv':          $loan['amount'] = $byLtv; break;
                case 'dscr':         $loan['amount'] = xl_rounddown($byDscr, -3); break;
                case 'min_ltv_dscr': $loan['amount'] = xl_rounddown(min($byLtv, $byDscr), -3); break;
            }
            $loan['sized_by'] = ['ltv' => $byLtv, 'dscr' => $byDscr];
        } else {
            $loan['amount'] = mn($l['amount']);   // the 2nd mortgage is always a dollar amount
        }
        if ($n !== 0 && $periods > 0) {
            $loan['payment'] = xl_round(xl_pmt($loan['rate'] / $n, $periods, -$loan['amount']), 2);
        }
        $loan['annual_debt_service'] = $loan['payment'] * $n;
        $loan['costs'] = $f['loan_costs_method'] === 'pct_loan' ? mp($l['costs']) * $loan['amount'] : mn($l['costs']);
        $loans[] = $loan;
    }
    $loanCosts = $loans[0]['costs'] + $loans[1]['costs'];
    $loanTotal = $loans[0]['amount'] + $loans[1]['amount'];
    $equity = $price + $acqCosts + $loanCosts - $loanTotal;

    // Balance after k years, from the rounded payment (the workbook's -PV of the remaining payments).
    $balanceAfter = static function (array $loan, int $k): float {
        $n = $loan['payments_per_year'];
        if ($n === 0) return 0.0;
        return -xl_pv($loan['rate'] / $n, ($loan['amortization_years'] - $k) * $n, $loan['payment']);
    };

    // Interest (CF rows 89-90), negative.
    $interest = [model_zero_years(), model_zero_years()];
    foreach ([0, 1] as $i) {
        $loan = $loans[$i];
        foreach ($Y as $t) {
            if ($loan['term_years'] < $t || $loan['payments_per_year'] === 0) continue;
            if ($t === 1) {
                $principal = $loan['amount'] - $balanceAfter($loan, 1);
            } elseif ($t <= $hold) {
                $principal = $balanceAfter($loan, $t - 1) - $balanceAfter($loan, $t);
            } else {
                continue;
            }
            $interest[$i][$t] = -xl_round($loan['annual_debt_service'] - $principal, 2);
        }
    }

    // Principal balances (Sale rows 11-13).
    $bal = [model_zero_years(), model_zero_years()];
    foreach ([0, 1] as $i) {
        $paidInterest = 0.0;
        foreach ($Y as $t) {
            $paidInterest += $interest[$i][$t];
            if ($t > $loans[$i]['term_years'] || $t > $hold) continue;
            $bal[$i][$t] = $loans[$i]['amount'] - ($loans[$i]['annual_debt_service'] * $t + $paidInterest);
        }
    }
    $balance = model_zero_years();
    foreach ($Y as $t) $balance[$t] = $bal[0][$t] + $bal[1][$t];

    // ---------- Cost recovery (CF D33:D39, R32:R38, rows 91-93) ----------
    $assessedTotal = mn($p['land']['amount']) + mn($p['improvements']['amount']) + mn($p['personal_property']['amount']);
    $basisPart = static function (array $item) use ($basisTotal, $assessedTotal): ?float {
        switch ($item['method']) {
            case 'pct_basis': return mp($item['amount']) * $basisTotal;
            case 'assessed':  return $assessedTotal == 0.0 ? null : mn($item['amount']) / $assessedTotal * $basisTotal;
            case 'actual':    return mn($item['amount']);
        }
        return 0.0;
    };
    $impValue = $basisPart($p['improvements']);
    if ($impValue === null) {
        $warnings[] = 'The improvements are split by assessed values, but no assessed values were entered.';
        $impValue = 0.0;
    }
    $ppValue = $basisPart($p['personal_property']) ?? 0.0;
    $cr = COST_RECOVERY_FACTORS[$p['improvements_class']] ?? ['life' => 0, 'full' => 0, 'first' => 0];

    $costRecovery = model_zero_years();
    foreach ($Y as $t) {
        if ($impValue == 0.0) break;
        if ($t === 1)         $costRecovery[1] = -xl_round($impValue * $cr['first'], 0);
        elseif ($t < $hold)   $costRecovery[$t] = -xl_round($impValue * $cr['full'], 0);
        elseif ($t === $hold) $costRecovery[$t] = -xl_round($impValue * $cr['first'], 0);
    }

    // WORKBOOK QUIRK: personal property cost recovery (CF row 92) is year 1 only and positive
    // (it adds to taxable income); later years point at empty cells.
    $ppLife = mn($p['personal_property_life'] ?? null);
    $ppFirst = $ppLife == 0.0 ? 0.0 : xl_round(xl_round(1 / $ppLife, 5) / 12 * 11.5, 5);
    $costRecoveryPP = model_zero_years();
    $costRecoveryPP[1] = xl_round($ppValue * $ppFirst, 0);

    $amortization = model_zero_years();
    foreach ($Y as $t) {
        if ($t > $hold) continue;
        $a = 0.0;
        foreach ($loans as $loan) {
            if ($loan['term_years'] > 0 && $t <= $loan['term_years']) $a += $loan['costs'] / $loan['term_years'];
        }
        $amortization[$t] = -xl_round($a, 2);
    }

    // ---------- Taxable income and cash flow (CF rows 94-102) ----------
    $taxRate = mp($inv['tax_ordinary']);
    $taxable = $tax = $noiHeld = $debtService = $cfbt = $cfat = model_zero_years();
    foreach ($Y as $t) {
        $taxable[$t] = $noi[$t] + $interest[0][$t] + $interest[1][$t] + $costRecovery[$t] + $costRecoveryPP[$t] + $amortization[$t];
        $held = $t <= $hold;
        $tax[$t] = ($t === 1 || $held) ? $taxable[$t] * $taxRate : 0.0;
        if (!$held) continue;
        $noiHeld[$t] = $noi[$t];
        // WORKBOOK QUIRK: only the 1st mortgage payment is subtracted; the 2nd mortgage payment
        // and any balloon (a loan term ending before the sale) are added.
        $ds = -($t <= $loans[0]['term_years'] ? $loans[0]['annual_debt_service'] : 0.0)
            + ($t <= $loans[1]['term_years'] ? $loans[1]['annual_debt_service'] : 0.0);
        if ($hold !== $t) {
            if ($loans[0]['term_years'] === $t) $ds += $bal[0][$t];
            if ($loans[1]['term_years'] === $t) $ds += $bal[1][$t];
        }
        $debtService[$t] = $ds;
        $cfbt[$t] = $noi[$t] + $ds;
        $cfat[$t] = $cfbt[$t] - $tax[$t];
    }

    // ---------- Sale (Sale rows 17-50), in the holding-period year ----------
    $s = array_fill_keys(['price', 'cost_recovery', 'adjusted_basis', 'cost_of_sale', 'gain', 'recapture',
        'capital_gain', 'unamortized_loan_costs', 'proceeds_bt', 'tax_ordinary', 'tax_recapture',
        'tax_capital_gain', 'proceeds_at'], null);
    foreach ($s as $k => $_) $s[$k] = model_zero_years();
    $t = $hold;
    $dp = $inv['disposition_price'];
    $salePrice = 0.0;
    if (mn($dp['amount']) != 0.0) {
        switch ($dp['method']) {
            case 'cap_rate': $salePrice = $noi[$t + 1] / mp($dp['amount']); break;
            case 'growth':   $salePrice = xl_fv(mp($dp['amount']), $t, 0, -$price); break;
            case 'dollar':   $salePrice = mn($dp['amount']); break;
        }
    }
    $salePrice = xl_round($salePrice, -3);
    $crTotal = array_sum(array_slice($costRecovery, 0, $t + 1)) + array_sum(array_slice($costRecoveryPP, 0, $t));
    $adjBasis = $basisTotal + $crTotal;
    $dc = $inv['disposition_cost'];
    $costOfSale = $dc['method'] === 'pct_price' ? -mp($dc['amount']) * $salePrice : -mn($dc['amount']);
    $gain = $salePrice + $costOfSale - $adjBasis;
    $recapture = min($gain < 0 ? 0.0 : ($gain < $crTotal ? $gain : $crTotal), $gain);
    $capitalGain = $gain < 0 ? 0.0 : $gain + $recapture;
    $unamortized = min(-($loanCosts + array_sum(array_slice($amortization, 0, $t))), 0.0);
    $proceedsBT = $salePrice + $costOfSale - $balance[$t];
    $taxOrd = -$unamortized * $taxRate;
    $taxRec = $recapture * mp($inv['tax_recapture']);
    $taxCG  = -$capitalGain * mp($inv['tax_capital_gains']);
    foreach ([
        'price' => $salePrice, 'cost_recovery' => $crTotal, 'adjusted_basis' => $adjBasis, 'cost_of_sale' => $costOfSale,
        'gain' => $gain, 'recapture' => $recapture, 'capital_gain' => $capitalGain, 'unamortized_loan_costs' => $unamortized,
        'proceeds_bt' => $proceedsBT, 'tax_ordinary' => $taxOrd, 'tax_recapture' => $taxRec, 'tax_capital_gain' => $taxCG,
        'proceeds_at' => $proceedsBT + $taxOrd + $taxRec + $taxCG,
    ] as $k => $v) {
        $s[$k][$t] = $v;
    }
    $s['balance_1'] = $bal[0];
    $s['balance_2'] = $bal[1];
    $s['balance'] = $balance;
    $s['year'] = $hold;
    $s['basis'] = $basisTotal;

    // ---------- Measures of investment performance (MIP) ----------
    $flowsBT = [-$equity];
    $flowsAT = [-$equity];
    foreach (range(1, MODEL_MAX_HOLD) as $t) {
        $flowsBT[] = $cfbt[$t] + $s['proceeds_bt'][$t];
        $flowsAT[] = $cfat[$t] + $s['proceeds_at'][$t];
    }
    $irrBT = xl_irr($flowsBT);
    $irrAT = xl_irr($flowsAT);
    $rateBT = mp($inv['npv_rate_bt'] ?? null);
    $rateAT = mp($inv['npv_rate_at'] ?? null);
    $acqCap = $price == 0.0 ? 0.0 : $noi[1] / $price;

    $mip = ['irr_bt' => $irrBT, 'irr_at' => $irrAT,
            'npv_rate_bt' => $rateBT, 'npv_rate_at' => $rateAT,
            'npv_bt' => xl_npv($rateBT, array_slice($flowsBT, 1)) + $flowsBT[0],
            'npv_at' => xl_npv($rateAT, array_slice($flowsAT, 1)) + $flowsAT[0],
            'flows_bt' => $flowsBT, 'flows_at' => $flowsAT,
            'acq_cap_rate' => $acqCap,
            'grm' => $pri[1] == 0.0 ? 0.0 : $price / $pri[1],
            'effective_tax_rate' => ($irrBT === null || $irrAT === null || $irrBT == 0.0) ? null : ($irrBT - $irrAT) / $irrBT];
    foreach (['value', 'loan_balance', 'ltv', 'dscr', 'roa', 'coc_bt', 'coc_at'] as $k) {
        $mip[$k] = array_fill(1, MODEL_MAX_HOLD, 0.0);
    }
    foreach (range(1, MODEL_MAX_HOLD) as $t) {
        $value = $acqCap == 0.0 ? 0.0 : xl_round($noi[$t + 1] / $acqCap, -3);
        $mip['value'][$t] = $value;
        $mip['loan_balance'][$t] = $balance[$t];
        $mip['ltv'][$t] = $value == 0.0 ? 0.0 : $balance[$t] / $value;
        $mip['dscr'][$t] = $debtService[$t] == 0.0 ? 0.0 : $noi[$t] / -$debtService[$t];
        if ($t <= $hold) {
            $mip['roa'][$t] = $price == 0.0 ? 0.0 : $noi[$t] / $price;
            $mip['coc_bt'][$t] = $equity == 0.0 ? 0.0 : $cfbt[$t] / $equity;
            $mip['coc_at'][$t] = $equity == 0.0 ? 0.0 : $cfat[$t] / $equity;
        }
    }

    return [
        'financed' => $financed,
        'hold' => $hold,
        'acquisition' => ['price' => $price, 'costs' => $acqCosts, 'loan_costs' => $loanCosts,
                          'loans' => -$loanTotal, 'equity' => $equity],
        'loans' => $loans,
        'basis' => ['total' => $basisTotal, 'improvements' => $impValue, 'personal_property' => $ppValue,
                    'land' => $basisTotal - $impValue - $ppValue,
                    'improvements_life' => $cr['life'], 'personal_property_life' => $ppLife],
        'cash_flows' => [
            'pri' => $pri, 'vacancy' => $vac, 'eri' => $eri, 'other_income' => $oth, 'goi' => $goi,
            'opex' => $opex, 'noi' => $noi, 'interest_1' => $interest[0], 'interest_2' => $interest[1],
            'cost_recovery' => $costRecovery, 'cost_recovery_pp' => $costRecoveryPP, 'loan_cost_amort' => $amortization,
            'taxable_income' => $taxable, 'tax' => $tax, 'noi_held' => $noiHeld, 'debt_service' => $debtService,
            'cfbt' => $cfbt, 'cfat' => $cfat,
        ],
        'expense_lines' => $lines,
        'sale' => $s,
        'mip' => $mip,
        'warnings' => $warnings,
    ];
}

/**
 * Capital accumulation (CA tab): after-tax cash flows reinvested at tiered rates, with any
 * later shortfall pre-funded at the safe rate, giving a capital growth rate (CGR); plus the
 * capital not put into the property, invested at the reinvestment rate. Null if not set up.
 */
function model_capital_accumulation(array $in, array $r): ?array
{
    $c = $in['capital_accumulation'] ?? [];
    $to1 = $c['reinvest_tiers'][0]['to'] ?? null;
    $to2 = $c['reinvest_tiers'][1]['to'] ?? null;
    $r1 = $c['reinvest_tiers'][0]['rate'] ?? null;
    $r2 = $c['reinvest_tiers'][1]['rate'] ?? null;
    $r3 = $c['reinvest_above_rate'] ?? null;
    if ($to1 === null || $to2 === null || $r1 === null || $r2 === null || $r3 === null || ($c['safe_rate'] ?? null) === null) {
        return null;
    }
    $to1 = (float)$to1; $to2 = (float)$to2;
    $r1 = $r1 / 100; $r2 = $r2 / 100; $r3 = $r3 / 100;
    $safe = $c['safe_rate'] / 100;
    $hold = $r['hold'];
    $tier = static fn(float $x): float => $x < $to1 ? $r1 : ($x > $to2 ? $r3 : $r2);   // CA AB25
    $T = MODEL_MAX_HOLD;

    // Y: cash flows (after-tax, sale proceeds in the hold year), CA column Y.
    $y = [0 => -$r['acquisition']['equity']];
    foreach (range(1, $T) as $t) {
        $y[$t] = $t > $hold ? 0.0 : $r['cash_flows']['cfat'][$t] + ($t === $hold ? $r['sale']['proceeds_at'][$t] : 0.0);
    }
    // Z: later shortfalls covered by discounting at the safe rate (CA column Z), worked backward.
    $z = array_fill(0, $T + 2, 0.0);
    $y[$T + 1] = 0.0;
    for ($t = $T; $t >= 1; $t--) {
        $next = $y[$t + 1] + $z[$t + 1];
        $z[$t] = $next >= 0 ? 0.0 : $next / (1 + $safe);
    }
    $next = $y[1] + $z[1];
    $z[0] = $next >= 0 ? ($y[0] > 0 ? 0.0 : $y[0]) : $y[0] + $next / (1 + $safe);

    // AA: positive flows to reinvest; AC: accumulated value with tiered growth.
    $aa = $ac = $rate = [];
    foreach (range(0, $T) as $t) {
        $aa[$t] = ($y[$t] + $z[$t]) < 0 ? 0.0 : $y[$t] + $z[$t];
        if ($t === 0) {
            $ac[0] = 0.0;
        } else {
            $base = $aa[$t - 1] + $ac[$t - 1];
            $ac[$t] = $t > $hold ? 0.0 : $base * (1 + $tier($base));
        }
        $rate[$t] = $tier($aa[$t] + $ac[$t]);
    }
    // R: the CGR flows: the safe-rate-adjusted investment, and the accumulated value at the end.
    $flows = array_fill(0, $T + 1, 0.0);
    $flows[0] = $z[0] < 0 ? $z[0] : 0.0;
    $flows[$hold] = $ac[$hold] + $y[$hold];
    $cgr = xl_irr($flows);

    // Summary (CA H39:N41).
    $equity = $r['acquisition']['equity'];
    $capital = mn($c['capital_to_invest'] ?? null);
    $external = $capital - $equity;
    $extRate = $external > $to1 ? ($external > $to2 ? $r3 : $r2) : $r1;
    // WORKBOOK QUIRK (fixed here): the workbook reads the real estate's ending value from
    // year 5 only (CA N39 = R30), so it is 0 for any other holding period.
    $reValue = $flows[$hold];
    $extValue = xl_fv($extRate, $hold, 0, -$external);
    $total = $reValue + $extValue;

    return [
        'flows' => array_slice($y, 0, $T + 1, true), 'safe' => array_slice($z, 0, $T + 1, true),
        'reinvested' => $aa, 'accumulated' => $ac, 'rate' => $rate, 'cgr_flows' => $flows,
        'irr' => xl_irr(array_slice($y, 0, $T + 1)), 'cgr' => $cgr,
        'summary' => [
            'real_estate' => ['invested' => $equity, 'rate' => $cgr, 'value' => $reValue],
            'external'    => ['invested' => $external, 'rate' => $extRate, 'value' => $extValue],
            'total'       => ['invested' => $capital, 'rate' => xl_rate_lump($hold, -$capital, $total), 'value' => $total],
        ],
    ];
}
