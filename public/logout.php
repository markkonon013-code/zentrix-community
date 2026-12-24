<?php
declare(strict_types=1);

// This file is copied to the hosting document root by deploy-bindhost.sh.
// Application code stays outside the public web root in ../application/.
$entry = basename(__FILE__);
$allowed = [
    'index.php',
    'register.php',
    'login.php',
    'logout.php',
    'dashboard.php',
    'admin.php',
    'verify-email.php',
    'resend-verification.php',
    'forgot-password.php',
    'reset-password.php',
];

if (!in_array($entry, $allowed, true)) {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/application/' . $entry;
