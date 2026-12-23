<?php
/**
 * evaluation.php?id=[&view=wof] - one of the user's evaluations: its inputs, step by
 * step, and the CCIM DCF results (view=wof shows them without financing).
 * Users can only open their own evaluations.
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$ev = find_user_evaluation((int)$user['GD_User_ID'], $id);
if ($ev === null) {
    flash('That evaluation wasn\'t found.', 'error');
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action');
    if ($action === 'delete') {
        db_run('DELETE FROM GD_Evaluations WHERE GD_Evaluation_ID = ? AND GD_User_ID = ?', [$id, $user['GD_User_ID']]);
        flash('Deleted ' . $ev['GD_Property_Name'] . '.');
        redirect('dashboard.php');
    }
    if ($action === 'status' && isset(EVALUATION_STATUSES[post_str('status')])) {
        db_run('UPDATE GD_Evaluations SET GD_Status = ? WHERE GD_Evaluation_ID = ? AND GD_User_ID = ?',
               [post_str('status'), $id, $user['GD_User_ID']]);
        flash('Status updated.');
    }
    redirect('evaluation.php?id=' . $id);
}

$type    = property_type_info($ev['GD_Property_Type']);
$status  = EVALUATION_STATUSES[$ev['GD_Status']] ?? ['label' => ucfirst($ev['GD_Status']), 'badge' => ''];
$address = evaluation_address($ev);
$inputs  = model_load_inputs($ev['GD_Inputs'] ?? null, $user);

page_start($ev['GD_Property_Name'], ['nav' => 'dashboard']);
?>
<div class="wrap">
    <a class="back-link" href="dashboard.php">&larr; Your properties</a>
    <div class="page-head">
        <div>
            <span class="eyebrow"><?= e($type['class'] ?? 'Property') ?> · <?= e($type['label'] ?? $ev['GD_Property_Type']) ?></span>
            <h1><?= e($ev['GD_Property_Name']) ?></h1>
            <?php if ($address !== '') { ?><p><?= e($address) ?></p><?php } ?>
        </div>
        <span class="badge <?= e($status['badge']) ?>"><?= e($status['label']) ?></span>
    </div>

    <?php
    $done = array_map('intval', $inputs['completed_steps']);
    $next = null;
    foreach (MODEL_STEPS as $n => $_) { if (!in_array($n, $done, true)) { $next = $n; break; } }
    ?>
    <div class="card">
        <div class="card-head">
            <div>
                <h3>Inputs</h3>
                <p class="muted small" style="margin:4px 0 0"><?= count($done) ?> of <?= count(MODEL_STEPS) ?> steps done · last updated <?= e(nice_date($ev['GD_Updated_At'])) ?></p>
            </div>
            <a class="btn <?= $next ? 'btn-primary' : 'btn-outline' ?>" href="evaluation_edit.php?id=<?= (int)$ev['GD_Evaluation_ID'] ?>&amp;step=<?= $next ?: 1 ?>"><?= $next ? ($done ? 'Continue' : 'Start') . ' with step ' . $next : 'Edit inputs' ?></a>
        </div>
        <ol class="step-list">
            <?php foreach (MODEL_STEPS as $n => $s) { $is_done = in_array($n, $done, true); ?>
            <li class="<?= $is_done ? 'is-done' : '' ?>">
                <span class="step-num"><?= $is_done ? '&#10003;' : $n ?></span>
                <div>
                    <strong><?= e($s['title']) ?></strong>
                    <span class="muted small"><?= e($is_done ? model_step_summary($n, $inputs) : 'Not started') ?></span>
                </div>
                <a class="btn btn-quiet btn-sm" href="evaluation_edit.php?id=<?= (int)$ev['GD_Evaluation_ID'] ?>&amp;step=<?= $n ?>"><?= $is_done ? 'Edit' : 'Open' ?></a>
            </li>
            <?php } ?>
        </ol>
    </div>

    <?php
    $missing = model_missing_steps($inputs);
    if ($missing) { ?>
    <div class="card">
        <div class="card-body">
            <div class="placeholder-panel">
                <h3>Results appear when the inputs are in</h3>
                <p class="small" style="margin:0">Still to do: <?= e(implode(', ', array_map(static fn($n) => $n . '. ' . MODEL_STEPS[$n]['title'], $missing))) ?>. Capital accumulation (step 7) is optional.</p>
            </div>
        </div>
    </div>
    <?php } else {
        $view = ($_GET['view'] ?? '') === 'wof' ? 'unfinanced' : 'financed';
        render_results($inputs, model_results($inputs), $view, 'evaluation.php?id=' . (int)$ev['GD_Evaluation_ID']);
    } ?>

    <div class="card card-danger">
        <div class="card-head">
            <div>
                <h3>Manage this evaluation</h3>
            </div>
        </div>
        <div class="card-body">
            <div class="form-actions" style="margin-top:0">
                <form method="post" action="evaluation.php" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$ev['GD_Evaluation_ID'] ?>">
                    <input type="hidden" name="action" value="status">
                    <?php if ($ev['GD_Status'] === 'archived') { ?>
                        <input type="hidden" name="status" value="draft">
                        <button type="submit" class="btn btn-outline">Restore from archive</button>
                    <?php } else { ?>
                        <input type="hidden" name="status" value="archived">
                        <button type="submit" class="btn btn-outline">Archive</button>
                    <?php } ?>
                </form>
                <form method="post" action="evaluation.php" class="inline" onsubmit="return confirm('Delete this evaluation? This can\'t be undone.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$ev['GD_Evaluation_ID'] ?>">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn btn-danger">Delete evaluation</button>
                </form>
            </div>
        </div>
    </div>
    <p class="ccim-notice"><?= e(CCIM_NOTICE) ?></p>
</div>
<?php page_end();
