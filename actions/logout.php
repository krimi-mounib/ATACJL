<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

if (!post()) {
    header('Allow: POST');
    http_response_code(405);
    exit('POST required.');
}

verifyCsrf();
logoutUser();
redirect('welcome');
