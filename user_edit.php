<?php
/**
 * user_edit.php      - add a user (admins add users; overlords can pick any role)
 * user_edit.php?id=  - edit, set state (active / pending / inactive), approve or
 *                      decline an access request, email a password link, or delete
 *
 * Admins manage accounts with the User role. Overlords manage everyone and are
 * the only ones who can set roles. Nobody edits their own account here.
 */
require_once __DIR__ . '/includes/bootstrap.php';
$me = require_role(ROLE_ADMIN);

$id     = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$target = null;
if ($id > 0) {
    $target = find_user($id);
    if ($target === null || !can_manage_user($me, $target)) {
        flash('You can\'t edit that account.', 'error');
        redirect('users.php');
    }
}
$creating  = $target === null;
$set_roles = can_set_roles($me);

$f = [
    'name'  => $target['GD_User_Name'] ?? '',
    'email' => $target['GD_Username'] ?? '',
    'phone' => $target['GD_Phone'] ?? '',
    'role'  => $target['GD_User_Role'] ?? ROLE_USER,
    'state' => $target['GD_User_State'] ?? USER_STATE_ACTIVE,
];
$error = '';

/** The flash message for a state change made by set_user_state(). */
function state_change_message(array $target, string $state, array $result): array
{
    $who = $target['GD_User_Name'] ?: $target['GD_Username'];
    if ($result['welcome_sent'] === true) {
        return [$who . ' is now active. We emailed ' . $target['GD_Username'] . ' a link to choose their password.', 'success'];
    }
    if ($result['welcome_sent'] === false) {
        return [$who . ' is now active, but the welcome email couldn\'t be sent. Open their account and use "Email a password link" to try again.', 'error'];
    }
    return [$who . ' is now ' . strtolower(user_state_info($state)['label']) . '.', 'success'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action');

    if ($creating && $action === 'create') {
        $f['name']  = post_str('name');
        $f['email'] = post_str('email');
        $f['role']  = $set_roles ? post_str('role') : ROLE_USER;

        $result = create_user($f['name'], $f['email'], $f['role']);
        if ($result['ok']) {
            flash($result['email_sent']
                ? 'Created ' . clean_name($f['name']) . ' and emailed ' . $f['email'] . ' a link to choose their password.'
                : 'Created ' . clean_name($f['name']) . ', but the email to ' . $f['email'] . ' couldn\'t be sent. Open their account and use "Email a password link" to try again.',
                $result['email_sent'] ? 'success' : 'error');
            redirect('users.php');
        }
        $error = $result['error'];

    } elseif (!$creating && $action === 'save') {
        $f['name']  = clean_name(post_str('name'));
        $f['email'] = post_str('email');
        $f['phone'] = post_str('phone');
        $f['role']  = $set_roles ? post_str('role') : $target['GD_User_Role'];
        $f['state'] = post_str('state');

        $error = validate_user_fields($f['name'], $f['email']);
        if ($error === '' && mb_strlen($f['phone']) > USER_PHONE_MAX_LENGTH) {
            $error = 'The phone number can be at most ' . USER_PHONE_MAX_LENGTH . ' characters.';
        }
        if ($error === '' && !isset(USER_ROLES[$f['role']])) {
            $error = 'Choose a role.';
        }
        if ($error === '' && !isset(USER_STATES[$f['state']])) {
            $error = 'Choose a state.';
        }
        if ($error === '' && email_in_use($f['email'], $id)) {
            $error = 'Another account already uses ' . $f['email'] . '.';
        }
        if ($error === '') {
            db_run('UPDATE GD_User_Accounts SET GD_User_Name = ?, GD_Username = ?, GD_Phone = ?, GD_User_Role = ? WHERE GD_User_ID = ?',
                   [$f['name'], $f['email'], $f['phone'] !== '' ? $f['phone'] : null, $f['role'], $id]);
            $target = find_user($id);  // the welcome email (if any) goes to the saved address
            $result = set_user_state($target, $f['state']);
            if ($result['changed']) {
                [$message, $type] = state_change_message($target, $f['state'], $result);
                flash('Saved. ' . $message, $type);
            } else {
                flash('Saved ' . $f['name'] . '.');
            }
            redirect('users.php');
        }

    } elseif (!$creating && ($action === 'approve' || $action === 'decline')) {
        $state  = $action === 'approve' ? USER_STATE_ACTIVE : USER_STATE_INACTIVE;
        $result = set_user_state($target, $state);
        if ($result['changed']) {
            [$message, $type] = state_change_message($target, $state, $result);
            flash($action === 'decline' ? 'Declined the request from ' . ($target['GD_User_Name'] ?: $target['GD_Username']) . '. The account is inactive.' : $message, $type);
        }
        redirect('users.php');

    } elseif (!$creating && $action === 'send_link') {
        if ($target['GD_User_State'] !== USER_STATE_ACTIVE) {
            flash('Make the account active first. Only active accounts can set a password.', 'error');
        } elseif (send_password_link($target)) {
            flash((user_needs_password($target) ? 'Sent a new welcome email' : 'Sent a password reset link') . ' to ' . $target['GD_Username'] . '.');
        } else {
            flash('The email to ' . $target['GD_Username'] . ' couldn\'t be sent. Please try again later.', 'error');
        }
        redirect('user_edit.php?id=' . $id);

    } elseif (!$creating && $action === 'delete') {
        db_run('DELETE FROM GD_Evaluations WHERE GD_User_ID = ?', [$id]);  // the foreign key does this too; belt and braces
        db_run('DELETE FROM GD_User_Accounts WHERE GD_User_ID = ?', [$id]);
        flash('Deleted ' . ($target['GD_User_Name'] ?: $target['GD_Username']) . ($target['GD_User_State'] === USER_STATE_PENDING ? '.' : ' and their saved properties.'));
        redirect('users.php');
    }
}

$eval_count = $target ? (int)db_row('SELECT COUNT(*) AS n FROM GD_Evaluations WHERE GD_User_ID = ?', [$id])['n'] : 0;
$is_request = $target && $target['GD_User_State'] === USER_STATE_PENDING;

page_start($creating ? 'Add User' : 'Edit User', ['nav' => 'admin']);
?>
<div class="wrap wrap-narrow">
    <a class="back-link" href="users.php">&larr; Manage users</a>
    <div class="page-head">
        <div>
            <span class="eyebrow">Admin tools</span>
            <h1><?= $creating ? 'Add a user' : e($target['GD_User_Name'] ?: $target['GD_Username']) ?></h1>
            <p>
            <?php if ($creating) { ?>
                They'll get an email with a link to choose their password. The link works for <?= INVITE_TOKEN_LIFETIME / 86400 ?> days.
            <?php } elseif ($is_request) { ?>
                Asked for access <?= e(nice_date($target['GD_Requested_At'] ?: $target['GD_Created_At'])) ?>
            <?php } else { ?>
                Account created <?= e(nice_date($target['GD_Created_At'])) ?> · last log in <?= e(nice_date($target['GD_Last_Login'])) ?>
            <?php } ?>
            </p>
        </div>
        <?php if (!$creating) { $state = user_state_info($target['GD_User_State']); ?>
        <span class="badge <?= e($state['badge']) ?>"><?= e($state['label']) ?></span>
        <?php } ?>
    </div>

    <?php if (!$creating && $target['GD_Requested_At']) { ?>
    <div class="card<?= $is_request ? ' card-attention' : '' ?>">
        <div class="card-head">
            <div>
                <h3><?php if ($is_request) { ?><span class="alert-badge" aria-hidden="true">!</span> <?php } ?>Access request</h3>
                <p class="muted small" style="margin:4px 0 0">Sent from the Request Access page on <?= e(nice_date($target['GD_Requested_At'])) ?>.</p>
            </div>
            <?php if ($is_request) { ?>
            <div class="form-actions" style="margin:0">
                <form method="post" action="user_edit.php?id=<?= $id ?>" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="approve">
                    <button type="submit" class="btn btn-primary">Approve</button>
                </form>
                <form method="post" action="user_edit.php?id=<?= $id ?>" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="decline">
                    <button type="submit" class="btn btn-outline">Decline</button>
                </form>
            </div>
            <?php } ?>
        </div>
        <div class="card-body">
            <p class="request-full"><?= $target['GD_Request_Message'] ? nl2br(e($target['GD_Request_Message'])) : '<span class="muted">No message.</span>' ?></p>
        </div>
    </div>
    <?php } ?>

    <div class="card">
        <?php if (!$creating) { ?><div class="card-head"><h3>Account</h3></div><?php } ?>
        <div class="card-body">
            <?php if ($error !== '') { ?><div class="form-error" role="alert"><?= e($error) ?></div><?php } ?>
            <form method="post" action="user_edit.php<?= $creating ? '' : '?id=' . $id ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $creating ? 'create' : 'save' ?>">
                <div class="form-grid">
                    <div class="field">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" value="<?= e($f['name']) ?>" maxlength="<?= USER_NAME_MAX_LENGTH ?>" autocomplete="off" required<?= $creating ? ' autofocus' : '' ?>>
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= e($f['email']) ?>" maxlength="<?= USER_EMAIL_MAX_LENGTH ?>" autocomplete="off" required>
                        <p class="hint">This is also their username.</p>
                    </div>
                    <?php if (!$creating) { ?>
                    <div class="field">
                        <label for="phone">Phone <span class="muted">(optional)</span></label>
                        <input type="text" id="phone" name="phone" value="<?= e($f['phone']) ?>" maxlength="<?= USER_PHONE_MAX_LENGTH ?>" autocomplete="off">
                    </div>
                    <div class="field">
                        <label for="state">State</label>
                        <select id="state" name="state">
                            <?php foreach (USER_STATES as $value => $info) { ?>
                            <option value="<?= e($value) ?>"<?= $f['state'] === $value ? ' selected' : '' ?>><?= e($info['label']) ?></option>
                            <?php } ?>
                        </select>
                        <p class="hint">Only active accounts can log in.<?= user_needs_password($target) ? ' Making this account active emails them a link to choose a password.' : '' ?></p>
                    </div>
                    <?php } ?>
                    <div class="field">
                        <label for="role">Role</label>
                        <?php if ($set_roles) { ?>
                        <select id="role" name="role">
                            <?php foreach (USER_ROLES as $value => $label) { ?>
                            <option value="<?= e($value) ?>"<?= $f['role'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php } ?>
                        </select>
                        <p class="hint">Admins manage user accounts. Overlords also set roles.</p>
                        <?php } else { ?>
                        <input type="text" id="role" value="<?= e(role_label($f['role'])) ?>" readonly>
                        <p class="hint">Only an overlord can change roles.</p>
                        <?php } ?>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $creating ? 'Create user and send email' : 'Save changes' ?></button>
                    <a href="users.php" class="btn btn-quiet">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <?php if (!$creating && $target['GD_User_State'] === USER_STATE_ACTIVE) { ?>
    <div class="card">
        <div class="card-head">
            <div>
                <h3>Password</h3>
                <p class="muted small" style="margin:4px 0 0">
                    <?= user_needs_password($target)
                        ? 'They haven\'t set a password yet. Send a fresh welcome email if the first one expired or got lost.'
                        : 'Email them a one-time link to choose a new password. Their current password keeps working until they use it.' ?>
                </p>
            </div>
            <form method="post" action="user_edit.php?id=<?= $id ?>" class="inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="send_link">
                <button type="submit" class="btn btn-outline nowrap">Email a password link</button>
            </form>
        </div>
    </div>
    <?php } ?>

    <?php if (!$creating) { ?>
    <div class="card card-danger">
        <div class="card-head">
            <div>
                <h3>Delete account</h3>
                <p class="muted small" style="margin:4px 0 0">
                    Permanently removes this account<?= $eval_count ? ' and its ' . $eval_count . ' saved propert' . ($eval_count === 1 ? 'y' : 'ies') : '' ?>.
                    <?= $is_request ? 'To keep a record of the request, decline it instead.' : 'To keep their history, set the state to Inactive instead.' ?>
                </p>
            </div>
            <form method="post" action="user_edit.php?id=<?= $id ?>" class="inline"
                  onsubmit="return confirm('Delete <?= e(addslashes($target['GD_User_Name'] ?: $target['GD_Username'])) ?><?= $eval_count ? ' and ' . $eval_count . ' saved propert' . ($eval_count === 1 ? 'y' : 'ies') : '' ?>? This can\'t be undone.');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-danger nowrap">Delete</button>
            </form>
        </div>
    </div>
    <?php } ?>
</div>
<?php page_end();
