<?php
/**
 * includes/accounts.php
 *
 * User accounts: logging in, creating and editing users, and the emailed
 * one-time links new users and forgetful users use to set a password.
 *
 * Password links: the emailed token is random; only its SHA-256 is stored
 * (GD_Password_Reset_ID), with an expiry (GD_Password_Reset_Timer). Using the
 * link clears both, so a link works once.
 */

const PASSWORD_MIN_LENGTH   = 10;
const USER_NAME_MAX_LENGTH  = 64;     // GD_User_Name VARCHAR(64)
const USER_EMAIL_MAX_LENGTH = 128;    // GD_Username VARCHAR(128)
const RESET_TOKEN_LIFETIME  = 3600;       // forgot-password link: 1 hour
const INVITE_TOKEN_LIFETIME = 7 * 86400;  // new user's welcome link: 7 days
const USER_PHONE_MAX_LENGTH   = 32;     // GD_Phone VARCHAR(32)
const REQUEST_MESSAGE_MAX     = 2000;   // characters kept from an access request's message

/*
 * Account states (GD_User_State). Only active accounts can log in.
 *   pending  - asked for access on the Request Access page; waiting for an admin
 *   active   - approved (or created by an admin); can log in once a password is set
 *   inactive - turned off by an admin, or a request that was declined
 */
const USER_STATE_PENDING  = 'pending';
const USER_STATE_ACTIVE   = 'active';
const USER_STATE_INACTIVE = 'inactive';
const USER_STATES = [
    USER_STATE_ACTIVE   => ['label' => 'Active',   'badge' => 'badge-green'],
    USER_STATE_PENDING  => ['label' => 'Pending',  'badge' => 'badge-brass'],
    USER_STATE_INACTIVE => ['label' => 'Inactive', 'badge' => 'badge-red'],
];

/* ------------------------------------------------------------------ */
/*  Logging in                                                        */
/* ------------------------------------------------------------------ */

/**
 * Checks an email and password. Returns the user's row, or an error string.
 * Unknown email and wrong password get the same message, so the form can't be
 * used to find out who has an account.
 */
function attempt_login(string $email, string $password)
{
    $bad = 'That email and password don\'t match an account.';
    if ($email === '' || $password === '') {
        return 'Enter your email and password.';
    }

    $row = db_row('SELECT * FROM GD_User_Accounts WHERE GD_Username = ?', [$email]);
    if ($row === null || !is_string($row['GD_Password']) || !password_verify($password, $row['GD_Password'])) {
        return $bad;
    }
    if ($row['GD_User_State'] !== USER_STATE_ACTIVE) {
        return 'This account isn\'t active. Contact us if you think this is a mistake.';
    }

    if (password_needs_rehash($row['GD_Password'], PASSWORD_DEFAULT)) {
        db_run('UPDATE GD_User_Accounts SET GD_Password = ? WHERE GD_User_ID = ?',
               [password_hash($password, PASSWORD_DEFAULT), $row['GD_User_ID']]);
    }
    db_run('UPDATE GD_User_Accounts SET GD_Last_Login = ? WHERE GD_User_ID = ?', [date('Y-m-d H:i:s'), $row['GD_User_ID']]);
    return $row;
}

/* ------------------------------------------------------------------ */
/*  Creating and editing users                                        */
/* ------------------------------------------------------------------ */

/** Collapses runs of whitespace and trims. */
function clean_name(string $name): string
{
    return trim(preg_replace('/\s+/u', ' ', $name) ?? '');
}

/** '' if the name and email are usable, otherwise what's wrong. */
function validate_user_fields(string $name, string $email): string
{
    if ($name === '') {
        return 'Enter the person\'s name.';
    }
    if (mb_strlen($name) > USER_NAME_MAX_LENGTH) {
        return 'The name can be at most ' . USER_NAME_MAX_LENGTH . ' characters.';
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return 'Enter a valid email address.';
    }
    if (strlen($email) > USER_EMAIL_MAX_LENGTH) {
        return 'The email address can be at most ' . USER_EMAIL_MAX_LENGTH . ' characters.';
    }
    return '';
}

/** True if another account (not $except_id) already uses $email. */
function email_in_use(string $email, int $except_id = 0): bool
{
    return db_row('SELECT 1 FROM GD_User_Accounts WHERE GD_Username = ? AND GD_User_ID <> ?', [$email, $except_id]) !== null;
}

/**
 * Creates an account with no password and emails the person a link to choose
 * one. Returns ['ok' => bool, 'error' => string, 'email_sent' => bool].
 */
