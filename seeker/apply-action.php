<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/apply.php';

$user = require_role('seeker');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('seeker/apply.php');
verify_csrf();
$userId = (int)$user['id'];
$seekerId = seeker_profile_id($userId);
$action = post('action');
$idValue = post('id');
$id = ctype_digit($idValue) ? (int)$idValue : 0;
$list = post('list');
if (!isset(APPLY_LISTS[$list])) $list = 'invited';
$query = $list === 'more' ? trim(post('q')) : '';
$return = ['list' => $list];
if ($query !== '') $return['q'] = $query;
$target = 'seeker/apply.php?' . http_build_query($return);

if ($action === 'apply' && $id) {
    $result = apply_to_job($seekerId, $userId, $id);
    $match = $result['match'];
    if ($result['gone']) flash('error', MSG['job_gone']);
    else flash('success', $match
        ? sprintf(MSG['match_text'], $match['company'], $match['title'])
        : MSG['applied_ok']);
} elseif (in_array($action, ['accept', 'decline'], true) && $id) {
    $status = answer_invitation($seekerId, $userId, $id, $action);
    $key = ['accepted' => 'invite_accepted', 'declined' => 'invite_declined',
        'answered' => 'invite_answered', 'gone' => 'job_gone'][$status];
    flash(in_array($status, ['accepted', 'declined'], true) ? 'success' : 'error', MSG[$key]);
} else {
    flash('error', MSG['action_failed']);
}
redirect($target);
