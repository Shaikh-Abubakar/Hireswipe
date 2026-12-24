<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/feed.php';

$user = require_role('seeker');
$role = 'seeker'; $tab = 'home'; $title = 'Home';
$job = next_job(seeker_profile_id((int)$user['id']), (int)$user['id']);
$feed = [
    'heading' => 'Jobs for you', 'endpoint' => 'seeker/job-action.php',
    'card' => job_card($job), 'has_card' => (bool)$job,
    'yes' => 'interested', 'yes_label' => 'Interested',
    'search' => 'seeker/apply.php?list=more', 'search_label' => 'Search jobs',
];
require __DIR__ . '/../includes/swipe-feed.php';
