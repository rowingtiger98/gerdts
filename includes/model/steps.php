<?php
/**
 * includes/model/steps.php
 *
 * The fields of each evaluation form step (evaluation_edit.php). Labels follow
 * the CCIM workbook's Input Sheets so people who know the spreadsheet feel at home.
 */

function render_model_step(int $step, array $inputs): void
{
    switch (MODEL_STEPS[$step]['key']) {
        case 'property':  render_step_property($inputs); break;
        case 'purchase':  render_step_purchase($inputs); break;
        case 'financing': render_step_financing($inputs); break;
        case 'sale':      render_step_sale($inputs); break;
        case 'income':    render_step_income($inputs); break;
        case 'expenses':  render_step_expenses($inputs); break;
        case 'capital':   render_step_capital($inputs); break;
    }
}

/* ---------- 1. Property ---------- */

function render_step_property(array $in): void
{
    $p = $in['property'];
    $types = '';
    $selected = form_choice('property[property_type]', $p['property_type']);
    foreach (PROPERTY_TYPES as $class => $list) {
        $types .= '<optgroup label="' . e($class) . '">' . select_options($list, $selected) . '</optgroup>';
    }
    ?>
    <div class="form-grid">
        <?= f_text('property[name]', 'Name', $p['name'], ['required' => true, 'maxlength' => 128, 'full' => true,
                   'hint' => 'Whatever helps you recognize it, such as "Elm St fourplex".']) ?>
        <?= f_text('property[street]', 'Street address', $p['street'], ['optional' => true, 'maxlength' => 255, 'full' => true, 'autocomplete' => 'off']) ?>
        <?= f_text('property[city]', 'City', $p['city'], ['maxlength' => 96, 'autocomplete' => 'off']) ?>
        <div class="form-grid tight">
            <?= f_text('property[state]', 'State', $p['state'], ['maxlength' => 32, 'autocomplete' => 'off']) ?>
            <?= f_text('property[zip]', 'ZIP', $p['zip'], ['maxlength' => 16, 'autocomplete' => 'off']) ?>
        </div>
        <?= f_select('property[property_type]', 'Type of property', [], $p['property_type'], ['options_html' => '<option value="">Choose…</option>' . $types]) ?>
        <?= f_text('property[prepared_by]', 'Prepared by', $p['prepared_by'], ['maxlength' => 128]) ?>
        <?= f_text('property[purpose]', 'Purpose of analysis', $p['purpose'], ['maxlength' => 255, 'full' => true, 'optional' => true,
                   'hint' => 'For example: purchase decision, refinance, or comparing two properties.']) ?>
        <?= f_number('property[hold_years]', 'Anticipated holding period', $p['hold_years'], 'years', ['hint' => '1 to 10 years. The income and expense tables show this many years plus one.']) ?>
        <?= f_number('property[size]', 'Size', $p['size'], 'num', ['hint' => 'Square feet or number of units. Used by every "per SF or per unit" amount.']) ?>
    </div>
    <?php
}

/* ---------- 2. Purchase & tax basis ---------- */

function render_step_purchase(array $in): void
{
    $p = $in['property'];
    ?>
    <h3 class="form-section">Purchase</h3>
    <div class="form-grid">
        <?= f_method_amount('property[acquisition_price]', 'Acquisition price', PRICE_METHODS, $p['acquisition_price'],
            ['hint' => 'By capitalization rate, the price is Year 1 net operating income divided by the rate, rounded to the nearest $1,000.']) ?>
        <?= f_method_amount('property[acquisition_costs]', 'Acquisition costs', ACQ_COST_METHODS, $p['acquisition_costs']) ?>
    </div>

    <h3 class="form-section">How the basis is split</h3>
    <p class="muted small">The acquisition basis (price plus acquisition costs) is divided between land, improvements and personal property. Only improvements and personal property are depreciated.</p>
    <div class="form-grid">
        <?= f_method_amount('property[land]', 'Value of land', BASIS_METHODS, $p['land']) ?>
        <?= f_method_amount('property[improvements]', 'Value of improvements', BASIS_METHODS, $p['improvements']) ?>
        <?= f_method_amount('property[personal_property]', 'Value of personal property', BASIS_METHODS, $p['personal_property']) ?>
    </div>

    <h3 class="form-section">Useful life</h3>
    <div class="form-grid">
        <?= f_select('property[improvements_class]', 'Improvements', IMPROVEMENT_CLASSES, $p['improvements_class'], ['placeholder' => true,
            'hint' => 'Residential rental property is depreciated over 27.5 years; everything else over 39.']) ?>
        <?= f_number('property[personal_property_life]', 'Personal property', $p['personal_property_life'], 'years') ?>
    </div>
    <?php
}

