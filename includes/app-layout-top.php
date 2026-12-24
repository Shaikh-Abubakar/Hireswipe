<?php
// Shared header for signed-in pages. Expects $user, $role, $tab and $title.
$tabs = $role === 'employer'
    ? ['home' => 'Home', 'post-job' => 'Post Job', 'interview' => 'Interview', 'profile' => 'Profile']
    : ['home' => 'Home', 'apply' => 'Apply', 'interview' => 'Interview', 'profile' => 'Profile'];
$flash = take_flash();
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#11102a">
<title><?= e($title) ?> — <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/wizard.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head><body class="app-body">
<header class="topbar">
  <a class="brand" href="<?= e(url($role . '/home.php')) ?>"><span class="brand-mark">H</span>HireSwipe</a>
  <nav class="tabs" aria-label="Main">
<?php foreach ($tabs as $key => $label): ?>
    <a href="<?= e(url("$role/$key.php")) ?>"<?= $key === $tab ? ' class="is-current" aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
  </nav>
  <span class="user-chip"><?= e(display_name($user)) ?></span>
</header>
<main class="app-main">
<?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div><?php endif; ?>
