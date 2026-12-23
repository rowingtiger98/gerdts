<?php
/**
 * includes/model/results.php
 * Shows model_results() on the evaluation page: key figures, cash flows, sale,
 * measures of investment performance, with vs. without financing, capital accumulation.
 */

/** Accounting style: $12,345 or ($12,345). */
function rf_money(?float $n, int $dec = 0): string
{
    if ($n === null) return '—';
    if (abs($n) < 0.5 * 10 ** -$dec) $n = 0.0;
    $s = '$' . number_format(abs($n), $dec);
    return $n < 0 ? "($s)" : $s;
}

/** A fraction as a percent: 0.0992 -> 9.92%. */
function rf_pct(?float $f, int $dec = 2): string
{
    return $f === null ? '—' : number_format($f * 100, $dec) . '%';
}

function rf_ratio(?float $n, int $dec = 2): string
{
    return $n === null ? '—' : number_format($n, $dec);
}

/** One table row of year values. */
function rf_year_row(string $label, array $values, int $from, int $to, string $class = '', string $fmt = 'money'): string
{
    $cells = '';
    for ($t = $from; $t <= $to; $t++) {
        $v = $values[$t] ?? 0.0;
        $text = $fmt === 'pct' ? rf_pct($v) : ($fmt === 'ratio' ? rf_ratio($v) : rf_money($v));
        $cells .= '<td class="num' . ($v < 0 ? ' neg' : '') . '">' . $text . '</td>';
    }
    return '<tr class="' . e($class) . '"><th scope="row">' . $label . '</th>' . $cells . '</tr>';
}

function rf_year_head(string $title, int $from, int $to): string
{
    $h = '<thead><tr><th scope="col">' . e($title) . '</th>';
    for ($t = $from; $t <= $to; $t++) $h .= '<th scope="col" class="num">Year ' . $t . '</th>';
    return $h . '</tr></thead>';
}

/** The whole results area. $view is 'financed' or 'unfinanced'. */
function render_results(array $inputs, array $all, string $view, string $baseUrl): void
{
    $r = $all[$view];
    $hold = $r['hold'];
    $cf = $r['cash_flows'];
    $s = $r['sale'];
    $m = $r['mip'];
    $acq = $r['acquisition'];
    $financed = $view === 'financed';
    $hasLoan = $all['financed']['acquisition']['loans'] != 0.0;
    ?>
    <section class="results" id="results">
        <div class="results-head">
            <div>
                <h2>Results</h2>
                <p class="muted small"><?= $hold ?>-year hold · calculated with the CCIM DCF Analysis v12.2 model</p>
            </div>
            <?php if ($hasLoan) { ?>
            <nav class="seg" aria-label="Financing">
                <a href="<?= e($baseUrl) ?>#results" class="<?= $financed ? 'is-on' : '' ?>" <?= $financed ? 'aria-current="true"' : '' ?>>With financing</a>
                <a href="<?= e($baseUrl) ?>&amp;view=wof#results" class="<?= $financed ? '' : 'is-on' ?>" <?= $financed ? '' : 'aria-current="true"' ?>>Without financing</a>
            </nav>
            <?php } ?>
        </div>

        <?php foreach ($r['warnings'] as $w) { ?>
            <div class="flash flash-error"><?= e($w) ?></div>
        <?php } ?>

        <dl class="metrics">
            <div><dt>Purchase price</dt><dd><?= rf_money($acq['price']) ?></dd></div>
            <div><dt>Initial investment</dt><dd><?= rf_money($acq['equity']) ?></dd>
                <?php if ($financed && $hasLoan) { ?><span class="muted small">after a <?= rf_money(-$acq['loans']) ?> loan</span><?php } ?></div>
            <div><dt>Year 1 net operating income</dt><dd><?= rf_money($cf['noi'][1]) ?></dd>
                <span class="muted small"><?= rf_pct($m['acq_cap_rate']) ?> cap rate</span></div>
            <div><dt>Sale price, year <?= $hold ?></dt><dd><?= rf_money($s['price'][$hold]) ?></dd></div>
            <div><dt>IRR before tax</dt><dd><?= rf_pct($m['irr_bt']) ?></dd></div>
            <div><dt>IRR after tax</dt><dd><?= rf_pct($m['irr_at']) ?></dd></div>
        </dl>

        <?php render_cash_flow_card($inputs, $r); ?>
        <?php render_sale_card($r); ?>
        <?php render_mip_card($r, $financed); ?>
        <?php if ($hasLoan) render_leverage_card($all['leverage']); ?>
        <?php render_capital_card($r['capital_accumulation'], $hold); ?>
    </section>
    <?php
}

