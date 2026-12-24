<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/uploads.php';
require_once __DIR__ . '/field-rules.php';
require_once __DIR__ . '/map-picker.php';
require_once __DIR__ . '/wizard.php'; // text_step(), choice_step(), money_step()

/*
 * Profile rules and fields, shared by both setup wizards and Edit profile.
 * Change a rule here and it applies to both.
 */

const ABOUT_MAX = 1000;

/** Only the errors for these fields. A wizard step checks one question at a time. */
function only_errors(array $errors, string ...$fields): array {
    return array_intersect_key($errors, array_flip($fields));
}

/** Text values posted for a multi-select such as industry_ids[]. */
function posted_list(string $key): array {
    return array_values(array_unique(array_filter((array)($_POST[$key] ?? []), 'is_string')));
}

/** True when at least one is chosen and every one is a real option. */
function valid_choices(array $ids, array $options): bool {
    foreach ($ids as $id) {
        if (!ctype_digit($id) || !isset($options[(int)$id])) return false;
    }
    return $ids !== [];
}

// ---------- Saved files ----------
function logo_ready(string $path, string $folder = 'tmp'): bool {
    return upload_ready($path, $folder, LOGO_TYPES, LOGO_MAX_BYTES) && @getimagesize(__DIR__ . '/../' . $path) !== false;
}
function picture_ready(string $path, string $folder = 'tmp'): bool {
    if (!upload_ready($path, $folder, PICTURE_TYPES, PICTURE_MAX_BYTES)) return false;
    $info = @getimagesize(__DIR__ . '/../' . $path);
    return $info !== false && abs($info[0] - $info[1]) <= 1; // square
}
/** CVs and ticket PDFs are only kept in folders the web server never serves. */
function pdf_ready(string $path, string $folder = 'tmp-private'): bool {
    return upload_ready($path, $folder, PDF_TYPES, PDF_MAX_MB * 1024 * 1024);
}

// ---------- Rules: field => message, empty when valid ----------
function employer_errors(array $d, array $industries): array {
    $errors = location_errors($d);
    if (!valid_name($d['company_name'] ?? '', COMPANY_NAME_PATTERN)) $errors['company_name'] = MSG['company_name'];
    $industry = $d['industry_id'] ?? '';
    if (!ctype_digit($industry) || !isset($industries[(int)$industry])) $errors['industry_id'] = MSG['industry_id'];
    if (!valid_name($d['position'] ?? '', POSITION_PATTERN)) $errors['position'] = MSG['position'];
    if (!isset(EMPLOYER_TYPES[$d['employment_type'] ?? ''])) $errors['employment_type'] = MSG['employment_type'];
    if (!positive_salary($d['salary'] ?? '')) $errors['salary'] = MSG['salary'];
    $detail = $d['job_detail'] ?? '';
    if ($detail === '') $errors['job_detail'] = MSG['job_detail'];
    elseif (too_long($detail, JOB_DETAIL_MAX)) $errors['job_detail'] = MSG['job_detail_limit'];
    return $errors;
}

function experience_error(array $d): ?string {
    $years = $d['experience_years'] ?? '';
    if (!whole_number($years, 0, 999)) return MSG['experience_years'];
    return (int)$years < (int)($d['age'] ?? 0) ? null : MSG['experience_age'];
}

/** Everything except tickets and files, which are checked separately. */
function seeker_errors(array $d, array $industries): array {
    $errors = location_errors($d);
    if (!valid_name($d['full_name'] ?? '', PERSON_NAME_PATTERN)) $errors['full_name'] = MSG['full_name'];
    if (!whole_number($d['age'] ?? '', 16, 100)) $errors['age'] = MSG['age'];
    if (!valid_name($d['nationality'] ?? '', NATIONALITY_PATTERN)) $errors['nationality'] = MSG['nationality'];
    if (!valid_name($d['qualification'] ?? '', QUALIFICATION_PATTERN)) $errors['qualification'] = MSG['qualification'];
    if ($message = experience_error($d)) $errors['experience_years'] = $message;
    if (!positive_salary($d['expected_salary'] ?? '')) $errors['expected_salary'] = MSG['expected_salary'];
    if (!isset(SEEKER_TYPES[$d['employment_type'] ?? ''])) $errors['employment_type'] = MSG['employment_type'];
    if (!valid_choices($d['industry_ids'] ?? [], $industries)) $errors['industry_ids'] = MSG['industry_ids'];
    return $errors;
}

