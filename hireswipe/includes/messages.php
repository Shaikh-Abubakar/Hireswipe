<?php
declare(strict_types=1);

// Every authentication message lives here. JavaScript receives the same text
// through data-error attributes, so there is only one place to edit.
const GENERIC_ERROR = 'Something went wrong please try again later.';

const MSG = [
    // Field errors
    'first_name'       => 'Enter a valid first name.',
    'last_name'        => 'Enter a valid last name.',
    'email'            => 'Enter a valid email.',
    'phone'            => 'Enter a valid phone number.',
    'password'         => 'Enter a valid password.',
    'confirm_password' => 'Enter a valid confirm password.',
    'otp'              => 'Enter a valid OTP.',
    'email_taken'      => 'That email is already registered.',
    'phone_taken'      => 'That phone number is already registered.',

    // Hints
    'password_hint'    => '8+ characters with a letter and a number or symbol.',

    // Sign in and session
    'login_failed'     => 'The email/phone or password is incorrect.',
    'login_locked'     => 'Too many failed attempts. Try again in 5 minutes.',
    'csrf'             => 'Your session expired. Please go back and try again.',

    // OTP
    'otp_expired'      => 'This code has expired. Select Resend code.',
    'otp_too_many'     => 'Too many wrong tries. Select Resend code.',
    'otp_sent'         => 'A new code has been created.',
    'otp_wait'         => 'Please wait before asking for another code.',

    // Google
    'google_cancelled' => 'Google sign-in was cancelled.',
    'google_state'     => 'Google sign-in could not be checked. Please try again.',
    'google_failed'    => 'Google sign-in failed. Please try again.',
    'google_use_password' => 'That email already has a password account. Sign in with your password.',
    'google_unavailable'  => 'This account is not available.',

    // Setup wizard
    'company_name'     => "Enter a company name of up to 255 characters. Use letters, numbers, spaces and & . , ' ( ) / - only.",
    'position'         => "Enter your position in up to 255 characters. Use letters, numbers, spaces and & . , ' ( ) / - only.",
    'address'          => 'Enter an address of up to 255 characters.',
    'latitude'         => 'Place the pin on the map.',
    'industry_id'      => 'Choose an industry.',
    'employment_type'  => 'Choose an employment type.',
    'salary'           => 'Enter a salary greater than 0, using numbers only.',
    'job_detail'       => 'Enter the job details.',
    'job_detail_limit' => 'Character limit reached.',
    'logo'             => 'Choose a JPG or PNG logo of 1 MB or less.',
    'upload_too_big'   => 'Your files are larger than the server accepts. Choose smaller files.',
    'upload_server_limit' => 'That file is larger than the server accepts. Choose a smaller one.',
    'upload_partial'   => 'The upload did not finish. Please choose the file again.',
    'upload_type'      => 'That file type is not allowed. Choose a %s file.',
    'upload_size'      => 'That file is too large. The limit is %d MB.',
    'upload_expired'   => 'This upload has expired. Choose the file again.',

    // Job seeker wizard
    'full_name'        => "Enter your name in up to 255 characters. Use letters, spaces and . ' - only.",
    'age'              => 'Enter your age as a whole number from 16 to 100.',
    'nationality'      => "Enter your nationality in up to 255 characters. Use letters, spaces and . ' ( ) - only.",
    'qualification'    => "Enter your qualification in up to 255 characters. Use letters, numbers, spaces and & + . , ' ( ) / - only.",
    'experience_years' => 'Enter experience in whole years, 0 or more.',
    'experience_age'   => 'Experience should be less than age',
    'expected_salary'  => 'Enter a salary greater than 0, using numbers only.',
    'industry_ids'     => 'Choose at least one industry.',
    'ticket_required'  => 'Please enter at least one ticket value.',
    'ticket_name'      => 'Enter a name for this PDF.',
    'ticket_long'      => 'Use 255 characters or fewer.',
    'picture'          => 'Choose a JPG or PNG photo and crop it.',
    'picture_crop'     => 'Select Use this crop first.',
    'camera_failed'    => 'The camera is not available. Choose a file instead.',
    'cv'               => 'Upload your CV as a PDF of 5 MB or less.',

    // Jobs
    'title'               => "Enter a job title of up to 255 characters. Use letters, numbers, spaces and & . , ' ( ) / - only.",
    'description'         => 'Character limit reached.',
    'experience_required' => 'Enter experience in whole years, 0 or more.',
    'job_type'            => 'Choose a job type.',
    'workplace_type'      => 'Choose a workplace type.',
    'job_created'         => 'Job created successfully!',
    'job_updated'         => 'Job updated successfully!',
    'job_deleted'         => 'Job deleted.',
    'job_confirm_delete'  => 'Are you sure you want to delete this job?',
    'job_missing'         => 'Job not found.',
    'no_data'             => 'No data found',

    // Map picker
    'search_empty'     => 'Type an address, then select Search.',
    'search_none'      => 'No match found. Edit the address, or place the pin on the map yourself.',
    'search_failed'    => 'Search is not available. Type your address and place the pin on the map yourself.',
    'map_failed'       => 'The map could not load. Check your connection and refresh the page.',

    // Job seeker Home and matching
    'action_failed'         => 'Could not save that. Check your connection and try again.',
    'job_gone'              => 'That job is no longer available.',
    'match_title'           => "It's a match!",
    'match_text'            => 'You and %s matched for %s. Your interview is scheduled.',
    'match_text_many'       => 'You and %s matched for %s. Your interviews are scheduled.',
    'candidate_gone'        => 'That candidate is no longer available.',
    'notif_match_title'     => 'New match',
    'notif_match'           => 'You matched with %s for %s.',
    'notif_interview_title' => 'Interview scheduled',
    'notif_interview'       => 'Your interview with %s for %s is ready.',

    // Apply tab
    'empty_invited'         => 'You have no invitations yet.',
    'empty_applied'         => 'You have not applied to any jobs yet.',
    'empty_more'            => 'There are no new jobs right now.',
    'invite_accepted'       => 'Congratulations! Job accepted!',
    'invite_declined'       => 'Application rejected',
    'invite_answered'       => 'You have already answered this invitation.',
    'applied_ok'            => 'Application sent.',
    'notif_applicant_title' => 'New applicant',
    'notif_applicant'       => '%s applied for %s.',

    // Employer Search
    'invite_sent'           => 'Invitation sent.',
    'invite_duplicate'      => 'You have already invited this person for that job.',
    'invite_interview'      => 'An interview already exists for this person and job.',
    'invite_gone'           => 'That candidate or job is no longer available.',
    'notif_invite_title'    => 'New invitation',
    'notif_invite'          => '%s invited you to apply for %s.',
    // Interview tab
    'job_closed'            => 'Job no longer open',
    'meeting_note'          => 'If the meeting asks for a moderator, one person needs to sign in on the meeting site.',
    'interview_noscript'    => 'Turn on JavaScript to load more interviews.',
    'interest_saved'        => 'Interest shown.',
    'interest_scheduled'    => 'Interest shown. An interview is already scheduled.',
    'applicant_gone'        => 'That applicant is no longer available.',

    // Notifications
    'notification_missing'   => 'Notification not found.',
    'notifications_noscript' => 'Turn on JavaScript to load more notifications.',
    'settings_saved'         => 'Setting saved.',
    'master_off'             => 'All notifications are off. Your choices below are kept.',

    // Profile tab
    'picture_updated'  => 'Profile picture updated successfully',
    'profile_updated'  => 'Profile updated successfully',
    'cv_updated'       => 'CV updated successfully',
    'create_employer'  => 'Please create employer',
    'create_seeker'    => 'Please create employee',
    'contact_number'   => 'Enter a valid contact number.',
    'company_email'    => 'Enter a valid company email.',
    'about_limit'      => 'Character limit reached.',
    'preference_ids'   => 'Choose from the list of preferences.',
    'profile_stale'    => 'Your profile changed in another window. Check it and save again.',
    'fix_errors'       => 'Nothing was saved. Fix the highlighted fields.',
    'files_again'      => 'Nothing was saved. Fix the highlighted fields and choose your new PDF files again.',
    'plan_soon'        => 'Plans are coming soon.',
];
