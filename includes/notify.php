<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

/** Switches shown to each role: setting_key => label. All are on until turned off. */
const NOTIFICATION_SWITCHES = [
    'seeker' => [
        'relevant_jobs' => 'Relevant job notifications',
        'match_found' => 'Match found',
        'invitations' => 'Invitations',
        'meetings' => 'Meetings',
        'meeting_reminders' => 'Meeting reminders',
        'invitation_reminders' => 'Pending invitation reminders',
        'promotional' => 'Promotional',
        'plan_renewal' => 'Plan renewal reminders',
    ],
    'employer' => [
        'job_applications' => 'Someone applied to my job',
        'match_found' => 'Match found',
        'meetings' => 'Meetings',
        'meeting_reminders' => 'Meeting reminders',
        'applicant_reminders' => 'Pending applicant reminders',
        'promotional' => 'Promotional',
        'plan_renewal' => 'Plan renewal reminders',
    ],
];

/** Notification type => the switch that controls it. */
const NOTIFICATION_TYPE_SWITCH = [
    'match' => 'match_found',
    'invitation' => 'invitations',
    'application' => 'job_applications',
    'interview' => 'meetings',
];

/**
 * Adds one in-app notification. $role says which side of the account it belongs to.
 * $eventKey names the event: the same key is stored only once per user and role.
 * Inside in_transaction() it waits until the main action is saved. It never throws.
 */
function notify(int $userId, string $role, string $type, string $title, string $message,
                ?int $relatedId = null, ?string $eventKey = null): void {
    $args = func_get_args();
    try {
        if (db()->inTransaction()) {
            notification_queue($args);
            return;
        }
        store_notification($userId, $role, $type, $title, $message, $relatedId, $eventKey);
    } catch (Throwable $ex) {
        error_log("HireSwipe: notification '$type' for user $userId ($role) failed: " . $ex->getMessage());
    }
}

/** Adds to the waiting list, or with no argument returns the list and empties it. */
function notification_queue(?array $add = null): array {
    static $queue = [];
    if ($add !== null) {
        $queue[] = $add;
        return [];
    }
    [$waiting, $queue] = [$queue, []];
    return $waiting;
}

function store_notification(int $userId, string $role, string $type, string $title, string $message,
                            ?int $relatedId = null, ?string $eventKey = null): void {
    $stmt = db()->prepare('SELECT notifications_enabled FROM users WHERE id = ? AND is_deleted = 0');
    $stmt->execute([$userId]);
    if (!$stmt->fetchColumn()) return; // master switch off, or no such user

    $switch = NOTIFICATION_TYPE_SWITCH[$type] ?? null;
    if ($switch !== null && !(notification_settings($userId, $role)[$switch] ?? true)) return;

    // A repeat of the same event hits uq_notification_event and changes nothing.
    db()->prepare('INSERT INTO notifications (user_id, role, type, related_id, event_key, title, message)
                   VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE id = id')
        ->execute([$userId, $role, $type, $relatedId, $eventKey,
                   mb_substr($title, 0, 150), mb_substr($message, 0, 500)]);
}

/** Every switch for this role => true or false. */
function notification_settings(int $userId, string $role): array {
    $settings = array_fill_keys(array_keys(NOTIFICATION_SWITCHES[$role]), true);
    $stmt = db()->prepare('SELECT setting_key, enabled FROM notification_settings
                           WHERE user_id = ? AND role = ? AND is_deleted = 0');
    $stmt->execute([$userId, $role]);
    foreach ($stmt->fetchAll() as $row) {
        if (isset($settings[$row['setting_key']])) $settings[$row['setting_key']] = (bool)$row['enabled'];
    }
    return $settings;
}

function unread_count(int $userId, string $role): int {
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications
                           WHERE user_id = ? AND role = ? AND is_read = 0 AND is_deleted = 0');
    $stmt->execute([$userId, $role]);
    return (int)$stmt->fetchColumn();
}
