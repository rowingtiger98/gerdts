<?php
/**
 * includes/model/inputs.php
 *
 * The CCIM DCF Analysis inputs (workbook tab "Input Sheets"): the choices each
 * dropdown offers, the default values of a new evaluation, the seven form steps,
 * and reading each step's posted form back into the inputs array.
 *
 * The full field-by-field map, with workbook cells, is docs/model/inputs.md.
 * Percent fields are always stored as the percent number (8 means 8%); the
 * calculation layer converts to whatever each workbook formula expects.
 */

const MODEL_VERSION = 'ccim-dcf-12.2-rjg';
const MODEL_YEARS   = 11;   // workbook columns E..O: up to 10 years held + the year after
const MODEL_MAX_HOLD = 10;

const CCIM_NOTICE = 'Reprinted with permission of the CCIM Institute. CCIM DCF Analysis V 12.2 © Copyright 2016 by the CCIM Institute. All rights reserved.';

/*
 * Dropdown choices. Each is key => [label (as in the workbook), unit of the amount it goes with].
 * Units: money ($), pct (percent), unit_money ($ per SF/unit).
 */
const BASIS_METHODS = [
    'pct_basis' => ['Percent of Acquisition Basis', 'pct'],
    'assessed'  => ['Assessed Dollar Amount', 'money'],
    'actual'    => ['Actual Dollar Amount', 'money'],
];
const PRICE_METHODS = [
    'cap_rate' => ['Capitalization Rate', 'pct'],
    'actual'   => ['Actual Dollar Amount', 'money'],
];
const ACQ_COST_METHODS = [
    'pct_price' => ['Percent of Acquisition Price', 'pct'],
    'actual'    => ['Actual Dollar Amount', 'money'],
];
const LOAN_AMOUNT_METHODS = [
    'dollar'       => ['Dollar Amount', 'money'],
    'ltv'          => ['Loan To Value', 'money'],
    'dscr'         => ['Debt Service Coverage Ratio', 'money'],
    'min_ltv_dscr' => ['Minimum of LTV or DSCR (Rounded Down)', 'money'],
];
const LOAN_COST_METHODS = [
    'pct_loan' => ['Percent of Loan Amount', 'pct'],
    'dollar'   => ['Dollar Amount', 'money'],
];
const DISPOSITION_PRICE_METHODS = [
    'cap_rate' => ['Cap Rate', 'pct'],
    'growth'   => ['Annual Growth Rate', 'pct'],
    'dollar'   => ['Dollar Amount', 'money'],
];
const DISPOSITION_COST_METHODS = [
    'pct_price' => ['Percent of Disposition Price', 'pct'],
    'dollar'    => ['Dollar Amount', 'money'],
];
const IMPROVEMENT_CLASSES = [
    'Residential'     => 'Residential (27.5 years)',
    'Non-Residential' => 'Non-Residential (39 years)',
];
const PAYMENTS_PER_YEAR = [12 => 'Monthly (12)', 4 => 'Quarterly (4)', 3 => 'Every 4 months (3)', 2 => 'Semi-annual (2)', 1 => 'Annual (1)'];

/*
 * Year-row methods (income and expense rows). Units: year 1, then years 2+.
 */
const YEAR_METHODS = [
    'yr1_pct'      => ['Yr 1 total amount & annual % changes',          'money',      'pct'],
    'yr1_unit_pct' => ['Yr 1 per SF or per unit & annual % changes',    'unit_money', 'pct'],
    'per_year'     => ['Total amount per year',                          'money',      'money'],
    'pct_goi'      => ['% of Gross Operating Income',                    'pct',        'pct'],
];
const PRI_METHODS     = ['yr1_pct', 'yr1_unit_pct', 'per_year'];
const OTHER_METHODS   = ['yr1_pct', 'per_year'];
const EXPENSE_LINE_METHODS = ['pct_goi', 'yr1_pct', 'yr1_unit_pct', 'per_year'];
const EXPENSE_TOTAL_METHODS = ['itemized' => 'Itemized Sum'];   // plus every EXPENSE_LINE_METHODS choice

