<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/google.php';
redirect_if_signed_in();

/** The format message for the email-or-phone field, or null if it looks fine. */
function identity_error(string $identity): ?string {
    if (str_contains($identity, '@')) return filter_var($identity, FILTER_VALIDATE_EMAIL) ? null : MSG['email'];
    if (preg_match('/^\+?[0-9\s()-]+$/', $identity)) return valid_phone($identity) ? null : MSG['phone'];
    return MSG['email'];
}

/** Returns 'ok', 'wrong' or 'locked'. The row lock stops parallel guesses slipping past the limit. */
function check_password(int $id, string $password): string {
    $pdo = db();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT password_hash, failed_logins, locked_until > NOW() AS locked FROM users WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if ($row['locked']) {
        $result = 'locked';
    } elseif (!empty($row['password_hash']) && password_verify($password, $row['password_hash'])) {
        // Google-only accounts have no password hash, so they never get here.
        $pdo->prepare('UPDATE users SET failed_logins = 0, locked_until = NULL WHERE id = ?')->execute([$id]);
        $result = 'ok';
    } else {
        $fails = (int)$row['failed_logins'] + 1;
        $lock = $fails >= LOGIN_MAX_FAILS;
        $pdo->prepare('UPDATE users SET failed_logins = ?,
                       locked_until = IF(?, NOW() + INTERVAL ' . LOGIN_LOCK_MINUTES . ' MINUTE, NULL) WHERE id = ?')
            ->execute([$lock ? 0 : $fails, (int)$lock, $id]);
        $result = $lock ? 'locked' : 'wrong';
    }
    $pdo->commit();
    return $result;
}

$errors = [];
$formError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $identity = post('identity');
    $password = post_raw('password');
    if ($message = identity_error($identity)) $errors['identity'] = $message;
    if ($password === '') $errors['password'] = MSG['password'];

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE (email = ? OR phone = ?) AND is_deleted = 0 LIMIT 1');
        $stmt->execute([strtolower($identity), clean_phone($identity)]);
        $id = (int)$stmt->fetchColumn();
        $result = $id ? check_password($id, $password) : 'wrong';

        if ($result !== 'ok') {
            $formError = MSG[$result === 'locked' ? 'login_locked' : 'login_failed'];
        } else {
            $user = load_user($id);
            if (!$user['phone_verified_at']) {
                start_pending($user);
                redirect_pending($user);
            }
            sign_in($user);
            redirect_after_login($user);
        }
    }
}
require __DIR__ . '/../includes/auth-layout-top.php';
?>
<div class="auth-heading"><span class="eyebrow">WELCOME BACK</span><h1>Good to see <span>you.</span></h1><p>Sign in and pick up where your next chapter begins.</p></div>
<?php if ($formError): ?><div class="alert alert-error" role="alert"><?= e($formError) ?></div><?php endif; ?>
<form method="post" class="form-stack" data-validate novalidate>
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<label>Email or phone number<input name="identity" autocomplete="username" placeholder="Email address or phone" required value="<?= e(post('identity')) ?>" data-rule="identity" data-error="<?= e(MSG['email']) ?>" data-error-phone="<?= e(MSG['phone']) ?>"<?= isset($errors['identity']) ? ' aria-invalid="true"' : '' ?>><?= field_error($errors, 'identity') ?></label>
<label>Password<input type="password" name="password" autocomplete="current-password" placeholder="Your password" required <?= field_rule($errors, 'password', 'required') ?>><?= field_error($errors, 'password') ?></label>
<button class="btn btn-primary btn-wide" type="submit">Sign in <span>→</span></button>
</form>
<?= google_button() ?>
<p class="auth-switch">New to HireSwipe? <a href="<?= e(url('auth/register.php')) ?>">Create an account</a></p>
<?php require __DIR__ . '/../includes/auth-layout-bottom.php'; ?>
