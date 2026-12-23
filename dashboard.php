<?php
/**
 * dashboard.php - where users land after logging in: their researched properties
 * and the button to start a new evaluation.
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$evaluations = user_evaluations((int)$user['GD_User_ID']);
$first_name  = explode(' ', trim($user['GD_User_Name'] ?? ''))[0];

page_start('Your Properties', ['nav' => 'dashboard']);
?>
<div class="wrap">
    <div class="page-head">
        <div>
            <span class="eyebrow"><?= $first_name !== '' ? 'Welcome, ' . e($first_name) : 'Welcome' ?></span>
            <h1>Your properties</h1>
            <p>Every property you've researched, most recent first.</p>
        </div>
        <a href="evaluation_edit.php" class="btn btn-primary btn-lg">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            New evaluation
        </a>
    </div>

    <?php if (role_at_least($user['GD_User_Role'], ROLE_ADMIN) && ($waiting = pending_request_count())) { ?>
    <div class="notice">
        <span><span class="alert-badge" aria-hidden="true">!</span>&nbsp; <?= $waiting ?> access request<?= $waiting === 1 ? ' is' : 's are' ?> waiting for review.</span>
        <a href="users.php#requests" class="btn btn-outline btn-sm">Review</a>
    </div>
    <?php } ?>

    <div class="card">
    <?php if (!$evaluations) { ?>
        <div class="empty">
            <div class="empty-icon">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V9l7-5 7 5v12"/><path d="M9 21v-6h6v6"/></svg>
            </div>
            <h2>No properties yet</h2>
            <p>Start your first evaluation to see a property's investment outlook. It'll be saved here so you can come back to it.</p>
            <a href="evaluation_edit.php" class="btn btn-primary">Start an evaluation</a>
        </div>
    <?php } else { ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Property</th>
                        <th class="hide-sm">Type</th>
                        <th>Status</th>
                        <th class="hide-sm">Started</th>
                        <th class="hide-sm">Last updated</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($evaluations as $ev) {
                    $type    = property_type_info($ev['GD_Property_Type']);
                    $status  = EVALUATION_STATUSES[$ev['GD_Status']] ?? ['label' => ucfirst($ev['GD_Status']), 'badge' => ''];
                    $address = evaluation_address($ev);
                ?>
                    <tr>
                        <td>
                            <a class="cell-main" href="evaluation.php?id=<?= (int)$ev['GD_Evaluation_ID'] ?>"><?= e($ev['GD_Property_Name']) ?></a>
                            <?php if ($address !== '') { ?><span class="cell-sub"><?= e($address) ?></span><?php } ?>
                        </td>
                        <td class="hide-sm">
                            <?= e($type['label'] ?? $ev['GD_Property_Type']) ?>
                            <?php if ($type) { ?><span class="cell-sub"><?= e($type['class']) ?></span><?php } ?>
                        </td>
                        <td><span class="badge <?= e($status['badge']) ?>"><?= e($status['label']) ?></span></td>
                        <td class="hide-sm nowrap"><?= e(nice_date($ev['GD_Created_At'])) ?></td>
                        <td class="hide-sm nowrap"><?= e(nice_date($ev['GD_Updated_At'])) ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
    </div>
</div>
<?php page_end();
