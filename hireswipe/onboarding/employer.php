<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/profile-rules.php';

$user = require_login();
$userId = (int)$user['id'];
if (has_profile($userId, 'employer')) {
    wizard_clear('employer');
    redirect('employer/home.php');
}
purge_temp_uploads();
$industries = industry_options();

/** One question's errors, from the rules shared with Edit profile. */
$check = fn(string ...$fields): callable =>
    fn(array $d): array => only_errors(employer_errors($d, $industries), ...$fields);

$steps = [
    'company' => [
        'title' => 'What is your company called?',
        'hint' => 'Candidates see this name.',
        'fields' => ['company_name'],
        'render' => text_step('company_name', 'Company name', COMPANY_NAME_PATTERN, 'Acme Studio', 'organization'),
        'validate' => $check('company_name'),
    ],
    'location' => [
        'title' => 'Where is your company?',
        'hint' => 'Search for the address, then check the pin. You can click the map or drag the pin.',
        'fields' => ['address', 'latitude', 'longitude'],
        'render' => fn(array $d, array $err): string => map_picker($d, $err),
        'validate' => fn(array $d): array => location_errors($d),
    ],
    'industry' => [
        'title' => 'Which industry are you in?',
        'hint' => 'Pick the closest match.',
        'fields' => ['industry_id'],
        'render' => fn(array $d, array $err): string => industry_field($d, $err, $industries),
        'validate' => $check('industry_id'),
    ],
    'position' => [
        'title' => 'What is your position?',
        'hint' => 'Your own role in the company, for example “HR Manager”.',
        'fields' => ['position'],
        'render' => text_step('position', 'Your position', POSITION_PATTERN, 'HR Manager', 'organization-title'),
        'validate' => $check('position'),
    ],
    'employment' => [
        'title' => 'What type of employment do you offer?',
        'hint' => 'Choose one.',
        'fields' => ['employment_type'],
        'render' => choice_step('employment_type', 'Employment type', EMPLOYER_TYPES),
        'validate' => $check('employment_type'),
    ],
    'salary' => [
        'title' => 'What salary do you offer?',
        'hint' => 'One number, without commas or currency symbols.',
        'fields' => ['salary'],
        'render' => money_step('salary', 'Salary'),
        'validate' => $check('salary'),
    ],
    'detail' => [
        'title' => 'Tell us about the job.',
        'hint' => 'Responsibilities and the person you are looking for.',
        'fields' => ['job_detail'],
        'render' => fn(array $d, array $err): string => job_detail_field($d, $err),
        'validate' => $check('job_detail'),
    ],
    'logo' => [
        'title' => 'Add your company logo.',
        'hint' => 'JPG or PNG. Large images are resized to 1 MB or less.',
        'fields' => [],
        'render' => function (array $d, array $err): string {
            $saved = logo_ready($d['logo'] ?? '');
            return logo_field($err, $saved ? url($d['logo']) : '', $saved);
        },
        'capture' => fn(array &$d): array => capture_file($d, 'logo', 'logo', 'tmp', LOGO_TYPES, 1, 'logo_ready'),
        'validate' => fn(array $d): array => logo_ready($d['logo'] ?? '') ? [] : ['logo' => MSG['logo']],
    ],
];

$complete = function (array $data) use ($user, $userId): void {
    wizard_complete('employer', $user, [$data['logo'] => 'logos'], function (PDO $pdo, array $final) use ($data, $user, $userId): void {
        $stmt = $pdo->prepare('INSERT INTO employer_profiles
            (user_id, company_name, contact_number, company_email, address, latitude, longitude,
             industry_id, position, employment_type, salary, job_detail, logo_path)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$userId, $data['company_name'], $user['phone'], $user['email'], $data['address'],
            $data['latitude'], $data['longitude'], (int)$data['industry_id'], $data['position'],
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
<script src="<?= e(url('assets/js/wizard.js')) ?>"></script>
<script src="<?= e(url('assets/js/image-upload.js')) ?>"></script>
<?php require __DIR__ . '/../includes/auth-layout-bottom.php'; ?>
