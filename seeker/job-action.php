<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/feed.php';

[$user, $jobId, $action] = swipe_request('seeker', 'interested');
$userId = (int)$user['id'];
$seekerId = seeker_profile_id($userId);
$result = save_job_action($seekerId, $userId, $jobId, $action);
$match = $result['match'];

swipe_reply($result['gone'], MSG['job_gone'],
    $match ? ['with' => $match['company'], 'titles' => [$match['title']]] : null,
    job_card(next_job($seekerId, $userId)));
