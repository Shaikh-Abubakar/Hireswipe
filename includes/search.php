<?php
declare(strict_types=1);
require_once __DIR__ . '/candidates.php';
require_once __DIR__ . '/apply.php';   // apply_button(), INVITE_STATUS, list.php

/* Employer Search. Every query is limited to the signed-in employer's ID. */

const SEARCH_TABS = ['people' => 'People', 'job' => 'Job', 'invited' => 'Invited', 'applied' => 'Applied'];

// A seeker that may be shown: not deleted, and not the employer's own profile (one ? = user ID).
const LIVE_SEEKER = 'JOIN seeker_profiles s ON s.id = x.seeker_id AND s.is_deleted = 0
                     JOIN users su ON su.id = s.user_id AND su.is_deleted = 0 AND su.id <> ?';
const NOT_REJECTED = 'NOT EXISTS (SELECT 1 FROM rejected_candidates r
                      WHERE r.employer_id = ? AND r.seeker_id = s.id AND r.is_deleted = 0)';

/** $filters: q, industry, experience, location (all strings). */
function search_page(string $list, int $employerId, int $userId, string $cursor = '',
                     array $filters = [], array $jobs = []): array {
    if ($list === 'people') {
        $from = 'FROM seeker_profiles s JOIN users su ON su.id = s.user_id AND su.is_deleted = 0';
        $where = 's.is_deleted = 0 AND s.user_id <> ? AND ' . NOT_REJECTED;
        $params = [$userId, $employerId];
        foreach (['q' => 's.full_name', 'location' => 's.address'] as $key => $column) {
            if (($filters[$key] ?? '') !== '') {
                $where .= " AND $column LIKE ?";
                $params[] = like_pattern($filters[$key]);
            }
        }
        if (ctype_digit($filters['industry'] ?? '')) {
            $where .= ' AND EXISTS (SELECT 1 FROM seeker_industries f
                        WHERE f.seeker_id = s.id AND f.industry_id = ? AND f.is_deleted = 0)';
            $params[] = (int)$filters['industry'];
        }
        if (ctype_digit($filters['experience'] ?? '')) {
            $where .= ' AND s.experience_years >= ?';
            $params[] = (int)$filters['experience'];
        }
        $select = "s.id, s.full_name, s.picture_path, s.experience_years, s.address, s.postal_code,
                   (SELECT GROUP_CONCAT(i.name ORDER BY i.name SEPARATOR ', ')
                    FROM seeker_industries si JOIN industries i ON i.id = si.industry_id AND i.is_deleted = 0
                    WHERE si.seeker_id = s.id AND si.is_deleted = 0) AS industries";
        [$sort, $id] = ['s.created_at', 's.id'];
    } elseif ($list === 'invited') {
        $from = 'FROM invitations x JOIN jobs j ON j.id = x.job_id AND j.employer_id = x.employer_id AND j.is_deleted = 0 ' . LIVE_SEEKER;
        $where = 'x.employer_id = ? AND x.is_deleted = 0';
        $params = [$userId, $employerId];
        $select = 'x.id, x.status, x.seeker_id, j.title, s.full_name';
        [$sort, $id] = ['x.created_at', 'x.id'];
    } else {
        $from = 'FROM interests x JOIN jobs j ON j.id = x.job_id AND j.is_deleted = 0 ' . LIVE_SEEKER;
        $where = 'j.employer_id = ? AND x.applied = 1 AND x.is_deleted = 0';
        $params = [$userId, $employerId];
        $select = 'x.id, x.seeker_id, x.employer_interested, j.title, s.full_name';
        [$sort, $id] = ['COALESCE(x.applied_at, x.created_at)', 'x.id'];
    }
    return keyset_page($select, $from, $where, $params, $sort, $id, $cursor,
        fn(array $row): string => search_item($list, $row, $jobs, $filters));
}

function profile_url(int $seekerId): string { return url("employer/candidate.php?id=$seekerId"); }

