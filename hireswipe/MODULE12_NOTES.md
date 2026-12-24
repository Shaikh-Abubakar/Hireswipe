# Module 12: Profile tab

## Install
Unzip over your project folder (the zip keeps the folder paths), then press Ctrl+F5 once.
config/config.php is not changed. `includes/app-page.php` is no longer used; you can delete it.

## SQL
None required. All tables and columns already exist.
"What I look for in a company" reads `company_preferences`. If yours still holds the PLACEHOLDER rows,
replace them with the real list (requirements section 9.3).

## Changed files
New:
- includes/profile-rules.php (rules and fields shared by setup and Edit profile)
- includes/profile-save.php (reads and saves your own profile)
- includes/profile-pages.php (Profile, Edit profile, Update plan)
- employer/edit-profile.php, seeker/edit-profile.php
- employer/update-plan.php, seeker/update-plan.php

Changed:
- employer/profile.php, seeker/profile.php
- onboarding/employer.php, onboarding/seeker.php (now use the shared rules)
- includes/messages.php (new messages)
- includes/app-layout-bottom.php (app.js is no longer served from an old cache)
- assets/js/app.js (ticket rule knows "Remove this ticket")
- assets/css/app.css (profile styles)

## Behaviour to know
- Picture/logo, CV and Basic details each have their own Save button.
- If Basic details has an error, nothing is saved and newly chosen ticket PDFs must be chosen again.
- To remove a ticket, tick "Remove this ticket". 1 to 5 tickets must remain.

## Test cases
E = account with an employer profile only, S = job seeker only.

### Success
| # | Steps | Expected |
|---|-------|----------|
| 1 | S: Edit profile, choose a photo, Use this crop, Save picture | "Profile picture updated successfully"; old file gone from uploads/profiles |
| 2 | E: choose a new logo, Save logo | Same message; old file gone from uploads/logos |
| 3 | S and E: change every field, move the pin, Save details | "Profile updated successfully"; values shown after reload |
| 4 | S: add up to 5 tickets, replace one PDF, remove one PDF, remove one ticket | Saved; replaced and removed PDFs gone from uploads/tickets |
| 5 | S: set About, Work type and two preferences; then clear them | Saved both times |
| 6 | S: upload a new CV | "CV updated successfully"; new name and size; Download gets the new file; old file gone |
| 7 | E opens S's candidate profile | Shows the new details, tickets, About and CV |

### Invalid values (nothing is saved)
| # | Input | Expected |
|---|-------|----------|
| 8 | Name `B3n`; company name `A<b>`; position empty | The field's setup message |
| 9 | Age 15 or 101 | "Enter your age as a whole number from 16 to 100." |
| 10 | Age 26, experience 26 | "Experience should be less than age" |
| 11 | Salary 0, -1 or `abc` | "Enter a salary greater than 0, using numbers only." |
| 12 | No industry ticked (S) | "Choose at least one industry." |
| 13 | Remove every ticket | "Please enter at least one ticket value." |
| 14 | Ticket with a PDF and an empty name | "Enter a name for this PDF." |
| 15 | Job detail empty | "Enter the job details." |
| 16 | Contact number `12`; company email `nope` | "Enter a valid contact number." / "Enter a valid company email." |
| 17 | Address changed to empty | "Enter an address of up to 255 characters." |
| 18 | About: paste more than 1000 characters | Stops at 1000, "Character limit reached." |

### Failed uploads (old file stays and still opens)
| # | Upload | Expected |
|---|--------|----------|
| 19 | Picture or logo that is a GIF, or a .txt renamed to .jpg | Rejected with a type message |
| 20 | CV that is not a PDF | "That file type is not allowed. Choose a PDF file." |
| 21 | CV over 5 MB | "That file is too large. The limit is 5 MB." |
| 22 | Pick a photo and press Save without cropping | "Select Use this crop first." |
| 23 | Press Save picture, logo or CV with no file | The field asks for a file |
| 24 | Ticket PDF that is really a .txt, then Save details | Error on that ticket; nothing saved |

### Switch user
| # | Steps | Expected |
|---|-------|----------|
| 25 | E (one profile): Switch user | "Please create employee" on the job seeker setup |
| 26 | S (one profile): Switch user | "Please create employer" on the employer setup |
| 27 | Finish that setup, then Profile, Switch user | Opens the other role's Home |
| 28 | Switch again | Back to the first role's Home |

### Sign out and security
| # | Steps | Expected |
|---|-------|----------|
| 29 | Save changes, Sign out, sign in | All changes are still there |
| 30 | After Sign out, open seeker/edit-profile.php | Login page |
| 31 | Remove the hidden `csrf` input (dev tools) and save or switch | "Your session expired..." (403) |
| 32 | Add hidden inputs `user_id`, `id`, `cv_path` and save | Ignored; only your own profile changes |
| 33 | Open Edit profile in two tabs, change tickets in one, save the other | "Your profile changed in another window..." |
