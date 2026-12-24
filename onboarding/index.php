<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
$hasEmployer = has_profile((int)$user['id'], 'employer');
$hasSeeker = has_profile((int)$user['id'], 'seeker');

// Both profiles exist: nothing left to set up.
if ($hasEmployer && $hasSeeker) redirect_after_login($user);

// One profile: only ?add=<the other role> may continue.
if ($hasEmployer || $hasSeeker) {
    $missing = $hasEmployer ? 'seeker' : 'employer';
    if (($_GET['add'] ?? '') === $missing) redirect("onboarding/$missing.php");
    redirect_after_login($user);
}

// No profile yet: let the user choose.
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $role = post('role');
    if (!in_array($role, ['employer', 'seeker'], true)) $error = 'Choose one option to continue.';
    else redirect("onboarding/$role.php");
}
$preselect = $_GET['add'] ?? '';
require __DIR__ . '/../includes/auth-layout-top.php';
?>
<div class="auth-heading"><span class="eyebrow">STEP 1 OF 2</span><h1>Choose how you'll use <span>HireSwipe.</span></h1><p>Pick a starting point. You can add the other profile later.</p></div>
<?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="role-options"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<label class="role-card"><input type="radio" name="role" value="employer" required <?= $preselect === 'employer' ? 'checked' : '' ?>><span class="role-emoji">✦</span><span class="role-title">Looking for an employee</span><span class="role-desc">Build your company profile and publish opportunities.</span><span class="role-arrow">↗</span></label>
<label class="role-card"><input type="radio" name="role" value="seeker" required <?= $preselect === 'seeker' ? 'checked' : '' ?>><span class="role-emoji">↗</span><span class="role-title">Looking for work</span><span class="role-desc">Show your strengths and find a role that fits.</span><span class="role-arrow">↗</span></label>
<button class="btn btn-primary btn-wide" type="submit">Continue <span>→</span></button></form>
<?php require __DIR__ . '/../includes/auth-layout-bottom.php'; ?>
