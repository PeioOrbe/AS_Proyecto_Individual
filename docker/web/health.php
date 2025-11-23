<?php

$DB_HOST = getenv('DB_HOST') ?: 'bd';
$DB_USER = getenv('DB_USER') ?: 'user1';
$pw_file_default = '/run/secrets/db_user_pass';
$DB_PASS = is_readable($pw_file_default) ? trim(file_get_contents($pw_file_default)) : (getenv('DB_PASSWORD') ?: '');

if ($_SERVER['REQUEST_URI'] === '/health') {
    $conn = @mysqli_init();
    mysqli_options($conn, MYSQLI_OPT_CONNECT_TIMEOUT, 2);
    if (@mysqli_real_connect($conn, $DB_HOST, $DB_USER, $DB_PASS, '', 3306, null, MYSQLI_CLIENT_CONNECT)) {
        $ok = true;
        mysqli_close($conn);
    } else {
        $ok = false;
    }

    if ($ok) {
        http_response_code(200);
        header('Content-Type: text/plain; charset=utf-8');
        echo "OK\n";
    } else {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        echo "DB UNAVAILABLE\n";
    }
    exit;
}
?>

