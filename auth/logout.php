<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
// A plain link or image tag must not be able to sign anyone out.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(current_user() ? 'home.php' : 'auth/login.php');
verify_csrf();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'],
        'secure' => $p['secure'], 'httponly' => $p['httponly'], 'samesite' => $p['samesite']]);
}
session_destroy();
redirect('auth/login.php');
