<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/apply.php';

$user = require_role('seeker');
$role = 'seeker'; $tab = 'apply'; $title = 'Apply';
$list = $_GET['list'] ?? '';
if (!is_string($list) || !isset(APPLY_LISTS[$list])) $list = 'invited';
$query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$cursor = isset($_GET['cursor']) && is_string($_GET['cursor']) ? $_GET['cursor'] : '';
$page = apply_page($list, seeker_profile_id((int)$user['id']), (int)$user['id'], $cursor, $list === 'more' ? $query : '');
require __DIR__ . '/../includes/app-layout-top.php';
list_section([
    'title' => 'Apply', 'nav' => 'Job lists', 'tabs' => APPLY_LISTS, 'param' => 'list', 'current' => $list,
    'path' => 'seeker/apply.php', 'empty' => MSG['empty_' . $list],
    'query' => $list === 'more' && $query !== '' ? ['q' => $query] : [],
    'filters' => $list !== 'more' ? '' : '<form class="filter-form" method="get" action="' . e(url('seeker/apply.php')) . '" data-delayed-submit>'
        . '<input type="hidden" name="list" value="more">'
        . '<label class="sr-only" for="jobs-query">Search jobs</label>'
        . '<input id="jobs-query" type="search" name="q" maxlength="100" value="' . e($query) . '"'
        . ' placeholder="Title, company, description or address">'
        . '<button class="btn btn-primary" type="submit">Search</button></form>',
], $page);
if ($list === 'more') {
    echo '<script src="' . e(asset_url('assets/js/delayed-search.js')) . '" defer></script>';
}
require __DIR__ . '/../includes/app-layout-bottom.php';
