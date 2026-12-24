<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/field-rules.php';
require_once __DIR__ . '/map-picker.php';

const JOB_EMPLOYMENT_TYPES = ['full_time' => 'Full time', 'half_time' => 'Half time', 'casual' => 'Casual'];
const WORKPLACE_TYPES = ['remote' => 'Remote', 'hybrid' => 'Hybrid', 'onsite' => 'On-site'];
const JOB_TYPES = ['Full time', 'Part time', 'Casual', 'Contract', 'Temporary', 'Internship', 'Volunteer', 'Other'];
const JOBS_PER_PAGE = 10;
const JOB_FIELDS = ['title', 'employment_type', 'experience_required', 'salary', 'address',
    'postal_code', 'job_type', 'workplace_type', 'description'];

function employer_profile(int $userId): array {
    $stmt = db()->prepare('SELECT id, company_name FROM employer_profiles WHERE user_id = ? AND is_deleted = 0');
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

/** Only the listed fields are read, so company name or employer ID cannot be posted in. */
function job_input(): array {
    $data = [];
    foreach (JOB_FIELDS as $field) $data[$field] = post($field);
    // Browsers send line breaks as two characters; the counter counts one.
    $data['description'] = str_replace("\r\n", "\n", $data['description']);
    if (!str_contains($data['salary'], ',')
        || preg_match('/^\d{1,3}(?:,\d{3})+(?:\.\d{1,2})?$/D', $data['salary'])) {
        $data['salary'] = str_replace(',', '', $data['salary']);
    }
    return $data;
}

function job_errors(array $d): array {
    $errors = location_errors($d);
    if (!valid_name($d['title'], JOB_TITLE_PATTERN)) $errors['title'] = MSG['title'];
    if (!isset(JOB_EMPLOYMENT_TYPES[$d['employment_type']])) $errors['employment_type'] = MSG['employment_type'];
    if (!whole_number($d['experience_required'], 0, 255)) $errors['experience_required'] = MSG['experience_required'];
    if (!positive_salary($d['salary'])) $errors['salary'] = MSG['salary'];
    if (!in_array($d['job_type'], JOB_TYPES, true)) $errors['job_type'] = MSG['job_type'];
    if (!isset(WORKPLACE_TYPES[$d['workplace_type']])) $errors['workplace_type'] = MSG['workplace_type'];
    if (too_long($d['description'], JOB_DESCRIPTION_MAX)) $errors['description'] = MSG['description'];
    return $errors;
}

/** Values in JOB_FIELDS order, for INSERT and UPDATE. */
function job_values(array $d): array { return array_map(fn(string $f) => $d[$f], JOB_FIELDS); }

function create_job(int $employerId, array $d): void {
    $columns = implode(', ', JOB_FIELDS);
    $marks = str_repeat('?, ', count(JOB_FIELDS));
    db()->prepare("INSERT INTO jobs ($columns, employer_id) VALUES ($marks ?)")
        ->execute([...job_values($d), $employerId]);
}

/** Null for a missing, deleted or someone else's job. */
function find_own_job(int $jobId, int $employerId): ?array {
    $stmt = db()->prepare('SELECT * FROM jobs WHERE id = ? AND employer_id = ? AND is_deleted = 0');
    $stmt->execute([$jobId, $employerId]);
    return $stmt->fetch() ?: null;
}

function update_job(int $jobId, int $employerId, array $d): void {
    $set = implode(', ', array_map(fn(string $f) => "$f = ?", JOB_FIELDS));
    db()->prepare("UPDATE jobs SET $set, latitude = NULL, longitude = NULL
                   WHERE id = ? AND employer_id = ? AND is_deleted = 0")
        ->execute([...job_values($d), $jobId, $employerId]);
}

function delete_job(int $jobId, int $employerId): void {
    db()->prepare('UPDATE jobs SET is_deleted = 1 WHERE id = ? AND employer_id = ?')->execute([$jobId, $employerId]);
}

function job_not_found(array $user): never {
    http_response_code(404);
    $role = 'employer'; $tab = 'post-job'; $title = MSG['job_missing'];
    require __DIR__ . '/app-layout-top.php';
    echo '<h1>' . e($title) . '</h1>';
    require __DIR__ . '/app-layout-bottom.php';
    exit;
}

function money(string $value): string {
    if (!is_numeric($value)) return $value;
    return number_format((float)$value, fmod((float)$value, 1.0) == 0.0 ? 0 : 2);
}
