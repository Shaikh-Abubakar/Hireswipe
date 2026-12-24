<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/google.php';
redirect_if_signed_in();
if (!google_enabled()) redirect('auth/login.php');

$_SESSION['google_state'] = bin2hex(random_bytes(32));
header('Location: ' . GOOGLE_AUTH_URL . '?' . http_build_query([
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => google_redirect_uri(),
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $_SESSION['google_state'],
    'prompt' => 'select_account',
]));
exit;
