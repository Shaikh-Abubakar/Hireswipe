<?php
declare(strict_types=1);
require_once __DIR__ . '/list.php';
require_once __DIR__ . '/feed.php';       // DEFAULT_LOGO
require_once __DIR__ . '/candidates.php'; // image_url(), DEFAULT_PHOTO

/* The Interview tab for both roles. */

/** Newest first. Only rows belonging to this user's profile in this role. */
function interview_page(string $role, int $userId, string $cursor = ''): array {
    if ($role === 'seeker') {
        $mine = 'x.seeker_id';
        $profile = 'seeker_profiles';
        $other = 'JOIN employer_profiles o ON o.id = x.employer_id AND o.is_deleted = 0';
        $select = 'o.company_name AS name, o.logo_path AS image';
    } else {
        $mine = 'x.employer_id';
        $profile = 'employer_profiles';
        $other = 'JOIN seeker_profiles o ON o.id = x.seeker_id AND o.is_deleted = 0';
        $select = 'o.full_name AS name, o.picture_path AS image';
    }
    // Deleted jobs stay in the list. UNIX_TIMESTAMP gives true UTC whatever the server's time zone.
    return keyset_page(
        "x.id, x.job_id, x.seeker_id, x.video_link, UNIX_TIMESTAMP(x.created_at) AS created, j.title, j.is_deleted AS closed, $select",
        "FROM interviews x
         JOIN $profile me ON me.id = $mine AND me.is_deleted = 0
         JOIN jobs j ON j.id = x.job_id
         $other
         JOIN users u ON u.id = o.user_id AND u.is_deleted = 0",
        'me.user_id = ? AND x.is_deleted = 0', [$userId],
        'x.created_at', 'x.id', $cursor,
        fn(array $row): string => interview_item($role, $row));
}

function interview_item(string $role, array $row): string {
    $seeker = $role === 'seeker';
    $link = $seeker
        ? ($row['closed'] ? null : url('seeker/job.php?id=' . (int)$row['job_id']))
        : url('employer/candidate.php?id=' . (int)$row['seeker_id']);
    $image = '<img class="' . ($seeker ? 'logo' : 'photo-thumb') . '" src="'
        . e(image_url($row['image'], $seeker ? DEFAULT_LOGO : DEFAULT_PHOTO)) . '" alt="">';
    $time = (int)$row['created'];
    $text = '<div><h3>' . e($row['name']) . '</h3><p>' . e($row['title']) . '</p>'
        . '<p class="muted">Created <time datetime="' . gmdate('Y-m-d\TH:i:s\Z', $time) . '">'
        . gmdate('j M Y, H:i', $time) . ' UTC</time></p>'
        . ($row['closed'] ? '<p class="status">' . e(MSG['job_closed']) . '</p>' : '') . '</div>';
    $join = str_starts_with((string)$row['video_link'], 'https://')
        ? '<div class="job-actions"><a class="btn btn-small btn-primary" href="' . e($row['video_link'])
            . '" target="_blank" rel="noopener noreferrer">Join</a></div>'
        : '';

    return '<li class="job apply-item">'
        . ($link ? '<a class="row-link" href="' . e($link) . '">' . $image . $text . '</a>' : $image . $text)
        . $join . '</li>';
}

/** The whole page: the list on GET, the next rows on "Load more" (POST). */
function interview_screen(string $role): void {
    $user = require_role($role);
    $userId = (int)$user['id'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        if (post('action') !== 'list') {
            http_response_code(400);
            json_reply(['ok' => false, 'message' => MSG['action_failed']]);
        }
        json_reply(['ok' => true] + interview_page($role, $userId, post('cursor')));
    }

    $tab = 'interview'; $title = 'Schedule';
    $page = interview_page($role, $userId);
    require __DIR__ . '/app-layout-top.php';
    list_section([
        'title' => $title, 'nav' => 'Interview lists', 'tabs' => [], 'param' => '', 'current' => 'interviews',
        'path' => "$role/interview.php", 'endpoint' => "$role/interview.php", 'empty' => MSG['no_data'],
        'filters' => '', 'noscript' => MSG['interview_noscript'],
        'after' => '<p class="muted">' . e(MSG['meeting_note']) . '</p>'
            . '<script src="' . e(asset_url('assets/js/local-time.js')) . '"></script>',
    ], $page);
    require __DIR__ . '/app-layout-bottom.php';
}
