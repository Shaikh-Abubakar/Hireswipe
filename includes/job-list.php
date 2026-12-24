<?php
declare(strict_types=1);
require_once __DIR__ . '/jobs.php';

/*
 * Reusable job list. Pass an employer ID for that employer's jobs, or null for
 * all jobs. $manage adds Edit and Delete: use it only with the signed-in
 * employer's own ID. $path is the page that shows the list.
 */
function job_list(?int $employerId, bool $manage, string $path): void {
    $where = 'j.is_deleted = 0 AND p.is_deleted = 0';
    $params = [];
    if ($employerId !== null) { $where .= ' AND j.employer_id = ?'; $params[] = $employerId; }
    $from = "FROM jobs j JOIN employer_profiles p ON p.id = j.employer_id WHERE $where";

    $count = db()->prepare("SELECT COUNT(*) $from");
    $count->execute($params);
    $pages = max(1, (int)ceil((int)$count->fetchColumn() / JOBS_PER_PAGE));
    $page = isset($_GET['page']) && is_string($_GET['page']) && ctype_digit($_GET['page']) ? (int)$_GET['page'] : 1;
    $page = max(1, min($page, $pages));

    $stmt = db()->prepare("SELECT j.*, p.company_name $from ORDER BY j.created_at DESC, j.id DESC LIMIT "
        . JOBS_PER_PAGE . ' OFFSET ' . (($page - 1) * JOBS_PER_PAGE));
    $stmt->execute($params);
    $jobs = $stmt->fetchAll();

    if (!$jobs) { echo '<p class="muted">' . e(MSG['no_data']) . '</p>'; return; }

    echo '<ul class="job-list">';
    foreach ($jobs as $job) {
        $id = (int)$job['id'];
        $years = (int)$job['experience_required'];
        echo '<li class="job"><div><h3>' . e($job['title']) . '</h3>'
            . '<p>' . e($job['company_name']) . ', ' . e($job['address']) . '</p>'
            . '<p class="muted">' . e(JOB_EMPLOYMENT_TYPES[$job['employment_type']] ?? '') . ', '
            . e(WORKPLACE_TYPES[$job['workplace_type']] ?? '') . ', ' . e($job['job_type']) . ', '
            . $years . ($years === 1 ? ' year' : ' years') . ', salary ' . e(money((string)$job['salary'])) . '</p></div>';
        if ($manage) {
            $from_search = str_starts_with($path, 'employer/search.php');
            echo '<div class="job-actions">'
                . '<a class="btn btn-small btn-ghost" href="' . e(url("employer/edit-job.php?id=$id" . ($from_search ? '&from=search' : ''))) . '">Edit</a>'
                . '<form method="post" action="' . e(url('employer/delete-job.php')) . '" data-confirm="' . e(MSG['job_confirm_delete']) . '">'
                . '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
                . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="page" value="' . $page . '">'
                . ($from_search ? '<input type="hidden" name="from" value="search">' : '')
                . '<button class="btn btn-small btn-ghost" type="submit">Delete</button></form></div>';
        }
        echo '</li>';
    }
    echo '</ul>';

    if ($pages > 1) {
        $sep = str_contains($path, '?') ? '&' : '?';
        $link = fn(int $n, string $label): string => '<a class="btn btn-small btn-ghost" href="' . e(url("$path{$sep}page=$n")) . "\">$label</a>";
        echo '<nav class="pager" aria-label="Pages">' . ($page > 1 ? $link($page - 1, 'Previous') : '')
            . "<span class=\"muted\">Page $page of $pages</span>" . ($page < $pages ? $link($page + 1, 'Next') : '') . '</nav>';
    }
}
