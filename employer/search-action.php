<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/search.php';

$user = require_role('employer');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('employer/search.php');
verify_csrf();

$userId = (int)$user['id'];
$employerId = (int)employer_profile($userId)['id']; // never taken from the request
$action = post('action');
$idValue = post('id');
$id = ctype_digit($idValue) ? (int)$idValue : 0;
$tab = post('tab');
if (!isset(SEARCH_TABS[$tab])) $tab = 'people';
$return = ['tab' => $tab];
if ($tab === 'people') {
    foreach (['q', 'industry', 'experience', 'location'] as $name) {
        $value = trim(post($name));
        if ($value !== '') $return[$name] = $value;
    }
}
$target = 'employer/search.php?' . http_build_query($return);

if ($action === 'invite' && $id) {
    $jobValue = post('job');
    $job = ctype_digit($jobValue) ? (int)$jobValue : 0;
    $result = send_invitation($employerId, $userId, $id, $job);
    $success = $result === 'sent';
    flash($success ? 'success' : 'error', MSG['invite_' . $result]);
} elseif ($action === 'interest' && $id) {
    $message = show_interest($employerId, $userId, $id);
    flash($message !== null ? 'success' : 'error', $message ?? MSG['applicant_gone']);
} else {
    flash('error', MSG['action_failed']);
}
redirect($target);
