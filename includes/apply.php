<?php
declare(strict_types=1);
require_once __DIR__ . '/feed.php';

/* The seeker's Apply tab: Invited, Applied and More jobs for you. */

const APPLY_LISTS = ['invited' => 'Invited', 'applied' => 'Applied', 'more' => 'More jobs for you'];
const INVITE_STATUS = ['pending' => 'Pending', 'accepted' => 'Accepted', 'declined' => 'Declined'];

/**
 * One page of a list: ['html' => <li> items, 'next' => cursor or null].
 * The cursor is the last row's "date|id", so removed or new rows never cause
 * a repeated or skipped item.
 */
function apply_page(string $list, int $seekerId, int $userId, string $cursor = '', string $query = ''): array {
    $join = 'JOIN employer_profiles p ON p.id = j.employer_id AND p.is_deleted = 0
             JOIN users u ON u.id = p.user_id AND u.is_deleted = 0';
    if ($list === 'invited') {
        [$sort, $id] = ['x.created_at', 'x.id'];
        $select = 'x.id, x.status, j.title, j.employment_type, j.address, p.company_name, p.logo_path';
        $from = "FROM invitations x JOIN jobs j ON j.id = x.job_id $join";
        $where = 'x.seeker_id = ? AND x.is_deleted = 0 AND j.is_deleted = 0';
        $params = [$seekerId];
    } elseif ($list === 'applied') {
        [$sort, $id] = ['COALESCE(x.applied_at, x.created_at)', 'x.id'];
        $select = 'x.id, j.title, p.company_name';
        $from = "FROM interests x JOIN jobs j ON j.id = x.job_id $join";
        $where = 'x.seeker_id = ? AND x.applied = 1 AND x.is_deleted = 0 AND j.is_deleted = 0';
        $params = [$seekerId];
    } else {
        [$sort, $id] = ['j.created_at', 'j.id'];
        $select = 'j.*, p.company_name, p.logo_path';
        $from = "FROM jobs j $join";
        $where = 'j.is_deleted = 0 AND p.user_id <> ?
            AND NOT EXISTS (SELECT 1 FROM rejected_jobs r
                            WHERE r.job_id = j.id AND r.seeker_id = ? AND r.is_deleted = 0)
            AND NOT EXISTS (SELECT 1 FROM interests i
                            WHERE i.job_id = j.id AND i.seeker_id = ? AND i.applied = 1 AND i.is_deleted = 0)';
        $params = [$userId, $seekerId, $seekerId];
        if ($query !== '') {
            $where .= ' AND (j.title LIKE ? OR j.description LIKE ? OR p.company_name LIKE ? OR j.address LIKE ?)';
            // Backslash is MySQL's default LIKE escape, so % and _ match themselves.
            $like = '%' . addcslashes(mb_substr($query, 0, 100), '\\%_') . '%';
            array_push($params, $like, $like, $like, $like);
        }
    }
    if (preg_match('/^(\d{4}-\d\d-\d\d \d\d:\d\d:\d\d)\|(\d+)$/', $cursor, $m)) {
        $where .= " AND ($sort < ? OR ($sort = ? AND $id < ?))";
        array_push($params, $m[1], $m[1], $m[2]);
    }
    // One extra row tells us whether "Load more" is needed.
    $stmt = db()->prepare("SELECT $select, $sort AS sort_date $from WHERE $where
                           ORDER BY $sort DESC, $id DESC LIMIT " . (JOBS_PER_PAGE + 1));
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    $more = count($rows) > JOBS_PER_PAGE;
    $rows = array_slice($rows, 0, JOBS_PER_PAGE);
    $last = end($rows);
    return [
        'html' => implode('', array_map(fn(array $row) => apply_item($list, $row), $rows)),
        'next' => $more ? $last['sort_date'] . '|' . $last['id'] : null,
    ];
}

function apply_button(string $act, string $label, string $style): string {
    return '<button type="button" class="btn btn-small ' . $style . '" data-act="' . $act . '">' . e($label) . '</button>';
}

function apply_item(string $list, array $row): string {
    $open = '<li class="job apply-item" data-id="' . (int)$row['id'] . '">';
    $logo = fn(): string => '<img class="logo" src="' . e(image_url($row['logo_path'], DEFAULT_LOGO)) . '" alt="">';

    if ($list === 'applied') {
        return $open . '<div><h3>' . e($row['title']) . '</h3><p>' . e($row['company_name']) . '</p>'
            . '<p class="muted">Applied ' . e(date('j M Y', strtotime($row['sort_date']))) . '</p></div></li>';
    }
    if ($list === 'invited') {
        return $open . $logo() . '<div><h3>' . e($row['title']) . '</h3><p>' . e($row['company_name']) . '</p>'
            . '<p class="muted">' . e(JOB_EMPLOYMENT_TYPES[$row['employment_type']] ?? '') . ', '
            . e((string)$row['address'] !== '' ? $row['address'] : 'Location not stated') . '</p>'
            . '<p class="status">' . e(INVITE_STATUS[$row['status']]) . '</p></div>'
            . ($row['status'] === 'pending'
                ? '<div class="job-actions">' . apply_button('accept', 'Accept', 'btn-primary')
                    . apply_button('decline', 'Decline', 'btn-ghost') . '</div>'
                : '') . '</li>';
    }
    return $open . $logo() . '<div><h3>' . e($row['title']) . '</h3><p>' . e($row['company_name']) . '</p>'
        . '<details><summary>Job details</summary>' . job_summary($row) . job_details($row) . '</details></div>'
        . '<div class="job-actions">' . apply_button('apply', 'Apply', 'btn-primary') . '</div></li>';
}

/** Returns ['gone' => bool, 'match' => ?array]. Applying twice changes nothing. */
function apply_to_job(int $seekerId, int $userId, int $jobId): array {
    return in_transaction(function () use ($seekerId, $userId, $jobId): array {
        lock_seeker($seekerId);
        $stmt = db()->prepare(
            'SELECT j.title, p.user_id AS employer_user_id, s.full_name
             FROM jobs j
             JOIN employer_profiles p ON p.id = j.employer_id AND p.is_deleted = 0
             JOIN users u ON u.id = p.user_id AND u.is_deleted = 0
             JOIN seeker_profiles s ON s.id = ?
             WHERE j.id = ? AND j.is_deleted = 0 AND p.user_id <> ?
               AND NOT EXISTS (SELECT 1 FROM rejected_jobs r
                               WHERE r.job_id = j.id AND r.seeker_id = s.id AND r.is_deleted = 0)
             FOR UPDATE');
        $stmt->execute([$seekerId, $jobId, $userId]);
        $job = $stmt->fetch();
        if (!$job) return ['gone' => true, 'match' => null];

        $done = db()->prepare('SELECT 1 FROM interests WHERE seeker_id = ? AND job_id = ? AND applied = 1 AND is_deleted = 0');
        $done->execute([$seekerId, $jobId]);
        if ($done->fetchColumn()) return ['gone' => false, 'match' => null];

        // is_deleted is reset last, so the IF()s still see the old value.
        db()->prepare('INSERT INTO interests (seeker_id, job_id, applied, applied_at) VALUES (?, ?, 1, NOW())
                       ON DUPLICATE KEY UPDATE
                         seeker_interested = IF(is_deleted = 1, 0, seeker_interested),
                         employer_interested = IF(is_deleted = 1, 0, employer_interested),
                         applied = 1, applied_at = NOW(), is_deleted = 0')->execute([$seekerId, $jobId]);
        notify((int)$job['employer_user_id'], 'employer', 'application', MSG['notif_applicant_title'],
            sprintf(MSG['notif_applicant'], $job['full_name'], $job['title']));
        return ['gone' => false, 'match' => check_match($seekerId, $jobId)];
    });
}

/** $answer is 'accept' or 'decline'. Returns 'accepted', 'declined', 'answered' or 'gone'. */
function answer_invitation(int $seekerId, int $userId, int $invitationId, string $answer): string {
    return in_transaction(function () use ($seekerId, $userId, $invitationId, $answer): string {
        lock_seeker($seekerId);
        // seeker_id in the WHERE clause: only the invited user can answer.
        $stmt = db()->prepare(
            'SELECT x.status, x.job_id, x.employer_id, j.title, p.company_name,
                    p.user_id AS employer_user_id, s.full_name
             FROM invitations x
             JOIN jobs j ON j.id = x.job_id AND j.is_deleted = 0
             JOIN employer_profiles p ON p.id = x.employer_id AND p.id = j.employer_id AND p.is_deleted = 0
             JOIN users u ON u.id = p.user_id AND u.is_deleted = 0
             JOIN seeker_profiles s ON s.id = x.seeker_id
             WHERE x.id = ? AND x.seeker_id = ? AND x.is_deleted = 0 AND p.user_id <> ?
             FOR UPDATE');
        $stmt->execute([$invitationId, $seekerId, $userId]);
        $inv = $stmt->fetch();
        if (!$inv) return 'gone';
        if ($inv['status'] !== 'pending') return 'answered';

        $status = $answer === 'accept' ? 'accepted' : 'declined';
        db()->prepare('UPDATE invitations SET status = ? WHERE id = ?')->execute([$status, $invitationId]);
        if ($status === 'accepted') {
            create_interview((int)$inv['employer_id'], $seekerId, (int)$inv['job_id']);
            foreach ([['seeker', $userId, $inv['company_name']],
                      ['employer', $inv['employer_user_id'], $inv['full_name']]] as [$role, $to, $other]) {
                notify((int)$to, $role, 'interview', MSG['notif_interview_title'],
                    sprintf(MSG['notif_interview'], $other, $inv['title']));
            }
        }
        return $status;
    });
}
