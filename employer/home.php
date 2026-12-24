<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/candidates.php';

$user = require_role('employer');
$role = 'employer'; $tab = 'home'; $title = 'Home';
$candidate = next_candidate((int)employer_profile((int)$user['id'])['id'], (int)$user['id']);
$feed = [
    'heading' => 'Candidates', 'endpoint' => 'employer/candidate-action.php',
    'card' => candidate_card($candidate), 'has_card' => (bool)$candidate,
    'id' => $candidate ? (int)$candidate['id'] : '',
    'yes' => 'accept', 'yes_label' => 'Accept',
    'search' => 'employer/search.php', 'search_label' => 'Search candidates',
];
require __DIR__ . '/../includes/swipe-feed.php';
