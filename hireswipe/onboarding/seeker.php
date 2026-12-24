<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/profile-rules.php';

$user = require_login();
$userId = (int)$user['id'];
if (has_profile($userId, 'seeker')) {
    wizard_clear('seeker');
    redirect('seeker/home.php');
}
purge_temp_uploads();
$industries = industry_options();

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

/** One question's errors, from the rules shared with Edit profile. */
$check = fn(string ...$fields): callable =>
    fn(array $d): array => only_errors(seeker_errors($d, $industries), ...$fields);

$steps = [
    'name' => [
        'title' => 'What is your name?',
        'hint' => 'Employers see this name.',
        'fields' => ['full_name'],
        'render' => function (array $d, array $err) use ($user): string {
            $d['full_name'] ??= display_name($user);
            return text_step('full_name', 'Full name', PERSON_NAME_PATTERN, 'Your full name', 'name')($d, $err);
        },
        'validate' => $check('full_name'),
    ],
    'age' => [
        'title' => 'How old are you?',
        'hint' => 'From 16 to 100.',
        'fields' => ['age'],
        'render' => fn(array $d, array $err): string => age_field($d, $err),
        'validate' => $check('age'),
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
        'validate' => $check('nationality'),
    ],
    'qualification' => [
        'title' => 'What is your highest qualification?',
        'hint' => 'Degree, diploma or certificate.',
        'fields' => ['qualification'],
        'render' => text_step('qualification', 'Qualification', QUALIFICATION_PATTERN, 'B.Tech, BCA, Diploma', 'off'),
        'validate' => $check('qualification'),
    ],
    'tickets' => [
        'title' => 'Which tickets or licences do you hold?',
        'hint' => 'Enter at least one. You can attach a PDF to each.',
        'fields' => [],
        'render' => fn(array $d, array $err): string =>
            ticket_fields($d['tickets'] ?? [], $err, fn(string $p): bool => pdf_ready($p)),
        'capture' => fn(array &$d): array => capture_tickets($d),
        'validate' => fn(array $d): array => ticket_errors($d['tickets'] ?? [], fn(string $p): bool => pdf_ready($p)),
    ],
    'experience' => [
        'title' => 'How many years of experience do you have?',
        'hint' => 'Whole years. Enter 0 if you are starting out.',
        'fields' => ['experience_years'],
        'render' => fn(array $d, array $err): string => experience_field($d, $err),
        'validate' => $check('experience_years'),
    ],
    'salary' => [
        'title' => 'What salary do you expect?',
        'hint' => 'One number, without commas or currency symbols.',
        'fields' => ['expected_salary'],
        'render' => money_step('expected_salary', 'Expected salary'),
        'validate' => $check('expected_salary'),
    ],
    'employment' => [
        'title' => 'What type of employment do you want?',
        'hint' => 'Choose one.',
        'fields' => ['employment_type'],
        'render' => choice_step('employment_type', 'Employment type', SEEKER_TYPES),
        'validate' => $check('employment_type'),
    ],
    'industries' => [
        'title' => 'Which industries interest you?',
        'hint' => 'Choose one or more.',
        'fields' => [],
        'render' => fn(array $d, array $err): string => industry_checks($d, $err, $industries),
        'capture' => function (array &$d): array {
            $d['industry_ids'] = posted_list('industry_ids');
            return [];
        },
        'validate' => $check('industry_ids'),
    ],
    'picture' => [
        'title' => 'Add your profile picture.',
        'hint' => 'Choose a JPG or PNG, or use your camera. Then crop it square.',
        'fields' => [],
        'render' => function (array $d, array $err): string {
            $saved = picture_ready($d['picture'] ?? '');
            return picture_field($err, $saved ? url($d['picture']) : '', $saved);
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
            return cv_field($err, $saved, $saved ? $d['cv_name'] . ' · ' . format_size((int)$d['cv_size']) : '');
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
