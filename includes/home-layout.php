<?php
// Expects $user (array) and $role ('employer' or 'seeker').
$title = $role === 'employer' ? 'Employer home' : 'Job seeker home';
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#f5f7fb"><title><?= e($title) ?> — <?= e(APP_NAME) ?></title><link rel="stylesheet" href="<?= e(url('assets/css/style.css') . '?v=' . filemtime(__DIR__ . '/../assets/css/style.css')) ?>"></head>
<body class="blank-home">
<header class="topbar"><a class="brand" href="<?= e(url($role . '/home.php')) ?>"><span class="brand-mark">H</span>HireSwipe</a><div class="top-actions"><span class="user-chip"><?= e(display_name($user)) ?></span><form method="post" action="<?= e(url('auth/logout.php')) ?>" class="logout-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button class="btn btn-small btn-ghost" type="submit">Sign out</button></form></div></header>
<main class="blank-canvas" aria-label="<?= e($title) ?>"></main>
</body></html>
