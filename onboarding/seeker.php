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
    return upload_ready($path, 'tmp', PICTURE_TYPES, PICTURE_MAX_BYTES) && square_image($path);
}
/** CV PDFs wait in a folder that the web server never serves. */
function pdf_ready(string $path): bool {
    return upload_ready($path, 'tmp-private', PDF_TYPES, PDF_MAX_MB * 1024 * 1024);
}

function experience_error(array $d): ?string {
    $years = $d['experience_years'] ?? '';
    if (!whole_number($years, 0, 999)) return MSG['experience_years'];
    return (int)$years < (int)($d['age'] ?? 0) ? null : MSG['experience_age'];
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
        'hint' => 'Enter the address and its 6-digit PIN code.',
        'fields' => ['address', 'postal_code'],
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
    'experience' => [
        'title' => 'How many years of experience do you have?',
        'hint' => 'Whole years. Enter 0 if you are starting out.',
        'fields' => ['experience_years'],
        'render' => function (array $d, array $err): string {
            // A saved answer can become wrong when the age is changed later.
            if (($d['experience_years'] ?? '') !== '' && ($message = experience_error($d))) $err['experience_years'] = $message;
            return '<label>Experience (years)<input name="experience_years" inputmode="numeric" maxlength="3" placeholder="0" value="'
                . e($d['experience_years'] ?? '') . '" '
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
            foreach ($industries as $id => $label) {
                $checked = in_array((string)$id, $d['industry_ids'] ?? [], true) ? ' checked' : '';
                $html .= '<label><input type="checkbox" name="industry_ids[]" value="' . (int)$id . '"' . $checked . '>' . e($label) . '</label>';
            }
            return $html . '</div>' . field_error($err, 'industry_ids');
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
        'hint' => 'Choose a square JPG or PNG image up to 1 MB.',
        'fields' => [],
        'render' => function (array $d, array $err): string {
            $saved = picture_ready($d['picture'] ?? '');
            return '<div class="photo">'
                . '<img class="photo-preview"' . ($saved ? ' src="' . e(url($d['picture'])) . '"' : ' hidden') . ' alt="Profile picture">'
                . '<label>Square profile picture (JPG or PNG, up to 1 MB)<input type="file" name="picture" accept="image/jpeg,image/png"'
                . ' ' . field_rule($err, 'picture', 'photo') . '>'
                . field_error($err, 'picture') . '</label>'
                . '</div>';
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
            return '<div><label>CV (PDF, up to ' . PDF_MAX_MB . ' MB)<input type="file" name="cv" accept="application/pdf,.pdf"'
                . ' ' . field_rule($err, 'cv', 'upload') . '>' . field_error($err, 'cv') . '</label>'
                . '<p class="file-info">' . ($saved ? e($d['cv_name']) . ' · ' . e(format_size((int)$d['cv_size'])) : '') . '</p></div>';
        },
        'capture' => fn(array &$d): array => capture_file($d, 'cv', 'cv', 'tmp-private', PDF_TYPES, PDF_MAX_MB, 'pdf_ready'),
        'validate' => fn(array $d): array => pdf_ready($d['cv'] ?? '') ? [] : ['cv' => MSG['cv']],
    ],
];

$complete = function (array $data) use ($user, $userId): void {
    $moves = [$data['picture'] => 'profiles', $data['cv'] => 'cvs'];

    wizard_complete('seeker', $user, $moves, function (PDO $pdo, array $final) use ($data, $userId): void {
        $stmt = $pdo->prepare('INSERT INTO seeker_profiles
            (user_id, full_name, age, address, postal_code, latitude, longitude, nationality, qualification,
             experience_years, expected_salary, employment_type, picture_path, cv_path, cv_name, cv_size)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$userId, $data['full_name'], (int)$data['age'], $data['address'], $data['postal_code'],
            null, null, $data['nationality'], $data['qualification'], (int)$data['experience_years'],
            $data['expected_salary'], $data['employment_type'], $final[$data['picture']], $final[$data['cv']],
            $data['cv_name'], (int)$data['cv_size']]);
        $seekerId = (int)$pdo->lastInsertId();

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
<?php require __DIR__ . '/../includes/auth-layout-bottom.php'; ?>
