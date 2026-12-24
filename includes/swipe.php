<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

/* Shared by the seeker (job cards) and employer (candidate cards) Home pages. */

/** <dl> of label => value rows. Empty values read "Not stated". */
function facts_list(array $list): string {
    $html = '';
    foreach ($list as $label => $value) {
        $html .= '<div><dt>' . e($label) . '</dt><dd>' . e((string)$value !== '' ? (string)$value : 'Not stated') . '</dd></div>';
    }
    return '<dl class="facts">' . $html . '</dl>';
}

/** URL of an uploaded image, or of the default when it is missing. */
function image_url(?string $path, string $default): string {
    $path = (string)$path;
    return url($path !== '' && is_file(__DIR__ . '/../' . $path) ? $path : $default);
}

/** The "Details" button. home.js shows and hides #card-details. */
function details_button(string $more, string $less): string {
    return '<button type="button" class="btn btn-small btn-ghost" data-details aria-expanded="false" aria-controls="card-details"'
        . ' data-more="' . e($more) . '" data-less="' . e($less) . '">' . e($more) . '</button>';
}

function empty_feed(): string { return '<p class="empty-feed">' . e(MSG['no_data']) . '</p>'; }

/** Checks a card action request (signed in, POST, CSRF, input). Returns [user, id, action]. */
function swipe_request(string $role, string $yes): array {
    $user = require_role($role);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect($role . '/home.php');
    verify_csrf();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    $action = post('action');
    $id = post('id');
    if (!in_array($action, [$yes, 'reject'], true) || !ctype_digit($id)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => MSG['action_failed']]);
        exit;
    }
    return [$user, (int)$id, $action];
}

/** $match is null, or ['with' => other side's name, 'titles' => job titles]. */
function swipe_reply(bool $gone, string $goneMessage, ?array $match, string $card): never {
    echo json_encode([
        'ok'      => !$gone,
        'gone'    => $gone,
        'message' => $gone ? $goneMessage : '',
        'match'   => $match ? sprintf(MSG[count($match['titles']) > 1 ? 'match_text_many' : 'match_text'],
                                      $match['with'], implode(', ', $match['titles'])) : null,
        'card'    => $card,
    ], JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    exit;
}