function create_user(string $name, string $email, string $role): array
{
    $name  = clean_name($name);
    $email = trim($email);

    $error = validate_user_fields($name, $email);
    if ($error === '' && !isset(USER_ROLES[$role])) {
        $error = 'Choose a role.';
    }
    if ($error === '' && email_in_use($email)) {
        $error = 'There is already an account for ' . $email . '.';
    }
    if ($error !== '') {
        return ['ok' => false, 'error' => $error, 'email_sent' => false];
    }

    $token = new_password_token(INVITE_TOKEN_LIFETIME);
    try {
        db_run('INSERT INTO GD_User_Accounts
                    (GD_Username, GD_User_Name, GD_User_Role, GD_User_State, GD_Password, GD_Password_Reset_ID, GD_Password_Reset_Timer)
                VALUES (?, ?, ?, ?, NULL, ?, ?)',
               [$email, $name, $role, USER_STATE_ACTIVE, $token['hash'], $token['expires']]);
    } catch (PDOException $e) {
        error_log('Gerdts: could not create user ' . $email . ': ' . $e->getMessage());
        return ['ok' => false, 'error' => 'The account could not be created. Please try again.', 'email_sent' => false];
    }

    $sent = send_welcome_email($email, $name, $token['link']);
    if (!$sent) {
        error_log('Gerdts: welcome email to ' . $email . ' failed to send');
    }
    return ['ok' => true, 'error' => '', 'email_sent' => $sent];
}

/** A user's row by ID, or null. */
function find_user(int $id): ?array
{
    return db_row('SELECT * FROM GD_User_Accounts WHERE GD_User_ID = ?', [$id]);
}

/**
 * Emails $user a one-time link to set their password: the 7-day welcome link if
 * they've never set one, otherwise the 1-hour reset link. Replaces any earlier link.
 */
function send_password_link(array $user): bool
{
    $invite = user_needs_password($user);
    $token  = new_password_token($invite ? INVITE_TOKEN_LIFETIME : RESET_TOKEN_LIFETIME);

    db_run('UPDATE GD_User_Accounts SET GD_Password_Reset_ID = ?, GD_Password_Reset_Timer = ? WHERE GD_User_ID = ?',
           [$token['hash'], $token['expires'], $user['GD_User_ID']]);

    return $invite
        ? send_welcome_email($user['GD_Username'], $user['GD_User_Name'] ?? '', $token['link'])
        : send_password_reset_email($user['GD_Username'], $token['link']);
}

/** True if the account has never had a password set (welcome email not used yet). */
function user_needs_password(array $user): bool
{
    return !is_string($user['GD_Password']) || $user['GD_Password'] === '';
}

/** Label and badge class for a user's state. */
function user_state_info(?string $state): array
{
    return USER_STATES[$state] ?? ['label' => ucfirst((string)$state), 'badge' => ''];
}

/* ------------------------------------------------------------------ */
/*  Access requests                                                   */
/* ------------------------------------------------------------------ */

/**
 * Records a Request Access form as a pending account (role user, no password).
 * Returns '' when the request is recorded - or when the email already has an
 * account, so the form can't be used to find out who has one - otherwise what's
 * wrong with the form.
 */
function create_access_request(string $name, string $email, string $phone, string $message): string
{
    $name    = clean_name($name);
    $email   = trim($email);
    $phone   = trim($phone);
    $message = trim(str_replace("\r\n", "\n", $message));

    $error = validate_user_fields($name, $email);
    if ($error !== '') {
        return $error;
    }
    if (mb_strlen($phone) > USER_PHONE_MAX_LENGTH) {
        return 'The phone number can be at most ' . USER_PHONE_MAX_LENGTH . ' characters.';
    }
    if (mb_strlen($message) > REQUEST_MESSAGE_MAX) {
        return 'Please keep your message under ' . REQUEST_MESSAGE_MAX . ' characters.';
    }
    if (email_in_use($email)) {
        return '';
    }

    try {
        db_run('INSERT INTO GD_User_Accounts
                    (GD_Username, GD_User_Name, GD_Phone, GD_User_Role, GD_User_State, GD_Request_Message, GD_Requested_At)
                VALUES (?, ?, ?, ?, ?, ?, ?)',
               [$email, $name, $phone !== '' ? $phone : null, ROLE_USER, USER_STATE_PENDING,
                $message !== '' ? $message : null, date('Y-m-d H:i:s')]);
    } catch (PDOException $e) {
        error_log('Gerdts: could not save access request for ' . $email . ': ' . $e->getMessage());
        return 'Your request couldn\'t be saved. Please try again in a few minutes.';
    }
    return '';
}

/** How many access requests are waiting for an admin. */
function pending_request_count(): int
{
    static $count = null;
    if ($count === null) {
        $count = (int)db_row('SELECT COUNT(*) AS n FROM GD_User_Accounts WHERE GD_User_State = ?', [USER_STATE_PENDING])['n'];
    }
    return $count;
}

/**
 * Sets a user's state. When an account becomes active and has never had a
 * password (an approved request), the welcome email goes out so they can set one.
 * Returns ['changed' => bool, 'welcome_sent' => bool|null] - null when no email was due.
 */
