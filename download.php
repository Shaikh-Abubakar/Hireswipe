<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

/*
 * download.php?type=cv&id=SEEKER_PROFILE_ID
 * download.php?type=ticket&id=TICKET_ID
 * Allowed: the owner, or a signed-in user with an employer profile.
 * Only the id comes from the URL; the file path always comes from the database.
 */
$user = require_login();

function not_found(): never {
    http_response_code(404);
    exit('File not found.');
}

$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$id = is_string($_GET['id'] ?? null) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
$sql = match ($type) {
    'cv' => 'SELECT s.cv_path AS path, s.cv_name AS name FROM seeker_profiles s
             JOIN users u ON u.id = s.user_id AND u.is_deleted = 0
             WHERE s.id = ? AND s.is_deleted = 0 AND (s.user_id = ? OR 1 = ?)',
    'ticket' => "SELECT t.pdf_path AS path, CONCAT(t.name, '.pdf') AS name
                 FROM seeker_tickets t
                 JOIN seeker_profiles s ON s.id = t.seeker_id AND s.is_deleted = 0
                 JOIN users u ON u.id = s.user_id AND u.is_deleted = 0
                 WHERE t.id = ? AND t.is_deleted = 0 AND (s.user_id = ? OR 1 = ?)",
    default => not_found(),
};
$stmt = db()->prepare($sql);
$stmt->execute([$id, $user['id'], (int)has_profile((int)$user['id'], 'employer')]);
$row = $stmt->fetch();

// The same answer for "missing" and "not yours", so ids cannot be probed.
if (!$row || !preg_match('~^uploads/(cvs|tickets)/[a-f0-9]{32}\.pdf$~D', (string)$row['path'])) not_found();
$file = __DIR__ . '/' . $row['path'];
if (!is_file($file)) not_found();

$name = (string)preg_replace('/[\x00-\x1F\x7F"\\\\\/]+/', '_', (string)$row['name']) ?: 'document.pdf';
$plain = (string)preg_replace('/[^A-Za-z0-9._ -]/', '_', $name); // for old browsers

session_write_close();
while (ob_get_level() > 0) ob_end_clean();
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $plain . '"; filename*=UTF-8\'\'' . rawurlencode($name));
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($file);
