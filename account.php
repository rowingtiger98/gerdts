<?php
/**
 * account.php - My Account: change your name and your password. Your email
 * (username) and role are changed by an admin / overlord.
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$name_error = '';
$pw_error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action');

    if ($action === 'profile') {
        $name = clean_name(post_str('name'));
        if ($name === '') {
            $name_error = 'Enter your name.';
        } elseif (mb_strlen($name) > USER_NAME_MAX_LENGTH) {
            $name_error = 'Your name can be at most ' . USER_NAME_MAX_LENGTH . ' characters.';
        } else {
            db_run('UPDATE GD_User_Accounts SET GD_User_Name = ? WHERE GD_User_ID = ?', [$name, $user['GD_User_ID']]);
            flash('Your name was updated.');
            redirect('account.php');
        }
    }

    if ($action === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirm'] ?? '');

        if (!is_string($user['GD_Password']) || !password_verify($current, $user['GD_Password'])) {
            $pw_error = 'Your current password isn\'t right.';
        } elseif (($pw_error = validate_new_password($new, $confirm)) === '') {
            // A new password also cancels any password link still waiting in their email.
            db_run('UPDATE GD_User_Accounts SET GD_Password = ?, GD_Password_Reset_ID = NULL, GD_Password_Reset_Timer = NULL WHERE GD_User_ID = ?',
                   [password_hash($new, PASSWORD_DEFAULT), $user['GD_User_ID']]);
            session_regenerate_id(true);
            flash('Your password was changed.');
            redirect('account.php');
        }
    }
}

page_start('My Account', ['nav' => 'account']);
?>
<div class="wrap wrap-narrow">
    <div class="page-head">
        <div>
            <span class="eyebrow">My account</span>
            <h1><?= e($user['GD_User_Name'] ?: 'Your account') ?></h1>
            <p><?= e($user['GD_Username']) ?> · <?= e(role_label($user['GD_User_Role'])) ?></p>
        </div>
    </div>

    <?php render_admin_tools($user); ?>

    <div class="card">
        <div class="card-head"><h3>Profile</h3></div>
        <div class="card-body">
            <?php if ($name_error !== '') { ?><div class="form-error" role="alert"><?= e($name_error) ?></div><?php } ?>
            <form method="post" action="account.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <div class="form-grid">
                    <div class="field">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" value="<?= e($user['GD_User_Name']) ?>" maxlength="<?= USER_NAME_MAX_LENGTH ?>" required>
                    </div>
                    <div class="field">
                        <label for="email">Email (your username)</label>
                        <input type="email" id="email" value="<?= e($user['GD_Username']) ?>" readonly>
                        <p class="hint">Need to change it? Ask your administrator.</p>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save profile</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3>Change password</h3></div>
        <div class="card-body">
            <?php if ($pw_error !== '') { ?><div class="form-error" role="alert"><?= e($pw_error) ?></div><?php } ?>
            <form method="post" action="account.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <input type="text" name="username" value="<?= e($user['GD_Username']) ?>" autocomplete="username" hidden>
                <div class="form-grid">
                    <div class="field full">
                        <label for="current_password">Current password</label>
                        <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                    </div>
                    <div class="field">
                        <label for="password">New password</label>
                        <input type="password" id="password" name="password" minlength="<?= PASSWORD_MIN_LENGTH ?>" autocomplete="new-password" required>
                        <p class="hint">At least <?= PASSWORD_MIN_LENGTH ?> characters.</p>
                    </div>
                    <div class="field">
                        <label for="password_confirm">Type it again</label>
                        <input type="password" id="password_confirm" name="password_confirm" minlength="<?= PASSWORD_MIN_LENGTH ?>" autocomplete="new-password" required>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Change password</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php page_end();
