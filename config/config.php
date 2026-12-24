<?php
declare(strict_types=1);

define('APP_NAME', 'HireSwipe');
define('BASE_URL', '/HireSwipe'); // Change if your folder name differs, e.g. '/hireswipe'. Use '' if installed at domain root.
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'hireswipe');
define('DB_USER', 'root');
define('DB_PASS', '');
define('OTP_DEMO_MODE', true); // Demo only: show OTP in the browser instead of sending SMS.

// Video meetings. A random room name is added to this address for each interview.
define('MEETING_BASE_URL', 'https://meet.jit.si/');
