<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/job-form.php';

$role = 'employer'; $tab = 'post-job'; $title = 'Edit Job Details';
$user = require_role($role);
$employer = employer_profile((int)$user['id']);
$jobId = isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id']) ? (int)$_GET['id'] : 0;

// Ownership is checked on every request, before anything is shown or saved.
$job = find_own_job($jobId, (int)$employer['id']) ?? job_not_found($user);
$data = array_map(fn($v) => (string)$v, $job);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = job_input();
    $errors = job_errors($data);
    if (!$errors) {
        update_job($jobId, (int)$employer['id'], $data);
        flash('success', MSG['job_updated']);
        redirect(($_GET['from'] ?? '') === 'search' ? 'employer/search.php?tab=job' : 'employer/post-job.php');
    }
}

require __DIR__ . '/../includes/app-layout-top.php';
echo '<h1>Edit Job Details</h1>';
job_form($data, $errors, $employer['company_name'], 'Update Job');
require __DIR__ . '/../includes/app-layout-bottom.php';
