# Gerdts

Investment outlook for residential and commercial properties.
PHP + MySQL, hosted on Bluehost at **https://kirbypark.net/gerdts**.

## Setup on the server

1. Upload the repo's files to `public_html/gerdts/` (everything except `.git`).
2. Copy `config.example.php` to `config.php` and put in the database password
   (`DB_PASS`). Check `APP_SESSION_PATH` matches the session folder
   (`/home2/kirbypar/sessions/gerdts` - use `/home/...` if that's the account's home).
3. In phpMyAdmin (`kirbypar_gerdts` > SQL), run the files in `sql/` that haven't
   been run yet, in order. `001`–`003` are done on the server; `004` adds the
   evaluation inputs (CCIM DCF model).
4. Your account has no password yet, so go to `/gerdts/account_reset.php`, enter your
   email, and use the emailed link to set one.

## Roles

Defined in `config.php` (`USER_ROLES`), lowest to highest:

| Role | Can |
|---|---|
| User | Research properties; sees only their own evaluations |
| Admin | Also approves access requests, adds users, sets accounts active / pending / inactive, deletes them, emails password links |
| Overlord | Also sets anyone's role and manages admins |

No one edits their own role or account from the Users page (use My Account), so
an overlord can't lock themselves out.

Admins and overlords get **Admin tools** on their My Account page (and in the top
bar). Waiting access requests show as a "!" badge on the Manage Users tile, a count
in the top bar, and a notice on the dashboard.

## Accounts

Each account has a state (`GD_User_State`); only **active** accounts can log in.

| State | Meaning |
|---|---|
| Pending | Asked for access on the Request Access page; waiting for an admin |
| Active | Approved, or added by an admin |
| Inactive | Turned off by an admin, or a declined request |

People ask for access on `request_access.php`, which saves a pending account with
no password and tells them their request is being evaluated. When an admin approves
it (or sets any password-less account to Active), the person is emailed a one-time
link, good for 7 days, to choose a password. Admins can also add a user directly;
that account starts active and gets the same email. "Forgot
your password?" on the login page sends a one-time link good for 1 hour. Only a
SHA-256 of each link's token is stored.

## Layout

| Path | What |
|---|---|
| `index.php` | Public front page (marketing; copy is a first draft) |
| `request_access.php` | Public form to ask for an account |
| `login.php`, `logout.php`, `account_reset.php` | Log in / out, set or reset password |
| `dashboard.php` | A user's evaluations + "New evaluation" |
| `evaluation_edit.php` | The CCIM DCF input form, in 7 steps (new evaluation when there's no id) |
| `evaluation.php` | One evaluation: progress and an input summary (results to come) |
| `includes/model/` | The CCIM DCF model: inputs, form pieces, step forms, calculations, results display (spec: `docs/model/`) |
| `tests/` | `php tests/run_model_tests.php` checks the calculations against Excel. Not needed on the server |
| `tools/` | Python scripts that fill in and read the CCIM workbook to make test cases. Not needed on the server |
| `account.php` | My Account: Admin tools (admins and up), name, password |
| `users.php`, `user_edit.php` | Manage users: access requests, accounts (admin and up) |
| `includes/` | Shared code (blocked from the web by `.htaccess`) |
| `assets/` | CSS and images |
| `sql/` | Database scripts to run by hand (blocked from the web) |

Every page starts with `require_once __DIR__ . '/includes/bootstrap.php';` and then
`require_login()` or `require_role(ROLE_ADMIN)`. Every form that changes data
includes `csrf_field()` and is checked with `require_csrf()`.
