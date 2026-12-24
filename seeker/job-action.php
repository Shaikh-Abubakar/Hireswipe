<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/feed.php';

$user = require_role('seeker');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('seeker/home.php');
verify_csrf();
$id = post('id');
$action = post('action');
if (!ctype_digit($id) || !in_array($action, ['interested', 'reject'], true)) {
    flash('error', MSG['action_failed']);
    redirect('seeker/home.php');
}
$jobId = (int)$id;
$userId = (int)$user['id'];
$seekerId = seeker_profile_id($userId);
$result = save_job_action($seekerId, $userId, $jobId, $action);
if ($result['gone']) {
    flash('error', MSG['job_gone']);
} elseif ($result['match']) {
    $_SESSION['match_popup'] = $result['match']; // shown once on Home
    flash('success', sprintf(MSG['match_text'], $result['match']['company'], $result['match']['title']));
} elseif ($action === 'interested') {
    flash('success', MSG['job_interest_saved']);
}
redirect('seeker/home.php');
