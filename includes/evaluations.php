<?php
/**
 * includes/evaluations.php
 *
 * Property evaluations: one row per property a user researches (GD_Evaluations).
 * For now an evaluation holds the property's identity; the spreadsheet inputs and
 * results will be added when the investment model is converted.
 */

/** Property types, grouped by class. Keys are stored in GD_Property_Type. */
const PROPERTY_TYPES = [
    'Residential' => [
        'single_family' => 'Single-family home',
        'condo'         => 'Condo / townhouse',
        'small_multi'   => '2–4 unit residential',
        'multifamily'   => 'Multifamily (5+ units)',
        'short_term'    => 'Short-term rental',
        'manufactured'  => 'Manufactured / mobile home',
        'res_land'      => 'Residential land',
    ],
    'Commercial' => [
        'office'        => 'Office',
        'retail'        => 'Retail',
        'industrial'    => 'Industrial / warehouse',
        'mixed_use'     => 'Mixed-use',
        'hospitality'   => 'Hotel / hospitality',
        'self_storage'  => 'Self-storage',
        'medical'       => 'Medical office',
        'com_land'      => 'Commercial land',
    ],
];

/** Evaluation statuses. Keys are stored in GD_Status. */
const EVALUATION_STATUSES = [
    'draft'    => ['label' => 'Draft',    'badge' => 'badge-brass'],
    'complete' => ['label' => 'Complete', 'badge' => 'badge-green'],
    'archived' => ['label' => 'Archived', 'badge' => ''],
];

const PROPERTY_NAME_MAX = 128;
const PROPERTY_ADDRESS_MAX = 255;

/** ['class' => 'Residential', 'label' => 'Single-family home'] for a type key, or null. */
function property_type_info(?string $key): ?array
{
    foreach (PROPERTY_TYPES as $class => $types) {
        if (isset($types[$key])) {
            return ['class' => $class, 'label' => $types[$key]];
        }
    }
    return null;
}

/** The user's evaluations, newest activity first. */
function user_evaluations(int $user_id): array
{
    return db_all('SELECT * FROM GD_Evaluations WHERE GD_User_ID = ? ORDER BY GD_Updated_At DESC, GD_Evaluation_ID DESC', [$user_id]);
}

/** One of the user's evaluations, or null if it isn't theirs or doesn't exist. */
function find_user_evaluation(int $user_id, int $evaluation_id): ?array
{
    return db_row('SELECT * FROM GD_Evaluations WHERE GD_Evaluation_ID = ? AND GD_User_ID = ?', [$evaluation_id, $user_id]);
}

/** One line for an evaluation's address, e.g. "123 Main St, Austin, TX 78701". */
function evaluation_address(array $ev): string
{
    $city_line = trim(implode(' ', array_filter([
        trim(($ev['GD_City'] ?? '') . (($ev['GD_City'] ?? '') !== '' && ($ev['GD_State'] ?? '') !== '' ? ',' : '')),
        $ev['GD_State'] ?? '',
        $ev['GD_Zip'] ?? '',
    ], 'strlen')));
    return implode(', ', array_filter([trim($ev['GD_Street'] ?? ''), $city_line], 'strlen'));
}

/** A friendly date, e.g. "Dec 23, 2026". */
function nice_date(?string $datetime): string
{
    if ($datetime === null || $datetime === '') {
        return '—';
    }
    $ts = strtotime($datetime);
    return $ts ? date('M j, Y', $ts) : '—';
}
