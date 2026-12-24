<?php
declare(strict_types=1);
require_once __DIR__ . '/list.php';
require_once __DIR__ . '/notify.php';

/* The notification list and the Notification Center, for both roles. */

/** The page a notification opens. Built only from the role, a known type and an integer ID. */
function notification_target(string $role, string $type, ?int $relatedId): string {
    return match (true) {
        $type === 'invitation' && $role === 'seeker' => 'seeker/apply.php?list=invited',
        $type === 'application' && $role === 'employer' => $relatedId
            ? 'employer/candidate.php?id=' . $relatedId : 'employer/search.php?tab=applied',
        $type === 'match', $type === 'interview' => "$role/interview.php",
        default => "$role/notifications.php",
    };
}

function notification_icon(string $type): string {
    $path = match ($type) {
        'match' => 'M12 21s-8-5-8-11a4.5 4.5 0 0 1 8-3 4.5 4.5 0 0 1 8 3c0 6-8 11-8 11z',
        'invitation' => 'M3 6h18v12H3zM3 7l9 7 9-7',
        'application' => 'M16 21a7 7 0 0 0-14 0M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M19 8v6M16 11h6',
        'interview' => 'M3 5h18v16H3zM3 10h18M8 3v4M16 3v4',
        default => 'M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M14 21h-4',
    };
    return '<span class="notif-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . $path . '"/></svg></span>';
}

function notification_item(array $row): string {
    $time = (int)$row['created'];
    return '<li><form method="post">'
        . '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
        . '<input type="hidden" name="action" value="open">'
        . '<input type="hidden" name="id" value="' . (int)$row['id'] . '">'
        . '<button type="submit" class="job notif' . ($row['is_read'] ? '' : ' is-unread') . '">'
        . notification_icon($row['type'])
        . '<span class="notif-text"><strong>' . e($row['title']) . '</strong><span>' . e($row['message']) . '</span>'
        . '<time class="muted" datetime="' . gmdate('Y-m-d\TH:i:s\Z', $time) . '">'
        . gmdate('j M Y, H:i', $time) . ' UTC</time>'
        . ($row['is_read'] ? '' : '<span class="notif-new">Unread</span>')
        . '</span></button></form></li>';
}

function notification_page(int $userId, string $role, string $cursor = ''): array {
    return keyset_page(
        'x.id, x.type, x.title, x.message, x.is_read, UNIX_TIMESTAMP(x.created_at) AS created',
        'FROM notifications x', 'x.user_id = ? AND x.role = ? AND x.is_deleted = 0', [$userId, $role],
        'x.created_at', 'x.id', $cursor, 'notification_item');
}

function notification_screen(string $role): void {
    $user = require_role($role);
    $userId = (int)$user['id'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $action = post('action');
        if ($action === 'list') {
            json_reply(['ok' => true] + notification_page($userId, $role, post('cursor')));
        }
        if ($action === 'read_all') {
            db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND role = ? AND is_read = 0')
                ->execute([$userId, $role]);
            redirect("$role/notifications.php");
        }
        if ($action === 'open') {
            $id = ctype_digit(post('id')) ? (int)post('id') : 0;
            // user_id and role in the WHERE clause: another person's ID finds nothing.
            $stmt = db()->prepare('SELECT type, related_id FROM notifications
                                   WHERE id = ? AND user_id = ? AND role = ? AND is_deleted = 0');
            $stmt->execute([$id, $userId, $role]);
            $row = $stmt->fetch();
            if (!$row) {
                http_response_code(404);
                exit(e(MSG['notification_missing']));
            }
            db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ? AND role = ?')
                ->execute([$id, $userId, $role]);
            redirect(notification_target($role, $row['type'],
                $row['related_id'] === null ? null : (int)$row['related_id']));
        }
        http_response_code(400);
        exit(e(MSG['action_failed']));
    }

    $tab = 'home'; $title = 'Notifications';
    $page = notification_page($userId, $role);
    $unread = unread_count($userId, $role);
    require __DIR__ . '/app-layout-top.php';
    list_section([
        'title' => $title, 'nav' => 'Notification actions', 'tabs' => [], 'param' => '', 'current' => 'notifications',
        'path' => "$role/notifications.php", 'endpoint' => "$role/notifications.php", 'empty' => MSG['no_data'],
        'filters' => '', 'noscript' => MSG['notifications_noscript'],
        'after' => '<script src="' . e(asset_url('assets/js/local-time.js')) . '"></script>',
    ], $page);
    if ($unread > 0) {
        echo '<form method="post" class="notif-all"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
            . '<input type="hidden" name="action" value="read_all">'
            . '<button type="submit" class="btn btn-small btn-ghost">Mark all as read</button></form>';
    }
    require __DIR__ . '/app-layout-bottom.php';
}

/** One row of the Notification Center. The button posts the NEW value, so a double click is harmless. */
function switch_row(string $key, string $label, bool $on): string {
    return '<li class="job switch-row"><span>' . e($label) . '</span><form method="post">'
        . '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
        . '<input type="hidden" name="key" value="' . e($key) . '">'
        . '<input type="hidden" name="enabled" value="' . ($on ? '0' : '1') . '">'
        . '<button type="submit" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . e($label)
        . '" class="btn btn-small ' . ($on ? 'btn-primary' : 'btn-ghost') . '">' . ($on ? 'On' : 'Off') . '</button></form></li>';
}

function notification_settings_screen(string $role): void {
    $user = require_role($role);
    $userId = (int)$user['id'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $key = post('key');
        $enabled = post('enabled');
        if (($enabled !== '0' && $enabled !== '1')
            || ($key !== 'master' && !isset(NOTIFICATION_SWITCHES[$role][$key]))) {
            http_response_code(400);
            exit(e(MSG['action_failed']));
        }
        // The user ID and role come from the session and page, never from the form.
        if ($key === 'master') {
            db()->prepare('UPDATE users SET notifications_enabled = ? WHERE id = ?')->execute([(int)$enabled, $userId]);
        } else {
            db()->prepare('INSERT INTO notification_settings (user_id, role, setting_key, enabled) VALUES (?, ?, ?, ?)
                           ON DUPLICATE KEY UPDATE enabled = VALUES(enabled), is_deleted = 0')
                ->execute([$userId, $role, $key, (int)$enabled]);
        }
        flash('success', MSG['settings_saved']);
        redirect("$role/notification-settings.php");
    }

    $master = (bool)$user['notifications_enabled'];
    $settings = notification_settings($userId, $role);
    $tab = 'profile'; $title = 'Notification Center';
    require __DIR__ . '/app-layout-top.php';
    echo '<link rel="stylesheet" href="' . e(asset_url('assets/css/app.css')) . '">'
        . '<p><a class="btn btn-small btn-ghost" href="' . e(url("$role/profile.php")) . '">Back</a></p>'
        . '<h1>' . e($title) . '</h1><ul class="job-list">' . switch_row('master', 'All notifications', $master) . '</ul>';
    if (!$master) echo '<p class="muted">' . e(MSG['master_off']) . '</p>';
    echo '<h2>Choose what you receive</h2><ul class="job-list">';
    foreach (NOTIFICATION_SWITCHES[$role] as $key => $label) echo switch_row($key, $label, $settings[$key]);
    echo '</ul>';
    require __DIR__ . '/app-layout-bottom.php';
}
