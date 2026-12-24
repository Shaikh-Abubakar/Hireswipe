<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

/** Adds one in-app notification. $role says which side of the account it belongs to. */
function notify(int $userId, string $role, string $type, string $title, string $message): void {
    db()->prepare('INSERT INTO notifications (user_id, role, type, title, message) VALUES (?, ?, ?, ?, ?)')
        ->execute([$userId, $role, $type, mb_substr($title, 0, 150), mb_substr($message, 0, 500)]);
}
