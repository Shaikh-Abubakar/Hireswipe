<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/candidates.php';

$user = require_role('employer');
$role = 'employer'; $tab = 'home'; $title = 'Home';
$employerId = (int)employer_profile((int)$user['id'])['id'];
$candidate = next_candidate($employerId, (int)$user['id']);
$behind = $candidate ? next_candidate($employerId, (int)$user['id'], 1) : null;
$feed = [
    'heading' => 'Candidates', 'endpoint' => 'employer/candidate-action.php',
    'card' => candidate_card($candidate), 'behind' => $behind ? candidate_card($behind) : '', 'has_card' => (bool)$candidate,
    'id' => $candidate ? (int)$candidate['id'] : '',
    'yes' => 'accept', 'yes_label' => 'Accept',
    'search' => 'employer/search.php', 'search_label' => 'Search candidates',
];
require __DIR__ . '/../includes/swipe-feed.php';
