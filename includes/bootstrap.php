<?php
/**
 * includes/bootstrap.php
 *
 * The first thing every page requires. Loads config, starts the session and
 * pulls in the shared helpers.
 *
 *   require_once __DIR__ . '/includes/bootstrap.php';
 *   $user = require_login();             // any logged-in user
 *   $user = require_role(ROLE_ADMIN);    // admins and overlords only
 */
$config = dirname(__DIR__) . '/config.php';
if (!is_file($config)) {
    http_response_code(500);
    exit('Gerdts is not configured yet: copy config.example.php to config.php and fill it in.');
}
require_once $config;

date_default_timezone_set('America/Chicago');

// Anything that goes wrong unexpectedly (database down, missing table, ...) is
// written to the error_log file in the site folder, and the visitor gets a plain
// apology page instead of a blank "500" - never the error details themselves.
set_exception_handler(function (Throwable $e): void {
    error_log('Gerdts: ' . get_class($e) . ': ' . $e->getMessage()
              . ' in ' . basename($e->getFile()) . ':' . $e->getLine()
              . ' (' . ($_SERVER['REQUEST_METHOD'] ?? '') . ' ' . ($_SERVER['REQUEST_URI'] ?? '') . ')');
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>Something went wrong · Gerdts</title></head>'
       . '<body style="font-family:system-ui,sans-serif;background:#f7f6f2;color:#1d2421;display:grid;place-items:center;min-height:100vh;margin:0;padding:24px">'
       . '<div style="max-width:440px;background:#fff;border:1px solid #e4e1d8;border-radius:16px;padding:32px">'
       . '<h1 style="font-size:1.4rem;margin:0 0 12px">Something went wrong</h1>'
       . '<p style="color:#66726d;margin:0 0 20px">We couldn\'t finish that request. Please try again in a few minutes.</p>'
       . '<a href="index.php" style="color:#1f5f4a;font-weight:600">Back to the home page</a></div></body></html>';
});

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/accounts.php';
require_once __DIR__ . '/evaluations.php';
require_once __DIR__ . '/model/inputs.php';
require_once __DIR__ . '/model/excel.php';
require_once __DIR__ . '/model/calc.php';
require_once __DIR__ . '/model/form.php';
require_once __DIR__ . '/model/steps.php';
require_once __DIR__ . '/model/results.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/admin_tools.php';

app_session_start();

/** HTML-escapes a value for output. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** Redirects to a page of this site and stops. */
function redirect(string $page): void
{
    header('Location: ' . $page);
    exit();
}

/** A one-time message shown at the top of the next page. $type: success, error or info. */
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

/** Returns and clears the waiting flash message, if any. */
function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

/** A posted text field, trimmed; '' when it's missing or not a string. */
function post_str(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** Ends the request unless this POST carries the session's CSRF token. */
function require_csrf(): void
{
    if (!app_csrf_valid($_POST['csrf_token'] ?? null)) {
        flash('This page had expired. Please try again.', 'error');
        $query = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
        redirect(basename($_SERVER['SCRIPT_NAME'] ?? 'index.php') . ($query ? '?' . $query : ''));
    }
}

/** Hidden CSRF field for a form that changes data. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(app_csrf_token()) . '">';
}