function search_item(string $list, array $row, array $jobs = [], array $filters = []): string {
    $open = '<li class="job apply-item">';
    if ($list === 'people') {
        $years = (int)$row['experience_years'];
        $return = ['tab' => 'people'];
        foreach (['q', 'industry', 'experience', 'location'] as $name) {
            if (($filters[$name] ?? '') !== '') $return[$name] = $filters[$name];
        }
        $invite = '';
        if ($jobs) {
            $invite = '<form class="invite-form" method="post" action="' . e(url('employer/search-action.php')) . '">'
                . '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
                . '<input type="hidden" name="action" value="invite">'
                . '<input type="hidden" name="id" value="' . (int)$row['id'] . '">';
            foreach ($return as $name => $value) {
                $invite .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
            }
            $invite .= '<label class="sr-only" for="invite-job-' . (int)$row['id'] . '">Choose a job</label>'
                . '<select id="invite-job-' . (int)$row['id'] . '" name="job" aria-label="Select a job to invite this person to" required><option value="">Select a job</option>';
            foreach ($jobs as $job) {
                $invite .= '<option value="' . (int)$job['id'] . '">' . e($job['title']) . '</option>';
            }
            $invite .= '</select><button class="btn btn-small btn-primary" type="submit">Invite</button></form>';
        } else {
            $invite = '<a class="btn btn-small btn-ghost" href="' . e(url('employer/post-job.php')) . '">Post a job to invite</a>';
        }
        return $open . '<a class="row-link" href="' . e(profile_url((int)$row['id'])) . '">'
            . '<img class="photo-thumb" src="' . e(image_url($row['picture_path'], DEFAULT_PHOTO)) . '" alt="">'
            . '<div><h3>' . e($row['full_name']) . '</h3><p>' . e($row['industries'] ?? 'No industry stated') . '</p>'
            . '<p class="muted">' . $years . ($years === 1 ? ' year' : ' years') . ', '
            . e(trim((string)$row['address'] . ' ' . (string)($row['postal_code'] ?? ''))) . '</p></div></a>'
            . '<div class="job-actions">' . $invite . '</div></li>';
    }
    $date = e(date('j M Y', strtotime($row['sort_date'])));
    $text = '<h3>' . e($row['full_name']) . '</h3><p>' . e($row['title']) . '</p>';
    if ($list === 'invited') {
        return $open . '<a class="row-link" href="' . e(profile_url((int)$row['seeker_id'])) . '"><div>' . $text
            . '<p class="muted">Invited ' . $date . '</p><p class="status">' . e(INVITE_STATUS[$row['status']]) . '</p></div></a></li>';
    }
    return $open . '<div>' . $text . '<p class="muted">Applied ' . $date . '</p></div>'
        . '<div class="job-actions"><a class="btn btn-small btn-ghost" href="' . e(profile_url((int)$row['seeker_id'])) . '">View profile</a>'
        . ($row['employer_interested'] ? '<span class="status">Interest shown</span>'
                                       : action_button_form('employer/search-action.php', 'interest', (int)$row['id'], 'Show interest', 'btn-primary', ['tab' => $list]))
        . '</div></li>';
}

/**
 * Profile this employer may open: anyone visible in People, plus people they
 * invited or who applied to them (even if rejected on Home earlier).
 */
