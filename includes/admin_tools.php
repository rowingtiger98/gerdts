<?php
/**
 * includes/admin_tools.php
 *
 * The Admin Tools tiles shown on My Account for admins and overlords (same idea
 * as NSXCA's templates/partials/admin-tools.php). To add a tool, add an entry to
 * admin_tool_list(): who can see it, where it goes, and an optional count of
 * things waiting, which puts a "!" and a "N waiting" tag on the tile.
 */

/** Line icons for the tiles (24x24, drawn with the current text colour). */
const ADMIN_TOOL_ICONS = [
    'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.7c1.9.7 3.1 2.5 3.5 5.3"/>',
];

/** The tools $user can see, in display order. */
function admin_tool_list(array $user): array
{
    $tools = [];

    if (role_at_least($user['GD_User_Role'], ROLE_ADMIN)) {
        $waiting = pending_request_count();
        $tools[] = [
            'title'   => 'Manage users',
            'href'    => 'users.php' . ($waiting ? '#requests' : ''),
            'icon'    => 'users',
            'text'    => $waiting
                ? 'Review access requests from people who want an account, then approve or decline them.'
                : 'Add users, set accounts active, pending or inactive, and email password links.'
                  . (can_set_roles($user) ? ' As an overlord you also set roles.' : ''),
            'waiting' => $waiting,
        ];
    }

    return $tools;
}

/** Prints the Admin Tools section, or nothing if $user has no tools. */
function render_admin_tools(array $user): void
{
    $tools = admin_tool_list($user);
    if (!$tools) {
        return;
    }
    ?>
    <section class="admin-section" id="admin-tools">
        <div class="admin-section-head">
            <h2>Admin tools</h2>
            <p class="muted">You're <?= $user['GD_User_Role'] === ROLE_OVERLORD ? 'an overlord' : 'an admin' ?> on Gerdts.</p>
        </div>
        <div class="admin-tools">
            <?php foreach ($tools as $tool) { $waiting = (int)($tool['waiting'] ?? 0); ?>
            <a class="card admin-tool<?= $waiting ? ' admin-tool-alert' : '' ?>" href="<?= e($tool['href']) ?>">
                <span class="tool-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= ADMIN_TOOL_ICONS[$tool['icon']] ?? '' ?></svg>
                </span>
                <div class="admin-tool-text">
                    <h3><?= e($tool['title']) ?><?php if ($waiting) { ?> <span class="tag tag-wait"><?= $waiting ?> waiting</span><?php } ?></h3>
                    <p class="muted"><?= e($tool['text']) ?></p>
                </div>
                <?php if ($waiting) { ?>
                <span class="tool-flag" title="<?= $waiting ?> waiting for review" aria-label="<?= $waiting ?> waiting for review">!</span>
                <?php } ?>
            </a>
            <?php } ?>
        </div>
    </section>
    <?php
}