/* ---------- 3. Financing ---------- */

function render_step_financing(array $in): void
{
    $f = $in['financing'];
    $l = $f['loans'];
    $n0 = 'financing[loans][0]';
    $n1 = 'financing[loans][1]';
    $row = function (string $label, string $field, string $unit, string $hint = '', string $show_when = '', bool $first_only = false) use ($l, $n0, $n1): string {
        $a = "{$n0}[$field]";
        $b = "{$n1}[$field]";
        return '<tr' . ($show_when !== '' ? ' data-show-when="' . e($show_when) . '"' : '') . '>'
             . '<th scope="row">' . e($label) . ($hint !== '' ? '<span class="cell-sub">' . e($hint) . '</span>' : '') . '</th>'
             . '<td>' . unit_input($a, form_value($a, $l[0][$field], $unit), $unit, ['aria-label' => $label . ', 1st mortgage']) . form_error($a) . '</td>'
             . '<td>' . ($first_only ? '<span class="muted small">1st mortgage only</span>'
                       : unit_input($b, form_value($b, $l[1][$field], $unit), $unit, ['aria-label' => $label . ', 2nd mortgage']) . form_error($b)) . '</td>'
             . '</tr>';
    };
    $ppy = function (string $n, $value): string {
        return '<select name="' . e("{$n}[payments_per_year]") . '" aria-label="Payments per year">' . select_options(PAYMENTS_PER_YEAR, form_choice("{$n}[payments_per_year]", $value)) . '</select>';
    };
    ?>
    <div class="form-grid">
        <?= f_select('financing[loan_amount_method]', 'How the 1st mortgage is sized', method_labels(LOAN_AMOUNT_METHODS), $f['loan_amount_method'],
            ['hint' => 'By debt coverage, the loan is the most Year 1 net operating income can support at the minimum ratio, rounded down to the nearest $1,000. The 2nd mortgage is always a dollar amount.']) ?>
        <?= f_select('financing[loan_costs_method]', 'Loan costs are entered as', method_labels(LOAN_COST_METHODS), $f['loan_costs_method'],
            ['attrs' => ' data-units="' . e(json_encode(method_units(LOAN_COST_METHODS))) . '"']) ?>
    </div>
    <div class="table-wrap form-table-wrap">
        <table class="form-table">
            <thead><tr><th></th><th>1st mortgage</th><th>2nd mortgage</th></tr></thead>
            <tbody>
                <?= $row('Loan amount', 'amount', 'money', 'Used for the 1st mortgage when it\'s sized by dollar amount') ?>
                <?= $row('Maximum loan to value', 'max_ltv', 'pct', '', 'financing[loan_amount_method]=ltv,min_ltv_dscr', true) ?>
                <?= $row('Minimum debt service coverage', 'min_dscr', 'ratio', 'For example 1.25', 'financing[loan_amount_method]=dscr,min_ltv_dscr', true) ?>
                <?= $row('Interest rate', 'rate', 'pct') ?>
                <?= $row('Amortization period', 'amortization_years', 'years') ?>
                <?= $row('Loan term', 'term_years', 'years', 'A term shorter than the amortization means a balloon payment') ?>
                <tr>
                    <th scope="row">Payments per year</th>
                    <td><?= $ppy($n0, $l[0]['payments_per_year']) ?></td>
                    <td><?= $ppy($n1, $l[1]['payments_per_year']) ?></td>
                </tr>
                <?php
                $cells = [];
                $costUnit = LOAN_COST_METHODS[form_choice('financing[loan_costs_method]', $f['loan_costs_method'])][1] ?? 'pct';
                foreach ([0 => $n0, 1 => $n1] as $i => $n) {
                    $cells[$i] = unit_input("{$n}[costs]", form_value("{$n}[costs]", $l[$i]['costs'], $costUnit), $costUnit,
                        ['aria-label' => 'Loan costs, ' . ($i ? '2nd' : '1st') . ' mortgage', 'data-unit-follows' => form_id('financing[loan_costs_method]')]) . form_error("{$n}[costs]");
                }
                ?>
                <tr>
                    <th scope="row">Loan costs</th>
                    <td><?= $cells[0] ?></td>
                    <td><?= $cells[1] ?></td>
                </tr>
            </tbody>
        </table>
    </div>
    <p class="muted small">Leave the 2nd mortgage blank if there isn't one.</p>
    <?php
}

