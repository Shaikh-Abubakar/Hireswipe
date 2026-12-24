# Module 10: Interview tab

## Changed files (copy over the same paths)
New: includes/interviews.php, seeker/job.php, assets/js/local-time.js
Changed: seeker/interview.php, employer/interview.php, includes/matching.php, includes/apply.php,
includes/search.php, includes/messages.php, config/config.php, config/config.example.php, assets/css/app.css

If you edited your own config.php, don't replace it. Add only:
`define('MEETING_BASE_URL', 'https://meet.jit.si/');`

## SQL
None required. Only if old or hand-inserted interviews have no link (no Join button):

    UPDATE interviews SET video_link =
      CONCAT('https://meet.jit.si/HireSwipe-', LEFT(SHA2(CONCAT(UUID(), RAND()), 256), 40))
    WHERE video_link IS NULL OR video_link = '';

## Test cases
Use employer E (with a few jobs) and seeker S. Use a different job for each creation test.
After each one, expect ONE row in each user's Schedule and ONE "Interview scheduled" notification each
(check the notifications table).

| # | Steps | Expected |
|---|-------|----------|
| 1 | S taps Interested on Home, then E accepts S on Home | Interview created |
| 2 | E accepts S, then S taps Interested on a job | Interview created |
| 3 | E has accepted S, S applies from Apply > More | Interview created |
| 4 | S applies (E has not accepted S), E taps Show interest | Interview created |
| 5 | E invites S, S accepts | Interview created |
| 6 | E invites S, S gets an interview for that job another way, then S accepts | No second row or notification |

Seeker
- S opens Interview: heading "Schedule", newest first, logo, company, job title, local date, Join.
- Tap the name or logo: job details open. Another job's ID in the URL shows no job.
- Join opens a new tab.

Employer
- E sees candidate photo, name, job title, date and Join. Tapping opens the candidate profile.
- E's Join link is identical to S's for the same interview.

Deleted job
- E deletes a job that has an interview. Both still see the row with "Job no longer open" and Join.
- S cannot open the job details; E can still open the candidate.

User with both roles
- As seeker, only seeker-side interviews show. As employer, only that company's.
- Their own job never creates an interview with themselves.

General
- No interviews: "No data found". 11 or more: 10 show, "Load more" adds the rest with local dates.
- Remove a photo or logo file: the default image shows.
- Change the computer's time zone and reload: the times change to match.
- Signed out: the page redirects to login. The moderator note shows under the list.
