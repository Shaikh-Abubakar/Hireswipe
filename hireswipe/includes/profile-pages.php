<?php
declare(strict_types=1);
require_once __DIR__ . '/profile-save.php';
require_once __DIR__ . '/list.php';  // asset_url()
require_once __DIR__ . '/swipe.php'; // image_url()
require_once __DIR__ . '/feed.php';  // DEFAULT_LOGO
require_once __DIR__ . '/candidates.php'; // DEFAULT_PHOTO

/* The Profile tab for both roles: menu, Edit profile and Update plan. */

/** Name and picture or logo of the signed-in user's profile. */
function profile_identity(string $role, array $profile): array {
    return $role === 'employer'
        ? ['name' => $profile['company_name'], 'image' => image_url($profile['logo_path'], DEFAULT_LOGO), 'alt' => 'Company logo']
        : ['name' => $profile['full_name'], 'image' => image_url($profile['picture_path'], DEFAULT_PHOTO), 'alt' => 'Profile picture'];
}

function post_button(string $action, string $value, string $label): string {
    return '<form method="post" action="' . e($action) . '"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
        . ($value !== '' ? '<input type="hidden" name="action" value="' . e($value) . '">' : '')
        . '<button type="submit" class="menu-item">' . e($label) . '</button></form>';
}

function profile_screen(string $role): void {
    $user = require_role($role);
    $userId = (int)$user['id'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        if (post('action') !== 'switch') {
            http_response_code(400);
            exit(e(MSG['action_failed']));
        }
        $other = $role === 'employer' ? 'seeker' : 'employer';
        if (has_profile($userId, $other)) {
            set_active_role($user, $other);
            redirect("$other/home.php");
        }
        flash('demo', MSG["create_$other"]); // shown on the setup page
        redirect("onboarding/index.php?add=$other");
    }

    $me = profile_identity($role, own_profile($role, $userId));
    $tab = 'profile'; $title = 'Profile';
    require __DIR__ . '/app-layout-top.php';
    $link = fn(string $page, string $label): string =>
        '<li><a class="menu-item" href="' . e(url("$role/$page.php")) . '">' . e($label) . '</a></li>';
    echo '<link rel="stylesheet" href="' . e(asset_url('assets/css/app.css')) . '">'
        . '<div class="profile-head"><img class="profile-image is-' . e($role) . '" src="' . e($me['image']) . '" alt="' . e($me['alt']) . '">'
        . '<h1>' . e($me['name']) . '</h1></div>'
        . '<ul class="profile-menu">'
        . $link('edit-profile', 'Edit profile')
        . $link('notification-settings', 'Push notification')
        . $link('update-plan', 'Update plan')
        . '<li>' . post_button(url("$role/profile.php"), 'switch', 'Switch user') . '</li>'
        . '<li>' . post_button(url('auth/logout.php'), '', 'Sign out') . '</li>'
        . '</ul>';
    require __DIR__ . '/app-layout-bottom.php';
}

function update_plan_screen(string $role): void {
    $user = require_role($role);
    $tab = 'profile'; $title = 'Update plan';
    require __DIR__ . '/app-layout-top.php';
    echo '<p><a class="btn btn-small btn-ghost" href="' . e(url("$role/profile.php")) . '">Back</a></p>'
        . '<h1>' . e($title) . '</h1><p class="muted">' . e(MSG['plan_soon']) . '</p>';
    require __DIR__ . '/app-layout-bottom.php';
}

/** The current values of the profile as form strings. */
function details_from_profile(array $profile, array $fields): array {
    $data = [];
    foreach ($fields as $field) $data[$field] = (string)($profile[$field] ?? '');
    return $data;
}

function ticket_rows_from_database(array $tickets): array {
    return array_map(fn(array $t): array => [
        'id' => (int)$t['id'], 'name' => $t['name'], 'path' => (string)$t['pdf_path'], 'file' => '',
    ], $tickets);
}

