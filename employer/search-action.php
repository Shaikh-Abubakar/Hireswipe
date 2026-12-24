<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/search.php';

$user = require_role('employer');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('employer/search.php');
verify_csrf();

$userId = (int)$user['id'];
$employerId = (int)employer_profile($userId)['id']; // never taken from the request
$action = post('action');
$id = ctype_digit(post('id')) ? (int)post('id') : 0;

if ($action === 'list' && in_array(post('list'), ['people', 'invited', 'applied'], true)) {
    $filters = ['q' => post('q'), 'industry' => post('industry'), 'experience' => post('experience'), 'location' => post('location')];
    json_reply(['ok' => true] + search_page(post('list'), $employerId, $userId, post('cursor'), $filters));
}
if ($action === 'invite' && $id) {
    $job = ctype_digit(post('job')) ? (int)post('job') : 0;
    $result = send_invitation($employerId, $userId, $id, $job);
    json_reply(['ok' => true, 'success' => $result === 'sent', 'message' => MSG['invite_' . $result]]);
}
if ($action === 'interest' && $id) {
    $message = show_interest($employerId, $userId, $id);
    json_reply(['ok' => true, 'success' => $message !== null, 'remove' => $message === null,
        'done' => $message === null ? null : 'Interest shown ✓', 'message' => $message ?? MSG['applicant_gone']]);
}
http_response_code(400);
json_reply(['ok' => false, 'message' => MSG['action_failed']]);
