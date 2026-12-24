<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/jobs.php';

$user = require_role('employer');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('employer/post-job.php');
verify_csrf();

$employerId = (int)employer_profile((int)$user['id'])['id'];
$id = post('id');
$jobId = ctype_digit($id) ? (int)$id : 0;
if (!find_own_job($jobId, $employerId)) job_not_found($user);

delete_job($jobId, $employerId);
flash('success', MSG['job_deleted']);
$page = post('page');
$back = post('from') === 'search' ? 'employer/search.php?tab=job&' : 'employer/post-job.php?';
redirect($back . 'page=' . (ctype_digit($page) ? (int)$page : 1));
