<?php
/**
 * includes/auth.php
 *
 * Who is logged in, and what their role lets them do. Roles are defined in
 * config.php (ROLE_USER, ROLE_ADMIN, ROLE_OVERLORD, USER_ROLES).
 *
 * The user's row is read again on every request, so a role change, a disabled
 * account or a deleted account takes effect on the user's next click.
 */

/** Rank of a role: 0 user, 1 admin, 2 overlord; -1 for anything unknown. */
function role_rank(?string $role): int
{
    $rank = array_search($role, array_keys(USER_ROLES), true);
    return $rank === false ? -1 : $rank;
}

/** True if $role is $minimum or higher. */
function role_at_least(?string $role, string $minimum): bool
{
    return role_rank($role) >= 0 && role_rank($role) >= role_rank($minimum);
}

/** Label for a role, e.g. 'Admin'. */
function role_label(?string $role): string
{
    return USER_ROLES[$role] ?? 'Unknown';
}

/** The logged-in user's row, or null. Logs out a disabled or deleted account. */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;

    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $row = db_row('SELECT * FROM GD_User_Accounts WHERE GD_User_ID = ?', [(int)$_SESSION['user_id']]);
    if ($row === null || $row['GD_User_State'] !== USER_STATE_ACTIVE) {
        app_logout('login.php', 'Your account is no longer active. Contact us if you think this is a mistake.');
    }
    $user = $row;
    return $user;
}

/** For pages that need a login. Enforces the idle timeout. Returns the user's row. */
function require_login(): array
{
    if (empty($_SESSION['user_id'])) {
        redirect('login.php');
    }
    if (app_session_idle_expired()) {
        app_logout('login.php', 'You were logged out after a period of inactivity.');
    }
    $_SESSION['last_activity'] = time();
    return current_user();
}

/** For pages limited to $minimum role and up. Others are sent to the dashboard. */
function require_role(string $minimum): array
{
    $user = require_login();
    if (!role_at_least($user['GD_User_Role'], $minimum)) {
        flash('You don\'t have access to that page.', 'error');
        redirect('dashboard.php');
    }
    return $user;
}

/**
 * True if $actor may edit, disable, delete or email $target. Admins manage
 * accounts below them (users); overlords manage everyone. No one manages their
 * own account here - that's what My Account is for - so you can't lock yourself out.
 */
function can_manage_user(array $actor, array $target): bool
{
    if ((int)$actor['GD_User_ID'] === (int)$target['GD_User_ID']) {
        return false;
    }
    if ($actor['GD_User_Role'] === ROLE_OVERLORD) {
        return true;
    }
    return role_at_least($actor['GD_User_Role'], ROLE_ADMIN)
        && role_rank($target['GD_User_Role']) < role_rank($actor['GD_User_Role']);
}

/** True if $actor may set people's roles (overlords only). */
function can_set_roles(array $actor): bool
{
    return $actor['GD_User_Role'] === ROLE_OVERLORD;
}