function render_cash_flow_card(array $inputs, array $r): void
{
    $hold = $r['hold'];
    $cf = $r['cash_flows'];
    $last = $hold + 1;
    $lines = array_filter($r['expense_lines'], static fn($row) => array_sum(array_map('abs', $row)) > 0);
    $hasPP = array_sum($cf['cost_recovery_pp']) != 0.0;
    $has2nd = array_sum($cf['interest_2']) != 0.0;
    ?>
    <div class="card">
        <div class="card-head"><div><h3>Operating income</h3>
            <p class="muted small" style="margin:4px 0 0">Year <?= $last ?> is the year after the sale; its income sets a cap-rate sale price.</p></div></div>
        <div class="table-wrap">
            <table class="results-table">
                <?= rf_year_head('', 1, $last) ?>
                <tbody>
                    <?= rf_year_row('Potential rental income', $cf['pri'], 1, $last) ?>
                    <?= rf_year_row('Less: vacancy &amp; credit losses', $cf['vacancy'], 1, $last) ?>
                    <?= rf_year_row('Effective rental income', $cf['eri'], 1, $last, 'subtotal') ?>
                    <?= rf_year_row('Plus: other income', $cf['other_income'], 1, $last) ?>
                    <?= rf_year_row('Gross operating income', $cf['goi'], 1, $last, 'subtotal') ?>
                    <?php foreach ($lines as $key => $row) {
                        echo rf_year_row('<span class="indent">' . e(expense_line_label($inputs, $key)) . '</span>', $row, 1, $last, 'detail');
                    } ?>
                    <?= rf_year_row('Less: operating expenses', $cf['opex'], 1, $last) ?>
                    <?= rf_year_row('Net operating income', $cf['noi'], 1, $last, 'total') ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div><h3>Taxable income and cash flow</h3></div></div>
        <div class="table-wrap">
            <table class="results-table">
                <?= rf_year_head('Taxable income', 1, $hold) ?>
                <tbody>
                    <?= rf_year_row('Net operating income', $cf['noi'], 1, $hold) ?>
                    <?php if ($r['financed']) { ?>
                    <?= rf_year_row('Less: interest, 1st mortgage', $cf['interest_1'], 1, $hold) ?>
                    <?php if ($has2nd) echo rf_year_row('Less: interest, 2nd mortgage', $cf['interest_2'], 1, $hold); ?>
                    <?php } ?>
                    <?= rf_year_row('Less: cost recovery, improvements', $cf['cost_recovery'], 1, $hold) ?>
                    <?php if ($hasPP) echo rf_year_row('Cost recovery, personal property', $cf['cost_recovery_pp'], 1, $hold); ?>
                    <?php if ($r['financed']) echo rf_year_row('Less: loan costs amortized', $cf['loan_cost_amort'], 1, $hold); ?>
                    <?= rf_year_row('Ordinary taxable income', $cf['taxable_income'], 1, $hold, 'subtotal') ?>
                    <?= rf_year_row('Tax liability (savings)', $cf['tax'], 1, $hold) ?>
                </tbody>
                <tbody class="section-break">
                    <tr class="group-head"><th scope="rowgroup" colspan="<?= $hold + 1 ?>">Cash flow</th></tr>
                    <?= rf_year_row('Net operating income', $cf['noi_held'], 1, $hold) ?>
                    <?php if ($r['financed']) echo rf_year_row('Less: annual debt service', $cf['debt_service'], 1, $hold); ?>
                    <?= rf_year_row('Cash flow before taxes', $cf['cfbt'], 1, $hold, 'subtotal') ?>
                    <?= rf_year_row('Less: tax liability (savings)', $cf['tax'], 1, $hold) ?>
                    <?= rf_year_row('Cash flow after taxes', $cf['cfat'], 1, $hold, 'total') ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

function render_sale_card(array $r): void
{
    $t = $r['hold'];
    $s = $r['sale'];
    $row = static function (string $label, ?float $v, string $class = '') {
        echo '<tr class="' . $class . '"><th scope="row">' . $label . '</th><td class="num' . ($v < 0 ? ' neg' : '') . '">' . rf_money($v) . '</td></tr>';
    };
    ?>
    <div class="card">
        <div class="card-head"><div><h3>Sale at the end of year <?= $t ?></h3></div></div>
        <div class="sale-grid">
            <table class="results-table compact">
                <tbody>
                    <tr class="group-head"><th scope="rowgroup" colspan="2">Sale proceeds</th></tr>
                    <?php
                    $row('Sale price', $s['price'][$t]);
                    $row('Less: cost of sale', $s['cost_of_sale'][$t]);
                    if ($r['financed']) $row('Less: mortgage balance', -$s['balance'][$t]);
                    $row('Sale proceeds before tax', $s['proceeds_bt'][$t], 'subtotal');
                    $row('Less: tax (savings) on ordinary income', $s['tax_ordinary'][$t]);
                    $row('Less: tax on cost recovery recapture', $s['tax_recapture'][$t]);
                    $row('Less: tax on capital gain', $s['tax_capital_gain'][$t]);
                    $row('Sale proceeds after tax', $s['proceeds_at'][$t], 'total');
                    ?>
                </tbody>
            </table>
            <table class="results-table compact">
                <tbody>
                    <tr class="group-head"><th scope="rowgroup" colspan="2">Gain on sale</th></tr>
                    <?php
                    $row('Basis at acquisition', $s['basis']);
                    $row('Less: cost recovery taken', $s['cost_recovery'][$t]);
                    $row('Adjusted basis at sale', $s['adjusted_basis'][$t], 'subtotal');
                    $row('Sale price less cost of sale', $s['price'][$t] + $s['cost_of_sale'][$t]);
                    $row('Gain or (loss)', $s['gain'][$t], 'subtotal');
                    $row('Cost recovery recapture', $s['recapture'][$t]);
                    $row('Capital gain from appreciation', $s['capital_gain'][$t]);
                    if ($r['financed']) $row('Unamortized loan costs', $s['unamortized_loan_costs'][$t]);
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

function render_mip_card(array $r, bool $financed): void
{
    $m = $r['mip'];
    $hold = $r['hold'];
    $npv = static function (float $rate, float $value): string {
        return $rate == 0.0
            ? '<span class="muted small">Add a discount rate in step 4</span>'
            : rf_money($value) . ' <span class="muted small">at ' . rf_pct($rate) . '</span>';
    };
    ?>
    <div class="card">
        <div class="card-head"><div><h3>Measures of investment performance</h3></div></div>
        <dl class="details">
            <div><dt>IRR before tax</dt><dd><?= rf_pct($m['irr_bt']) ?></dd></div>
            <div><dt>IRR after tax</dt><dd><?= rf_pct($m['irr_at']) ?></dd></div>
            <div><dt>NPV before tax</dt><dd><?= $npv($m['npv_rate_bt'], $m['npv_bt']) ?></dd></div>
            <div><dt>NPV after tax</dt><dd><?= $npv($m['npv_rate_at'], $m['npv_at']) ?></dd></div>
            <div><dt>Acquisition cap rate</dt><dd><?= rf_pct($m['acq_cap_rate']) ?></dd></div>
            <div><dt>Gross rent multiplier</dt><dd><?= rf_ratio($m['grm']) ?></dd></div>
            <div><dt>Effective tax rate</dt><dd><?= rf_pct($m['effective_tax_rate']) ?></dd></div>
        </dl>
        <div class="table-wrap">
            <table class="results-table">
                <?= rf_year_head('Ratios', 1, $hold) ?>
                <tbody>
                    <?= rf_year_row('Value at the acquisition cap rate', $m['value'], 1, $hold) ?>
                    <?php if ($financed) { ?>
                    <?= rf_year_row('Loan balance', $m['loan_balance'], 1, $hold) ?>
                    <?= rf_year_row('Loan to value', $m['ltv'], 1, $hold, '', 'pct') ?>
                    <?= rf_year_row('Debt service coverage ratio', $m['dscr'], 1, $hold, '', 'ratio') ?>
                    <?php } ?>
                    <?= rf_year_row('Return on asset', $m['roa'], 1, $hold, '', 'pct') ?>
                    <?= rf_year_row('Before-tax cash on cash', $m['coc_bt'], 1, $hold, '', 'pct') ?>
                    <?= rf_year_row('After-tax cash on cash', $m['coc_at'], 1, $hold, '', 'pct') ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

function render_leverage_card(array $lev): void
{
    ?>
    <div class="card">
        <div class="card-head"><div><h3>Effect of financing</h3>
            <p class="muted small" style="margin:4px 0 0">Yields without a loan (all cash) compared with the financing entered.</p></div></div>
        <div class="table-wrap">
            <table class="results-table">
                <thead><tr><th scope="col"></th><th scope="col" class="num">Without financing</th><th scope="col" class="num">With financing</th><th scope="col" class="num">Yield increase</th></tr></thead>
                <tbody>
                <?php foreach (['bt' => 'Before-tax IRR', 'at' => 'After-tax IRR'] as $k => $label) { $l = $lev[$k]; ?>
                    <tr><th scope="row"><?= $label ?></th>
                        <td class="num"><?= rf_pct($l['unleveraged']) ?></td>
                        <td class="num"><?= rf_pct($l['leveraged']) ?></td>
                        <td class="num<?= ($l['increase'] ?? 0) < 0 ? ' neg' : '' ?>"><?= rf_pct($l['increase']) ?></td></tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

function render_capital_card(?array $ca, int $hold): void
{
    ?>
    <div class="card">
        <div class="card-head"><div><h3>Capital accumulation</h3>
            <p class="muted small" style="margin:4px 0 0">After-tax cash flows reinvested at the reinvestment rates, with later shortfalls set aside at the safe rate.</p></div></div>
        <?php if ($ca === null) { ?>
            <div class="card-body"><p class="muted small" style="margin:0">Fill in step 7 to see capital accumulation.</p></div>
        <?php return; } ?>
        <?php if ($ca['summary']['external']['invested'] < 0) { ?>
            <div class="card-body" style="padding-bottom:0"><div class="flash flash-error" style="margin:0">The capital to invest (step 7) is less than the initial investment of <?= rf_money($ca['summary']['real_estate']['invested']) ?>, so the "invested elsewhere" amount is negative.</div></div>
        <?php } ?>
        <div class="table-wrap">
            <table class="results-table">
                <thead><tr><th scope="col"></th><th scope="col" class="num">Invested</th><th scope="col" class="num">Rate</th><th scope="col" class="num">Value at year <?= $hold ?></th></tr></thead>
                <tbody>
                <?php foreach (['real_estate' => 'Real estate (capital growth rate)', 'external' => 'Capital invested elsewhere', 'total' => 'Total'] as $k => $label) {
                    $x = $ca['summary'][$k]; ?>
                    <tr class="<?= $k === 'total' ? 'total' : '' ?>"><th scope="row"><?= $label ?></th>
                        <td class="num"><?= rf_money($x['invested']) ?></td>
                        <td class="num"><?= rf_pct($x['rate']) ?></td>
                        <td class="num"><?= rf_money($x['value']) ?></td></tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <div class="table-wrap">
            <table class="results-table">
                <?= rf_year_head('By year', 0, $hold) ?>
                <tbody>
                    <?= rf_year_row('Cash flow after tax (sale in year ' . $hold . ')', $ca['flows'], 0, $hold) ?>
                    <?= rf_year_row('Accumulated value', $ca['accumulated'], 0, $hold) ?>
                    <?= rf_year_row('Reinvestment rate', $ca['rate'], 0, $hold, '', 'pct') ?>
                </tbody>
            </table>
        </div>
        <p class="muted small" style="padding:0 24px">After-tax IRR <?= rf_pct($ca['irr']) ?> · capital growth rate <?= rf_pct($ca['cgr']) ?>
            on <?= rf_money(-$ca['cgr_flows'][0]) ?> invested (the initial investment plus anything set aside at the safe rate for later shortfalls)</p>
    </div>
    <?php
}
