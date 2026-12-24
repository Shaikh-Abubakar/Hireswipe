<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/search.php';

$user = require_role('employer');
$userId = (int)$user['id'];
$id = is_string($_GET['id'] ?? null) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
$candidate = viewable_seeker($id, (int)employer_profile($userId)['id'], $userId);
if (!$candidate) http_response_code(404);
$role = 'employer'; $tab = 'search'; $title = 'Candidate';

require __DIR__ . '/../includes/app-layout-top.php';
echo '<link rel="stylesheet" href="' . e(asset_url('assets/css/home.css')) . '">'
    . '<link rel="stylesheet" href="' . e(asset_url('assets/css/app.css')) . '">'
    . '<div class="feed"><p><a class="btn btn-small btn-ghost" href="' . e(url('employer/search.php')) . '" onclick="if(history.length>1){history.back();return false}">Back</a></p>'
    . ($candidate ? candidate_card($candidate, true) : '<p class="empty-feed">' . e(MSG['candidate_gone']) . '</p>')
    . '</div>';
require __DIR__ . '/../includes/app-layout-bottom.php';