/** The 19 itemized operating expense lines, in workbook order. */
const EXPENSE_LINES = [
    'real_estate_taxes'        => 'Real Estate Taxes',
    'personal_property_taxes'  => 'Personal Property Taxes',
    'property_insurance'       => 'Property Insurance',
    'offsite_management'       => 'Off-Site Management',
    'payroll'                  => 'Payroll',
    'expenses_benefits'        => 'Expenses/Benefits',
    'taxes_workers_comp'       => 'Taxes/Worker\'s Compensation',
    'repairs_maintenance'      => 'Repairs & Maintenance',
    'utilities'                => 'Utilities',
    'accounting_legal'         => 'Accounting & Legal',
    'licenses_permits'         => 'Licenses & Permits',
    'advertising'              => 'Advertising',
    'supplies'                 => 'Supplies',
    'misc_contract_services'   => 'Miscellaneous Contract Services',
    'reserve_roof'             => 'Reserve for Roof Replacement',
    'reserve_building_parking' => 'Reserve for Building & Parking Lot',
    'other_1'                  => 'Other',
    'other_2'                  => 'Other',
    'other_3'                  => 'Other',
];
const RENAMABLE_EXPENSE_LINES = ['other_1', 'other_2', 'other_3'];
const EXPENSE_LABEL_MAX = 48;

/** The form steps, in order. */
const MODEL_STEPS = [
    1 => ['key' => 'property',  'title' => 'Property',              'desc' => 'What it is and how long you\'ll hold it'],
    2 => ['key' => 'purchase',  'title' => 'Purchase & tax basis',  'desc' => 'Price, costs, and how the basis is split'],
    3 => ['key' => 'financing', 'title' => 'Financing',             'desc' => 'First and second mortgage'],
    4 => ['key' => 'sale',      'title' => 'Taxes & sale',          'desc' => 'Your tax rates and the sale at the end'],
    5 => ['key' => 'income',    'title' => 'Income & vacancy',      'desc' => 'Rental income, other income, vacancy'],
    6 => ['key' => 'expenses',  'title' => 'Operating expenses',    'desc' => 'One total or itemized by line'],
    7 => ['key' => 'capital',   'title' => 'Capital accumulation',  'desc' => 'Capital to invest and reinvestment rates'],
];

/* ------------------------------------------------------------------ */
/*  Defaults                                                          */
/* ------------------------------------------------------------------ */

/** Eleven empty year values. */
function model_empty_years(): array
{
    return array_fill(0, MODEL_YEARS, null);
}

/** A new evaluation's inputs. */
function model_default_inputs(array $user): array
{
    $loan = ['amount' => null, 'max_ltv' => null, 'min_dscr' => null, 'rate' => null,
             'amortization_years' => null, 'term_years' => null, 'payments_per_year' => 12, 'costs' => null];

    $lines = [];
    foreach (EXPENSE_LINES as $key => $label) {
        $lines[$key] = ['method' => 'yr1_pct', 'values' => model_empty_years()];
        if (in_array($key, RENAMABLE_EXPENSE_LINES, true)) {
            $lines[$key]['label'] = $label;
        }
    }

    return [
        'model'    => MODEL_VERSION,
        'completed_steps' => [],
        'property' => [
            'name' => '', 'street' => '', 'city' => '', 'state' => '', 'zip' => '',
            'property_type' => '', 'purpose' => '', 'prepared_by' => $user['GD_User_Name'] ?? '',
            'hold_years' => 5, 'size' => null,
            'land'              => ['method' => 'pct_basis', 'amount' => null],
            'improvements'      => ['method' => 'pct_basis', 'amount' => null],
            'personal_property' => ['method' => 'assessed',  'amount' => 0],
            'improvements_class' => '',
            'personal_property_life' => null,
            'acquisition_price' => ['method' => 'actual',    'amount' => null],
            'acquisition_costs' => ['method' => 'pct_price', 'amount' => null],
        ],
        'financing' => [
            'loan_amount_method' => 'dollar',
            'loan_costs_method'  => 'pct_loan',
            'loans' => [$loan, $loan],
        ],
        'investor' => [
            'tax_ordinary' => null, 'tax_capital_gains' => null, 'tax_recapture' => null,
            'disposition_price' => ['method' => 'cap_rate',  'amount' => null],
            'disposition_cost'  => ['method' => 'pct_price', 'amount' => null],
            'npv_rate_bt' => null, 'npv_rate_at' => null,
        ],
        'capital_accumulation' => [
            'capital_to_invest' => null,
            'reinvest_tiers' => [['to' => null, 'rate' => null], ['to' => null, 'rate' => null]],
            'reinvest_above_rate' => null,
            'safe_rate' => null,
        ],
        'income' => [
            'pri'     => ['method' => 'yr1_pct', 'values' => model_empty_years()],
            'other'   => ['method' => 'yr1_pct', 'values' => model_empty_years()],
            'vacancy' => model_empty_years(),
        ],
        'expenses' => [
            // The workbook ships with 40 in every Total Operating Expenses year.
            'method' => 'pct_goi',
            'total'  => ['values' => array_fill(0, MODEL_YEARS, 40)],
            'lines'  => $lines,
        ],
    ];
}

