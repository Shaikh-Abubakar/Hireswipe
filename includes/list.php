<?php
declare(strict_types=1);
require_once __DIR__ . '/jobs.php';

/* Shared by the seeker Apply tab and employer Search: tabs, rows and pagination. */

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

function action_button_form(string $path, string $action, int $id, string $label, string $style, array $fields = []): string {
    $html = '<form class="inline-action" method="post" action="' . e(url($path)) . '">'
        . '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
        . '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<input type="hidden" name="id" value="' . $id . '">';
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . e((string)$name) . '" value="' . e((string)$value) . '">';
    }
    return $html . '<button class="btn btn-small ' . e($style) . '" type="submit">' . e($label) . '</button></form>';
}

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

/** A server-rendered list with GET filters, POST actions and cursor navigation. */
function list_section(array $o, array $page): void {
    echo '<section id="apply">';
    list_header($o);
    if ($o['filters'] !== '') echo '<div id="apply-filters" class="filters">' . $o['filters'] . '</div>';
    echo '<ul class="job-list">' . $page['html'] . '</ul>';
    if ($page['html'] === '') echo '<p class="empty-feed">' . e($o['empty']) . '</p>';
    if ($page['next'] !== null) {
        $params = $o['query'] ?? [];
        if ($o['param'] !== '') $params[$o['param']] = $o['current'];
        $params['cursor'] = $page['next'];
        $href = url($o['path'] . '?' . http_build_query($params));
        echo '<p class="pager"><a class="btn btn-ghost" href="' . e($href) . '">Next page</a></p>';
    }
    echo ($o['after'] ?? '') . '</section>';
}