/** Rows of ['name', 'path']. $pdfOk checks an attached file. */
function ticket_errors(array $tickets, callable $pdfOk): array {
    $errors = [];
    $any = false;
    foreach ($tickets as $i => $ticket) {
        $name = $ticket['name'] ?? '';
        $path = $ticket['path'] ?? '';
        if ($name !== '') $any = true;
        if (too_long($name, NAME_MAX)) $errors["ticket_name[$i]"] = MSG['ticket_long'];
        elseif ($name === '' && $path !== '') $errors["ticket_name[$i]"] = MSG['ticket_name'];
        if ($path !== '' && !$pdfOk($path)) $errors["ticket_pdf[$i]"] = MSG['upload_expired'];
    }
    if (!$any && !$errors) $errors['ticket_name[0]'] = MSG['ticket_required'];
    return $errors;
}

// ---------- Fields ----------
function age_field(array $d, array $err): string {
    return '<label>Age<input name="age" inputmode="numeric" maxlength="3" placeholder="22" value="' . e($d['age'] ?? '') . '" '
        . field_rule($err, 'age', 'age') . '>' . field_error($err, 'age') . '</label>';
}

function experience_field(array $d, array $err): string {
    // A saved answer can become wrong when the age is changed later.
    if (($d['experience_years'] ?? '') !== '' && ($message = experience_error($d))) $err['experience_years'] = $message;
    return '<label>Experience (years)<input name="experience_years" inputmode="numeric" maxlength="3" placeholder="0" value="'
        . e($d['experience_years'] ?? '') . '" data-age="' . (int)($d['age'] ?? 0) . '" data-error-age="' . e(MSG['experience_age']) . '" '
        . field_rule($err, 'experience_years', 'experience') . '>' . field_error($err, 'experience_years') . '</label>';
}

function industry_field(array $d, array $err, array $industries): string {
    $html = '<label>Industry<select name="industry_id" ' . field_rule($err, 'industry_id', 'required') . '>'
        . '<option value="">Choose industry</option>';
    foreach ($industries as $id => $name) {
        $selected = (string)$id === ($d['industry_id'] ?? '') ? ' selected' : '';
        $html .= '<option value="' . (int)$id . '"' . $selected . '>' . e($name) . '</option>';
    }
    return $html . '</select>' . field_error($err, 'industry_id') . '</label>';
}

/** Checkboxes posted as $name[]. $rule is the attribute string for the first box. */
function check_list(string $name, string $label, array $options, array $chosen, string $error, string $rule = ''): string {
    $html = '<div class="choice-list" role="group" aria-label="' . e($label) . '">';
    foreach ($options as $id => $text) {
        $checked = in_array((string)$id, $chosen, true) ? ' checked' : '';
        $html .= '<label><input type="checkbox" name="' . e($name) . '[]" value="' . (int)$id . '"' . $checked . $rule . '>' . e($text) . '</label>';
        $rule = '';
    }
    return $html . '</div><span class="field-error" data-error-for="' . e($name) . '[]" role="alert">' . e($error) . '</span>';
}

function industry_checks(array $d, array $err, array $industries): string {
    return check_list('industry_ids', 'Industries', $industries, $d['industry_ids'] ?? [], $err['industry_ids'] ?? '',
        ' data-rule="checked" data-error="' . e(MSG['industry_ids']) . '"');
}

function job_detail_field(array $d, array $err): string {
    return '<label>Job detail<textarea name="job_detail" rows="7" maxlength="' . JOB_DETAIL_MAX . '" data-max="' . JOB_DETAIL_MAX
        . '" data-counter="#detail-count" data-full="' . e(MSG['job_detail_limit']) . '" ' . field_rule($err, 'job_detail', 'text') . '>'
        // The extra newline stops the browser eating one the user typed first.
        . "\n" . e($d['job_detail'] ?? '') . '</textarea>' . field_error($err, 'job_detail') . '</label>'
        . '<span class="counter" id="detail-count" aria-live="polite"></span>';
}

/**
 * The five ticket rows. Each row may have: name, path, file (original name),
 * link (download URL), remove and delete (ticked boxes).
 * $isSaved($path) says whether a PDF is already held. $editing adds "Remove this ticket".
 */