/* ---------- 4. Taxes & sale ---------- */

function render_step_sale(array $in): void
{
    $v = $in['investor'];
    ?>
    <h3 class="form-section">Your tax rates</h3>
    <div class="form-grid three">
        <?= f_number('investor[tax_ordinary]', 'Ordinary income', $v['tax_ordinary'], 'pct', ['hint' => 'Marginal rate']) ?>
        <?= f_number('investor[tax_capital_gains]', 'Capital gains', $v['tax_capital_gains'], 'pct') ?>
        <?= f_number('investor[tax_recapture]', 'Cost recovery recapture', $v['tax_recapture'], 'pct') ?>
    </div>

    <h3 class="form-section">Sale at the end of the holding period</h3>
    <div class="form-grid">
        <?= f_method_amount('investor[disposition_price]', 'Disposition price', DISPOSITION_PRICE_METHODS, $v['disposition_price'],
            ['hint' => 'By cap rate, the price is the net operating income of the year after the sale divided by the rate. By growth rate, the acquisition price grows at the rate each year. Rounded to the nearest $1,000.']) ?>
        <?= f_method_amount('investor[disposition_cost]', 'Cost of sale', DISPOSITION_COST_METHODS, $v['disposition_cost']) ?>
    </div>

    <h3 class="form-section">Discount rates for net present value</h3>
    <div class="form-grid">
        <?= f_number('investor[npv_rate_bt]', 'Before tax', $v['npv_rate_bt'], 'pct', ['hint' => 'Your required return before tax. Optional.']) ?>
        <?= f_number('investor[npv_rate_at]', 'After tax', $v['npv_rate_at'], 'pct', ['hint' => 'Your required return after tax. Optional.']) ?>
    </div>
    <?php
}

/* ---------- 5. Income & vacancy ---------- */

function render_step_income(array $in): void
{
    $years = model_year_count($in);
    $inc = $in['income'];
    $priMethod   = form_choice('income[pri][method]', $inc['pri']['method']) ?: 'yr1_pct';
    $otherMethod = form_choice('income[other][method]', $inc['other']['method']) ?: 'yr1_pct';
    ?>
    <p class="muted small">Showing <?= $years ?> years: the <?= $years - 1 ?>-year holding period plus the year after, whose income sets a cap-rate sale price. With an "annual % changes" method, Year 1 is an amount and later years are the % change from the year before.</p>
    <div class="table-wrap form-table-wrap">
        <table class="form-table year-table">
            <thead><tr><th class="row-head">Income</th><?= year_header_cells($years) ?></tr></thead>
            <tbody>
                <tr>
                    <th scope="row" class="row-head">
                        Potential rental income
                        <?= year_method_select('income[pri][method]', PRI_METHODS, $priMethod, 'Potential rental income method') ?>
                    </th>
                    <?= year_cells('income[pri][values]', $inc['pri']['values'], $years, $priMethod, form_id('income[pri][method]')) ?>
                </tr>
                <tr>
                    <th scope="row" class="row-head">
                        Other income (collectable)
                        <?= year_method_select('income[other][method]', OTHER_METHODS, $otherMethod, 'Other income method') ?>
                    </th>
                    <?= year_cells('income[other][values]', $inc['other']['values'], $years, $otherMethod, form_id('income[other][method]')) ?>
                </tr>
                <tr>
                    <th scope="row" class="row-head">Vacancy &amp; credit loss<span class="cell-sub">% of potential rental income</span></th>
                    <?= year_cells('income[vacancy]', $inc['vacancy'], $years, 'pct_goi', '', 'pct') ?>
                </tr>
            </tbody>
        </table>
    </div>
    <?php
}

/* ---------- 6. Operating expenses ---------- */

