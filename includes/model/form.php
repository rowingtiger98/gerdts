<?php
/**
 * includes/model/form.php
 *
 * Building blocks for the evaluation form. Every number box shows its unit ($, %,
 * years, ×) and, when it's paired with a method dropdown, the unit follows the
 * dropdown (assets/js/evaluation-form.js). When a save fails, fields show what the
 * user typed rather than the stored value, with the message next to the field.
 */

/** Set by the page when re-showing a form that failed: posted data and errors. */
final class FormState
{
    public static ?array $post = null;
    public static array $errors = [];
}

/** What a field should show: the posted text after a failed save, else the stored value. */
function form_value(string $name, $stored, string $unit = 'num'): string
{
    if (FormState::$post !== null) {
        $r = new ModelStepReader(FormState::$post);
        $raw = $r->raw($name);
        return is_scalar($raw) ? (string)$raw : '';
    }
    if ($stored === null || $stored === '') {
        return '';
    }
    if (!is_numeric($stored)) {
        return (string)$stored;
    }
    $n = (float)$stored;
    if (in_array($unit, ['money', 'unit_money'], true)) {
        return floor($n) == $n ? number_format($n) : number_format($n, 2);
    }
    return model_fmt_plain($n);
}

/** The selected value of a choice field (posted after a failed save). */
function form_choice(string $name, $stored): string
{
    if (FormState::$post !== null) {
        $raw = (new ModelStepReader(FormState::$post))->raw($name);
        return is_scalar($raw) ? (string)$raw : '';
    }
    return (string)$stored;
}

function form_error(string $name): string
{
    $msg = FormState::$errors[$name] ?? '';
    return $msg !== '' ? '<p class="field-error">' . e($msg) . '</p>' : '';
}

function form_id(string $name): string
{
    return 'f_' . trim(preg_replace('/[^a-z0-9]+/i', '_', $name), '_');
}

/** A number box with its unit shown inside it. */
function unit_input(string $name, string $value, string $unit, array $attrs = []): string
{
    $id  = $attrs['id'] ?? form_id($name);
    $bad = isset(FormState::$errors[$name]) ? ' aria-invalid="true"' : '';
    $extra = '';
    foreach ($attrs as $k => $v) {
        if ($k !== 'id') {
            $extra .= ' ' . $k . '="' . e($v) . '"';
        }
    }
    return '<span class="unit-input" data-unit="' . e($unit) . '"><span class="u-pre" aria-hidden="true"></span>'
         . '<input type="text" inputmode="decimal" id="' . e($id) . '" name="' . e($name) . '" value="' . e($value) . '"' . $bad . $extra . '>'
         . '<span class="u-suf" aria-hidden="true"></span></span>';
}

/** A labelled text field. */
function f_text(string $name, string $label, $value, array $opts = []): string
{
    $id = form_id($name);
    $req = !empty($opts['required']) ? ' required' : '';
    $max = isset($opts['maxlength']) ? ' maxlength="' . (int)$opts['maxlength'] . '"' : '';
    $bad = isset(FormState::$errors[$name]) ? ' aria-invalid="true"' : '';
    return '<div class="field' . (!empty($opts['full']) ? ' full' : '') . '">'
         . '<label for="' . $id . '">' . e($label) . (!empty($opts['optional']) ? ' <span class="muted">(optional)</span>' : '') . '</label>'
         . '<input type="text" id="' . $id . '" name="' . e($name) . '" value="' . e(form_value($name, $value)) . '"' . $req . $max . $bad
         . (isset($opts['autocomplete']) ? ' autocomplete="' . e($opts['autocomplete']) . '"' : '') . '>'
         . form_error($name)
         . (isset($opts['hint']) ? '<p class="hint">' . e($opts['hint']) . '</p>' : '')
         . '</div>';
}

/** A labelled number field with a unit. */
function f_number(string $name, string $label, $value, string $unit = 'num', array $opts = []): string
{
    $id = form_id($name);
    return '<div class="field' . (!empty($opts['full']) ? ' full' : '') . '"' . (isset($opts['show_when']) ? ' data-show-when="' . e($opts['show_when']) . '"' : '') . '>'
         . '<label for="' . $id . '">' . e($label) . '</label>'
         . unit_input($name, form_value($name, $value, $unit), $unit)
         . form_error($name)
         . (isset($opts['hint']) ? '<p class="hint">' . e($opts['hint']) . '</p>' : '')
         . '</div>';
}

