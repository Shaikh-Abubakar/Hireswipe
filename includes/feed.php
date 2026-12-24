<?php
declare(strict_types=1);
require_once __DIR__ . '/jobs.php';
require_once __DIR__ . '/matching.php';

const DEFAULT_LOGO = 'assets/img/default-logo.svg';

function seeker_profile_id(int $userId): int {
    $stmt = db()->prepare('SELECT id FROM seeker_profiles WHERE user_id = ? AND is_deleted = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/** Newest job this seeker has not handled and does not own. */
function next_job(int $seekerId, int $userId): ?array {
    $stmt = db()->prepare(
        'SELECT j.*, p.company_name, p.logo_path
         FROM jobs j
         JOIN employer_profiles p ON p.id = j.employer_id AND p.is_deleted = 0
         JOIN users u ON u.id = p.user_id AND u.is_deleted = 0
         WHERE j.is_deleted = 0 AND p.user_id <> ?
           AND NOT EXISTS (SELECT 1 FROM rejected_jobs r
                           WHERE r.job_id = j.id AND r.seeker_id = ? AND r.is_deleted = 0)
           AND NOT EXISTS (SELECT 1 FROM interests i
                           WHERE i.job_id = j.id AND i.seeker_id = ? AND i.is_deleted = 0
                             AND (i.applied = 1 OR i.seeker_interested = 1))
         ORDER BY j.created_at DESC, j.id DESC LIMIT 1');
    $stmt->execute([$userId, $seekerId, $seekerId]);
    return $stmt->fetch() ?: null;
}

/**
 * Saves 'interested' or 'reject'. Returns ['gone' => bool, 'match' => ?array].
 * gone: the job was deleted or belongs to this user, so nothing was saved.
 */
function save_job_action(int $seekerId, int $userId, int $jobId, string $action): array {
    return in_transaction(function () use ($seekerId, $userId, $jobId, $action): array {
        lock_seeker($seekerId);
        $job = db()->prepare(
            'SELECT j.id FROM jobs j
             JOIN employer_profiles p ON p.id = j.employer_id AND p.is_deleted = 0
             JOIN users u ON u.id = p.user_id AND u.is_deleted = 0
             WHERE j.id = ? AND j.is_deleted = 0 AND p.user_id <> ? FOR UPDATE');
        $job->execute([$jobId, $userId]);
        if (!$job->fetchColumn()) return ['gone' => true, 'match' => null];

        // Already handled, for example in a second tab: keep the first choice.
        $done = db()->prepare(
            'SELECT 1 FROM rejected_jobs WHERE seeker_id = ? AND job_id = ? AND is_deleted = 0
             UNION SELECT 1 FROM interests WHERE seeker_id = ? AND job_id = ? AND is_deleted = 0
                   AND (applied = 1 OR seeker_interested = 1)');
        $done->execute([$seekerId, $jobId, $seekerId, $jobId]);
        if ($done->fetchColumn()) return ['gone' => false, 'match' => null];

        if ($action === 'reject') {
            db()->prepare('INSERT INTO rejected_jobs (seeker_id, job_id) VALUES (?, ?)
                           ON DUPLICATE KEY UPDATE is_deleted = 0')->execute([$seekerId, $jobId]);
            return ['gone' => false, 'match' => null];
        }
        // is_deleted is reset last, so the IF()s still see the old value.
        db()->prepare('INSERT INTO interests (seeker_id, job_id, seeker_interested) VALUES (?, ?, 1)
                       ON DUPLICATE KEY UPDATE
                         applied = IF(is_deleted = 1, 0, applied),
                         employer_interested = IF(is_deleted = 1, 0, employer_interested),
                         seeker_interested = 1, is_deleted = 0')->execute([$seekerId, $jobId]);
        return ['gone' => false, 'match' => check_match($seekerId, $jobId)];
    });
}

/** The one card on screen, or the empty state. Used on page load and by job-action.php. */
function job_card(?array $job): string {
    if (!$job) return '<p class="empty-feed">' . e(MSG['no_data']) . '</p>';

    $logo = (string)$job['logo_path'];
    if ($logo === '' || !is_file(__DIR__ . '/../' . $logo)) $logo = DEFAULT_LOGO;
    $years = (int)$job['experience_required'];
    $rows = fn(array $list): string => implode('', array_map(
        fn(string $k, string $v): string => '<div><dt>' . e($k) . '</dt><dd>' . e($v !== '' ? $v : 'Not stated') . '</dd></div>',
        array_keys($list), $list));

    return '<article class="swipe-card" data-id="' . (int)$job['id'] . '">'
        . '<img class="logo" src="' . e(url($logo)) . '" alt="" draggable="false">'
        . '<p class="company">' . e($job['company_name']) . '</p>'
        . '<h2>' . e($job['title']) . '</h2>'
        . '<dl class="facts">' . $rows([
            'Employment type' => JOB_EMPLOYMENT_TYPES[$job['employment_type']] ?? '',
            'Experience' => $years . ($years === 1 ? ' year' : ' years'),
            'Salary' => money((string)$job['salary']),
        ]) . '</dl>'
        . '<button type="button" class="btn btn-small btn-ghost" data-details aria-expanded="false" aria-controls="job-details">Details</button>'
        . '<div id="job-details" class="details" hidden><p class="description">'
        . e((string)$job['description'] !== '' ? $job['description'] : 'No description.') . '</p>'
        . '<dl class="facts">' . $rows([
            'Address' => (string)$job['address'],
            'Workplace type' => WORKPLACE_TYPES[$job['workplace_type']] ?? '',
            'Job type' => (string)$job['job_type'],
        ]) . '</dl></div></article>';
}
