<?php
// Home page body for both roles. Expects $user, $role, $title and $feed:
// heading, endpoint, card (HTML), has_card, yes (action), yes_label, search (path), search_label.
require_once __DIR__ . '/notify.php';
require __DIR__ . '/app-layout-top.php';
$unread = unread_count((int)$user['id'], $role);
?>
<link rel="stylesheet" href="<?= e(url('assets/css/home.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/home.css')) ?>">
<section class="feed" id="feed" data-action="<?= e(url($feed['endpoint'])) ?>"
         data-csrf="<?= e(csrf_token()) ?>" data-error="<?= e(MSG['action_failed']) ?>"
         data-session="<?= e(MSG['csrf']) ?>">
  <div class="feed-top">
    <h1><?= e($feed['heading']) ?></h1>
    <a class="icon-link" href="<?= e(url($role . '/notifications.php')) ?>" aria-label="Notifications<?= $unread ? ', ' . $unread . ' unread' : '' ?>">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M14 21h-4"/></svg>
<?php if ($unread): ?>      <span class="bell-count" aria-hidden="true"><?= $unread > 99 ? '99+' : $unread ?></span>
<?php endif; ?>
    </a>
    <a class="icon-link" href="<?= e(url($feed['search'])) ?>" aria-label="<?= e($feed['search_label']) ?>">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.5-4.5"/></svg>
    </a>
  </div>
  <div id="deck" aria-live="polite"><?= $feed['card'] ?></div>
  <p class="alert alert-error" id="feed-error" role="alert" hidden></p>
  <div class="swipe-actions" id="actions"<?= $feed['has_card'] ? '' : ' hidden' ?>>
    <button type="button" class="btn btn-ghost" data-act="reject">Reject</button>
    <button type="button" class="btn btn-primary" data-act="<?= e($feed['yes']) ?>" data-yes><?= e($feed['yes_label']) ?></button>
  </div>
  <noscript><p class="alert alert-error">Turn on JavaScript to answer cards.</p></noscript>

  <dialog id="match" class="match" aria-labelledby="match-title">
    <h2 id="match-title"><?= e(MSG['match_title']) ?></h2>
    <p id="match-text"></p>
    <a class="btn btn-ghost" href="<?= e(url($role . '/interview.php')) ?>">View interviews</a>
    <form method="dialog"><button class="btn btn-primary">Keep swiping</button></form>
  </dialog>
</section>
<script src="<?= e(url('assets/js/home.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/home.js')) ?>"></script>
<?php require __DIR__ . '/app-layout-bottom.php';
