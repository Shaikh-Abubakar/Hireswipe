<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/jobs.php';

$user = require_role('employer');
$employerId = (int)employer_profile((int)$user['id'])['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = post('id');
    $jobId = ctype_digit($id) ? (int)$id : 0;
    if (!find_own_job($jobId, $employerId)) job_not_found($user);

    delete_job($jobId, $employerId);
    flash('success', MSG['job_deleted']);
    $page = post('page');
    $back = post('from') === 'search' ? 'employer/search.php?tab=job&' : 'employer/post-job.php?';
    redirect($back . 'page=' . (ctype_digit($page) ? (int)$page : 1));
}

$id = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
$jobId = ctype_digit($id) ? (int)$id : 0;
$job = find_own_job($jobId, $employerId);
if (!$job) job_not_found($user);
$fromSearch = ($_GET['from'] ?? '') === 'search';
$pageValue = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : '1';
$page = ctype_digit($pageValue) ? max(1, (int)$pageValue) : 1;
$return = $fromSearch ? "employer/search.php?tab=job&page=$page" : "employer/post-job.php?page=$page";
$role = 'employer';
$tab = $fromSearch ? 'search' : 'post-job';
$title = 'Delete job';
require __DIR__ . '/../includes/app-layout-top.php';
?>
<section class="confirm-panel" aria-labelledby="confirm-title">
  <span class="eyebrow">JOB POSTING</span>
  <h1 id="confirm-title">Delete this job?</h1>
  <p class="muted">“<?= e($job['title']) ?>” will no longer appear in job searches. Existing records remain unchanged.</p>
  <form method="post" action="<?= e(url('employer/delete-job.php')) ?>" class="confirm-actions">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= $jobId ?>">
    <input type="hidden" name="page" value="<?= $page ?>">
    <?= $fromSearch ? '<input type="hidden" name="from" value="search">' : '' ?>
    <button class="btn btn-danger" type="submit">Delete job</button>
    <a class="btn btn-ghost" href="<?= e(url($return)) ?>">Keep job</a>
  </form>
</section>
<?php require __DIR__ . '/../includes/app-layout-bottom.php'; ?>
