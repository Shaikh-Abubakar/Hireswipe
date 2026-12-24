<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/candidates.php';

[$user, $seekerId, $action] = swipe_request('employer', 'accept');
$userId = (int)$user['id'];
$employerId = (int)employer_profile($userId)['id'];
$result = save_candidate_action($employerId, $userId, $seekerId, $action);

swipe_reply($result['gone'], MSG['candidate_gone'], $result['match'],
    candidate_card(next_candidate($employerId, $userId)));
