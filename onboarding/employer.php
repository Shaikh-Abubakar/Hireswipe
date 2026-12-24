<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/uploads.php';
require_once __DIR__ . '/../includes/field-rules.php';
require_once __DIR__ . '/../includes/map-picker.php';
require_once __DIR__ . '/../includes/wizard.php';

$user = require_login();
$userId = (int)$user['id'];
if (has_profile($userId, 'employer')) {
    wizard_clear('employer');
    redirect('employer/home.php');
}
purge_temp_uploads();
$industries = industry_options();

/** True only for a logo this wizard saved that still passes every check. */
function logo_ready(string $path): bool {
    return upload_ready($path, 'tmp', LOGO_TYPES, LOGO_MAX_BYTES) && @getimagesize(__DIR__ . '/../' . $path) !== false;
}

$steps = [
    'company' => [
        'title' => 'What is your company called?',
        'hint' => 'Candidates see this name.',
        'fields' => ['company_name'],
        'render' => text_step('company_name', 'Company name', COMPANY_NAME_PATTERN, 'Acme Studio', 'organization'),
        'validate' => fn(array $d): array => valid_name($d['company_name'] ?? '', COMPANY_NAME_PATTERN)
            ? [] : ['company_name' => MSG['company_name']],
    ],
    'location' => [
        'title' => 'Where is your company?',
        'hint' => 'Enter the address and its 6-digit PIN code.',
        'fields' => ['address', 'postal_code'],
        'render' => fn(array $d, array $err): string => map_picker($d, $err),
        'validate' => fn(array $d): array => location_errors($d),
    ],
    'industry' => [
        'title' => 'Which industry are you in?',
        'hint' => 'Pick the closest match.',
        'fields' => ['industry_id'],
        'render' => function (array $d, array $err) use ($industries): string {
            $html = '<label>Industry<select name="industry_id" ' . field_rule($err, 'industry_id', 'required') . '>'
                . '<option value="">Choose industry</option>';
            foreach ($industries as $id => $name) {
                $selected = (string)$id === ($d['industry_id'] ?? '') ? ' selected' : '';
                $html .= '<option value="' . (int)$id . '"' . $selected . '>' . e($name) . '</option>';
            }
            return $html . '</select>' . field_error($err, 'industry_id') . '</label>';
        },
        'validate' => function (array $d) use ($industries): array {
            $id = $d['industry_id'] ?? '';
            return ctype_digit($id) && isset($industries[(int)$id]) ? [] : ['industry_id' => MSG['industry_id']];
        },
    ],
    'position' => [
        'title' => 'What is your position?',
        'hint' => 'Your own role in the company, for example “HR Manager”.',
        'fields' => ['position'],
        'render' => text_step('position', 'Your position', POSITION_PATTERN, 'HR Manager', 'organization-title'),
        'validate' => fn(array $d): array => valid_name($d['position'] ?? '', POSITION_PATTERN)
            ? [] : ['position' => MSG['position']],
    ],
    'employment' => [
        'title' => 'What type of employment do you offer?',
        'hint' => 'Choose one.',
        'fields' => ['employment_type'],
        'render' => choice_step('employment_type', 'Employment type', EMPLOYER_TYPES),
        'validate' => fn(array $d): array => isset(EMPLOYER_TYPES[$d['employment_type'] ?? ''])
            ? [] : ['employment_type' => MSG['employment_type']],
    ],
    'salary' => [
        'title' => 'What salary do you offer?',
        'hint' => 'One number, without commas or currency symbols.',
        'fields' => ['salary'],
        'render' => money_step('salary', 'Salary'),
        'validate' => fn(array $d): array => positive_salary($d['salary'] ?? '') ? [] : ['salary' => MSG['salary']],
    ],
    'detail' => [
        'title' => 'Tell us about the job.',
        'hint' => 'Responsibilities and the person you are looking for.',
        'fields' => ['job_detail'],
        'render' => fn(array $d, array $err): string =>
            '<label>Job detail<textarea name="job_detail" rows="7" maxlength="' . JOB_DETAIL_MAX . '" required ' . field_rule($err, 'job_detail', 'text') . '>'
            // The extra newline stops the browser eating one the user typed first.
            . "\n" . e($d['job_detail'] ?? '') . '</textarea>' . field_error($err, 'job_detail') . '</label>',
        'validate' => function (array $d): array {
            $text = $d['job_detail'] ?? '';
            if ($text === '') return ['job_detail' => MSG['job_detail']];
            return too_long($text, JOB_DETAIL_MAX) ? ['job_detail' => MSG['job_detail_limit']] : [];
        },
    ],
    'logo' => [
        'title' => 'Add your company logo.',
        'hint' => 'JPG or PNG image up to 1 MB.',
        'fields' => [],
        'render' => function (array $d, array $err): string {
            $saved = logo_ready($d['logo'] ?? '');
            $image = $saved ? ' src="' . e(url($d['logo'])) . '"' : ' hidden';
            return '<img id="logo-preview" class="logo-preview" alt="Logo"' . $image . '>'
                . '<label>Company logo (JPG or PNG, up to 1 MB)<input type="file" name="logo" accept="image/jpeg,image/png"'
                . ' ' . field_rule($err, 'logo', 'upload') . '>'
                . field_error($err, 'logo') . '</label>';
        },
        'capture' => fn(array &$d): array => capture_file($d, 'logo', 'logo', 'tmp', LOGO_TYPES, 1, 'logo_ready'),
        'validate' => fn(array $d): array => logo_ready($d['logo'] ?? '') ? [] : ['logo' => MSG['logo']],
    ],
];

$complete = function (array $data) use ($user, $userId): void {
    wizard_complete('employer', $user, [$data['logo'] => 'logos'], function (PDO $pdo, array $final) use ($data, $user, $userId): void {
        $stmt = $pdo->prepare('INSERT INTO employer_profiles
            (user_id, company_name, contact_number, company_email, address, postal_code, latitude, longitude,
             industry_id, position, employment_type, salary, job_detail, logo_path)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$userId, $data['company_name'], $user['phone'], $user['email'], $data['address'],
            $data['postal_code'], null, null, (int)$data['industry_id'], $data['position'],
            $data['employment_type'], $data['salary'], $data['job_detail'], $final[$data['logo']]]);
    });
};

$view = wizard_run([
    'name' => 'employer', 'path' => 'onboarding/employer.php', 'userId' => $userId,
    'steps' => $steps, 'complete' => $complete,
]);

require __DIR__ . '/../includes/auth-layout-top.php';
wizard_render($view);
?>
<?php require __DIR__ . '/../includes/auth-layout-bottom.php'; ?>
