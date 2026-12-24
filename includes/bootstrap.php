<?php
declare(strict_types=1);

require_once __DIR__ . '/messages.php';

// Error handling is registered first, so config and database failures are caught too.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ob_start();

function fail_safely(string $details): void {
    error_log('HireSwipe: ' . $details);
    while (ob_get_level() > 0) ob_end_clean();
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo GENERIC_ERROR;
}
set_exception_handler(fn(Throwable $ex) => fail_safely((string)$ex));
register_shutdown_function(function (): void {
    $last = error_get_last();
    if ($last && in_array($last['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)
        && !str_starts_with($last['message'], 'Uncaught')) {
        fail_safely($last['message'] . ' in ' . $last['file'] . ':' . $last['line']);
    }
});

function is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
}
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
session_start();
require_once __DIR__ . '/../config/config.php';

const EMPLOYER_TYPES = ['full_time' => 'Full-time', 'part_time' => 'Part-time', 'internship' => 'Internship'];
const SEEKER_TYPES = ['full_time' => 'Full-time', 'half_time' => 'Half-time', 'casual' => 'Casual'];
const OTP_TTL = 300;          // seconds a code stays valid
const OTP_MAX_TRIES = 5;      // wrong codes before a new one is needed
const OTP_RESEND_WAIT = 60;   // seconds between codes on "Resend code"
const LOGIN_MAX_FAILS = 5;
const LOGIN_LOCK_MINUTES = 5;

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    // XAMPP is not strict by default and would silently cut off long values.
    $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
    return $pdo;
}

// ---------- Output and navigation ----------
function e(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function flash(string $type, string $message): void { $_SESSION['flash'] = ['type' => $type, 'message' => $message]; }
function take_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

// ---------- CSRF ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    $sent = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !is_string($sent) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(403);
        exit(MSG['csrf']);
    }
}

// ---------- Input ----------
function post(string $key): string { $v = $_POST[$key] ?? ''; return is_string($v) ? trim($v) : ''; }
// Passwords are read untrimmed. Arrays sent in place of text become ''.
function post_raw(string $key): string { $v = $_POST[$key] ?? ''; return is_string($v) ? $v : ''; }
function too_long(string $value, int $max): bool { return mb_strlen($value) > $max; }
function whole_number(string $v, int $min, int $max): bool {
    return ctype_digit($v) && strlen($v) <= 4 && (int)$v >= $min && (int)$v <= $max;
}
function valid_salary(string $v): bool { return $v === '' || preg_match('/^\d{1,10}(\.\d{1,2})?$/', $v) === 1; }
function clean_phone(string $phone): string { return (string)preg_replace('/[\s()-]/', '', $phone); }
function valid_phone(string $phone): bool { return (bool)preg_match('/^\+?[0-9]{10,15}$/', clean_phone($phone)); }
function password_is_strong(string $password): bool {
    return strlen($password) >= 8 && preg_match('/[A-Za-z]/', $password) && preg_match('/[0-9\W]/', $password);
}

// ---------- Form errors ----------
/** Error line under a field. Always printed, so JavaScript has a place to write. */
function field_error(array $errors, string $field): string {
    return '<span class="field-error" data-error-for="' . e($field) . '" role="alert">' . e($errors[$field] ?? '') . '</span>';
}
/** Attributes that tell app.js which rule to check and which message to show. */
function field_rule(array $errors, string $field, string $rule): string {
    return 'data-rule="' . e($rule) . '" data-error="' . e(MSG[$field]) . '"'
        . (isset($errors[$field]) ? ' aria-invalid="true"' : '');
}

// ---------- Users and roles ----------
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function load_user(int $id): ?array {
    $stmt = db()->prepare('SELECT id, first_name, last_name, email, phone, active_role, notifications_enabled, phone_verified_at
                           FROM users WHERE id = ? AND is_deleted = 0');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}
function display_name(array $user): string {
    return trim($user['first_name'] . ' ' . $user['last_name']) ?: $user['email'];
}
function sign_in(array $user): void {
    session_regenerate_id(true);
    clear_pending();
    $_SESSION['user'] = $user;
}
function require_login(): array {
    if (!current_user()) redirect('auth/login.php');
    // Reload on every request so deleted accounts lose access at once.
    $user = load_user((int)current_user()['id']);
    if (!$user) {
        unset($_SESSION['user']);
        clear_pending();
        redirect('auth/login.php');
    }
    // Not fully signed in until the phone is verified.
    if (!$user['phone_verified_at']) {
        start_pending($user);
        redirect_pending($user);
    }
    return $_SESSION['user'] = $user;
}
/** For login, register and Google pages. */
function redirect_if_signed_in(): void {
    if (current_user()) redirect_after_login(require_login());
}

// ---------- Signed in, waiting for phone verification ----------
function issue_otp(): void {
    $_SESSION['otp'] = [
        'code' => str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT),
        'expires' => time() + OTP_TTL,
        'tries' => 0,
        'sent_at' => time(),
    ];
}
function clear_pending(): void { unset($_SESSION['pending_user_id'], $_SESSION['otp']); }
function start_pending(array $user): void {
    session_regenerate_id(true);
    unset($_SESSION['user']);
    clear_pending();
    $_SESSION['pending_user_id'] = (int)$user['id'];
    if (!empty($user['phone'])) issue_otp();
}
function redirect_pending(array $user): never {
    redirect(empty($user['phone']) ? 'auth/phone.php' : 'auth/verify-phone.php');
}
/** Used by phone.php and verify-phone.php. */
function require_pending(): array {
    redirect_if_signed_in();
    $id = (int)($_SESSION['pending_user_id'] ?? 0);
    $user = $id ? load_user($id) : null;
    if (!$user || $user['phone_verified_at']) {
        clear_pending();
        redirect('auth/login.php');
    }
    return $user;
}
function has_profile(int $userId, string $role): bool {
    $table = match ($role) { 'employer' => 'employer_profiles', 'seeker' => 'seeker_profiles' };
    $stmt = db()->prepare("SELECT 1 FROM $table WHERE user_id = ? AND is_deleted = 0");
    $stmt->execute([$userId]);
    return (bool)$stmt->fetchColumn();
}
function set_active_role(array $user, ?string $role): void {
    if (($user['active_role'] ?? null) !== $role) {
        db()->prepare('UPDATE users SET active_role = ? WHERE id = ?')->execute([$role, $user['id']]);
    }
    $_SESSION['user']['active_role'] = $role;
}
function redirect_after_login(array $user): never {
    $id = (int)$user['id'];
    $role = has_profile($id, 'employer') ? 'employer' : (has_profile($id, 'seeker') ? 'seeker' : null);
    set_active_role($user, $role);
    redirect($role ? $role . '/home.php' : 'onboarding/index.php');
}
function require_role(string $role): array {
    $user = require_login();
    if (!has_profile((int)$user['id'], $role)) redirect_after_login($user);
    set_active_role($user, $role);
    return $_SESSION['user'];
}

// ---------- Lookups ----------
function industry_options(): array {
    $stmt = db()->prepare('SELECT id, name FROM industries WHERE is_deleted = 0 ORDER BY name');
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
