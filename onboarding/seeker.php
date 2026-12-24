<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/uploads.php';
require_once __DIR__ . '/../includes/field-rules.php';
require_once __DIR__ . '/../includes/map-picker.php';
require_once __DIR__ . '/../includes/wizard.php';

$user = require_login();
$userId = (int)$user['id'];
if (has_profile($userId, 'seeker')) {
    wizard_clear('seeker');
    redirect('seeker/home.php');
}
purge_temp_uploads();
$industries = industry_options();

function picture_ready(string $path): bool {
    if (!upload_ready($path, 'tmp', PICTURE_TYPES, PICTURE_MAX_BYTES)) return false;
    $info = @getimagesize(__DIR__ . '/../' . $path);
    return $info !== false && abs($info[0] - $info[1]) <= 1; // square
}
/** CVs and ticket PDFs wait in a folder that the web server never serves. */
function pdf_ready(string $path): bool {
    return upload_ready($path, 'tmp-private', PDF_TYPES, PDF_MAX_MB * 1024 * 1024);
}

function experience_error(array $d): ?string {
    $years = $d['experience_years'] ?? '';
    if (!whole_number($years, 0, 999)) return MSG['experience_years'];
    return (int)$years < (int)($d['age'] ?? 0) ? null : MSG['experience_age'];
}

/** Field => message for the five ticket rows. */
function ticket_errors(array $tickets): array {
    $errors = [];
    $any = false;
    foreach ($tickets as $i => $ticket) {
        $name = $ticket['name'] ?? '';
        $path = $ticket['path'] ?? '';
        if ($name !== '') $any = true;
        if (too_long($name, NAME_MAX)) $errors["ticket_name[$i]"] = MSG['ticket_long'];
        elseif ($name === '' && $path !== '') $errors["ticket_name[$i]"] = MSG['ticket_name'];
        if ($path !== '' && !pdf_ready($path)) $errors["ticket_pdf[$i]"] = MSG['upload_expired'];
    }
    if (!$any && !$errors) $errors['ticket_name[0]'] = MSG['ticket_required'];
    return $errors;
}

function capture_tickets(array &$d): array {
    $errors = [];
    $names = (array)($_POST['ticket_name'] ?? []);
    $remove = (array)($_POST['ticket_remove'] ?? []);
    for ($i = 0; $i < TICKET_SLOTS; $i++) {
        $ticket = $d['tickets'][$i] ?? ['name' => '', 'path' => '', 'file' => ''];
        $ticket['name'] = is_string($names[$i] ?? null) ? trim($names[$i]) : '';
        if (isset($remove[$i]) && $ticket['path'] !== '') {
            delete_uploads($ticket);
            $ticket['path'] = $ticket['file'] = '';
        }
        try {
            $upload = save_upload('ticket_pdf', 'tmp-private', PDF_TYPES, PDF_MAX_MB, $i);
            if ($upload) {
                if ($ticket['path'] !== '') delete_uploads($ticket);
                $ticket['path'] = $upload['path'];
                $ticket['file'] = $upload['name'];
            }
        } catch (DomainException $ex) {
            $errors["ticket_pdf[$i]"] = $ex->getMessage();
        }
        $d['tickets'][$i] = $ticket;
    }
    return $errors;
}

