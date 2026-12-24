# Module 11: Notifications (J1-J4)

## Install
1. Copy the files over your project (config/config.php is unchanged).
2. Run `database/migrations/010_notifications.sql` ONCE. Do this before testing.

## ALTER TABLE
    ALTER TABLE notifications
      ADD COLUMN related_id BIGINT UNSIGNED NULL AFTER type,
      ADD COLUMN event_key VARCHAR(100) NULL AFTER related_id,
      ADD UNIQUE KEY uq_notification_event (user_id, role, event_key);
No change for settings: `uq_setting` already exists. The master switch uses `users.notifications_enabled`.

## How it behaves
- Notifications are written after the main action is committed. Errors go to the PHP error log.
- The master switch covers both roles of an account. The other switches are per role.
- A match creates two notifications per person: "New match" and "Interview scheduled".
- Reminder, promotional, plan renewal and relevant-job switches are only saved.

## Test cases
Use two browsers: E = employer, S = job seeker.

| # | Steps | Expected |
|---|-------|----------|
| 1 | E invites S to a job, then invites again / refreshes | S gets exactly one "New invitation"; it opens Apply > Invited. E gets none |
| 2 | S applies for a job, double-clicking Apply | E gets exactly one "New applicant"; it opens S's profile |
| 3 | S accepts an invitation | S and E each get one "Interview scheduled"; it opens Interview |
| 4 | S applies, then E shows interest | S and E each get one "New match" and one "Interview scheduled" |
| 5 | Account with both roles: open the bell in each | Each role lists only its own; counts are separate |
| 6 | E turns off "Someone applied to my job", S applies | Nothing created for E; the application is saved |
| 7 | S turns off "Invitations", E invites | Nothing for S; the invitation is in Apply > Invited |
| 8 | Turn off "All notifications", trigger any event | Nothing created for that account |
| 9 | Turn off "Meetings" or "Match found", trigger a match | Only the other type is created |
| 10 | Turn a switch off, sign out, sign in | It is still off |
| 11 | As S, edit the hidden `id` of a notification row (browser dev tools) to E's ID and click | "Notification not found." (404); E's stays unread |
| 12 | Post to notification-settings.php without the CSRF token | 403, nothing changes |
| 13 | Have 11+ notifications, select Load more | 10 first, then the rest, none repeated |
| 14 | Tap an unread one; then "Mark all as read" | Count drops by one; then the badge disappears |
| 15 | New account opens the bell | "No data found" |
| 16 | Temporarily rename the notifications table, send an invitation, rename it back | Invitation saved; error logged |