function ticket_fields(array $tickets, array $errors, callable $isSaved, bool $editing = false): string {
    $html = '';
    for ($i = 0; $i < TICKET_SLOTS; $i++) {
        $ticket = $tickets[$i] ?? ['name' => '', 'path' => '', 'file' => ''];
        $saved = $ticket['path'] !== '' && $isSaved($ticket['path']);
        $number = $i + 1;
        $name = "ticket_name[$i]";
        $file = "ticket_pdf[$i]";
        $info = '';
        if ($saved) $info = ($ticket['file'] ?? '') !== '' ? 'Saved: ' . $ticket['file'] : 'PDF attached';
        $html .= '<fieldset class="ticket" data-ticket data-saved="' . ($saved ? '1' : '0') . '"><legend>Ticket ' . $number . '</legend>'
            . '<label>Name<input name="' . $name . '" maxlength="' . NAME_MAX . '" value="' . e($ticket['name']) . '" data-rule="ticket" data-error="'
            . e(MSG['ticket_required']) . '" data-error-pdf="' . e(MSG['ticket_name']) . '"' . ($i === 0 ? ' data-first="1"' : '')
            . (isset($errors[$name]) ? ' aria-invalid="true"' : '') . '>' . field_error($errors, $name) . '</label>'
            . '<label><span>PDF <span class="field-note">(optional, max ' . PDF_MAX_MB . ' MB)</span></span>'
            . '<input type="file" name="' . $file . '" accept="application/pdf,.pdf" data-max-bytes="' . (PDF_MAX_MB * 1048576)
            . '" data-type-error="' . e(sprintf(MSG['upload_type'], 'PDF')) . '" data-size-error="' . e(sprintf(MSG['upload_size'], PDF_MAX_MB))
            . '">' . field_error($errors, $file) . '</label>'
            . '<p class="file-info" data-info>' . e($info) . '</p>';
        // Outside data-info, because file-fields.js rewrites that text.
        if ($saved && !empty($ticket['link'])) $html .= '<a class="file-link" href="' . e($ticket['link']) . '">Download current PDF</a>';
        if ($saved) {
            $html .= '<label class="check-line"><input type="checkbox" name="ticket_remove[' . $i . ']" value="1" data-remove'
                . (empty($ticket['remove']) ? '' : ' checked') . '>Remove this PDF</label>';
        }
        if ($editing && !empty($ticket['id'])) {
            $html .= '<label class="check-line"><input type="checkbox" name="ticket_delete[' . $i . ']" value="1" data-delete'
                . (empty($ticket['delete']) ? '' : ' checked') . '>Remove this ticket</label>';
        }
        $html .= '</fieldset>';
    }
    return $html;
}

// ---------- File fields ----------
/** $saved: a file is already chosen, so choosing another is not required. */
function logo_field(array $err, string $src, bool $saved): string {
    return '<img id="logo-preview" class="logo-preview" alt="Logo preview"' . ($src !== '' ? ' src="' . e($src) . '"' : ' hidden') . '>'
        . '<label>Company logo<input type="file" name="logo" accept="image/jpeg,image/png" data-resize="' . LOGO_MAX_BYTES
        . '" data-preview="#logo-preview" data-saved="' . ($saved ? '1' : '0') . '" ' . field_rule($err, 'logo', 'upload') . '>'
        . field_error($err, 'logo') . '</label>';
}

/** Needs assets/js/photo-crop.js. */
function picture_field(array $err, string $src, bool $saved): string {
    return '<div class="photo" data-photo data-camera-error="' . e(MSG['camera_failed']) . '">'
        . '<img class="photo-preview" data-preview alt="Profile picture preview"' . ($src !== '' ? ' src="' . e($src) . '"' : ' hidden') . '>'
        . '<label>Photo<input type="file" name="picture" accept="image/jpeg,image/png" data-crop="' . PICTURE_MAX_BYTES
        . '" data-saved="' . ($saved ? '1' : '0') . '" data-type-error="' . e(sprintf(MSG['upload_type'], 'JPG or PNG'))
        . '" data-error-pending="' . e(MSG['picture_crop']) . '" ' . field_rule($err, 'picture', 'photo') . '>'
        . field_error($err, 'picture') . '</label>'
        . '<button class="btn btn-small btn-ghost" type="button" data-camera>Use camera</button>'
        . '<input type="file" accept="image/jpeg,image/png" capture="user" data-camera-file hidden>'
        . '<div class="photo-box" data-video-box hidden><video playsinline muted></video>'
        . '<button class="btn btn-small btn-primary" type="button" data-shoot>Take photo</button></div>'
        . '<div class="photo-box" data-crop-box hidden><canvas width="600" height="600" aria-label="Drag to move the photo"></canvas>'
        . '<label>Zoom<input type="range" data-zoom min="1" max="4" step="0.01" value="1"></label>'
        . '<button class="btn btn-small btn-primary" type="button" data-use>Use this crop</button></div></div>';
}

/** Needs assets/js/file-fields.js. $info is the current file's name and size. */
function cv_field(array $err, bool $saved, string $info, string $link = ''): string {
    return '<div data-ticket><label>CV<input type="file" name="cv" accept="application/pdf,.pdf" data-max-bytes="' . (PDF_MAX_MB * 1048576)
        . '" data-type-error="' . e(sprintf(MSG['upload_type'], 'PDF')) . '" data-size-error="' . e(sprintf(MSG['upload_size'], PDF_MAX_MB))
        . '" data-saved="' . ($saved ? '1' : '0') . '" ' . field_rule($err, 'cv', 'upload') . '>' . field_error($err, 'cv') . '</label>'
        . '<p class="file-info" data-info>' . e($info) . '</p>'
        . ($link !== '' ? '<a class="file-link" href="' . e($link) . '">Download current CV</a>' : '') . '</div>';
}
