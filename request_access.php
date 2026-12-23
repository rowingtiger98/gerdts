<?php
/**
 * request_access.php - the public "Request access" form. Saves the person as a
 * pending account; an admin approves (which emails them a set-password link) or
 * declines it on Manage Users.
 *
 * Spam protection, light for now: a hidden "website" field people never see (bots
 * fill it in), a minimum time on the page, and a cap on requests per browser session.
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

const REQUEST_MIN_SECONDS  = 3;   // faster than this is a bot
const REQUEST_MAX_PER_SESSION = 3;

$f = ['name' => '', 'email' => '', 'phone' => '', 'message' => ''];
$error = '';
$done  = $_SESSION['request_done'] ?? null;   // name + email shown on the thank-you screen
unset($_SESSION['request_done']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $key => $_) {
        $f[$key] = post_str($key);
    }
    $started = (int)($_SESSION['request_form_at'] ?? 0);
    $count   = (int)($_SESSION['request_count'] ?? 0);

    if (!app_csrf_valid($_POST['csrf_token'] ?? null)) {
        $error = 'This page had expired. Please try again.';
    } elseif (post_str('website') !== '' || $started === 0 || time() - $started < REQUEST_MIN_SECONDS) {
        // Looks automated: act as if it worked, save nothing.
        $_SESSION['request_done'] = ['name' => clean_name($f['name']), 'email' => $f['email']];
        redirect('request_access.php');
    } elseif ($count >= REQUEST_MAX_PER_SESSION) {
        $error = 'We\'ve already received your request. We\'ll be in touch soon.';
    } elseif (($error = create_access_request($f['name'], $f['email'], $f['phone'], $f['message'])) === '') {
        $_SESSION['request_count'] = $count + 1;
        $_SESSION['request_done']  = ['name' => clean_name($f['name']), 'email' => trim($f['email'])];
        redirect('request_access.php');   // Post/Redirect/Get: a refresh won't send it twice
    }
}

$_SESSION['request_form_at'] = time();

page_start($done ? 'Request Received' : 'Request Access', ['public' => true, 'nav' => 'request']);
?>
<section class="auth">
    <div class="card auth-card auth-card-wide">
        <div class="card-body">
        <?php if ($done) { ?>
            <div class="empty-icon" style="margin:0 0 18px">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </div>
            <span class="eyebrow">Request received</span>
            <h1>Thanks<?= $done['name'] !== '' ? ', ' . e(explode(' ', $done['name'])[0]) : '' ?>. Your request is being evaluated.</h1>
            <p>We review every request personally. Once yours is approved, we'll email <strong><?= e($done['email']) ?></strong> a link to choose your password and get started.</p>
            <p class="muted small">There's nothing else you need to do for now. If you don't hear from us in a few business days, check your spam folder or write to <a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a>.</p>
            <div class="form-actions">
                <a class="btn btn-outline" href="index.php">Back to the home page</a>
            </div>
        <?php } else { ?>
            <span class="eyebrow">Request access</span>
            <h1>Get started with Gerdts</h1>
            <p class="muted">Tell us a little about yourself. We review each request and will email you once your account is approved.</p>

            <?php if ($error !== '') { ?><div class="form-error" role="alert"><?= e($error) ?></div><?php } ?>

            <form method="post" action="request_access.php">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="field">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" value="<?= e($f['name']) ?>" maxlength="<?= USER_NAME_MAX_LENGTH ?>" autocomplete="name" required autofocus>
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= e($f['email']) ?>" maxlength="<?= USER_EMAIL_MAX_LENGTH ?>" autocomplete="email" required>
                        <p class="hint">This will be your username.</p>
                    </div>
                    <div class="field full">
                        <label for="phone">Phone <span class="muted">(optional)</span></label>
                        <input type="text" id="phone" name="phone" value="<?= e($f['phone']) ?>" maxlength="<?= USER_PHONE_MAX_LENGTH ?>" autocomplete="tel" inputmode="tel">
                    </div>
                    <div class="field full">
                        <label for="message">What kind of properties are you looking at? <span class="muted">(optional)</span></label>
                        <textarea id="message" name="message" rows="4" maxlength="<?= REQUEST_MESSAGE_MAX ?>"><?= e($f['message']) ?></textarea>
                    </div>
                    <div class="hp-field" aria-hidden="true">
                        <label for="website">Leave this empty</label>
                        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-lg">Send request</button>
                    <a href="index.php" class="btn btn-quiet">Cancel</a>
                </div>
            </form>
            <p class="auth-links">Already have an account? <a href="login.php">Log in</a></p>
        <?php } ?>
        </div>
    </div>
</section>
<?php page_end();
