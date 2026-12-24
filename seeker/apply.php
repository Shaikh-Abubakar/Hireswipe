<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/apply.php';

$user = require_role('seeker');
$role = 'seeker'; $tab = 'apply'; $title = 'Apply';
$list = $_GET['list'] ?? '';
if (!is_string($list) || !isset(APPLY_LISTS[$list])) $list = 'invited';
$page = apply_page($list, seeker_profile_id((int)$user['id']), (int)$user['id']);
$asset = fn(string $f): string => url($f) . '?v=' . filemtime(__DIR__ . '/../' . $f);

require __DIR__ . '/../includes/app-layout-top.php';
?>
<link rel="stylesheet" href="<?= e($asset('assets/css/home.css')) ?>">
<link rel="stylesheet" href="<?= e($asset('assets/css/app.css')) ?>">
<section id="apply" data-list="<?= e($list) ?>" data-action="<?= e(url('seeker/apply-action.php')) ?>"
         data-csrf="<?= e(csrf_token()) ?>" data-next="<?= e($page['next']) ?>"
         data-empty="<?= e(MSG['empty_' . $list]) ?>" data-nodata="<?= e(MSG['no_data']) ?>"
         data-error="<?= e(MSG['action_failed']) ?>" data-session="<?= e(MSG['csrf']) ?>">
  <h1>Apply</h1>
  <nav class="apply-tabs" aria-label="Job lists">
<?php foreach (APPLY_LISTS as $key => $label): ?>
    <a class="btn btn-small <?= $key === $list ? 'btn-primary' : 'btn-ghost' ?>"<?= $key === $list ? ' aria-current="page"' : '' ?> href="<?= e(url("seeker/apply.php?list=$key")) ?>"><?= e($label) ?></a>
<?php endforeach; ?>
  </nav>
<?php if ($list === 'more'): ?>
  <input type="search" id="apply-search" maxlength="100" placeholder="Search title, description, company or address" aria-label="Search jobs">
<?php endif; ?>
  <p class="alert" id="apply-message" role="status" hidden></p>
  <ul class="job-list" id="apply-items"><?= $page['html'] ?></ul>
  <p class="empty-feed" id="apply-empty"<?= $page['html'] !== '' ? ' hidden' : '' ?>><?= e(MSG['empty_' . $list]) ?></p>
  <p class="pager"><button type="button" class="btn btn-ghost" id="apply-more"<?= $page['next'] ? '' : ' hidden' ?>>Load more</button></p>
  <noscript><p class="alert alert-error">Turn on JavaScript to answer invitations and apply.</p></noscript>
</section>
<script src="<?= e($asset('assets/js/apply.js')) ?>"></script>
<?php require __DIR__ . '/../includes/app-layout-bottom.php';
