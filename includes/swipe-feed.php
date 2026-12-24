<?php
// Home page body for both roles. Expects $user, $role, $title and $feed:
// heading, endpoint, card (HTML), has_card, yes (action), yes_label, search (path), search_label.
require_once __DIR__ . '/notify.php';
require __DIR__ . '/app-layout-top.php';
$unread = unread_count((int)$user['id'], $role);
?>
<link rel="stylesheet" href="<?= e(url('assets/css/home.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/home.css')) ?>">
<section class="feed" id="feed">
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
  <div id="deck">
<?php if (!empty($ds) && $feed['has_card']): ?>
    <div class="stack">
      <?= $feed['card'] ?>
<?php if (!empty($feed['behind'])): ?>      <div class="behind" aria-hidden="true" inert><?= $feed['behind'] ?></div>
<?php endif; ?>
    </div>
<?php else: ?>
    <?= $feed['card'] ?>
<?php if (!empty($ds)): ?>    <p class="empty-next"><a class="btn btn-primary" href="<?= e(url($feed['search'])) ?>"><?= e($feed['search_label']) ?></a></p>
<?php endif; ?>
<?php endif; ?>
  </div>
<?php if ($feed['has_card']): ?>
  <form class="swipe-actions" method="post" action="<?= e(url($feed['endpoint'])) ?>">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= (int)$feed['id'] ?>">
    <button class="btn <?= !empty($ds) ? 'btn-reject' : 'btn-ghost' ?>" type="submit" name="action" value="reject">Pass</button>
    <button class="btn btn-primary" type="submit" name="action" value="<?= e($feed['yes']) ?>"><?= e($feed['yes_label']) ?></button>
  </form>
<?php endif; ?>
<?php if ($feed['has_card']): ?>
  <p id="swipe-status" role="status"></p>
  <p class="key-hint">Drag the card, or use the left and right arrow keys.</p>
<?php endif; ?>
</section>
<?php if (!empty($feed['match'])): ?>
<dialog class="match" open aria-labelledby="match-title">
  <h2 id="match-title">It's a match!</h2>
  <p><?= e(sprintf(MSG['match_text'], $feed['match']['company'], $feed['match']['title'])) ?></p>
  <a class="btn btn-primary" href="<?= e(url($role . '/interview.php')) ?>">View interview</a>
  <form method="dialog"><button class="btn btn-ghost">Keep swiping</button></form>
</dialog>
<?php endif; ?>
<?php if ($feed['has_card']): ?><script src="<?= e(url('assets/js/swipe.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/swipe.js')) ?>" defer></script>
<?php endif; ?>
<?php require __DIR__ . '/app-layout-bottom.php';
