<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/google.php';
redirect_if_signed_in();
if (!google_enabled()) redirect('auth/login.php');

function google_stop(string $key): never {
    flash('error', MSG[$key]);
    redirect('auth/login.php');
}

// State is single use and must match the one this browser was given.
$expected = $_SESSION['google_state'] ?? '';
unset($_SESSION['google_state']);
$state = $_GET['state'] ?? '';
if ($expected === '' || !is_string($state) || !hash_equals($expected, $state)) google_stop('google_state');
if (isset($_GET['error'])) google_stop('google_cancelled');
$code = $_GET['code'] ?? '';
if (!is_string($code) || $code === '') google_stop('google_failed');

try {
    $token = google_request(GOOGLE_TOKEN_URL, [CURLOPT_POSTFIELDS => http_build_query([
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => google_redirect_uri(),
        'grant_type' => 'authorization_code',
    ])]);
    if (empty($token['access_token'])) throw new RuntimeException('Google sent no access token');
    $profile = google_request(GOOGLE_USERINFO_URL, [CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token['access_token']]]);
} catch (RuntimeException $ex) {
    error_log('HireSwipe: ' . $ex->getMessage());
    google_stop('google_failed');
}

$email = strtolower(trim((string)($profile['email'] ?? '')));
if (($profile['email_verified'] ?? false) !== true || too_long($email, 190) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    google_stop('google_failed');
}

$stmt = db()->prepare('SELECT id, auth_provider, is_deleted FROM users WHERE email = ?');
$stmt->execute([$email]);
$row = $stmt->fetch();

if ($row) {
    if ($row['is_deleted']) google_stop('google_unavailable');
    // Never merge into a password account automatically.
    if ($row['auth_provider'] !== 'google') google_stop('google_use_password');
    $id = (int)$row['id'];
} else {
    $first = trim((string)($profile['given_name'] ?? '')) ?: strstr($email, '@', true);
    $last = trim((string)($profile['family_name'] ?? ''));
    try {
        db()->prepare("INSERT INTO users (first_name, last_name, email, auth_provider) VALUES (?, ?, ?, 'google')")
            ->execute([mb_substr($first, 0, 60), mb_substr($last, 0, 60), $email]);
    } catch (PDOException $ex) {
        if ($ex->getCode() !== '23000') throw $ex;
        google_stop('google_failed');
    }
    $id = (int)db()->lastInsertId();
}

$user = load_user($id);
if (!$user['phone_verified_at']) {
    start_pending($user);
    redirect_pending($user);
}
sign_in($user);
redirect_after_login($user);
