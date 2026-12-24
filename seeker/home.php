<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/feed.php';

$user = require_role('seeker');
$role = 'seeker'; $tab = 'home'; $title = 'Home';
$seekerId = seeker_profile_id((int)$user['id']);
$job = next_job($seekerId, (int)$user['id']);
$behind = $job ? next_job($seekerId, (int)$user['id'], 1) : null;
$match = $_SESSION['match_popup'] ?? null;
unset($_SESSION['match_popup']);
$ds = true; // new design system
$feed = [
    'heading' => 'Jobs for you', 'endpoint' => 'seeker/job-action.php',
    'card' => job_card($job), 'behind' => $behind ? job_card($behind) : '', 'match' => $match, 'has_card' => (bool)$job,
    'id' => $job ? (int)$job['id'] : '',
    'yes' => 'interested', 'yes_label' => 'Interested',
    'search' => 'seeker/apply.php?list=more', 'search_label' => 'Search jobs',
];
require __DIR__ . '/../includes/swipe-feed.php';
