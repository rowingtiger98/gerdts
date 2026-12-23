<?php
/**
 * logout.php - posted from the Log out button (with the CSRF token, so another
 * site can't log people out).
 */
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !app_csrf_valid($_POST['csrf_token'] ?? null)) {
    redirect(empty($_SESSION['user_id']) ? 'index.php' : 'dashboard.php');
}

app_logout('index.php');
