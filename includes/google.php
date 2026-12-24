<?php
declare(strict_types=1);

// Google OAuth 2.0 authorization code flow, cURL only.
const GOOGLE_AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
const GOOGLE_TOKEN_URL = 'https://oauth2.googleapis.com/token';
const GOOGLE_USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

function google_enabled(): bool {
    // defined() keeps older config.php files working: the button just stays hidden.
    return defined('GOOGLE_CLIENT_ID') && defined('GOOGLE_CLIENT_SECRET')
        && GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== '';
}

/** Must match an "Authorized redirect URI" in Google Cloud Console exactly. */
function google_redirect_uri(): string {
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('auth/google-callback.php');
}

/** Calls Google and returns the decoded JSON. Certificate checks stay on. */
function google_request(string $endpoint, array $options = []): array {
    $curl = curl_init($endpoint);
    curl_setopt_array($curl, $options + [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 15,
    ]);
    $body = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    $data = is_string($body) ? json_decode($body, true) : null;
    if ($status !== 200 || !is_array($data)) {
        throw new RuntimeException("Google request failed (HTTP $status) $error " . (is_array($data) ? (string)json_encode($data) : ''));
    }
    return $data;
}

/** The button for the login and register pages. Prints nothing if not configured. */
function google_button(): string {
    if (!google_enabled()) return '';
    return '<div class="oauth-row"><a class="oauth-btn" href="' . e(url('auth/google.php')) . '">G&nbsp; Continue with Google</a></div>';
}
