<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/feed.php';

$user = require_role('seeker');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('seeker/home.php');
verify_csrf();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$action = post('action');
$id = post('job_id');
if (!in_array($action, ['interested', 'reject'], true) || !ctype_digit($id)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => MSG['action_failed']]);
    exit;
}

$userId = (int)$user['id'];
$seekerId = seeker_profile_id($userId);
$result = save_job_action($seekerId, $userId, (int)$id, $action);

echo json_encode([
    'ok'      => !$result['gone'],
    'gone'    => $result['gone'],
    'message' => $result['gone'] ? MSG['job_gone'] : '',
    'match'   => $result['match'],
    'card'    => job_card(next_job($seekerId, $userId)),
], JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
