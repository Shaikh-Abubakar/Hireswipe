<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/apply.php';

$user = require_role('seeker');
$role = 'seeker'; $tab = 'apply'; $title = 'Apply';
$list = $_GET['list'] ?? '';
if (!is_string($list) || !isset(APPLY_LISTS[$list])) $list = 'invited';
$page = apply_page($list, seeker_profile_id((int)$user['id']), (int)$user['id']);
require __DIR__ . '/../includes/app-layout-top.php';
list_section([
    'title' => 'Apply', 'nav' => 'Job lists', 'tabs' => APPLY_LISTS, 'param' => 'list', 'current' => $list,
    'path' => 'seeker/apply.php', 'endpoint' => 'seeker/apply-action.php', 'empty' => MSG['empty_' . $list],
    'filters' => $list !== 'more' ? '' : '<input type="search" name="q" maxlength="100"'
        . ' placeholder="Search title, description, company or address" aria-label="Search jobs">',
    'noscript' => 'Turn on JavaScript to answer invitations and apply.',
], $page);
require __DIR__ . '/../includes/app-layout-bottom.php';
