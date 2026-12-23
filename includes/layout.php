<?php
/**
 * includes/layout.php
 *
 * The shared page frame.
 *
 *   page_start('Your Properties', ['nav' => 'dashboard']);   // logged-in pages
 *   page_start('Log In', ['public' => true]);                // front page, login, password pages
 *   ...page content...
 *   page_end();
 */

/** Address of a CSS/JS/image file with its modified time, so browsers fetch new copies. */
function asset_url(string $path): string
{
    $modified = @filemtime(dirname(__DIR__) . '/' . $path);
    return e($path . ($modified ? '?v=' . $modified : ''));
}

/** The Gerdts mark: a roofline with a rising line through it. */
function logo_svg(int $size = 28): string
{
    return '<svg class="logo-mark" width="' . $size . '" height="' . $size . '" viewBox="0 0 32 32" aria-hidden="true">'
         . '<rect width="32" height="32" rx="8" fill="#1f5f4a"/>'
         . '<path d="M7 15.5 16 8l9 7.5V24a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1z" fill="none" stroke="#fff" stroke-width="2" stroke-linejoin="round"/>'
         . '<path d="M10.5 21.5l3.5-3.5 2.5 2 5-5" fill="none" stroke="#e0b46a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'
         . '</svg>';
}

function page_start(string $title, array $opts = []): void
{
    $public = !empty($opts['public']);
    $nav    = $opts['nav'] ?? '';
    $user   = $public ? (empty($_SESSION['user_id']) ? null : current_user()) : current_user();
    $flash  = take_flash();
    $body   = trim(($opts['body_class'] ?? '') . ($public ? ' public' : ' app'));
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="same-origin">
    <title><?= e($title) ?> · Gerdts</title>
    <meta name="description" content="Gerdts - investment outlook for residential and commercial properties.">
    <link rel="icon" href="<?= asset_url('assets/img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap">
    <link rel="stylesheet" href="<?= asset_url('assets/css/gerdts.css') ?>">
</head>
<body class="<?= e($body) ?>">
<header class="topbar">
    <div class="wrap topbar-inner">
        <a class="brand" href="<?= $user ? 'dashboard.php' : 'index.php' ?>"><?= logo_svg() ?><span>Gerdts</span></a>
        <?php if ($user && !$public) { ?>
        <nav class="mainnav" aria-label="Main">
            <a href="dashboard.php"<?= $nav === 'dashboard' ? ' class="active"' : '' ?>>Properties</a>
            <?php if (role_at_least($user['GD_User_Role'], ROLE_ADMIN)) { ?>
            <?php $waiting = pending_request_count(); ?>
            <a href="account.php#admin-tools"<?= $nav === 'admin' ? ' class="active"' : '' ?>>Admin tools<?php if ($waiting) { ?> <span class="nav-count" title="<?= $waiting ?> access request<?= $waiting === 1 ? '' : 's' ?> to review"><?= $waiting ?></span><?php } ?></a>
            <?php } ?>
        </nav>
        <div class="usernav">
            <a href="account.php" class="usernav-name<?= $nav === 'account' ? ' active' : '' ?>" title="My account">
                <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['GD_User_Name'] ?: $user['GD_Username'], 0, 1))) ?></span>
                <span class="usernav-text"><?= e($user['GD_User_Name'] ?: $user['GD_Username']) ?></span>
            </a>
            <form action="logout.php" method="post" class="inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-quiet btn-sm">Log out</button>
            </form>
        </div>
        <?php } else { ?>
        <nav class="mainnav public-nav" aria-label="Main">
            <?php if ($nav === 'home') { ?>
            <a href="#features">Features</a>
            <a href="#how">How it works</a>
            <?php } ?>
        </nav>
        <div class="usernav">
            <?php if ($user) { ?>
            <a href="dashboard.php" class="btn btn-primary btn-sm">Go to your properties</a>
            <?php } elseif ($nav !== 'login') { ?>
            <?php if ($nav !== 'request') { ?><a href="request_access.php" class="btn btn-quiet btn-sm hide-sm">Request access</a><?php } ?>
            <a href="login.php" class="btn btn-outline btn-sm">Client log in</a>
            <?php } ?>
        </div>
        <?php } ?>
    </div>
</header>
<main>
<?php if ($flash) { ?>
    <div class="wrap">
        <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    </div>
<?php } ?>
<?php
}

function page_end(): void
{
    ?>
</main>
<footer class="footer">
    <div class="wrap footer-inner">
        <span class="brand brand-sm"><?= logo_svg(20) ?><span>Gerdts</span></span>
        <span class="muted">&copy; <?= date('Y') ?> Gerdts. Investment outlook for residential and commercial property.</span>
    </div>
</footer>
</body>
</html>
<?php
}
