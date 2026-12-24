# HireSwipe

HireSwipe is a PHP 8 application using MySQL and Apache, intended to run locally with XAMPP.

## Local setup

1. Put this folder in `C:\xampp\htdocs\hireswipe`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. For a fresh install, import `database\schema.sql` in phpMyAdmin. **This schema drops and recreates the `hireswipe` database. Do not run it against a database you need to keep.**
4. For an existing install, back up the database and run `database\migrations\011_postal_code.sql` once before using the updated location forms.
5. Copy `config\config.example.php` to `config\config.php`. Set the database values and `BASE_URL` for your local folder. Keep `config.php` private; it is excluded from Git.
6. Optionally import `database\sample_data.sql` after the schema. It adds example job and candidate listings. Its fixture user rows are not login accounts; register your own account to test.
7. Open `http://localhost/HireSwipe/`. Signed-out visitors are sent to the login page. Registration asks for phone verification; `OTP_DEMO_MODE` displays the code for local testing.

The upload directories must be writable by Apache. The `.htaccess` files under `uploads` prevent direct access to private CV and ticket files and prevent uploaded scripts from running.

## Manual checks

- Visit the site signed out and confirm it opens login; use **Create an account** to register.
- Complete either role setup. Enter an address and a six-digit PIN; latitude and longitude are not collected.
- In seeker setup, confirm there is no tickets/licences step, and that a non-square profile image is rejected.
- On both employer and seeker Home, drag a card left/right with a mouse and with touch. Confirm the saved result matches the Pass/Reject or Interested/Accept button; the buttons remain available.
- On seeker Apply > More jobs, type a query and pause briefly; results should submit after the delay. The Search button remains available without JavaScript.
- Apply to a fixture job or use a fixture candidate listing, then verify the corresponding list and notifications.

## Security and source control

Passwords are stored as hashes. Database access uses prepared statements; forms use CSRF tokens; user output is escaped. Uploaded images and PDFs are type- and size-checked. Keep real credentials in the ignored local `config\config.php`, not in source files.

`.gitignore` excludes local configuration and uploaded user files. Do not commit credentials, private uploads, or real user data.
