<?php
/**
 * config.example.php
 *
 * Copy this file to config.php and fill in the real values. config.php is
 * git-ignored so database credentials never end up in the repository.
 */

// Database (Bluehost cPanel > MySQL Databases)
const DB_HOST = 'localhost';
const DB_NAME = 'kirbypar_gerdts';
const DB_USER = 'kirbypar_gerdts';
const DB_PASS = 'change-me';

// Session storage, OUTSIDE public_html so session files can't be fetched over the web.
// Leave empty to use PHP's default session path.
const APP_SESSION_PATH = '/home2/kirbypar/sessions/gerdts';

// Seconds a logged-in user can be idle before being logged out.
const APP_IDLE_TIMEOUT = 1800;

// Full public URL of the site (no trailing slash). Used for links in emails and
// for the session cookie path - never taken from the request, so a forged Host
// header can't point password links at another site.
const APP_BASE_URL = 'https://kirbypark.net/gerdts';

// "From" address on every email the site sends (new-user invites, password resets).
const MAIL_FROM      = 'no-reply@kirbypark.net';
const MAIL_FROM_NAME = 'Gerdts';

// Address shown on the front page for people who want an account.
const CONTACT_EMAIL = 'info@kirbypark.net';

// User roles, lowest to highest. The keys are what's stored in GD_User_Role.
//   user     - researches properties and sees their own evaluations
//   admin    - also creates, edits, disables and deletes user accounts
//   overlord - also sets a user's role (user / admin / overlord)
const ROLE_USER     = 'user';
const ROLE_ADMIN    = 'admin';
const ROLE_OVERLORD = 'overlord';
const USER_ROLES    = [
    ROLE_USER     => 'User',
    ROLE_ADMIN    => 'Admin',
    ROLE_OVERLORD => 'Overlord',
];