function edit_profile_screen(string $role): void {
    $user = require_role($role);
    $userId = (int)$user['id'];
    $imageKind = $role === 'employer' ? 'logo' : 'picture';
    $errors = [];
    $posted = null;
    $rows = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // PHP empties $_POST when the request is larger than post_max_size.
        if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            flash('error', MSG['upload_too_big']);
            redirect("$role/edit-profile.php");
        }
        verify_csrf();
        $action = post('action');
        $done = null;

        if ($action === 'image' || ($action === 'cv' && $role === 'seeker')) {
            $kind = $action === 'cv' ? 'cv' : $imageKind;
            $message = replace_profile_file($userId, $kind);
            if ($message === null) $done = $action === 'cv' ? 'cv_updated' : 'picture_updated';
            else $errors[$kind] = $message;
        } elseif ($action === 'details' && $role === 'employer') {
            $posted = details_input(EMPLOYER_EDIT_FIELDS);
            $errors = save_employer_details($userId, $posted);
            if ($errors) $errors['_form'] = MSG['fix_errors'];
            else $done = 'profile_updated';
        } elseif ($action === 'details') {
            $posted = details_input(SEEKER_EDIT_FIELDS);
            $posted['industry_ids'] = posted_list('industry_ids');
            $posted['preference_ids'] = posted_list('preference_ids');
            $errors = save_seeker_details($userId, $posted, $rows);
            if (!$errors) $done = 'profile_updated';
            elseif (isset($errors['_stale'])) $posted = $rows = null; // show what is saved now
        } else {
            http_response_code(400);
            exit(e(MSG['action_failed']));
        }

        if ($done !== null) {
            flash('success', MSG[$done]);
            redirect("$role/edit-profile.php");
        }
    }

    $profile = own_profile($role, $userId);
    $me = profile_identity($role, $profile);
    $fields = $role === 'employer' ? EMPLOYER_EDIT_FIELDS : SEEKER_EDIT_FIELDS;
    $d = $posted ?? details_from_profile($profile, $fields);

    $tab = 'profile'; $title = 'Edit profile';
    require __DIR__ . '/app-layout-top.php';
    echo '<link rel="stylesheet" href="' . e(asset_url('assets/css/app.css')) . '">'
        . '<p><a class="btn btn-small btn-ghost" href="' . e(url("$role/profile.php")) . '">Back</a></p>'
        . '<h1>' . e($title) . '</h1>';
    if ($errors) {
        echo '<div class="alert alert-error" role="alert">' . e($errors['_form'] ?? reset($errors)) . '</div>';
    }
    $csrf = '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
    $open = fn(string $action): string =>
        '<div class="wizard"><form method="post" enctype="multipart/form-data" class="form-stack" data-validate novalidate>'
        . $csrf . '<input type="hidden" name="action" value="' . $action . '">';

    // ---- Picture or logo ----
    $exists = $me['image'] !== url($role === 'employer' ? DEFAULT_LOGO : DEFAULT_PHOTO);
    $src = $exists ? $me['image'] : '';
    echo '<h2 id="image">' . ($role === 'employer' ? 'Company logo' : 'Profile picture') . '</h2>' . $open('image')
        . ($role === 'employer' ? logo_field($errors, $src, false) : picture_field($errors, $src, false))
        . '<button class="btn btn-primary" type="submit">' . ($role === 'employer' ? 'Save logo' : 'Save picture') . '</button></form></div>';

    // ---- CV ----
    if ($role === 'seeker') {
        $info = $profile['cv_path']
            ? $profile['cv_name'] . ' · ' . format_size((int)$profile['cv_size']) : 'No CV uploaded.';
        $link = $profile['cv_path'] ? url('download.php?type=cv&id=' . (int)$profile['id']) : '';
        echo '<h2 id="cv">New CV</h2>' . $open('cv') . cv_field($errors, false, $info, $link)
            . '<button class="btn btn-primary" type="submit">Upload CV</button></form></div>';
    }

    // ---- Basic details ----
    echo '<h2 id="details">Basic details</h2>' . $open('details');
    if ($role === 'employer') {
        employer_details_form($d, $errors);
    } else {
        $tickets = own_tickets((int)$profile['id']);
        $d['industry_ids'] ??= chosen_ids('seeker_industries', 'industry_id', (int)$profile['id']);
        $d['preference_ids'] ??= chosen_ids('seeker_preferences', 'preference_id', (int)$profile['id']);
        $rows ??= ticket_rows_from_database($tickets);
        foreach ($rows as $i => &$row) {
            if (!empty($row['id']) && $row['path'] !== '') $row['link'] = url('download.php?type=ticket&id=' . (int)$row['id']);
        }
        unset($row);
        echo '<input type="hidden" name="tickets_version" value="' . e(tickets_version($tickets)) . '">';
        seeker_details_form($d, $errors, $rows);
    }
    echo '<button class="btn btn-primary" type="submit">Save details</button></form></div>';

    $scripts = $role === 'employer' ? ['image-upload'] : ['file-fields', 'photo-crop'];
    foreach ($scripts as $script) echo '<script src="' . e(asset_url("assets/js/$script.js")) . '"></script>';
    require __DIR__ . '/app-layout-bottom.php';
}

