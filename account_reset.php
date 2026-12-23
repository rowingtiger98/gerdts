<?php
/**
 * account_reset.php
 *
 * Without ?token=  : "Forgot your password?" - asks for the email and sends a link.
 * With ?token=...  : the emailed link (new-user welcome or reset) - choose a password.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : (post_str('token'));
$mode  = $token !== '' ? 'set' : 'request';
$error = '';
$done  = false;

if ($mode === 'request') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!app_csrf_valid($_POST['csrf_token'] ?? null)) {
            $error = 'This page had expired. Please try again.';
        } else {
            request_password_reset(post_str('email'));
            $done = true;  // same answer whether or not the account exists
        }
    }
} else {
    $state = check_password_token($token);
    if ($state === 'valid' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['password_confirm'] ?? '');
        if (!app_csrf_valid($_POST['csrf_token'] ?? null)) {
            $error = 'This page had expired. Please try again.';
        } elseif (($error = validate_new_password($password, $confirm)) === '') {
            if (complete_password_reset($token, $password)) {
                flash('Your password is set. Log in with your email and new password.');
                redirect('login.php');
            }
            $state = check_password_token($token);  // expired or used while the form was open
        }
    }
}

page_start($mode === 'set' ? 'Choose a Password' : 'Reset Your Password', ['public' => true, 'nav' => 'reset']);
?>
<section class="auth">
    <div class="card auth-card">
        <div class="card-body">
        <?php if ($mode === 'request') { ?>
            <?php if ($done) { ?>
                <span class="eyebrow">Check your email</span>
                <h1>Link on its way</h1>
                <p>If there's a Gerdts account for that address, we've emailed it a link to choose a new password. The link expires in <?= RESET_TOKEN_LIFETIME / 60 ?> minutes.</p>
                <p class="muted small">Nothing arrived after a few minutes? Check your spam folder, or contact the person who set up your account.</p>
                <a class="btn btn-outline btn-block" href="login.php">Back to log in</a>
            <?php } else { ?>
                <span class="eyebrow">Password help</span>
                <h1>Forgot your password?</h1>
                <p class="muted">Enter the email address you log in with and we'll send you a link to choose a new password.</p>
                <?php if ($error !== '') { ?><div class="form-error" role="alert"><?= e($error) ?></div><?php } ?>
                <form method="post" action="account_reset.php">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" autocomplete="username" required autofocus>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-block btn-lg">Send the link</button>
                    </div>
                </form>
                <p class="auth-links"><a href="login.php">Back to log in</a></p>
            <?php } ?>

        <?php } elseif ($state === 'valid') { ?>
            <span class="eyebrow">Your account</span>
            <h1>Choose a password</h1>
            <p class="muted">Use at least <?= PASSWORD_MIN_LENGTH ?> characters. A short phrase is easier to remember than a jumble.</p>
            <?php if ($error !== '') { ?><div class="form-error" role="alert"><?= e($error) ?></div><?php } ?>
            <form method="post" action="account_reset.php?token=<?= e(urlencode($token)) ?>">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="password">New password</label>
                    <input type="password" id="password" name="password" minlength="<?= PASSWORD_MIN_LENGTH ?>" autocomplete="new-password" required autofocus>
                </div>
                <div class="field">
                    <label for="password_confirm">Type it again</label>
                    <input type="password" id="password_confirm" name="password_confirm" minlength="<?= PASSWORD_MIN_LENGTH ?>" autocomplete="new-password" required>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Save password</button>
                </div>
            </form>

        <?php } else { ?>
            <span class="eyebrow">Link not usable</span>
            <h1><?= $state === 'expired' ? 'This link has expired' : 'This link has already been used' ?></h1>
            <p class="muted">
                <?= $state === 'expired'
                    ? 'For your security, password links only work for a limited time.'
                    : 'Password links work once. If you\'ve already set your password, just log in.' ?>
                You can request a fresh link below.
            </p>
            <div class="form-actions">
                <a class="btn btn-primary" href="account_reset.php">Send a new link</a>
                <a class="btn btn-outline" href="login.php">Log in</a>
            </div>
        <?php } ?>
        </div>
    </div>
</section>
<?php page_end();
