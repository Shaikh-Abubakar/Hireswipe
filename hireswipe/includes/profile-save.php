<?php
declare(strict_types=1);
require_once __DIR__ . '/profile-rules.php';
require_once dirname(__DIR__, 2) . '/includes/jobs.php'; // WORKPLACE_TYPES

/*
 * Reading and saving the signed-in user's OWN profile. Every function takes the
 * user ID from the session. No profile ID, ticket ID or file path is ever read
 * from a form.
 */

const PROFILE_TABLES = ['employer' => 'employer_profiles', 'seeker' => 'seeker_profiles'];

const EMPLOYER_EDIT_FIELDS = ['company_name', 'industry_id', 'address', 'postal_code', 'position',
    'employment_type', 'salary', 'job_detail', 'contact_number', 'company_email'];
const SEEKER_EDIT_FIELDS = ['full_name', 'age', 'address', 'postal_code', 'nationality', 'qualification',
    'experience_years', 'expected_salary', 'employment_type', 'about', 'work_type'];

/** $lock only inside a transaction. */
function own_profile(string $role, int $userId, bool $lock = false): array {
    $table = PROFILE_TABLES[$role];
    $stmt = db()->prepare("SELECT * FROM $table WHERE user_id = ? AND is_deleted = 0" . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) throw new RuntimeException("No $role profile for user $userId");
    return $row;
}

