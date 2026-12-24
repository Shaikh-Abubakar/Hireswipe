<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_pending();
if (!empty($user['phone'])) redirect('auth/verify-phone.php');

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $phone = post('phone');
    if (!valid_phone($phone)) {
        $errors['phone'] = MSG['phone'];
    } else {
        try {
            db()->prepare('UPDATE users SET phone = ? WHERE id = ? AND phone IS NULL')
                ->execute([clean_phone($phone), $user['id']]);
            issue_otp();
            redirect('auth/verify-phone.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;
            $errors['phone'] = MSG['phone_taken'];
        }
    }
}
require __DIR__ . '/../includes/auth-layout-top.php';
?>
<div class="auth-heading"><span class="eyebrow">ONE MORE STEP</span><h1>Add your <span>number.</span></h1><p>We verify your phone before you can continue.</p></div>
<form method="post" class="form-stack" data-validate novalidate>
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<label>Phone number<input name="phone" inputmode="tel" autocomplete="tel" placeholder="+91 98765 43210" required value="<?= e(post('phone')) ?>" <?= field_rule($errors, 'phone', 'phone') ?>><?= field_error($errors, 'phone') ?></label>
<button class="btn btn-primary btn-wide" type="submit">Send code <span>→</span></button>
</form>
<p class="auth-switch"><a href="<?= e(url('auth/login.php')) ?>">Back to sign in</a></p>
<?php require __DIR__ . '/../includes/auth-layout-bottom.php'; ?>
