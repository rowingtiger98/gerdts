<?php
/**
 * tests/run_model_tests.php — checks the calculations against workbooks recalculated in Excel.
 * Run from the repo root:  php tests/run_model_tests.php
 * Each case is tests/fixtures/<name>_inputs.json (our stored-inputs JSON) and
 * <name>_expected.json (pulled from the saved workbook). Every number must match to the cent
 * (ratios to 1e-6).
 */
declare(strict_types=1);
error_reporting(E_ALL);
set_error_handler(static function ($no, $str, $file, $line) { throw new ErrorException($str, 0, $no, $file, $line); });

foreach (['evaluations', 'model/inputs', 'model/excel', 'model/calc'] as $f) {
    require_once __DIR__ . "/../includes/$f.php";
}

const LINE_ROWS = ['real_estate_taxes', 'personal_property_taxes', 'property_insurance', 'offsite_management', 'payroll',
    'expenses_benefits', 'taxes_workers_comp', 'repairs_maintenance', 'utilities', 'accounting_legal', 'licenses_permits',
    'advertising', 'supplies', 'misc_contract_services', 'reserve_roof', 'reserve_building_parking', 'other_1', 'other_2', 'other_3'];

$failures = 0; $checks = 0;
function check(string $what, $got, $want, float $tol): void
{
    global $failures, $checks;
    $checks++;
    if ($want === null && $got === null) return;
    if ($want === null || $got === null || abs((float)$got - (float)$want) > $tol) {
        $failures++;
        if ($failures <= 40) printf("  FAIL %-45s got %s, want %s\n", $what, var_export($got, true), var_export($want, true));
    }
}
function check_years(string $what, array $got, array $want, float $tol): void
{
    foreach ($want as $i => $w) check("$what [yr " . ($i + 1) . "]", $got[$i + 1] ?? null, $w, $tol);
}

$cases = glob(__DIR__ . '/fixtures/*_inputs.json');
foreach ($cases as $file) {
    $name = basename($file, '_inputs.json');
    $inputs = array_replace_recursive(model_default_inputs([]), json_decode(file_get_contents($file), true));
    $expect = json_decode(file_get_contents(__DIR__ . "/fixtures/{$name}_expected.json"), true);
    if (($inputs['capital_accumulation']['safe_rate'] ?? null) === null && !empty($expect['financed']['capital'])) {
        // Blank in the workbook, which Excel reads as zeros; the site needs them entered.
        $inputs['capital_accumulation'] = ['capital_to_invest' => 0, 'reinvest_above_rate' => 0, 'safe_rate' => 0,
            'reinvest_tiers' => [['to' => 0, 'rate' => 0], ['to' => 0, 'rate' => 0]]];
    }
    $res = model_results($inputs);
    echo "== $name\n";
    foreach (['financed', 'unfinanced'] as $run) {
        $g = $res[$run]; $w = $expect[$run];
        foreach ($w['acquisition'] as $k => $v) check("$run acquisition.$k", $g['acquisition'][$k], $v, 0.005);
        foreach ($w['loans'] as $i => $loan) foreach ($loan as $k => $v) check("$run loan$i.$k", $g['loans'][$i][$k], $v, 0.005);
        check("$run basis.improvements", $g['basis']['improvements'], $w['basis']['improvements'], 0.005);
        check("$run basis.total", $g['basis']['total'], $w['basis']['total'], 0.005);
        foreach ($w['cash_flows'] as $k => $v) {
            $key = $k === 'debt_service' ? 'debt_service' : $k;
            check_years("$run cf.$k", $g['cash_flows'][$key], $v, 0.005);
        }
        $i = 0;
        foreach ($w['expense_lines'] as $row => $v) {
            $key = LINE_ROWS[$i++];
            check_years("$run line.$key", $g['expense_lines'][$key] ?? model_zero_years(), $v, 0.005);
        }
        foreach ($w['sale'] as $k => $v) check_years("$run sale.$k", $g['sale'][$k], $v, 0.005);
        foreach ($w['mip'] as $k => $v) {
            if (is_array($v)) check_years("$run mip.$k", $g['mip'][$k], $v, in_array($k, ['value', 'loan_balance'], true) ? 0.005 : 1e-6);
            else check("$run mip.$k", $g['mip'][$k], $v, in_array($k, ['npv_bt', 'npv_at'], true) ? 0.005 : 1e-9);
        }
        // Capital accumulation. The workbook's real estate value (CA N39) reads year 5 only, so we
        // compare against the hold-year value (CA column R) and skip its totals (N41, L41).
        if (!empty($w['capital'])) {
            $ca = $g['capital_accumulation'];
            $wc = $w['capital'];
            if ($ca === null) { check("$run capital (missing)", null, 1, 0); continue; }
            check("$run capital.irr", $ca['irr'], $wc['irr'], 1e-9);
            check("$run capital.cgr", $ca['cgr'], $wc['cgr'], 1e-9);
            check("$run capital.re_invested", $ca['summary']['real_estate']['invested'], $wc['re_invested'], 0.005);
            check("$run capital.re_value", $ca['summary']['real_estate']['value'], $wc['re_value'], 0.005);
            check("$run capital.ext_invested", $ca['summary']['external']['invested'], $wc['ext_invested'], 0.005);
            check("$run capital.ext_rate", $ca['summary']['external']['rate'], $wc['ext_rate'], 1e-12);
            check("$run capital.ext_value", $ca['summary']['external']['value'], $wc['ext_value'], 0.005);
            foreach ($wc['accumulated'] as $t => $v) check("$run capital.accumulated[$t]", $ca['accumulated'][$t], $v, 0.005);
        }
    }
}
printf("%d checks, %d failures\n", $checks, $failures);
exit($failures ? 1 : 0);
