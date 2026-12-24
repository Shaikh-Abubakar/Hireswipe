<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/feed.php';
require_once __DIR__ . '/../includes/list.php';

// Job details, opened from the seeker's own interviews.
$user = require_role('seeker');
$id = is_string($_GET['id'] ?? null) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = db()->prepare(
    'SELECT j.*, p.company_name, p.logo_path
     FROM interviews x
     JOIN jobs j ON j.id = x.job_id AND j.is_deleted = 0
     JOIN employer_profiles p ON p.id = j.employer_id AND p.is_deleted = 0
     WHERE x.seeker_id = ? AND x.job_id = ? AND x.is_deleted = 0');
$stmt->execute([seeker_profile_id((int)$user['id']), $id]);
$job = $stmt->fetch();
if (!$job) http_response_code(404);
$role = 'seeker'; $tab = 'interview'; $title = 'Job details';

require __DIR__ . '/../includes/app-layout-top.php';
echo '<link rel="stylesheet" href="' . e(asset_url('assets/css/home.css')) . '">'
    . '<p><a class="btn btn-small btn-ghost" href="' . e(url('seeker/interview.php')) . '">Back</a></p>';
if ($job) {
    echo '<h1>' . e($job['title']) . '</h1>'
        . '<img class="logo" width="56" height="56" src="' . e(image_url($job['logo_path'], DEFAULT_LOGO)) . '" alt="">'
        . '<p>' . e($job['company_name']) . '</p>' . job_summary($job) . job_details($job);
} else {
    echo '<p class="empty-feed">' . e(MSG['job_closed']) . '</p>';
}
require __DIR__ . '/../includes/app-layout-bottom.php';
