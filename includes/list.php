<?php
declare(strict_types=1);
require_once __DIR__ . '/jobs.php';

/* Shared by the seeker Apply tab and employer Search: tabs, rows and "Load more". */

function json_reply(array $data): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    exit;
}

/** "Contains" pattern. Backslash is MySQL's LIKE escape, so % and _ match themselves. */
function like_pattern(string $text): string {
    return '%' . addcslashes(mb_substr($text, 0, 100), '\\%_') . '%';
}

/**
 * One page, newest first: ['html' => rows, 'next' => cursor or null].
 * The cursor is the last row's "date|id", so new or removed rows never cause
 * a repeated or skipped item. $select must include the column $idColumn as "id".
 */
function keyset_page(string $select, string $from, string $where, array $params,
                     string $sort, string $idColumn, string $cursor, callable $render): array {
    if (preg_match('/^(\d{4}-\d\d-\d\d \d\d:\d\d:\d\d)\|(\d+)$/', $cursor, $m)) {
        $where .= " AND ($sort < ? OR ($sort = ? AND $idColumn < ?))";
        array_push($params, $m[1], $m[1], $m[2]);
    }
    // One extra row tells us whether "Load more" is needed.
    $stmt = db()->prepare("SELECT $select, $sort AS sort_date $from WHERE $where
                           ORDER BY $sort DESC, $idColumn DESC LIMIT " . (JOBS_PER_PAGE + 1));
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    $more = count($rows) > JOBS_PER_PAGE;
    $rows = array_slice($rows, 0, JOBS_PER_PAGE);
    $last = end($rows);
    return [
        'html' => implode('', array_map($render, $rows)),
        'next' => $more ? $last['sort_date'] . '|' . $last['id'] : null,
    ];
}

function asset_url(string $file): string { return url($file) . '?v=' . filemtime(__DIR__ . '/../' . $file); }

/** Heading and the row of category buttons. */
function list_header(array $o): void {
    echo '<link rel="stylesheet" href="' . e(asset_url('assets/css/home.css')) . '">'
        . '<link rel="stylesheet" href="' . e(asset_url('assets/css/app.css')) . '">'
        . '<h1>' . e($o['title']) . '</h1><nav class="apply-tabs" aria-label="' . e($o['nav']) . '">';
    foreach ($o['tabs'] as $key => $label) {
        $on = $key === $o['current'];
        echo '<a class="btn btn-small ' . ($on ? 'btn-primary' : 'btn-ghost') . '"' . ($on ? ' aria-current="page"' : '')
            . ' href="' . e(url($o['path'] . '?' . $o['param'] . '=' . $key)) . '">' . e($label) . '</a>';
    }
    echo '</nav>';
}

/** A list driven by assets/js/apply.js. 'filters' is trusted HTML written by the page. */
function list_section(array $o, array $page): void {
    echo '<section id="apply" data-list="' . e($o['current']) . '" data-action="' . e(url($o['endpoint'])) . '"'
        . ' data-csrf="' . e(csrf_token()) . '" data-next="' . e($page['next']) . '"'
        . ' data-empty="' . e($o['empty']) . '" data-nodata="' . e(MSG['no_data']) . '"'
        . ' data-error="' . e(MSG['action_failed']) . '" data-session="' . e(MSG['csrf']) . '">';
    list_header($o);
    if ($o['filters'] !== '') echo '<div id="apply-filters" class="filters">' . $o['filters'] . '</div>';
    echo '<p class="alert" id="apply-message" role="status" hidden></p>'
        . '<ul class="job-list" id="apply-items">' . $page['html'] . '</ul>'
        . '<p class="empty-feed" id="apply-empty"' . ($page['html'] !== '' ? ' hidden' : '') . '>' . e($o['empty']) . '</p>'
        . '<p class="pager"><button type="button" class="btn btn-ghost" id="apply-more"' . ($page['next'] ? '' : ' hidden') . '>Load more</button></p>'
        . '<noscript><p class="alert alert-error">' . e($o['noscript']) . '</p></noscript>'
        . ($o['after'] ?? '') . '</section>'
        . '<script src="' . e(asset_url('assets/js/apply.js')) . '"></script>';
}