function preference_options(): array {
    $stmt = db()->prepare('SELECT id, name FROM company_preferences WHERE is_deleted = 0 ORDER BY name');
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

function own_tickets(int $seekerId): array {
    $stmt = db()->prepare('SELECT id, name, pdf_path FROM seeker_tickets WHERE seeker_id = ? AND is_deleted = 0 ORDER BY id');
    $stmt->execute([$seekerId]);
    return $stmt->fetchAll();
}

/** IDs chosen in seeker_industries or seeker_preferences, as strings. */
function chosen_ids(string $table, string $column, int $seekerId): array {
    $stmt = db()->prepare("SELECT $column FROM $table WHERE seeker_id = ? AND is_deleted = 0");
    $stmt->execute([$seekerId]);
    return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** Changes when the tickets change, so an old form cannot edit the wrong row. */
function tickets_version(array $rows): string {
    return hash('sha256', json_encode(array_map(
        fn(array $r): array => [(int)$r['id'], $r['name'], $r['pdf_path']], $rows), JSON_THROW_ON_ERROR));
}

/** Deletes a replaced file. Anything that is not one of our saved uploads is left alone. */
function delete_saved_file(?string $path): void {
    if ($path !== null && preg_match('~^uploads/(profiles|logos|cvs|tickets)/[a-f0-9]{32}\.(jpg|png|pdf)$~D', $path)) {
        delete_uploads(['path' => $path]);
    }
}

// ---------- Picture, logo and CV ----------
/**
 * $kind is 'picture', 'logo' or 'cv'. Returns an error message, or null when saved.
 * The old file is deleted only after the new one is saved and in the database.
 */
function replace_profile_file(int $userId, string $kind): ?string {
    [$role, $column, $folder, $types, $maxMb, $ready] = match ($kind) {
        'picture' => ['seeker', 'picture_path', 'profiles', PICTURE_TYPES, 1, 'picture_ready'],
        'logo'    => ['employer', 'logo_path', 'logos', LOGO_TYPES, 1, 'logo_ready'],
        'cv'      => ['seeker', 'cv_path', 'cvs', PDF_TYPES, PDF_MAX_MB, 'pdf_ready'],
    };
    try {
        $upload = save_upload($kind, $folder, $types, $maxMb);
    } catch (DomainException $ex) {
        return $ex->getMessage();
    }
    if (!$upload) return MSG[$kind];
    if (!$ready($upload['path'], $folder)) {
        delete_uploads($upload);
        return MSG[$kind];
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        $old = own_profile($role, $userId, true)[$column];
        $table = PROFILE_TABLES[$role];
        $set = "$column = ?";
        $values = [$upload['path']];
        if ($kind === 'cv') {
            $set .= ', cv_name = ?, cv_size = ?';
            array_push($values, $upload['name'], $upload['size']);
        }
        $values[] = $userId;
        $pdo->prepare("UPDATE $table SET $set WHERE user_id = ? AND is_deleted = 0")->execute($values);
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        delete_uploads($upload); // the old file stays
        throw $ex;
    }
    delete_saved_file($old);
    return null;
}

// ---------- Basic details ----------
/** Only the listed fields are read. */
function details_input(array $fields): array {
    $data = [];
    foreach ($fields as $field) $data[$field] = str_replace("\r\n", "\n", post($field));
    return $data;
}

/** Saves the employer form. Returns field => message; empty means saved. */
function save_employer_details(int $userId, array $d): array {
    $errors = employer_errors($d, industry_options());
    if (!valid_phone($d['contact_number'])) $errors['contact_number'] = MSG['contact_number'];
    if (too_long($d['company_email'], 190) || !filter_var($d['company_email'], FILTER_VALIDATE_EMAIL)) {
        $errors['company_email'] = MSG['company_email'];
    }
    if ($errors) return $errors;

    $d['contact_number'] = clean_phone($d['contact_number']);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $set = implode(', ', array_map(fn(string $f): string => "$f = ?", EMPLOYER_EDIT_FIELDS))
            . ', latitude = NULL, longitude = NULL';
        $values = array_map(fn(string $f) => $d[$f], EMPLOYER_EDIT_FIELDS);
        $pdo->prepare("UPDATE employer_profiles SET $set WHERE user_id = ? AND is_deleted = 0")
            ->execute([...$values, $userId]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    return [];
}

/**
 * The five posted ticket rows, matched by POSITION to the user's own tickets.
 * New PDFs are saved at once and listed in $uploaded, so they can be removed again.
 */
function posted_tickets(array $existing, array &$errors, array &$uploaded): array {
    $names = (array)($_POST['ticket_name'] ?? []);
    $remove = (array)($_POST['ticket_remove'] ?? []);
    $delete = (array)($_POST['ticket_delete'] ?? []);
    $rows = [];
    for ($i = 0; $i < TICKET_SLOTS; $i++) {
        $old = $existing[$i] ?? null;
        $row = [
            'id' => $old ? (int)$old['id'] : null,
            'name' => is_string($names[$i] ?? null) ? trim($names[$i]) : '',
            'path' => (string)($old['pdf_path'] ?? ''),
            'file' => '',
            'remove' => isset($remove[$i]),
            'delete' => $old !== null && isset($delete[$i]),
        ];
        if (!$row['delete']) {
            if ($row['remove']) $row['path'] = '';
            try {
                $upload = save_upload('ticket_pdf', 'tickets', PDF_TYPES, PDF_MAX_MB, $i);
                if ($upload) {
                    $uploaded[] = $upload;
                    $row['path'] = $upload['path'];
                    $row['file'] = $upload['name'];
                }
            } catch (DomainException $ex) {
                $errors["ticket_pdf[$i]"] = $ex->getMessage();
            }
        }
        $rows[$i] = $row;
    }
    return $rows;
}

/** Makes the live rows in a seeker link table match $ids. Old rows are soft deleted. */
function sync_links(PDO $pdo, string $table, string $column, int $seekerId, array $ids): void {
    $pdo->prepare("UPDATE $table SET is_deleted = 1 WHERE seeker_id = ?")->execute([$seekerId]);
    $add = $pdo->prepare("INSERT INTO $table (seeker_id, $column) VALUES (?, ?) ON DUPLICATE KEY UPDATE is_deleted = 0");
    foreach ($ids as $id) $add->execute([$seekerId, (int)$id]);
}

/**
 * Saves the seeker form, including tickets, industries and preferences, in one
 * transaction. Returns field => message; empty means saved. '_form' holds a
 * message for the whole form. $rows gets the posted tickets for redisplay.
 */
function save_seeker_details(int $userId, array $d, ?array &$rows): array {
    $seekerId = (int)own_profile('seeker', $userId)['id'];
    $existing = own_tickets($seekerId);
    if (!hash_equals(tickets_version($existing), post('tickets_version'))) {
        return ['_form' => MSG['profile_stale'], '_stale' => '1'];
    }

    $errors = [];
    $uploaded = [];
    $saved = false;
    try {
        $rows = posted_tickets($existing, $errors, $uploaded);
        $kept = array_map(fn(array $r): array => $r['delete'] ? ['name' => '', 'path' => ''] : $r, $rows);
        // Attached files were checked when saved, or were already in the database.
        $errors += ticket_errors($kept, fn(string $p): bool => true);
        $errors += seeker_errors($d, industry_options());
        if (too_long($d['about'], ABOUT_MAX)) $errors['about'] = MSG['about_limit'];
        if ($d['work_type'] !== '' && !isset(WORKPLACE_TYPES[$d['work_type']])) $errors['work_type'] = MSG['workplace_type'];
        if ($d['preference_ids'] && !valid_choices($d['preference_ids'], preference_options())) {
            $errors['preference_ids'] = MSG['preference_ids'];
        }
        if ($errors) {
            $errors['_form'] = $uploaded ? MSG['files_again'] : MSG['fix_errors'];
            // The new files are removed below, so show what is still saved.
            foreach ($rows as $i => &$row) {
                $row['path'] = (string)($existing[$i]['pdf_path'] ?? '');
                $row['file'] = '';
            }
            unset($row);
            return $errors;
        }

        $old = [];
        $pdo = db();
        $pdo->beginTransaction();
        try {
            own_profile('seeker', $userId, true); // one save at a time
            if (tickets_version(own_tickets($seekerId)) !== tickets_version($existing)) {
                $pdo->rollBack();
                return ['_form' => MSG['profile_stale'], '_stale' => '1'];
            }
            $values = array_map(fn(string $f) => $d[$f] === '' && in_array($f, ['about', 'work_type'], true)
                ? null : $d[$f], SEEKER_EDIT_FIELDS);
            $set = implode(', ', array_map(fn(string $f): string => "$f = ?", SEEKER_EDIT_FIELDS))
                . ', latitude = NULL, longitude = NULL';
            $pdo->prepare("UPDATE seeker_profiles SET $set WHERE user_id = ? AND is_deleted = 0")
                ->execute([...$values, $userId]);
            sync_links($pdo, 'seeker_industries', 'industry_id', $seekerId, $d['industry_ids']);
            sync_links($pdo, 'seeker_preferences', 'preference_id', $seekerId, $d['preference_ids']);

            foreach ($rows as $i => $row) {
                $oldPath = $existing[$i]['pdf_path'] ?? null;
                $keep = !$row['delete'] && $row['name'] !== '';
                $path = $keep && $row['path'] !== '' ? $row['path'] : null;
                if ($keep && $row['id']) {
                    $pdo->prepare('UPDATE seeker_tickets SET name = ?, pdf_path = ? WHERE id = ? AND seeker_id = ?')
                        ->execute([$row['name'], $path, $row['id'], $seekerId]);
                } elseif ($keep) {
                    $pdo->prepare('INSERT INTO seeker_tickets (seeker_id, name, pdf_path) VALUES (?, ?, ?)')
                        ->execute([$seekerId, $row['name'], $path]);
                } elseif ($row['id']) {
                    $pdo->prepare('UPDATE seeker_tickets SET is_deleted = 1, pdf_path = NULL WHERE id = ? AND seeker_id = ?')
                        ->execute([$row['id'], $seekerId]);
                }
                if ($oldPath !== null && $oldPath !== $path) $old[] = $oldPath;
            }
            $pdo->commit();
            $saved = true;
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        foreach ($old as $path) delete_saved_file($path);
        return [];
    } finally {
        // Nothing was saved: remove the new files. The old ones were never touched.
        if (!$saved) delete_uploads(...$uploaded);
    }
}