/** A labelled text-like input. $rule is the name of a rule in app.js. */
function input_field(array $d, array $err, string $name, string $label, string $type, string $rule, int $max): string {
    return '<label>' . e($label) . '<input type="' . e($type) . '" name="' . e($name) . '" maxlength="' . $max . '" value="'
        . e($d[$name] ?? '') . '" ' . field_rule($err, $name, $rule) . '>' . field_error($err, $name) . '</label>';
}

function employer_details_form(array $d, array $err): void {
    echo text_step('company_name', 'Company name', COMPANY_NAME_PATTERN, 'Acme Studio', 'organization')($d, $err)
        . industry_field($d, $err, industry_options())
        . map_picker($d, $err)
        . text_step('position', 'Your position', POSITION_PATTERN, 'HR Manager', 'organization-title')($d, $err)
        . '<p class="group-label">Employment type</p>' . choice_step('employment_type', 'Employment type', EMPLOYER_TYPES)($d, $err)
        . money_step('salary', 'Salary')($d, $err)
        . job_detail_field($d, $err)
        . input_field($d, $err, 'contact_number', 'Contact number', 'tel', 'phone', 20)
        . input_field($d, $err, 'company_email', 'Company email', 'email', 'email', 190);
}

function seeker_details_form(array $d, array $err, array $tickets): void {
    echo text_step('full_name', 'Full name', PERSON_NAME_PATTERN, 'Your full name', 'name')($d, $err)
        . age_field($d, $err)
        . map_picker($d, $err)
        . text_step('nationality', 'Nationality', NATIONALITY_PATTERN, 'Indian', 'off')($d, $err)
        . text_step('qualification', 'Qualification', QUALIFICATION_PATTERN, 'B.Tech, BCA, Diploma', 'off')($d, $err)
        . '<p class="group-label">Tickets and licences (1 to ' . TICKET_SLOTS . ')</p>'
        . ticket_fields($tickets, $err, fn(string $p): bool => true, true)
        . experience_field($d, $err)
        . money_step('expected_salary', 'Expected salary')($d, $err)
        . '<p class="group-label">Employment type</p>' . choice_step('employment_type', 'Employment type', SEEKER_TYPES)($d, $err)
        . '<p class="group-label">Industries</p>' . industry_checks($d, $err, industry_options())
        . '<label><span>About <span class="field-note">(optional)</span></span><textarea name="about" rows="5" maxlength="' . ABOUT_MAX
        . '" data-counter="#about-count" data-full="' . e(MSG['about_limit']) . '">' . "\n" . e($d['about'] ?? '') . '</textarea>'
        . field_error($err, 'about') . '</label><span class="counter" id="about-count" aria-live="polite"></span>'
        . '<label><span>Work type <span class="field-note">(optional)</span></span><select name="work_type"><option value="">Not stated</option>';
    foreach (array_reverse(WORKPLACE_TYPES, true) as $value => $text) {
        echo '<option value="' . e($value) . '"' . (($d['work_type'] ?? '') === $value ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    echo '</select>' . field_error($err, 'work_type') . '</label>'
        . '<p class="group-label">What I look for in a company <span class="field-note">(optional)</span></p>'
        . check_list('preference_ids', 'What I look for in a company', preference_options(),
            $d['preference_ids'] ?? [], $err['preference_ids'] ?? '');
}
