<?php
/**
 * includes/session.php
 *
 * Session settings and lifecycle, adapted from ContactBook's SessionBootstrap.php.
 * The cookie is limited to the site's own path (/gerdts/), so it isn't sent to,
 * or clobbered by, other apps on kirbypark.net.
 */

const APP_SESSION_NAME   = 'gerdts_session';
const APP_GC_MAXLIFETIME = 7200;  // 2 hours
const APP_GC_PROBABILITY = 1;
const APP_GC_DIVISOR     = 100;   // 1% chance per request
if (!defined('APP_IDLE_TIMEOUT')) {
    define('APP_IDLE_TIMEOUT', 1800);
}

/** Configures and starts the session. Safe to call more than once. */
function app_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (APP_SESSION_PATH !== '') {
        session_save_path(APP_SESSION_PATH);
    }
    ini_set('session.gc_maxlifetime', (string)APP_GC_MAXLIFETIME);
    ini_set('session.gc_probability', (string)APP_GC_PROBABILITY);
    ini_set('session.gc_divisor', (string)APP_GC_DIVISOR);
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    $path = parse_url(APP_BASE_URL, PHP_URL_PATH);
    $path = ($path === null || $path === '' || $path === false) ? '/' : rtrim($path, '/') . '/';
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $path,
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name(APP_SESSION_NAME);
    session_start();
}

/** Call right after the password checks out. New session ID, then the login state. */
function app_login_success(int $user_id): void
{
    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['user_id']       = $user_id;
    $_SESSION['last_activity'] = time();
}

/** True if the logged-in user has been idle longer than APP_IDLE_TIMEOUT. */
function app_session_idle_expired(): bool
{
    return isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > APP_IDLE_TIMEOUT);
}

/**
 * Full teardown: clears the session, expires the cookie and deletes the session
 * file. $message, if given, is shown once on the login page.
 */
function app_logout(string $redirectTo = 'login.php', ?string $message = null): void
{
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'],
        'domain'   => $params['domain'],
        'secure'   => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);
    session_destroy();

    if ($message !== null) {
        session_start();
        $_SESSION['flash'] = ['message' => $message, 'type' => 'info'];
    }

    header('Location: ' . $redirectTo);
    exit();
}

/** This session's CSRF token, made on first use. */
function app_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function app_csrf_valid($token): bool
{
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