function viewable_seeker(int $seekerId, int $employerId, int $userId): ?array {
    $stmt = db()->prepare(
        'SELECT s.* FROM seeker_profiles s JOIN users su ON su.id = s.user_id AND su.is_deleted = 0
         WHERE s.id = ? AND s.is_deleted = 0 AND s.user_id <> ?
           AND (' . NOT_REJECTED . '
             OR EXISTS (SELECT 1 FROM invitations v WHERE v.seeker_id = s.id AND v.employer_id = ? AND v.is_deleted = 0)
             OR EXISTS (SELECT 1 FROM interests a JOIN jobs j ON j.id = a.job_id
                        WHERE a.seeker_id = s.id AND j.employer_id = ? AND a.applied = 1 AND a.is_deleted = 0)
             OR EXISTS (SELECT 1 FROM interviews n WHERE n.seeker_id = s.id AND n.employer_id = ? AND n.is_deleted = 0))');
    $stmt->execute([$seekerId, $userId, $employerId, $employerId, $employerId, $employerId]);
    return $stmt->fetch() ?: null;
}

/** Returns 'sent', 'duplicate', 'interview' or 'gone'. */
function send_invitation(int $employerId, int $userId, int $seekerId, int $jobId): string {
    return in_transaction(function () use ($employerId, $userId, $seekerId, $jobId): string {
        lock_seeker($seekerId); // same lock as matching, so no interview can appear meanwhile
        $job = find_own_job($jobId, $employerId);
        $stmt = db()->prepare('SELECT s.user_id FROM seeker_profiles s
                               JOIN users su ON su.id = s.user_id AND su.is_deleted = 0
                               WHERE s.id = ? AND s.is_deleted = 0 AND s.user_id <> ? AND ' . NOT_REJECTED);
        $stmt->execute([$seekerId, $userId, $employerId]);
        $seekerUserId = (int)$stmt->fetchColumn();
        if (!$job || !$seekerUserId) return 'gone';

        $find = function (string $table) use ($seekerId, $jobId): ?array {
            $stmt = db()->prepare("SELECT id, is_deleted FROM $table WHERE seeker_id = ? AND job_id = ? FOR UPDATE");
            $stmt->execute([$seekerId, $jobId]);
            return $stmt->fetch() ?: null;
        };
        $interview = $find('interviews');
        if ($interview && !$interview['is_deleted']) return 'interview';
        $old = $find('invitations');
        if ($old && !$old['is_deleted']) return 'duplicate';

        if ($old) {
            db()->prepare("UPDATE invitations SET status = 'pending', is_deleted = 0, created_at = NOW() WHERE id = ?")
                ->execute([$old['id']]);
        } else {
            db()->prepare('INSERT INTO invitations (employer_id, seeker_id, job_id) VALUES (?, ?, ?)')
                ->execute([$employerId, $seekerId, $jobId]);
        }
        $stmt = db()->prepare('SELECT id, UNIX_TIMESTAMP(created_at) AS created FROM invitations
                               WHERE seeker_id = ? AND job_id = ?');
        $stmt->execute([$seekerId, $jobId]);
        $inv = $stmt->fetch();
        $company = employer_profile($userId)['company_name'];
        notify($seekerUserId, 'seeker', 'invitation', MSG['notif_invite_title'],
            sprintf(MSG['notif_invite'], $company, $job['title']),
            (int)$inv['id'], "invitation:{$inv['id']}:{$inv['created']}");
        return 'sent';
    });
}

/** Null if this is not an application to one of this employer's active jobs. */
function show_interest(int $employerId, int $userId, int $interestId): ?string {
    $sql = 'FROM interests x JOIN jobs j ON j.id = x.job_id AND j.is_deleted = 0 ' . LIVE_SEEKER
         . ' WHERE x.id = ? AND j.employer_id = ? AND x.applied = 1 AND x.is_deleted = 0';
    $params = [$userId, $interestId, $employerId];
    $stmt = db()->prepare("SELECT x.seeker_id, x.job_id, s.full_name, j.title $sql");
    $stmt->execute($params);
    $row = $stmt->fetch();
    if (!$row) return null;

    return in_transaction(function () use ($row, $interestId): string {
        $seekerId = (int)$row['seeker_id'];
        lock_seeker($seekerId);
        db()->prepare('UPDATE interests SET employer_interested = 1 WHERE id = ?')->execute([$interestId]);
        if (check_match($seekerId, (int)$row['job_id'])) {
            return MSG['match_title'] . ' ' . sprintf(MSG['match_text'], $row['full_name'], $row['title']);
        }
        $stmt = db()->prepare('SELECT 1 FROM interviews WHERE seeker_id = ? AND job_id = ? AND is_deleted = 0');
        $stmt->execute([$seekerId, $row['job_id']]);
        return MSG[$stmt->fetchColumn() ? 'interest_scheduled' : 'interest_saved'];
    });
}
