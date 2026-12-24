<?php
declare(strict_types=1);
require_once __DIR__ . '/notify.php';

/** Runs $work in a transaction, or inside the caller's transaction if one is open. */
function in_transaction(callable $work): mixed {
    $pdo = db();
    if ($pdo->inTransaction()) return $work();
    $pdo->beginTransaction();
    try {
        $result = $work();
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        notification_queue(); // the action was not saved, so drop its notifications
        throw $ex;
    }
    // The action is saved. notify() logs its own errors and cannot undo it.
    foreach (notification_queue() as $args) notify(...$args);
    return $result;
}

/**
 * Call this FIRST inside any transaction that can create a match (seeker or employer side).
 * It makes actions for one seeker run one at a time, so two likes arriving
 * together cannot miss each other.
 */
function lock_seeker(int $seekerId): void {
    db()->prepare('SELECT id FROM seeker_profiles WHERE id = ? FOR UPDATE')->execute([$seekerId]);
}

/**
 * The ONLY place that creates an interview. Saves it with its video link and
 * notifies both users. False (and no notifications) if one already exists.
 */
function create_interview(int $employerId, int $seekerId, int $jobId): bool {
    return in_transaction(function () use ($employerId, $seekerId, $jobId): bool {
        // Both users read this one stored link, so they always join the same room.
        $link = rtrim(MEETING_BASE_URL, '/') . '/HireSwipe-' . bin2hex(random_bytes(20));
        // Unique key (seeker_id, job_id): a live row is left alone, a deleted one is restored.
        // is_deleted is reset last, so the IF()s still see the old value.
        $stmt = db()->prepare('INSERT INTO interviews (employer_id, seeker_id, job_id, video_link) VALUES (?, ?, ?, ?)
                               ON DUPLICATE KEY UPDATE
                                 video_link = IF(is_deleted = 1, VALUES(video_link), video_link),
                                 created_at = IF(is_deleted = 1, CURRENT_TIMESTAMP, created_at),
                                 is_deleted = 0');
        $stmt->execute([$employerId, $seekerId, $jobId, $link]);
        if ($stmt->rowCount() === 0) return false;

        $stmt = db()->prepare(
            'SELECT j.title, e.company_name, e.user_id AS employer_user_id, s.full_name, s.user_id AS seeker_user_id,
                    x.id AS interview_id, UNIX_TIMESTAMP(x.created_at) AS created
             FROM jobs j
             JOIN employer_profiles e ON e.id = ?
             JOIN seeker_profiles s ON s.id = ?
             JOIN interviews x ON x.job_id = j.id AND x.seeker_id = s.id
             WHERE j.id = ?');
        $stmt->execute([$employerId, $seekerId, $jobId]);
        $i = $stmt->fetch();
        foreach ([['seeker', $i['seeker_user_id'], $i['company_name']],
                  ['employer', $i['employer_user_id'], $i['full_name']]] as [$role, $userId, $other]) {
            notify((int)$userId, $role, 'interview', MSG['notif_interview_title'],
                sprintf(MSG['notif_interview'], $other, $i['title']),
                (int)$i['interview_id'], "interview:{$i['interview_id']}:{$i['created']}");
        }
        return true;
    });
}

/**
 * Creates the interview and notifications if this seeker and job now match.
 * $seekerId is seeker_profiles.id. Returns null if there is no NEW match.
 */
function check_match(int $seekerId, int $jobId): ?array {
    return in_transaction(function () use ($seekerId, $jobId): ?array {
        lock_seeker($seekerId);
        $stmt = db()->prepare(
            'SELECT j.title, e.id AS employer_id, e.user_id AS employer_user_id, e.company_name,
                    s.user_id AS seeker_user_id, s.full_name
             FROM interests i
             JOIN jobs j ON j.id = i.job_id AND j.is_deleted = 0
             JOIN employer_profiles e ON e.id = j.employer_id AND e.is_deleted = 0
             JOIN seeker_profiles s ON s.id = i.seeker_id AND s.is_deleted = 0
             JOIN users eu ON eu.id = e.user_id AND eu.is_deleted = 0
             JOIN users su ON su.id = s.user_id AND su.is_deleted = 0
             WHERE i.seeker_id = ? AND i.job_id = ? AND i.is_deleted = 0
               AND e.user_id <> s.user_id
               AND (i.seeker_interested = 1 OR i.applied = 1)
               AND (i.employer_interested = 1 OR EXISTS (
                    SELECT 1 FROM candidate_likes l
                    WHERE l.employer_id = e.id AND l.seeker_id = s.id AND l.is_deleted = 0))
             FOR UPDATE');
        $stmt->execute([$seekerId, $jobId]);
        $m = $stmt->fetch();
        if (!$m) return null;

        if (!create_interview((int)$m['employer_id'], $seekerId, $jobId)) return null;

        $stmt = db()->prepare('SELECT id, UNIX_TIMESTAMP(created_at) AS created FROM interviews
                               WHERE seeker_id = ? AND job_id = ?');
        $stmt->execute([$seekerId, $jobId]);
        $x = $stmt->fetch();
        foreach ([['seeker', $m['seeker_user_id'], $m['company_name']],
                  ['employer', $m['employer_user_id'], $m['full_name']]] as [$role, $userId, $other]) {
            notify((int)$userId, $role, 'match', MSG['notif_match_title'],
                sprintf(MSG['notif_match'], $other, $m['title']),
                (int)$x['id'], "match:{$x['id']}:{$x['created']}");
        }
        return ['company' => $m['company_name'], 'title' => $m['title']];
    });
}
