<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/google.php';
redirect_if_signed_in();

/** Errors for an email or phone that is already in use (deleted rows still hold them). */
function taken_errors(string $email, string $phone): array {
    $errors = [];
    foreach (['email' => $email, 'phone' => $phone] as $column => $value) {
        $stmt = db()->prepare("SELECT 1 FROM users WHERE $column = ?");
        $stmt->execute([$value]);
        if ($stmt->fetchColumn()) $errors[$column] = MSG[$column . '_taken'];
    }
    return $errors;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $first = post('first_name');
    $last = post('last_name');
    $email = strtolower(post('email'));
    $phone = post('phone');
    $password = post_raw('password');
    $confirm = post_raw('confirm_password');

    if ($first === '' || too_long($first, 60)) $errors['first_name'] = MSG['first_name'];
    if ($last === '' || too_long($last, 60)) $errors['last_name'] = MSG['last_name'];
    if (too_long($email, 190) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = MSG['email'];
    if (!valid_phone($phone)) $errors['phone'] = MSG['phone'];
    if (!password_is_strong($password)) $errors['password'] = MSG['password'];
    if ($confirm === '' || $password !== $confirm) $errors['confirm_password'] = MSG['confirm_password'];

    if (!$errors) $errors = taken_errors($email, clean_phone($phone));

    if (!$errors) {
        try {
            $stmt = db()->prepare('INSERT INTO users (first_name,last_name,email,phone,password_hash) VALUES (?,?,?,?,?)');
            $stmt->execute([$first, $last, $email, clean_phone($phone), password_hash($password, PASSWORD_DEFAULT)]);
            $user = load_user((int)db()->lastInsertId());
            start_pending($user);
            redirect_pending($user);
        } catch (PDOException $ex) {
            // Someone else took the email or phone between the check and the insert.
            if ($ex->getCode() !== '23000') throw $ex;
            $errors = taken_errors($email, clean_phone($phone));
        }
    }
}
require __DIR__ . '/../includes/auth-layout-top.php';
?>
<div class="auth-heading"><span class="eyebrow">YOUR NEXT CHAPTER</span><h1>Create your <span>HireSwipe</span> account</h1><p>One account. Two paths. A world of opportunity.</p></div>
<form method="post" class="form-stack" data-validate novalidate>
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<div class="form-grid"><label>First name<input name="first_name" autocomplete="given-name" maxlength="60" placeholder="First name" required value="<?= e(post('first_name')) ?>" <?= field_rule($errors, 'first_name', 'required') ?>><?= field_error($errors, 'first_name') ?></label><label>Last name<input name="last_name" autocomplete="family-name" maxlength="60" placeholder="Last name" required value="<?= e(post('last_name')) ?>" <?= field_rule($errors, 'last_name', 'required') ?>><?= field_error($errors, 'last_name') ?></label></div>
<label>Email address<input type="email" name="email" autocomplete="email" maxlength="190" placeholder="you@example.com" required value="<?= e(post('email')) ?>" <?= field_rule($errors, 'email', 'email') ?>><?= field_error($errors, 'email') ?></label>
<label>Phone number<input name="phone" inputmode="tel" autocomplete="tel" placeholder="+91 98765 43210" required value="<?= e(post('phone')) ?>" <?= field_rule($errors, 'phone', 'phone') ?>><?= field_error($errors, 'phone') ?></label>
<label>Password<input type="password" name="password" autocomplete="new-password" placeholder="Create a password" required <?= field_rule($errors, 'password', 'new-password') ?>><span class="field-note"><?= e(MSG['password_hint']) ?></span><?= field_error($errors, 'password') ?></label>
<label>Confirm password<input type="password" name="confirm_password" autocomplete="new-password" placeholder="Repeat your password" required <?= field_rule($errors, 'confirm_password', 'confirm') ?>><?= field_error($errors, 'confirm_password') ?></label>
<button class="btn btn-primary btn-wide" type="submit">Create account <span>→</span></button>
</form>
<?= google_button() ?>
<p class="auth-switch">Already have an account? <a href="<?= e(url('auth/login.php')) ?>">Sign in</a></p>
<?php require __DIR__ . '/../includes/auth-layout-bottom.php'; ?>
