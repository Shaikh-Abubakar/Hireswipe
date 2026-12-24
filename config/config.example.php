<?php
declare(strict_types=1);
// Copy this file to config/config.php and fill in your own values.

define('APP_NAME', 'HireSwipe');
define('BASE_URL', '/HireSwipe'); // Match your folder name. Use '' if installed at the domain root.
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'hireswipe');
define('DB_USER', 'root');
define('DB_PASS', '');
define('OTP_DEMO_MODE', true); // Demo only: shows the OTP in the browser instead of sending SMS.

// Google sign-in. Leave both empty to hide the button.
define('GOOGLE_CLIENT_ID', '');
define('GOOGLE_CLIENT_SECRET', '');

// Video meetings. A random room name is added to this address for each interview.
define('MEETING_BASE_URL', 'https://meet.jit.si/');
