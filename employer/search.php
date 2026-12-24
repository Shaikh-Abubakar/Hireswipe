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
    $filters = $after = '';
    if ($list === 'people') {
        $options = '<option value="">All industries</option>';
        foreach (industry_options() as $id => $name) $options .= '<option value="' . (int)$id . '">' . e($name) . '</option>';
        $filters = '<input type="search" name="q" maxlength="100" placeholder="Search by name" aria-label="Search by name">'
            . '<select name="industry" aria-label="Industry">' . $options . '</select>'
            . '<input type="number" name="experience" min="0" max="255" placeholder="Minimum years" aria-label="Minimum experience in years">'
            . '<input type="text" name="location" maxlength="100" placeholder="Location" aria-label="Location">';

        $stmt = db()->prepare('SELECT id, title FROM jobs WHERE employer_id = ? AND is_deleted = 0 ORDER BY created_at DESC, id DESC');
        $stmt->execute([$employerId]);
        $choices = '';
        foreach ($stmt->fetchAll() as $job) {
            $choices .= '<button type="button" class="btn btn-ghost" data-job="' . (int)$job['id'] . '">' . e($job['title']) . '</button>';
        }
        $after = '<dialog id="invite-dialog" class="match" aria-labelledby="invite-title"><h2 id="invite-title">Invite to which job?</h2>'
            . ($choices !== '' ? '<div class="invite-jobs">' . $choices . '</div>'
                : '<p>You have no active jobs.</p><a class="btn btn-primary" href="' . e(url('employer/post-job.php')) . '">Post Job</a>')
            . '<form method="dialog"><button class="btn btn-ghost">Cancel</button></form></dialog>';
    }
    list_section($header + [
        'endpoint' => 'employer/search-action.php', 'empty' => MSG['no_data'], 'filters' => $filters,
        'after' => $after, 'noscript' => 'Turn on JavaScript to search, invite and show interest.',
    ], search_page($list, $employerId, $userId));
}
require __DIR__ . '/../includes/app-layout-bottom.php';
