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

function empty_feed(): string { return '<p class="empty-feed">' . e(MSG['no_data']) . '</p>'; }
