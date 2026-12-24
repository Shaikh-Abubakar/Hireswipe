<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_pending();
if (empty($user['phone'])) redirect('auth/phone.php');
if (empty($_SESSION['otp'])) issue_otp();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (post('action') === 'resend') {
        if (time() < $_SESSION['otp']['sent_at'] + OTP_RESEND_WAIT) {
            flash('error', MSG['otp_wait']);
        } else {
            issue_otp();
            flash('success', MSG['otp_sent']);
        }
        redirect('auth/verify-phone.php');
    }

    $code = post('otp');
    $otp = $_SESSION['otp'];
    if (!preg_match('/^\d{6}$/D', $code) || time() >= $otp['expires'] || $otp['tries'] >= OTP_MAX_TRIES) {
        $errors['otp'] = MSG['otp'];
    } elseif (!hash_equals($otp['code'], $code)) {
        $_SESSION['otp']['tries']++;
        $errors['otp'] = MSG['otp'];
    } else {
        db()->prepare('UPDATE users SET phone_verified_at = NOW() WHERE id = ? AND is_deleted = 0')->execute([$user['id']]);
        $user = load_user((int)$user['id']);
        if (!$user) redirect('auth/login.php');
        sign_in($user);
        redirect_after_login($user);
    }
}

$otp = $_SESSION['otp'];
$notice = $otp['tries'] >= OTP_MAX_TRIES ? MSG['otp_too_many'] : (time() >= $otp['expires'] ? MSG['otp_expired'] : '');
$wait = max(0, $otp['sent_at'] + OTP_RESEND_WAIT - time());

require __DIR__ . '/../includes/auth-layout-top.php';
?>
<div class="auth-heading"><span class="eyebrow">PHONE CHECK</span><h1>Verify your <span>number.</span></h1><p>Enter the six-digit code to continue.<?= OTP_DEMO_MODE ? ' In demo mode, the code appears below.' : '' ?></p></div>
<?php if ($notice): ?><div class="alert alert-error" role="alert"><?= e($notice) ?></div>
<?php elseif (OTP_DEMO_MODE): ?><div class="alert alert-demo"><strong>Demo OTP:</strong> <?= e($otp['code']) ?><br><small>Valid for 5 minutes. For local testing only; no SMS is sent.</small></div><?php endif; ?>
<form method="post" class="form-stack">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<label>6-digit code<input name="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="••••••" required <?= field_rule($errors, 'otp', 'otp') ?>><?= field_error($errors, 'otp') ?></label>
<button class="btn btn-primary btn-wide" type="submit">Verify and continue <span>→</span></button>
</form>
<form method="post" class="form-stack resend-form">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="action" value="resend">
<?php if ($wait): ?><p class="field-note">A new code can be requested in <?= (int)$wait ?> seconds. The server will check the wait time when you submit.</p><?php endif; ?>
<button class="btn btn-ghost btn-wide" type="submit">Resend code</button>
</form>
<p class="auth-switch"><a href="<?= e(url('auth/login.php')) ?>">Back to sign in</a></p>
<?php require __DIR__ . '/../includes/auth-layout-bottom.php'; ?>
