<?php
/**
 * login.php - email + password log in. Logged-in visitors go straight to their properties.
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = post_str('email');
    if (!app_csrf_valid($_POST['csrf_token'] ?? null)) {
        $error = 'This page had expired. Please try again.';
    } else {
        $result = attempt_login($email, (string)($_POST['password'] ?? ''));
        if (is_array($result)) {
            app_login_success((int)$result['GD_User_ID']);
            redirect('dashboard.php');
        }
        $error = $result;
    }
}

page_start('Log In', ['public' => true, 'nav' => 'login']);
?>
<section class="auth">
    <div class="card auth-card">
        <div class="card-body">
            <span class="eyebrow">Client log in</span>
            <h1>Welcome back</h1>
            <p class="muted">Log in to see your properties and start a new evaluation.</p>

            <?php if ($error !== '') { ?>
            <div class="form-error" role="alert"><?= e($error) ?></div>
            <?php } ?>

            <form method="post" action="login.php" novalidate>
                <?= csrf_field() ?>
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Log in</button>
                </div>
            </form>
            <p class="auth-links"><a href="account_reset.php">Forgot your password?</a></p>
        </div>
    </div>
</section>
<?php page_end();
