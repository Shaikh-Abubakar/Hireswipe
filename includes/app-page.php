<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

/** A tab that is not built yet. Profile also gets the Sign out button. */
function placeholder_page(string $role, string $tab, string $title): void {
    $user = require_role($role);
    require __DIR__ . '/app-layout-top.php';
    echo '<h1>' . e($title) . '</h1><p class="muted">This section is coming soon.</p>';
    if ($tab === 'profile') {
        echo '<p><a class="btn btn-ghost" href="' . e(url($role . '/notification-settings.php')) . '">Notification Center</a></p>';
        echo '<form method="post" action="' . e(url('auth/logout.php')) . '">'
            . '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
            . '<button class="btn btn-ghost" type="submit">Sign out</button></form>';
    }
    require __DIR__ . '/app-layout-bottom.php';
}
