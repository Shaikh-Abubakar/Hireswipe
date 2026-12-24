<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/apply.php';

$user = require_role('seeker');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('seeker/apply.php');
verify_csrf();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function apply_reply(array $data): never {
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    exit;
}

$userId = (int)$user['id'];
$seekerId = seeker_profile_id($userId);
$action = post('action');
$id = ctype_digit(post('id')) ? (int)post('id') : 0;

if ($action === 'list' && isset(APPLY_LISTS[post('list')])) {
    $query = post('list') === 'more' ? post('q') : '';
    apply_reply(['ok' => true] + apply_page(post('list'), $seekerId, $userId, post('cursor'), $query));
}
if ($action === 'apply' && $id) {
    $result = apply_to_job($seekerId, $userId, $id);
    $match = $result['match'];
    $message = $result['gone'] ? MSG['job_gone']
        : ($match ? sprintf(MSG['match_text'], $match['company'], $match['title']) : MSG['applied_ok']);
    apply_reply(['ok' => true, 'success' => !$result['gone'], 'remove' => true, 'message' => $message]);
}
if (in_array($action, ['accept', 'decline'], true) && $id) {
    $status = answer_invitation($seekerId, $userId, $id, $action);
    apply_reply([
        'ok'      => true,
        'success' => $status === 'accepted',
        'remove'  => $status === 'gone',
        'status'  => INVITE_STATUS[$status] ?? null,
        'message' => MSG[['accepted' => 'invite_accepted', 'declined' => 'invite_declined',
                          'answered' => 'invite_answered', 'gone' => 'job_gone'][$status]],
    ]);
}
http_response_code(400);
apply_reply(['ok' => false, 'message' => MSG['action_failed']]);