function render_tickets(array $d, array $errors): string {
    $html = '';
    for ($i = 0; $i < TICKET_SLOTS; $i++) {
        $ticket = $d['tickets'][$i] ?? ['name' => '', 'path' => '', 'file' => ''];
        $saved = $ticket['path'] !== '' && pdf_ready($ticket['path']);
        $number = $i + 1;
        $name = "ticket_name[$i]";
        $file = "ticket_pdf[$i]";
        $html .= '<fieldset class="ticket" data-ticket data-saved="' . ($saved ? '1' : '0') . '"><legend>Ticket ' . $number . '</legend>'
            . '<label>Name<input name="' . $name . '" maxlength="' . NAME_MAX . '" value="' . e($ticket['name']) . '" data-rule="ticket" data-error="'
            . e(MSG['ticket_required']) . '" data-error-pdf="' . e(MSG['ticket_name']) . '"' . ($i === 0 ? ' data-first="1"' : '')
            . (isset($errors[$name]) ? ' aria-invalid="true"' : '') . '>' . field_error($errors, $name) . '</label>'
            . '<label><span>PDF <span class="field-note">(optional, max ' . PDF_MAX_MB . ' MB)</span></span>'
            . '<input type="file" name="' . $file . '" accept="application/pdf,.pdf" data-max-bytes="' . (PDF_MAX_MB * 1048576)
            . '" data-type-error="' . e(sprintf(MSG['upload_type'], 'PDF')) . '" data-size-error="' . e(sprintf(MSG['upload_size'], PDF_MAX_MB))
            . '">' . field_error($errors, $file) . '</label>'
            . '<p class="file-info" data-info>' . ($saved ? 'Saved: ' . e($ticket['file']) : '') . '</p>';
        if ($saved) $html .= '<label class="check-line"><input type="checkbox" name="ticket_remove[' . $i . ']" value="1" data-remove>Remove this PDF</label>';
        $html .= '</fieldset>';
    }
    return $html;
}

