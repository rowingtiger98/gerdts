<?php
/**
 * evaluation.php?id= - one of the user's evaluations. Shows the property; the
 * spreadsheet inputs and investment outlook will live here. Users can only open
 * their own evaluations.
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

    <div class="card">
        <dl class="details">
            <div><dt>Type</dt><dd><?= e($type['label'] ?? $ev['GD_Property_Type']) ?></dd></div>
            <div><dt>Class</dt><dd><?= e($type['class'] ?? '—') ?></dd></div>
            <div><dt>Started</dt><dd><?= e(nice_date($ev['GD_Created_At'])) ?></dd></div>
            <div><dt>Last updated</dt><dd><?= e(nice_date($ev['GD_Updated_At'])) ?></dd></div>
        </dl>
        <div class="card-body">
            <div class="placeholder-panel">
                <h3>Investment analysis coming soon</h3>
                <p class="small" style="margin:0">The property inputs and investment outlook will appear here once the analysis model is added.</p>
            </div>
        </div>
    </div>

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
</div>
<?php page_end();