/** <option> list. $options: value => label. */
function select_options(array $options, string $selected, bool $placeholder = false): string
{
    $html = $placeholder ? '<option value="">Choose…</option>' : '';
    foreach ($options as $value => $label) {
        $html .= '<option value="' . e($value) . '"' . ((string)$value === $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $html;
}

/** A labelled dropdown. */
function f_select(string $name, string $label, array $options, $value, array $opts = []): string
{
    $id = form_id($name);
    $bad = isset(FormState::$errors[$name]) ? ' aria-invalid="true"' : '';
    return '<div class="field' . (!empty($opts['full']) ? ' full' : '') . '">'
         . '<label for="' . $id . '">' . e($label) . '</label>'
         . '<select id="' . $id . '" name="' . e($name) . '"' . $bad . ($opts['attrs'] ?? '') . '>' . ($opts['options_html'] ?? select_options($options, form_choice($name, $value), !empty($opts['placeholder']))) . '</select>'
         . form_error($name)
         . (isset($opts['hint']) ? '<p class="hint">' . e($opts['hint']) . '</p>' : '')
         . '</div>';
}

/** Choices from a METHODS constant as value => label. */
function method_labels(array $methods): array
{
    return array_map(fn($m) => $m[0], $methods);
}

/** Choices from a METHODS constant as value => unit, for the JS. */
function method_units(array $methods): array
{
    return array_map(fn($m) => $m[1], $methods);
}

/**
 * A method dropdown and its amount, on one line. The amount's unit follows the
 * method. $value: ['method' => key, 'amount' => n].
 */
function f_method_amount(string $name, string $label, array $methods, array $value, array $opts = []): string
{
    $method  = form_choice("{$name}[method]", $value['method'] ?? '') ?: array_key_first($methods);
    $unit    = $methods[$method][1] ?? 'money';
    $amtName = "{$name}[amount]";
    $amtId   = form_id($amtName);
    return '<div class="field full method-amount">'
         . '<label for="' . form_id("{$name}[method]") . '">' . e($label) . '</label>'
         . '<div class="method-amount-row">'
         . '<select id="' . form_id("{$name}[method]") . '" name="' . e("{$name}[method]") . '" data-unit-target="' . e($amtId) . '" data-units="' . e(json_encode(method_units($methods))) . '">'
         . select_options(method_labels($methods), $method)
         . '</select>'
         . unit_input($amtName, form_value($amtName, $value['amount'] ?? null, $unit), $unit, ['aria-label' => $label . ' amount'])
         . '</div>'
         . form_error("{$name}[method]") . form_error($amtName)
         . (isset($opts['hint']) ? '<p class="hint">' . e($opts['hint']) . '</p>' : '')
         . '</div>';
}

/** The unit of year $y (0-based) under a year-row method. */
function year_unit(string $method, int $y): string
{
    $m = YEAR_METHODS[$method] ?? YEAR_METHODS['per_year'];
    return $y === 0 ? $m[1] : $m[2];
}

/** The <th> cells for years 1..$count. */
function year_header_cells(int $count): string
{
    $html = '';
    for ($y = 1; $y <= $count; $y++) {
        $html .= '<th class="year-col">Year ' . $y . '</th>';
    }
    return $html;
}

/**
 * The year cells of one row. $method_select_id ties the cells' units to a method
 * dropdown ('' for a fixed unit given by $fixed_unit).
 */
function year_cells(string $name, array $values, int $count, string $method, string $method_select_id = '', string $fixed_unit = ''): string
{
    $html = '';
    for ($y = 0; $y < $count; $y++) {
        $unit = $fixed_unit !== '' ? $fixed_unit : year_unit($method, $y);
        $cell = "{$name}[$y]";
        $html .= '<td class="year-col">' . unit_input($cell, form_value($cell, $values[$y] ?? null, $unit), $unit, [
                    'aria-label' => 'Year ' . ($y + 1),
                    'data-year' => (string)$y,
                ] + ($method_select_id !== '' ? ['data-method-source' => $method_select_id] : []))
               . (isset(FormState::$errors[$cell]) ? '<span class="cell-error" title="' . e(FormState::$errors[$cell]) . '">!</span>' : '')
               . '</td>';
    }
    return $html;
}

/** A method dropdown for a year row, wired to its cells' units. */
function year_method_select(string $name, array $keys, string $selected, string $aria): string
{
    $id = form_id($name);
    $units = [];
    $options = [];
    foreach ($keys as $k) {
        $units[$k] = [YEAR_METHODS[$k][1], YEAR_METHODS[$k][2]];
        $options[$k] = YEAR_METHODS[$k][0];
    }
    return '<select class="year-method" id="' . e($id) . '" name="' . e($name) . '" aria-label="' . e($aria) . '" data-year-units="' . e(json_encode($units)) . '">'
         . select_options($options, form_choice($name, $selected)) . '</select>';
}

/** True if any error belongs to a field whose name starts with $prefix. */
function form_has_errors(string $prefix): bool
{
    foreach (FormState::$errors as $name => $_) {
        if (strpos($name, $prefix) === 0) {
            return true;
        }
    }
    return false;
}