$steps = [
    'name' => [
        'title' => 'What is your name?',
        'hint' => 'Employers see this name.',
        'fields' => ['full_name'],
        'render' => function (array $d, array $err) use ($user): string {
            $d['full_name'] ??= display_name($user);
            return text_step('full_name', 'Full name', PERSON_NAME_PATTERN, 'Your full name', 'name')($d, $err);
        },
        'validate' => fn(array $d): array => valid_name($d['full_name'] ?? '', PERSON_NAME_PATTERN)
            ? [] : ['full_name' => MSG['full_name']],
    ],
    'age' => [
        'title' => 'How old are you?',
        'hint' => 'From 16 to 100.',
        'fields' => ['age'],
        'render' => fn(array $d, array $err): string =>
            '<label>Age<input name="age" inputmode="numeric" maxlength="3" placeholder="22" value="' . e($d['age'] ?? '') . '" '
            . field_rule($err, 'age', 'age') . '>' . field_error($err, 'age') . '</label>',
        'validate' => fn(array $d): array => whole_number($d['age'] ?? '', 16, 100) ? [] : ['age' => MSG['age']],
    ],
    'location' => [
        'title' => 'Where do you live?',
        'hint' => 'Search for the address, then check the pin. You can click the map or drag the pin.',
        'fields' => ['address', 'latitude', 'longitude'],
        'render' => fn(array $d, array $err): string => map_picker($d, $err),
        'validate' => fn(array $d): array => location_errors($d),
    ],
    'nationality' => [
        'title' => 'What is your nationality?',
        'hint' => 'For example “Indian”.',
        'fields' => ['nationality'],
        'render' => text_step('nationality', 'Nationality', NATIONALITY_PATTERN, 'Indian', 'off'),
        'validate' => fn(array $d): array => valid_name($d['nationality'] ?? '', NATIONALITY_PATTERN)
            ? [] : ['nationality' => MSG['nationality']],
    ],
    'qualification' => [
        'title' => 'What is your highest qualification?',
        'hint' => 'Degree, diploma or certificate.',
        'fields' => ['qualification'],
        'render' => text_step('qualification', 'Qualification', QUALIFICATION_PATTERN, 'B.Tech, BCA, Diploma', 'off'),
        'validate' => fn(array $d): array => valid_name($d['qualification'] ?? '', QUALIFICATION_PATTERN)
            ? [] : ['qualification' => MSG['qualification']],
    ],
    'tickets' => [
        'title' => 'Which tickets or licences do you hold?',
        'hint' => 'Enter at least one. You can attach a PDF to each.',
        'fields' => [],
        'render' => fn(array $d, array $err): string => render_tickets($d, $err),
        'capture' => fn(array &$d): array => capture_tickets($d),
        'validate' => fn(array $d): array => ticket_errors($d['tickets'] ?? []),
    ],
    'experience' => [
        'title' => 'How many years of experience do you have?',
        'hint' => 'Whole years. Enter 0 if you are starting out.',
        'fields' => ['experience_years'],
        'render' => function (array $d, array $err): string {
            // A saved answer can become wrong when the age is changed later.
            if (($d['experience_years'] ?? '') !== '' && ($message = experience_error($d))) $err['experience_years'] = $message;
            return '<label>Experience (years)<input name="experience_years" inputmode="numeric" maxlength="3" placeholder="0" value="'
                . e($d['experience_years'] ?? '') . '" data-age="' . (int)($d['age'] ?? 0) . '" data-error-age="' . e(MSG['experience_age']) . '" '
                . field_rule($err, 'experience_years', 'experience') . '>' . field_error($err, 'experience_years') . '</label>';
        },
        'validate' => fn(array $d): array => ($message = experience_error($d)) ? ['experience_years' => $message] : [],
    ],
    'salary' => [
        'title' => 'What salary do you expect?',
        'hint' => 'One number, without commas or currency symbols.',
        'fields' => ['expected_salary'],
        'render' => money_step('expected_salary', 'Expected salary'),
        'validate' => fn(array $d): array => positive_salary($d['expected_salary'] ?? '')
            ? [] : ['expected_salary' => MSG['expected_salary']],
    ],
    'employment' => [
        'title' => 'What type of employment do you want?',
        'hint' => 'Choose one.',
        'fields' => ['employment_type'],
        'render' => choice_step('employment_type', 'Employment type', SEEKER_TYPES),
        'validate' => fn(array $d): array => isset(SEEKER_TYPES[$d['employment_type'] ?? ''])
            ? [] : ['employment_type' => MSG['employment_type']],
    ],
    'industries' => [
        'title' => 'Which industries interest you?',
        'hint' => 'Choose one or more.',
        'fields' => [],
        'render' => function (array $d, array $err) use ($industries): string {
            $html = '<div class="choice-list" role="group" aria-label="Industries">';
            $rule = ' data-rule="checked" data-error="' . e(MSG['industry_ids']) . '"';
            foreach ($industries as $id => $label) {
                $checked = in_array((string)$id, $d['industry_ids'] ?? [], true) ? ' checked' : '';
                $html .= '<label><input type="checkbox" name="industry_ids[]" value="' . (int)$id . '"' . $checked . $rule . '>' . e($label) . '</label>';
                $rule = '';
            }
            return $html . '</div><span class="field-error" data-error-for="industry_ids[]" role="alert">' . e($err['industry_ids'] ?? '') . '</span>';
        },
        'capture' => function (array &$d): array {
            $d['industry_ids'] = array_values(array_unique(array_filter((array)($_POST['industry_ids'] ?? []), 'is_string')));
            return [];
        },
        'validate' => function (array $d) use ($industries): array {
            $ids = $d['industry_ids'] ?? [];
            foreach ($ids as $id) {
                if (!ctype_digit($id) || !isset($industries[(int)$id])) return ['industry_ids' => MSG['industry_ids']];
            }
            return $ids ? [] : ['industry_ids' => MSG['industry_ids']];
        },
    ],
    'picture' => [
        'title' => 'Add your profile picture.',
        'hint' => 'Choose a JPG or PNG, or use your camera. Then crop it square.',
        'fields' => [],
        'render' => function (array $d, array $err): string {
            $saved = picture_ready($d['picture'] ?? '');
            $image = $saved ? ' src="' . e(url($d['picture'])) . '"' : ' hidden';
            return '<div class="photo" data-photo data-camera-error="' . e(MSG['camera_failed']) . '">'
                . '<img class="photo-preview" data-preview alt="Profile picture preview"' . $image . '>'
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
        },
        'capture' => fn(array &$d): array => capture_file($d, 'picture', 'picture', 'tmp', PICTURE_TYPES, 1, 'picture_ready'),
        'validate' => fn(array $d): array => picture_ready($d['picture'] ?? '') ? [] : ['picture' => MSG['picture']],
    ],
    'cv' => [
        'title' => 'Upload your CV.',
        'hint' => 'PDF only, up to ' . PDF_MAX_MB . ' MB.',
        'fields' => [],
        'render' => function (array $d, array $err): string {
            $saved = pdf_ready($d['cv'] ?? '');
            return '<div data-ticket><label>CV<input type="file" name="cv" accept="application/pdf,.pdf" data-max-bytes="' . (PDF_MAX_MB * 1048576)
                . '" data-type-error="' . e(sprintf(MSG['upload_type'], 'PDF')) . '" data-size-error="' . e(sprintf(MSG['upload_size'], PDF_MAX_MB))
                . '" data-saved="' . ($saved ? '1' : '0') . '" ' . field_rule($err, 'cv', 'upload') . '>' . field_error($err, 'cv') . '</label>'
                . '<p class="file-info" data-info>' . ($saved ? e($d['cv_name']) . ' · ' . e(format_size((int)$d['cv_size'])) : '') . '</p></div>';
        },
        'capture' => fn(array &$d): array => capture_file($d, 'cv', 'cv', 'tmp-private', PDF_TYPES, PDF_MAX_MB, 'pdf_ready'),
        'validate' => fn(array $d): array => pdf_ready($d['cv'] ?? '') ? [] : ['cv' => MSG['cv']],
    ],
];