function set_user_state(array $user, string $state): array
{
    if (!isset(USER_STATES[$state]) || $user['GD_User_State'] === $state) {
        return ['changed' => false, 'welcome_sent' => null];
    }
    db_run('UPDATE GD_User_Accounts SET GD_User_State = ? WHERE GD_User_ID = ?', [$state, $user['GD_User_ID']]);

    if ($state !== USER_STATE_ACTIVE) {
        // A link sent earlier mustn't let a non-active account set a password.
        db_run('UPDATE GD_User_Accounts SET GD_Password_Reset_ID = NULL, GD_Password_Reset_Timer = NULL WHERE GD_User_ID = ?',
               [$user['GD_User_ID']]);
        return ['changed' => true, 'welcome_sent' => null];
    }
    if (!user_needs_password($user)) {
        return ['changed' => true, 'welcome_sent' => null];
    }
    $sent = send_password_link($user);
    if (!$sent) {
        error_log('Gerdts: welcome email to ' . $user['GD_Username'] . ' failed to send');
    }
    return ['changed' => true, 'welcome_sent' => $sent];
}

/* ------------------------------------------------------------------ */
/*  Password links                                                    */
/* ------------------------------------------------------------------ */

/** A new one-time token: the token for the link, its hash to store, expiry, and the link. */
function new_password_token(int $lifetime): array
{
    $token = bin2hex(random_bytes(32));
    return [
        'token'   => $token,
        'hash'    => hash('sha256', $token),
        'expires' => date('Y-m-d H:i:s', time() + $lifetime),
        'link'    => APP_BASE_URL . '/account_reset.php?token=' . urlencode($token),
    ];
}

/**
 * Forgot password: if $email belongs to an active account, stores a new token and
 * emails the link. Says nothing either way, so the form can't reveal who has an account.
 */
function request_password_reset(string $email): void
{
    $email = trim($email);
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return;
    }
    $user = db_row('SELECT * FROM GD_User_Accounts WHERE GD_Username = ? AND GD_User_State = ?', [$email, USER_STATE_ACTIVE]);
    if ($user !== null && !send_password_link($user)) {
        error_log('Gerdts: password email to ' . $email . ' failed to send');
    }
}

/** Checks a token from an emailed link: 'valid', 'expired' or 'invalid'. */
function check_password_token(string $token): string
{
    if ($token === '') {
        return 'invalid';
    }
    $row = db_row('SELECT GD_Password_Reset_Timer FROM GD_User_Accounts WHERE GD_Password_Reset_ID = ?',
                  [hash('sha256', $token)]);
    if ($row === null) {
        return 'invalid';
    }
    return strtotime($row['GD_Password_Reset_Timer']) < time() ? 'expired' : 'valid';
}

/**
 * Sets the password for the account that owns $token and clears the token. The
 * check and the update are one statement, so a link can't be used twice.
 */
function complete_password_reset(string $token, string $password): bool
{
    if ($token === '' || strlen($password) < PASSWORD_MIN_LENGTH) {
        return false;
    }
    $stmt = db_run('UPDATE GD_User_Accounts
                       SET GD_Password = ?, GD_Password_Reset_ID = NULL, GD_Password_Reset_Timer = NULL
                     WHERE GD_Password_Reset_ID = ? AND GD_Password_Reset_Timer >= ?',
                   [password_hash($password, PASSWORD_DEFAULT), hash('sha256', $token), date('Y-m-d H:i:s')]);
    return $stmt->rowCount() === 1;
}

/** '' if $password is acceptable and matches $confirm, otherwise what's wrong. */
function validate_new_password(string $password, string $confirm): string
{
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        return 'Use at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    }
    if (!hash_equals($password, $confirm)) {
        return 'The two passwords don\'t match.';
    }
    return '';
}

/* ------------------------------------------------------------------ */
/*  Emails                                                            */
/* ------------------------------------------------------------------ */

function send_welcome_email(string $to, string $name, string $link): bool
{
    $days      = INVITE_TOKEN_LIFETIME / 86400;
    $safe_link = e($link);
    $login_url = e(APP_BASE_URL . '/login.php');
    $greeting  = $name !== '' ? 'Hi ' . e($name) . ',' : 'Hello,';

    $html = "<p>$greeting</p>"
          . '<p>A Gerdts account has been created for you. Click the link below to choose your password. '
          . "The link can be used once and expires in $days days.</p>"
          . '<p><a href="' . $safe_link . '">' . $safe_link . '</a></p>'
          . '<p>After that, log in at <a href="' . $login_url . '">' . $login_url . '</a> using this email address.</p>'
          . '<p>If the link has expired, use <strong>Forgot your password?</strong> on the login page to get a new one.</p>';

    return send_site_email($to, 'Your Gerdts account', $html);
}

function send_password_reset_email(string $to, string $link): bool
{
    $minutes   = RESET_TOKEN_LIFETIME / 60;
    $safe_link = e($link);

    $html = '<p>We received a request to reset your Gerdts password. Click the link below to choose a new one. '
          . "The link can be used once and expires in $minutes minutes.</p>"
          . '<p><a href="' . $safe_link . '">' . $safe_link . '</a></p>'
          . '<p>If you didn\'t ask for this, you can ignore this email. Your password won\'t change.</p>';

    return send_site_email($to, 'Reset your Gerdts password', $html);
}