function render_step_expenses(array $in): void
{
    $years = model_year_count($in);
    $ex = $in['expenses'];
    $method = form_choice('expenses[method]', $ex['method']) ?: 'pct_goi';
    $totalChoices = EXPENSE_TOTAL_METHODS;
    foreach (EXPENSE_LINE_METHODS as $k) {
        $totalChoices[$k] = YEAR_METHODS[$k][0];
    }
    $totalUnits = ['itemized' => ['money', 'money']];
    foreach (EXPENSE_LINE_METHODS as $k) {
        $totalUnits[$k] = [YEAR_METHODS[$k][1], YEAR_METHODS[$k][2]];
    }
    $notItemized = implode(',', EXPENSE_LINE_METHODS);
    ?>
    <div class="form-grid">
        <div class="field full">
            <label for="<?= form_id('expenses[method]') ?>">How operating expenses are entered</label>
            <select class="year-method" id="<?= form_id('expenses[method]') ?>" name="expenses[method]" data-year-units="<?= e(json_encode($totalUnits)) ?>">
                <?= select_options($totalChoices, $method) ?>
            </select>
            <p class="hint">"Itemized Sum" lists each expense on its own line, each with its own method. The other choices enter one total.</p>
        </div>
    </div>

    <div class="table-wrap form-table-wrap" data-show-when="expenses[method]=<?= e($notItemized) ?>">
        <table class="form-table year-table">
            <thead><tr><th class="row-head">Expenses</th><?= year_header_cells($years) ?></tr></thead>
            <tbody>
                <tr>
                    <th scope="row" class="row-head">Total operating expenses</th>
                    <?= year_cells('expenses[total][values]', $ex['total']['values'], $years, $method === 'itemized' ? 'per_year' : $method, form_id('expenses[method]')) ?>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="table-wrap form-table-wrap" data-show-when="expenses[method]=itemized">
        <table class="form-table year-table expense-lines">
            <thead><tr><th class="row-head">Expense</th><?= year_header_cells($years) ?></tr></thead>
            <tbody>
            <?php foreach (EXPENSE_LINES as $key => $label) {
                $n = "expenses[lines][$key]";
                $line = $ex['lines'][$key];
                $lm = form_choice("{$n}[method]", $line['method']) ?: 'yr1_pct';
                $renamable = in_array($key, RENAMABLE_EXPENSE_LINES, true);
            ?>
                <tr>
                    <th scope="row" class="row-head">
                        <?php if ($renamable) { ?>
                            <input type="text" class="line-label" name="<?= e("{$n}[label]") ?>" value="<?= e(form_value("{$n}[label]", expense_line_label($in, $key))) ?>"
                                   maxlength="<?= EXPENSE_LABEL_MAX ?>" aria-label="Name of this expense line" title="Click to rename">
                        <?php } else { ?>
                            <?= e($label) ?>
                        <?php } ?>
                        <?= year_method_select("{$n}[method]", EXPENSE_LINE_METHODS, $lm, $label . ' method') ?>
                    </th>
                    <?= year_cells("{$n}[values]", $line['values'], $years, $lm, form_id("{$n}[method]")) ?>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <p class="muted small">The three "Other" lines can be renamed: click the name and type.</p>
    <?php
}

/* ---------- 7. Capital accumulation ---------- */

function render_step_capital(array $in): void
{
    $c = $in['capital_accumulation'];
    $t = $c['reinvest_tiers'];
    $tierTo0 = form_value('capital_accumulation[reinvest_tiers][0][to]', $t[0]['to'], 'money');
    ?>
    <p class="muted small">Used by the Capital Accumulation analysis: how cash coming out of the property is reinvested, with different rates for different balances, compared against a safe rate.</p>
    <div class="form-grid">
        <?= f_number('capital_accumulation[capital_to_invest]', 'Capital to invest', $c['capital_to_invest'], 'money') ?>
        <?= f_number('capital_accumulation[safe_rate]', 'Safe rate', $c['safe_rate'], 'pct') ?>
    </div>
    <h3 class="form-section">Reinvestment rates (after tax)</h3>
    <p class="muted small">Enter both ceilings and all three rates. The rates can all be the same.</p>
    <div class="table-wrap form-table-wrap">
        <table class="form-table">
            <thead><tr><th>From</th><th>To</th><th>Reinvestment rate</th></tr></thead>
            <tbody>
                <tr>
                    <td class="muted">$0</td>
                    <td><?= unit_input('capital_accumulation[reinvest_tiers][0][to]', $tierTo0, 'money', ['aria-label' => 'Tier 1 up to']) ?><?= form_error('capital_accumulation[reinvest_tiers][0][to]') ?></td>
                    <td><?= unit_input('capital_accumulation[reinvest_tiers][0][rate]', form_value('capital_accumulation[reinvest_tiers][0][rate]', $t[0]['rate'], 'pct'), 'pct', ['aria-label' => 'Tier 1 rate']) ?><?= form_error('capital_accumulation[reinvest_tiers][0][rate]') ?></td>
                </tr>
                <tr>
                    <td class="muted">End of tier 1</td>
                    <td><?= unit_input('capital_accumulation[reinvest_tiers][1][to]', form_value('capital_accumulation[reinvest_tiers][1][to]', $t[1]['to'], 'money'), 'money', ['aria-label' => 'Tier 2 up to']) ?><?= form_error('capital_accumulation[reinvest_tiers][1][to]') ?></td>
                    <td><?= unit_input('capital_accumulation[reinvest_tiers][1][rate]', form_value('capital_accumulation[reinvest_tiers][1][rate]', $t[1]['rate'], 'pct'), 'pct', ['aria-label' => 'Tier 2 rate']) ?><?= form_error('capital_accumulation[reinvest_tiers][1][rate]') ?></td>
                </tr>
                <tr>
                    <td class="muted">End of tier 2</td>
                    <td class="muted">and above</td>
                    <td><?= unit_input('capital_accumulation[reinvest_above_rate]', form_value('capital_accumulation[reinvest_above_rate]', $c['reinvest_above_rate'], 'pct'), 'pct', ['aria-label' => 'Rate above tier 2']) ?><?= form_error('capital_accumulation[reinvest_above_rate]') ?></td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php
}

/* ---------- Summaries for the evaluation page ---------- */

/** "$1,250,000" (or "—"). */
function fmt_money($n): string
{
    return $n === null || $n === '' ? '—' : '$' . number_format((float)$n);
}

/** "8%" (or "—"). */
function fmt_pct($n): string
{
    return $n === null || $n === '' ? '—' : model_fmt_plain((float)$n) . '%';
}

/** A method + amount as text, e.g. "Cap rate 7.5%" or "$1,250,000". */
function fmt_method_amount(array $value, array $methods): string
{
    $m = $methods[$value['method']] ?? null;
    if ($m === null || $value['amount'] === null) {
        return '—';
    }
    $amount = $m[1] === 'pct' ? fmt_pct($value['amount']) : fmt_money($value['amount']);
    return $m[1] === 'pct' ? $m[0] . ' ' . $amount : $amount;
}

/** One line describing a finished step. */
function model_step_summary(int $step, array $in): string
{
    $p = $in['property'];
    switch (MODEL_STEPS[$step]['key']) {
    case 'property':
        $type = property_type_info($p['property_type']);
        return implode(' · ', array_filter([
            $type['label'] ?? '',
            $p['hold_years'] ? $p['hold_years'] . '-year hold' : '',
            $p['size'] ? number_format((float)$p['size']) . ' SF/units' : '',
        ]));
    case 'purchase':
        return 'Price: ' . fmt_method_amount($p['acquisition_price'], PRICE_METHODS)
             . ' · costs: ' . fmt_method_amount($p['acquisition_costs'], ACQ_COST_METHODS);
    case 'financing':
        $l = $in['financing']['loans'];
        $first = LOAN_AMOUNT_METHODS[$in['financing']['loan_amount_method']][0] ?? '';
        $txt = '1st: ' . ($in['financing']['loan_amount_method'] === 'dollar' ? fmt_money($l[0]['amount']) : $first)
             . ($l[0]['rate'] !== null ? ' at ' . fmt_pct($l[0]['rate']) : '');
        return $txt . ($l[1]['amount'] ? ' · 2nd: ' . fmt_money($l[1]['amount']) : '');
    case 'sale':
        $v = $in['investor'];
        return 'Tax ' . fmt_pct($v['tax_ordinary']) . ' ordinary · sale by ' . strtolower(DISPOSITION_PRICE_METHODS[$v['disposition_price']['method']][0] ?? '—');
    case 'income':
        $pri = $in['income']['pri'];
        return 'Year 1 rental income: ' . ($pri['method'] === 'yr1_unit_pct' ? fmt_money($pri['values'][0]) . ' per SF/unit' : fmt_money($pri['values'][0]))
             . ' · vacancy ' . fmt_pct($in['income']['vacancy'][0]);
    case 'expenses':
        $m = $in['expenses']['method'];
        if ($m === 'itemized') {
            $used = 0;
            foreach ($in['expenses']['lines'] as $line) {
                if (array_filter($line['values'], fn($v) => $v !== null && (float)$v != 0)) { $used++; }
            }
            return 'Itemized: ' . $used . ' line' . ($used === 1 ? '' : 's') . ' with amounts';
        }
        $v = $in['expenses']['total']['values'][0];
        return YEAR_METHODS[$m][0] . ': Year 1 ' . (YEAR_METHODS[$m][1] === 'pct' ? fmt_pct($v) : fmt_money($v));
    case 'capital':
        $c = $in['capital_accumulation'];
        return 'Capital ' . fmt_money($c['capital_to_invest']) . ' · safe rate ' . fmt_pct($c['safe_rate']);
    }
    return '';
}
