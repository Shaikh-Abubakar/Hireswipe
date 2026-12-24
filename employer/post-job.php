<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/job-form.php';
require_once __DIR__ . '/../includes/job-list.php';

$role = 'employer'; $tab = 'post-job'; $title = 'Post Job';
$user = require_role($role);
$employer = employer_profile((int)$user['id']);
$data = $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = job_input();
    $errors = job_errors($data);
    if (!$errors) {
        create_job((int)$employer['id'], $data);
        flash('success', MSG['job_created']);
        redirect('employer/post-job.php'); // Refreshing cannot post it again.
    }
}

require __DIR__ . '/../includes/app-layout-top.php';
echo '<h1>Post Job</h1>';
job_form($data, $errors, $employer['company_name'], 'Post Job');
echo '<h2>My jobs</h2>';
job_list((int)$employer['id'], true, 'employer/post-job.php');
require __DIR__ . '/../includes/app-layout-bottom.php';
