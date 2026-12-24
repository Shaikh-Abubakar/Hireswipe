<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/search.php';
require_once __DIR__ . '/../includes/job-list.php';

$user = require_role('employer');
$userId = (int)$user['id'];
$employerId = (int)employer_profile($userId)['id'];
$role = 'employer'; $tab = 'search'; $title = 'Search';
$list = $_GET['tab'] ?? '';
if (!is_string($list) || !isset(SEARCH_TABS[$list])) $list = 'people';
$header = ['title' => 'Search', 'nav' => 'Categories', 'tabs' => SEARCH_TABS, 'param' => 'tab',
    'current' => $list, 'path' => 'employer/search.php'];

require __DIR__ . '/../includes/app-layout-top.php';

if ($list === 'job') {
    list_header($header);
    job_list($employerId, true, 'employer/search.php?tab=job');
} else {
    $filters = '';
    $filterValues = [
        'q' => isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '',
        'industry' => isset($_GET['industry']) && is_string($_GET['industry']) ? $_GET['industry'] : '',
        'experience' => isset($_GET['experience']) && is_string($_GET['experience']) ? $_GET['experience'] : '',
        'location' => isset($_GET['location']) && is_string($_GET['location']) ? trim($_GET['location']) : '',
    ];
    $cursor = isset($_GET['cursor']) && is_string($_GET['cursor']) ? $_GET['cursor'] : '';
    $jobs = [];
    if ($list === 'people') {
        $options = '<option value="">All industries</option>';
        foreach (industry_options() as $id => $name) {
            $selected = (string)$id === $filterValues['industry'] ? ' selected' : '';
            $options .= '<option value="' . (int)$id . '"' . $selected . '>' . e($name) . '</option>';
        }
        $filters = '<form class="filter-form" method="get" action="' . e(url('employer/search.php')) . '">'
            . '<input type="hidden" name="tab" value="people">'
            . '<label class="sr-only" for="people-query">Search by name</label>'
            . '<input id="people-query" type="search" name="q" maxlength="100" placeholder="Search by name" value="' . e($filterValues['q']) . '">'
            . '<label class="sr-only" for="people-industry">Industry</label><select id="people-industry" name="industry">' . $options . '</select>'
            . '<label class="sr-only" for="people-experience">Minimum experience in years</label>'
            . '<input id="people-experience" type="number" name="experience" min="0" max="255" placeholder="Minimum years" value="' . e($filterValues['experience']) . '">'
            . '<label class="sr-only" for="people-location">Location</label>'
            . '<input id="people-location" type="text" name="location" maxlength="100" placeholder="Location" value="' . e($filterValues['location']) . '">'
            . '<button class="btn btn-primary" type="submit">Apply filters</button></form>';

        $stmt = db()->prepare('SELECT id, title FROM jobs WHERE employer_id = ? AND is_deleted = 0 ORDER BY created_at DESC, id DESC');
        $stmt->execute([$employerId]);
        $jobs = $stmt->fetchAll();
    }
    $query = array_filter($list === 'people' ? $filterValues : [], static fn(string $value): bool => $value !== '');
    $page = search_page($list, $employerId, $userId, $cursor, $filterValues, $jobs);
    list_section($header + [
        'empty' => MSG['no_data'], 'filters' => $filters, 'query' => $query,
    ], $page);
}
require __DIR__ . '/../includes/app-layout-bottom.php';