/** Stored inputs filled out with defaults for anything missing (e.g. from an older version). */
function model_load_inputs(?string $json, array $user): array
{
    $defaults = model_default_inputs($user);
    $stored = $json ? json_decode($json, true) : null;
    return is_array($stored) ? array_replace_recursive($defaults, $stored) : $defaults;
}

/** How many year columns to show: the holding period plus the year after. */
function model_year_count(array $inputs): int
{
    $hold = (int)($inputs['property']['hold_years'] ?? 0);
    return max(2, min(MODEL_YEARS, $hold + 1));
}

/** The label of an expense line (a renamed "Other" line keeps its new name). */
function expense_line_label(array $inputs, string $key): string
{
    $label = trim((string)($inputs['expenses']['lines'][$key]['label'] ?? ''));
    return $label !== '' ? $label : EXPENSE_LINES[$key];
}

/* ------------------------------------------------------------------ */
/*  Reading the posted form                                           */
/* ------------------------------------------------------------------ */

/**
 * A typed number, or null when blank. Accepts 1,250,000 / $1,250,000 / 8% /
 * (500) for negative. Returns false when it isn't a number.
 */
function model_parse_number($raw)
{
    if (!is_string($raw) && !is_numeric($raw)) {
        return null;
    }
    $s = trim((string)$raw);
    if ($s === '') {
        return null;
    }
    $negative = false;
    if (preg_match('/^\((.*)\)$/', $s, $m)) {
        $negative = true;
        $s = $m[1];
    }
    $s = str_replace([',', '$', '%', ' '], '', $s);
    if (!is_numeric($s)) {
        return false;
    }
    $n = (float)$s;
    return $negative ? -$n : $n;
}

/**
 * Reads the posted form for $step into $inputs. Returns [$inputs, $errors], where
 * $errors maps field names (as posted) to messages. Fields left blank are saved
 * as blank: an unfinished draft is fine. Numbers that aren't numbers are errors.
 */
