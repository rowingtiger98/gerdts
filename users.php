<?php
/**
 * users.php - admins and overlords: access requests waiting for approval, then
 * every account with its role and state.
 */
require_once __DIR__ . '/includes/bootstrap.php';
$me = require_role(ROLE_ADMIN);

$all = db_all('SELECT u.*, (SELECT COUNT(*) FROM GD_Evaluations ev WHERE ev.GD_User_ID = u.GD_User_ID) AS eval_count
                 FROM GD_User_Accounts u
             ORDER BY u.GD_User_Name, u.GD_Username');

$requests = array_values(array_filter($all, fn($u) => $u['GD_User_State'] === USER_STATE_PENDING));
usort($requests, fn($a, $b) => strcmp((string)$a['GD_Requested_At'], (string)$b['GD_Requested_At']));  // oldest first
$users = array_values(array_filter($all, fn($u) => $u['GD_User_State'] !== USER_STATE_PENDING));

$role_badge = [ROLE_USER => '', ROLE_ADMIN => 'badge-blue', ROLE_OVERLORD => 'badge-brass'];

page_start('Manage Users', ['nav' => 'admin']);
?>
<div class="wrap">
    <a class="back-link" href="account.php#admin-tools">&larr; Admin tools</a>
    <div class="page-head">
        <div>
            <span class="eyebrow">Admin tools</span>
            <h1>Manage users</h1>
            <p><?= count($users) ?> account<?= count($users) === 1 ? '' : 's' ?><?= $requests ? ' · ' . count($requests) . ' request' . (count($requests) === 1 ? '' : 's') . ' waiting' : '' ?></p>
        </div>
        <a href="user_edit.php" class="btn btn-primary btn-lg">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Add user
        </a>
    </div>

    <?php if ($requests) { ?>
    <div class="card card-attention" id="requests">
        <div class="card-head">
            <div>
                <h3><span class="alert-badge" aria-hidden="true">!</span> Access requests</h3>
                <p class="muted small" style="margin:4px 0 0">Approving sends the person an email with a link to choose their password. Declining makes the account inactive.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Person</th>
                        <th class="hide-sm">Message</th>
                        <th class="hide-sm">Requested</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $u) { ?>
                    <tr>
                        <td>
                            <a class="cell-main" href="user_edit.php?id=<?= (int)$u['GD_User_ID'] ?>"><?= e($u['GD_User_Name'] ?: '(no name)') ?></a>
                            <span class="cell-sub"><?= e($u['GD_Username']) ?></span>
                            <?php if (!empty($u['GD_Phone'])) { ?><span class="cell-sub"><?= e($u['GD_Phone']) ?></span><?php } ?>
                        </td>
                        <td class="hide-sm request-message"><?= $u['GD_Request_Message'] ? e(mb_strimwidth($u['GD_Request_Message'], 0, 160, '…')) : '<span class="muted">—</span>' ?></td>
                        <td class="hide-sm nowrap"><?= e(nice_date($u['GD_Requested_At'] ?: $u['GD_Created_At'])) ?></td>
                        <td class="right nowrap">
                            <?php if (can_manage_user($me, $u)) { ?>
                            <form method="post" action="user_edit.php?id=<?= (int)$u['GD_User_ID'] ?>" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="approve">
                                <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                            </form>
                            <form method="post" action="user_edit.php?id=<?= (int)$u['GD_User_ID'] ?>" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="decline">
                                <button type="submit" class="btn btn-outline btn-sm">Decline</button>
                            </form>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php } ?>

    <div class="card">
        <div class="card-head"><h3>All users</h3></div>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Role</th>
                        <th>State</th>
                        <th class="hide-sm right">Properties</th>
                        <th class="hide-sm">Last log in</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u) {
                    $is_me = (int)$u['GD_User_ID'] === (int)$me['GD_User_ID'];
                    $state = user_state_info($u['GD_User_State']);
                ?>
                    <tr>
                        <td>
                            <span class="cell-main"><?= e($u['GD_User_Name'] ?: '(no name)') ?><?= $is_me ? ' <span class="muted small">(you)</span>' : '' ?></span>
                            <span class="cell-sub"><?= e($u['GD_Username']) ?></span>
                        </td>
                        <td><span class="badge <?= e($role_badge[$u['GD_User_Role']] ?? '') ?>"><?= e(role_label($u['GD_User_Role'])) ?></span></td>
                        <td>
                            <span class="badge <?= e($state['badge']) ?>"><?= e($state['label']) ?></span>
                            <?php if ($u['GD_User_State'] === USER_STATE_ACTIVE && user_needs_password($u)) { ?>
                            <span class="cell-sub">Hasn't set a password yet</span>
                            <?php } ?>
                        </td>
                        <td class="hide-sm right"><?= (int)$u['eval_count'] ?></td>
                        <td class="hide-sm nowrap"><?= e(nice_date($u['GD_Last_Login'])) ?></td>
                        <td class="right">
                            <?php if ($is_me) { ?>
                                <a href="account.php" class="btn btn-quiet btn-sm">My account</a>
                            <?php } elseif (can_manage_user($me, $u)) { ?>
                                <a href="user_edit.php?id=<?= (int)$u['GD_User_ID'] ?>" class="btn btn-outline btn-sm">Edit</a>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if (!can_set_roles($me)) { ?>
    <p class="muted small" style="margin-top:14px">Admins manage user accounts. Only an overlord can change someone's role or edit an admin.</p>
    <?php } ?>
</div>
<?php page_end();
