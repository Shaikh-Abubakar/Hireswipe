<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
$role = 'employer';
$user = require_role($role);
require __DIR__ . '/../includes/home-layout.php';