function model_apply_step(int $step, array $post, array $inputs): array
{
    $r = new ModelStepReader($post);

    switch (MODEL_STEPS[$step]['key'] ?? '') {
    case 'property':
        $p = &$inputs['property'];
        $p['name']          = $r->text('property[name]', 128, true, 'Give the property a name.');
        $p['street']        = $r->text('property[street]', 255);
        $p['city']          = $r->text('property[city]', 96);
        $p['state']         = $r->text('property[state]', 32);
        $p['zip']           = $r->text('property[zip]', 16);
        $p['property_type'] = $r->choice('property[property_type]', property_type_keys(), true, 'Choose the type of property.');
        $p['purpose']       = $r->text('property[purpose]', 255);
        $p['prepared_by']   = $r->text('property[prepared_by]', 128);
        $p['hold_years']    = $r->number('property[hold_years]', 'int', 1, MODEL_MAX_HOLD, true);
        $p['size']          = $r->number('property[size]', 'num', 0);
        // Residential rental property depreciates over 27.5 years; default the class from the type.
        if ($p['improvements_class'] === '' && $p['property_type'] !== '') {
            $info = property_type_info($p['property_type']);
            $p['improvements_class'] = ($info['class'] ?? '') === 'Residential' ? 'Residential' : 'Non-Residential';
        }
        break;

    case 'purchase':
        $p = &$inputs['property'];
        $p['acquisition_price'] = $r->methodAmount('property[acquisition_price]', PRICE_METHODS);
        $p['acquisition_costs'] = $r->methodAmount('property[acquisition_costs]', ACQ_COST_METHODS);
        $p['land']              = $r->methodAmount('property[land]', BASIS_METHODS);
        $p['improvements']      = $r->methodAmount('property[improvements]', BASIS_METHODS);
        $p['personal_property'] = $r->methodAmount('property[personal_property]', BASIS_METHODS);
        $p['improvements_class'] = $r->choice('property[improvements_class]', array_keys(IMPROVEMENT_CLASSES));
        $p['personal_property_life'] = $r->number('property[personal_property_life]', 'num', 0, 100);
        break;

    case 'financing':
        $f = &$inputs['financing'];
        $f['loan_amount_method'] = $r->choice('financing[loan_amount_method]', array_keys(LOAN_AMOUNT_METHODS)) ?: 'dollar';
        $f['loan_costs_method']  = $r->choice('financing[loan_costs_method]', array_keys(LOAN_COST_METHODS)) ?: 'pct_loan';
        foreach ([0, 1] as $i) {
            $n = "financing[loans][$i]";
            $f['loans'][$i]['amount']             = $r->number("{$n}[amount]", 'num', 0);
            $f['loans'][$i]['max_ltv']            = $r->number("{$n}[max_ltv]", 'num', 0, 100);
            $f['loans'][$i]['min_dscr']           = $r->number("{$n}[min_dscr]", 'num', 0, 10);
            $f['loans'][$i]['rate']               = $r->number("{$n}[rate]", 'num', 0, 100);
            $f['loans'][$i]['amortization_years'] = $r->number("{$n}[amortization_years]", 'int', 0, 50);
            $f['loans'][$i]['term_years']         = $r->number("{$n}[term_years]", 'int', 0, 50);
            $ppy = (int)($post['financing']['loans'][$i]['payments_per_year'] ?? 12);
            $f['loans'][$i]['payments_per_year']  = isset(PAYMENTS_PER_YEAR[$ppy]) ? $ppy : 12;
            $f['loans'][$i]['costs']              = $r->number("{$n}[costs]", 'num', 0);
        }
        break;

    case 'sale':
        $v = &$inputs['investor'];
        $v['tax_ordinary']      = $r->number('investor[tax_ordinary]', 'num', 0, 100);
        $v['tax_capital_gains'] = $r->number('investor[tax_capital_gains]', 'num', 0, 100);
        $v['tax_recapture']     = $r->number('investor[tax_recapture]', 'num', 0, 100);
        $v['disposition_price'] = $r->methodAmount('investor[disposition_price]', DISPOSITION_PRICE_METHODS);
        $v['disposition_cost']  = $r->methodAmount('investor[disposition_cost]', DISPOSITION_COST_METHODS);
        $v['npv_rate_bt']       = $r->number('investor[npv_rate_bt]', 'num', -100, 100);
        $v['npv_rate_at']       = $r->number('investor[npv_rate_at]', 'num', -100, 100);
        break;

    case 'income':
        $years = model_year_count($inputs);
        $in = &$inputs['income'];
        $in['pri']['method']   = $r->choice('income[pri][method]', PRI_METHODS) ?: 'yr1_pct';
        $in['pri']['values']   = $r->years('income[pri][values]', $in['pri']['values'], $years);
        $in['other']['method'] = $r->choice('income[other][method]', OTHER_METHODS) ?: 'yr1_pct';
        $in['other']['values'] = $r->years('income[other][values]', $in['other']['values'], $years);
        $in['vacancy']         = $r->years('income[vacancy]', $in['vacancy'], $years, 0, 100);
        break;

    case 'expenses':
        $years = model_year_count($inputs);
        $ex = &$inputs['expenses'];
        $ex['method'] = $r->choice('expenses[method]', array_merge(array_keys(EXPENSE_TOTAL_METHODS), EXPENSE_LINE_METHODS)) ?: 'pct_goi';
        $ex['total']['values'] = $r->years('expenses[total][values]', $ex['total']['values'], $years);
        foreach (EXPENSE_LINES as $key => $label) {
            $n = "expenses[lines][$key]";
            $ex['lines'][$key]['method'] = $r->choice("{$n}[method]", EXPENSE_LINE_METHODS) ?: 'yr1_pct';
            $ex['lines'][$key]['values'] = $r->years("{$n}[values]", $ex['lines'][$key]['values'], $years);
            if (in_array($key, RENAMABLE_EXPENSE_LINES, true)) {
                $ex['lines'][$key]['label'] = $r->text("{$n}[label]", EXPENSE_LABEL_MAX) ?: $label;
            }
        }
        break;

    case 'capital':
        $c = &$inputs['capital_accumulation'];
        $c['capital_to_invest'] = $r->number('capital_accumulation[capital_to_invest]', 'num', 0);
        foreach ([0, 1] as $i) {
            $c['reinvest_tiers'][$i]['to']   = $r->number("capital_accumulation[reinvest_tiers][$i][to]", 'num', 0);
            $c['reinvest_tiers'][$i]['rate'] = $r->number("capital_accumulation[reinvest_tiers][$i][rate]", 'num', -100, 100);
        }
        $c['reinvest_above_rate'] = $r->number('capital_accumulation[reinvest_above_rate]', 'num', -100, 100);
        $c['safe_rate']           = $r->number('capital_accumulation[safe_rate]', 'num', -100, 100);
        break;
    }

    if (!$r->errors) {
        $done = array_map('intval', $inputs['completed_steps'] ?? []);
        $done[] = $step;
        $done = array_values(array_unique($done));
        sort($done);
        $inputs['completed_steps'] = $done;
    }
    $inputs['model'] = MODEL_VERSION;
    return [$inputs, $r->errors];
}

