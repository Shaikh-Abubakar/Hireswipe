<?php
// Shared header for signed-in pages. Expects $user, $role, $tab and $title.
$tabs = $role === 'employer'
    ? ['home' => 'Home', 'post-job' => 'Post Job', 'search' => 'Search', 'interview' => 'Interview', 'profile' => 'Profile']
    : ['home' => 'Home', 'apply' => 'Apply', 'interview' => 'Interview', 'profile' => 'Profile'];
$tabIcons = [
    'home' => '<svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>',
    'post-job' => '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="4"/><path d="M12 8v8m-4-4h8"/></svg>',
    'apply' => '<svg viewBox="0 0 24 24"><path d="M4 4h16v16H4z"/><path d="M8 9h8m-8 4h8m-8 4h5"/></svg>',
    'search' => '<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>',
    'interview' => '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>',
    'profile' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>',
];
$flash = take_flash();
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#f5f7fb">
<title><?= e($title) ?> — <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/wizard.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/wizard.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/app.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/app.css')) ?>">
<?php if (!empty($ds)): ?>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/ds.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/ds.css')) ?>">
<?php endif; ?>
</head><body class="app-body<?= !empty($ds) ? ' ds' : '' ?>">
<header class="topbar">
  <a class="brand" href="<?= e(url($role . '/home.php')) ?>"><span class="brand-mark">H</span>HireSwipe</a>
  <nav class="tabs" aria-label="Main">
<?php foreach ($tabs as $key => $label): ?>
    <a href="<?= e(url("$role/$key.php")) ?>"<?= $key === $tab ? ' class="is-current" aria-current="page"' : '' ?>><span class="tab-icon" aria-hidden="true"><?= $tabIcons[$key] ?></span><span><?= e($label) ?></span></a>
<?php endforeach; ?>
  </nav>
  <span class="user-chip"><?= e(display_name($user)) ?></span>
</header>
<main class="app-main">
<?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div><?php endif; ?>
