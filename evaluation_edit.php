<?php
/**
 * evaluation_edit.php?id=&step=  - the CCIM DCF input form, one step at a time.
 * evaluation_edit.php            - a new evaluation (starts at step 1).
 *
 * Every button saves the step first: Save & continue, Back, Save draft, and the
 * step names along the top. A step with a mistake stays put and shows why.
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$id   = (int)($_GET['id'] ?? 0);
$step = (int)($_GET['step'] ?? 1);
if (!isset(MODEL_STEPS[$step])) {
    $step = 1;
}

$ev = null;
if ($id > 0) {
    $ev = find_user_evaluation((int)$user['GD_User_ID'], $id);
    if ($ev === null) {
        flash('That evaluation wasn\'t found.', 'error');
        redirect('dashboard.php');
    }
} elseif ($step !== 1) {
    redirect('evaluation_edit.php');   // a new evaluation starts with the property
}
$inputs = model_load_inputs($ev['GD_Inputs'] ?? null, $user);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    [$updated, $errors] = model_apply_step($step, $_POST, $inputs);

    if ($errors) {
        FormState::$post   = $_POST;
        FormState::$errors = $errors;
    } else {
        $id = save_evaluation_inputs($user, $ev, $updated);

        $goto = $_POST['goto'] ?? 'next';
        if ($goto === 'finish') {
            flash('Saved. All the inputs for ' . $updated['property']['name'] . ' are in.');
            redirect('evaluation.php?id=' . $id);
        }
        if ($goto === 'stay') {
            flash('Draft saved.');
            redirect("evaluation_edit.php?id=$id&step=$step");
        }
        if ($goto === 'exit') {
            flash('Draft saved. Pick up where you left off any time.');
            redirect('evaluation.php?id=' . $id);
        }
        $next = $goto === 'next' ? $step + 1 : ($goto === 'back' ? $step - 1 : (int)$goto);
        redirect("evaluation_edit.php?id=$id&step=" . (isset(MODEL_STEPS[$next]) ? $next : $step));
    }
}

/**
 * Writes the inputs (creating the evaluation on its first save) and keeps the
 * evaluation's own columns - name, type, address, status - in step with them.
 * Returns the evaluation ID.
 */
function save_evaluation_inputs(array $user, ?array $ev, array $inputs): int
{
    $p    = $inputs['property'];
    $json = json_encode($inputs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $all_done = count(array_intersect(array_keys(MODEL_STEPS), $inputs['completed_steps'])) === count(MODEL_STEPS);
    $fields = [
        'GD_Property_Name' => $p['name'],
        'GD_Property_Type' => $p['property_type'],
        'GD_Street'        => $p['street'] !== '' ? $p['street'] : null,
        'GD_City'          => $p['city'] !== '' ? $p['city'] : null,
        'GD_State'         => $p['state'] !== '' ? $p['state'] : null,
        'GD_Zip'           => $p['zip'] !== '' ? $p['zip'] : null,
        'GD_Inputs'        => $json,
        'GD_Model_Version' => MODEL_VERSION,
    ];

    if ($ev === null) {
        $fields['GD_User_ID'] = $user['GD_User_ID'];
        $fields['GD_Status']  = 'draft';
        db_run('INSERT INTO GD_Evaluations (' . implode(', ', array_keys($fields)) . ') VALUES (' . implode(', ', array_fill(0, count($fields), '?')) . ')',
               array_values($fields));
        return (int)db()->lastInsertId();
    }

    if ($ev['GD_Status'] !== 'archived') {
        $fields['GD_Status'] = $all_done ? 'complete' : 'draft';
    }
    $sets = implode(', ', array_map(fn($c) => "$c = ?", array_keys($fields)));
    db_run("UPDATE GD_Evaluations SET $sets WHERE GD_Evaluation_ID = ? AND GD_User_ID = ?",
           array_merge(array_values($fields), [$ev['GD_Evaluation_ID'], $user['GD_User_ID']]));
    return (int)$ev['GD_Evaluation_ID'];
}

$info  = MODEL_STEPS[$step];
$done  = array_map('intval', $inputs['completed_steps']);
$title = $ev ? $inputs['property']['name'] : 'New evaluation';
$last  = array_key_last(MODEL_STEPS);

page_start(($ev ? 'Edit ' : '') . $title, ['nav' => 'dashboard', 'body_class' => 'evaluation-form']);
?>
<div class="wrap">
    <a class="back-link" href="<?= $ev ? 'evaluation.php?id=' . (int)$id : 'dashboard.php' ?>">&larr; <?= $ev ? e($inputs['property']['name']) : 'Your properties' ?></a>
    <div class="page-head">
        <div>
            <span class="eyebrow">Step <?= $step ?> of <?= count(MODEL_STEPS) ?> · CCIM DCF Analysis</span>
            <h1><?= e($info['title']) ?></h1>
            <p><?= e($info['desc']) ?></p>
        </div>
    </div>

    <form method="post" action="evaluation_edit.php?<?= $ev ? 'id=' . (int)$id . '&amp;' : '' ?>step=<?= $step ?>" class="step-form" novalidate>
        <?= csrf_field() ?>
        <?php /* Pressing Enter in a field acts as "Save & continue" (the first submit button wins). */ ?>
        <button type="submit" name="goto" value="<?= $step < $last ? 'next' : 'finish' ?>" class="visually-hidden" tabindex="-1" aria-hidden="true">Save</button>

        <nav class="stepper" aria-label="Steps">
            <?php foreach (MODEL_STEPS as $n => $s) {
                $state = $n === $step ? 'is-current' : (in_array($n, $done, true) ? 'is-done' : 'is-todo');
                $reachable = $ev !== null || $n === 1;
            ?>
            <button type="submit" name="goto" value="<?= $n ?>" class="stepper-item <?= $state ?>"<?= $reachable ? '' : ' disabled' ?><?= $n === $step ? ' aria-current="step"' : '' ?>>
                <span class="step-num"><?= $state === 'is-done' ? '&#10003;' : $n ?></span>
                <span class="step-title"><?= e($s['title']) ?></span>
            </button>
            <?php } ?>
        </nav>

        <?php if (FormState::$errors) { ?>
        <div class="form-error" role="alert">Some of this step needs another look. The fields with problems are marked below.</div>
        <?php } ?>

        <div class="card">
            <div class="card-body">
                <?php render_model_step($step, $inputs); ?>
            </div>
            <div class="step-actions">
                <div>
                    <?php if ($step > 1) { ?>
                    <button type="submit" name="goto" value="back" class="btn btn-quiet">&larr; Back</button>
                    <?php } ?>
                </div>
                <div class="step-actions-right">
                    <?php if ($ev) { ?>
                    <button type="submit" name="goto" value="exit" class="btn btn-quiet">Save &amp; exit</button>
                    <?php } ?>
                    <?php if ($step < $last) { ?>
                    <button type="submit" name="goto" value="next" class="btn btn-primary">Save &amp; continue &rarr;</button>
                    <?php } else { ?>
                    <button type="submit" name="goto" value="finish" class="btn btn-primary">Save &amp; finish</button>
                    <?php } ?>
                </div>
            </div>
        </div>
    </form>
    <p class="ccim-notice"><?= e(CCIM_NOTICE) ?></p>
</div>
<script src="<?= asset_url('assets/js/evaluation-form.js') ?>"></script>
<?php page_end();
