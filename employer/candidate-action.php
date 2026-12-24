<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/candidates.php';

$user = require_role('employer');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('employer/home.php');
verify_csrf();
$id = post('id');
$action = post('action');
if (!ctype_digit($id) || !in_array($action, ['accept', 'reject'], true)) {
    flash('error', MSG['action_failed']);
    redirect('employer/home.php');
}
$seekerId = (int)$id;
$userId = (int)$user['id'];
$employerId = (int)employer_profile($userId)['id'];
$result = save_candidate_action($employerId, $userId, $seekerId, $action);
if ($result['gone']) {
    flash('error', MSG['candidate_gone']);
} elseif ($result['match']) {
    $match = $result['match'];
    $key = count($match['titles']) > 1 ? 'match_text_many' : 'match_text';
    flash('success', sprintf(MSG[$key], $match['with'], implode(', ', $match['titles'])));
} elseif ($action === 'accept') {
    flash('success', MSG['candidate_saved']);
}
redirect('employer/home.php');
