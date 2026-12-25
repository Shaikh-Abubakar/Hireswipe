<?php
declare(strict_types=1);
require_once __DIR__ . '/jobs.php';
require_once __DIR__ . '/matching.php';
require_once __DIR__ . '/swipe.php';

const DEFAULT_PHOTO = 'assets/img/default-photo.svg';

/** Newest seeker this employer has not liked or rejected. Never the user's own profile. */
function next_candidate(int $employerId, int $userId, int $skip = 0): ?array {
    $stmt = db()->prepare(
        'SELECT s.* FROM seeker_profiles s
         JOIN users u ON u.id = s.user_id AND u.is_deleted = 0
         WHERE s.is_deleted = 0 AND s.user_id <> ?
           AND NOT EXISTS (SELECT 1 FROM candidate_likes l
                           WHERE l.employer_id = ? AND l.seeker_id = s.id AND l.is_deleted = 0)
           AND NOT EXISTS (SELECT 1 FROM rejected_candidates r
                           WHERE r.employer_id = ? AND r.seeker_id = s.id AND r.is_deleted = 0)
         ORDER BY s.created_at DESC, s.id DESC LIMIT 1 OFFSET ' . $skip);
    $stmt->execute([$userId, $employerId, $employerId]);
    return $stmt->fetch() ?: null;
}

/** Saves 'accept' or 'reject'. Returns ['gone' => bool, 'match' => ?array]. */
function save_candidate_action(int $employerId, int $userId, int $seekerId, string $action): array {
    return in_transaction(function () use ($employerId, $userId, $seekerId, $action): array {
        lock_seeker($seekerId); // same first lock as the seeker side
        $stmt = db()->prepare(
            'SELECT s.full_name FROM seeker_profiles s
             JOIN users u ON u.id = s.user_id AND u.is_deleted = 0
             WHERE s.id = ? AND s.is_deleted = 0 AND s.user_id <> ?');
        $stmt->execute([$seekerId, $userId]);
        $name = $stmt->fetchColumn();
        if ($name === false) return ['gone' => true, 'match' => null];

        // Already handled, for example in a second tab: keep the first choice.
        $done = db()->prepare(
            'SELECT 1 FROM candidate_likes WHERE employer_id = ? AND seeker_id = ? AND is_deleted = 0
             UNION SELECT 1 FROM rejected_candidates WHERE employer_id = ? AND seeker_id = ? AND is_deleted = 0');
        $done->execute([$employerId, $seekerId, $employerId, $seekerId]);
        if ($done->fetchColumn()) return ['gone' => false, 'match' => null];

        $table = $action === 'accept' ? 'candidate_likes' : 'rejected_candidates';
        db()->prepare("INSERT INTO $table (employer_id, seeker_id) VALUES (?, ?)
                       ON DUPLICATE KEY UPDATE is_deleted = 0")->execute([$employerId, $seekerId]);
        if ($action !== 'accept') return ['gone' => false, 'match' => null];

        $jobs = db()->prepare(
            'SELECT j.id FROM interests i JOIN jobs j ON j.id = i.job_id
             WHERE j.employer_id = ? AND j.is_deleted = 0 AND i.seeker_id = ? AND i.is_deleted = 0
               AND (i.seeker_interested = 1 OR i.applied = 1)
             ORDER BY j.id');
        $jobs->execute([$employerId, $seekerId]);
        $titles = [];
        foreach ($jobs->fetchAll(PDO::FETCH_COLUMN) as $jobId) {
            $match = check_match($seekerId, (int)$jobId); // null if this interview already exists
            if ($match) $titles[] = $match['title'];
        }
        return ['gone' => false, 'match' => $titles ? ['with' => $name, 'titles' => $titles] : null];
    });
}

/** Card and full profile, or the empty state. $open shows the whole profile with no swiping. */
function candidate_card(?array $c, bool $open = false): string {
    if (!$c) return empty_feed();
    $id = (int)$c['id'];
    $rows = function (string $sql) use ($id): array {
        $stmt = db()->prepare($sql);
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    };
    $names = fn(string $sql): string => implode(', ', array_column($rows($sql), 'name'));
    $years = (int)$c['experience_years'];
    $download = fn(string $type, int $fileId): string => e(url("download.php?type=$type&id=$fileId"));

    $tickets = '';
    foreach ($rows('SELECT id, name, pdf_path FROM seeker_tickets WHERE seeker_id = ? AND is_deleted = 0 ORDER BY id') as $t) {
        $tickets .= '<li><span>' . e($t['name']) . '</span>'
            . ($t['pdf_path'] ? '<a href="' . $download('ticket', (int)$t['id']) . '">PDF</a>' : '<span class="muted">No PDF</span>')
            . '</li>';
    }

    $profileDetails = '<div class="details">' . facts_list([
        'Qualification' => $c['qualification'],
        'Nationality' => $c['nationality'],
        'Address' => trim((string)$c['address'] . ' ' . (string)($c['postal_code'] ?? '')),
        'Work type' => WORKPLACE_TYPES[$c['work_type']] ?? '',
        'Company preferences' => $names('SELECT p.name FROM seeker_preferences sp JOIN company_preferences p ON p.id = sp.preference_id AND p.is_deleted = 0
                                         WHERE sp.seeker_id = ? AND sp.is_deleted = 0 ORDER BY p.name'),
    ])
        . '<h3>Tickets</h3>' . ($tickets !== '' ? '<ul class="tickets">' . $tickets . '</ul>' : '<p class="muted">None</p>')
        . '<h3>About</h3><p class="description">' . e((string)$c['about'] !== '' ? $c['about'] : 'Not stated') . '</p>'
        . ($c['cv_path'] ? '<a class="btn btn-primary btn-wide" href="' . $download('cv', $id) . '">Download CV</a>'
                         : '<p class="muted">No CV uploaded.</p>')
        . '</div>';

    return '<article class="swipe-card' . ($open ? ' is-static' : '') . '">'
        . ($open ? '' : '<span class="stamp stamp-yes" aria-hidden="true">Accept</span><span class="stamp stamp-no" aria-hidden="true">Pass</span>')
        . '<img class="photo" src="' . e(image_url($c['picture_path'], DEFAULT_PHOTO)) . '" alt="" draggable="false">'
        . '<h2>' . e($c['full_name']) . ', ' . (int)$c['age'] . '</h2>'
        . facts_list([
            'Industries' => $names('SELECT i.name FROM seeker_industries si JOIN industries i ON i.id = si.industry_id AND i.is_deleted = 0
                                    WHERE si.seeker_id = ? AND si.is_deleted = 0 ORDER BY i.name'),
            'Employment type' => SEEKER_TYPES[$c['employment_type']] ?? '',
            'Experience' => $years . ($years === 1 ? ' year' : ' years'),
            'Expected salary' => money((string)$c['expected_salary']),
        ])
        . ($open ? $profileDetails : '<details class="card-disclosure"><summary>Full profile</summary>'
            . $profileDetails . '</details>')
        . '</article>';
}
