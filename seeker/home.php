<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/feed.php';

$user = require_role('seeker');
$role = 'seeker'; $tab = 'home'; $title = 'Home';
$job = next_job(seeker_profile_id((int)$user['id']), (int)$user['id']);

require __DIR__ . '/../includes/app-layout-top.php';
?>
<link rel="stylesheet" href="<?= e(url('assets/css/home.css')) ?>">
<section class="feed" id="feed" data-action="<?= e(url('seeker/job-action.php')) ?>"
         data-csrf="<?= e(csrf_token()) ?>" data-error="<?= e(MSG['action_failed']) ?>"
         data-session="<?= e(MSG['csrf']) ?>">
  <div class="feed-top">
    <h1>Jobs for you</h1>
    <a class="icon-link" href="<?= e(url('seeker/notifications.php')) ?>" aria-label="Notifications">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M14 21h-4"/></svg>
    </a>
    <a class="icon-link" href="<?= e(url('seeker/apply.php')) ?>" aria-label="Search jobs">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.5-4.5"/></svg>
    </a>
  </div>
  <div id="deck" aria-live="polite"><?= job_card($job) ?></div>
  <p class="alert alert-error" id="feed-error" role="alert" hidden></p>
  <div class="swipe-actions" id="actions"<?= $job ? '' : ' hidden' ?>>
    <button type="button" class="btn btn-ghost" data-act="reject">Reject</button>
    <button type="button" class="btn btn-primary" data-act="interested">Interested</button>
  </div>
  <noscript><p class="alert alert-error">Turn on JavaScript to answer jobs.</p></noscript>

  <dialog id="match" class="match" aria-labelledby="match-title">
    <h2 id="match-title"><?= e(MSG['match_title']) ?></h2>
    <p id="match-text" data-template="<?= e(MSG['match_text']) ?>"></p>
    <a class="btn btn-ghost" href="<?= e(url('seeker/interview.php')) ?>">View interviews</a>
    <form method="dialog"><button class="btn btn-primary">Keep swiping</button></form>
  </dialog>
</section>
<script src="<?= e(url('assets/js/home.js')) ?>"></script>
<?php require __DIR__ . '/../includes/app-layout-bottom.php';