/** Every property-type key from PROPERTY_TYPES. */
function property_type_keys(): array
{
    $keys = [];
    foreach (PROPERTY_TYPES as $types) {
        $keys = array_merge($keys, array_keys($types));
    }
    return $keys;
}

/**
 * Reads fields by their posted names ("a[b][c]") and collects errors under the
 * same names, so the form can show each message next to its field.
 */
final class ModelStepReader
{
    public array $errors = [];
    private array $post;

    public function __construct(array $post)
    {
        $this->post = $post;
    }

    /** The posted value at a bracketed name, e.g. "property[land][amount]". */
    public function raw(string $name)
    {
        $parts = preg_split('/[\[\]]+/', $name, -1, PREG_SPLIT_NO_EMPTY);
        $value = $this->post;
        foreach ($parts as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return null;
            }
            $value = $value[$part];
        }
        return $value;
    }

    public function text(string $name, int $max, bool $required = false, string $message = 'This is required.'): string
    {
        $value = $this->raw($name);
        $value = is_string($value) ? trim(preg_replace('/\s+/u', ' ', $value) ?? '') : '';
        if ($required && $value === '') {
            $this->errors[$name] = $message;
        } elseif (mb_strlen($value) > $max) {
            $this->errors[$name] = 'Keep this under ' . $max . ' characters.';
            $value = mb_substr($value, 0, $max);
        }
        return $value;
    }

    public function choice(string $name, array $allowed, bool $required = false, string $message = 'Choose one.'): string
    {
        $value = $this->raw($name);
        $value = is_string($value) ? $value : '';
        if (!in_array($value, $allowed, true)) {
            if ($required) {
                $this->errors[$name] = $message;
            }
            return '';
        }
        return $value;
    }

    /** A number (or null if blank). $kind: 'int' or 'num'. */
    public function number(string $name, string $kind = 'num', ?float $min = null, ?float $max = null, bool $required = false)
    {
        $n = model_parse_number($this->raw($name));
        if ($n === null) {
            if ($required) {
                $this->errors[$name] = 'This is required.';
            }
            return null;
        }
        if ($n === false) {
            $this->errors[$name] = 'Enter a number.';
            return null;
        }
        if ($kind === 'int' && floor($n) != $n) {
            $this->errors[$name] = 'Enter a whole number.';
            return null;
        }
        if (($min !== null && $n < $min) || ($max !== null && $n > $max)) {
            $this->errors[$name] = $max !== null
                ? 'Enter a number from ' . model_fmt_plain($min) . ' to ' . model_fmt_plain($max) . '.'
                : 'Enter ' . model_fmt_plain($min) . ' or more.';
            return null;
        }
        return $kind === 'int' ? (int)$n : $n;
    }

    /** ['method' => key, 'amount' => number] for a method + amount pair. */
    public function methodAmount(string $name, array $methods): array
    {
        $method = $this->choice("{$name}[method]", array_keys($methods));
        return [
            'method' => $method !== '' ? $method : array_key_first($methods),
            'amount' => $this->number("{$name}[amount]", 'num', null),
        ];
    }

    /** Year values: the first $count are read from the form; later years keep $current. */
    public function years(string $name, array $current, int $count, ?float $min = null, ?float $max = null): array
    {
        $values = array_pad(array_slice($current, 0, MODEL_YEARS), MODEL_YEARS, null);
        for ($y = 0; $y < $count; $y++) {
            $values[$y] = $this->number("{$name}[$y]", 'num', $min, $max);
        }
        return $values;
    }
}

/** A number written plainly for messages (no trailing .0). */
function model_fmt_plain(?float $n): string
{
    if ($n === null) {
        return '';
    }
    return floor($n) == $n ? number_format($n) : rtrim(rtrim(number_format($n, 4), '0'), '.');
}