$complete = function (array $data) use ($user, $userId): void {
    // Ticket rows with a name. Gaps between rows are allowed.
    $tickets = array_filter($data['tickets'], fn(array $t): bool => $t['name'] !== '');
    $moves = [$data['picture'] => 'profiles', $data['cv'] => 'cvs'];
    foreach ($tickets as $ticket) {
        if ($ticket['path'] !== '') $moves[$ticket['path']] = 'tickets';
    }

    wizard_complete('seeker', $user, $moves, function (PDO $pdo, array $final) use ($data, $userId, $tickets): void {
        $stmt = $pdo->prepare('INSERT INTO seeker_profiles
            (user_id, full_name, age, address, latitude, longitude, nationality, qualification,
             experience_years, expected_salary, employment_type, picture_path, cv_path, cv_name, cv_size)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$userId, $data['full_name'], (int)$data['age'], $data['address'], $data['latitude'],
            $data['longitude'], $data['nationality'], $data['qualification'], (int)$data['experience_years'],
            $data['expected_salary'], $data['employment_type'], $final[$data['picture']], $final[$data['cv']],
            $data['cv_name'], (int)$data['cv_size']]);
        $seekerId = (int)$pdo->lastInsertId();

        $addTicket = $pdo->prepare('INSERT INTO seeker_tickets (seeker_id, name, pdf_path) VALUES (?,?,?)');
        foreach ($tickets as $ticket) {
            $addTicket->execute([$seekerId, $ticket['name'], $ticket['path'] === '' ? null : $final[$ticket['path']]]);
        }
        $addIndustry = $pdo->prepare('INSERT INTO seeker_industries (seeker_id, industry_id) VALUES (?,?)');
        foreach ($data['industry_ids'] as $industryId) $addIndustry->execute([$seekerId, (int)$industryId]);
    });
};

$view = wizard_run([
    'name' => 'seeker', 'path' => 'onboarding/seeker.php', 'userId' => $userId,
    'steps' => $steps, 'complete' => $complete,
]);

require __DIR__ . '/../includes/auth-layout-top.php';
wizard_render($view);
?>
<script src="<?= e(url('assets/js/file-fields.js')) ?>"></script>
<script src="<?= e(url('assets/js/photo-crop.js')) ?>"></script>
<?php require __DIR__ . '/../includes/auth-layout-bottom.php'; ?>
