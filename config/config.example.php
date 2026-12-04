<?php
// Copy to config.local.php; do not commit real credentials.
return [
    'db_host' => 'localhost',
    'db_port' => 3306,
    'db_name' => 'YOUR_STUDENT_DATABASE',
    'db_user' => 'YOUR_DATABASE_USERNAME',
    'db_password' => 'YOUR_DATABASE_PASSWORD',
    // Public URL path only, without trailing slash; e.g. /~1234567/folio/public.
    'base_path' => '',
    // Use HTTPS on mi-linux. Only set false for isolated HTTP localhost tests.
    'secure_cookies' => true,
];
