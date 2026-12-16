<?php
// config.sample.php - copy this file to config.php and fill in your own details
date_default_timezone_set('Africa/Nairobi');

$DB_HOST = 'localhost';
$DB_USER = 'your-database-username';
$DB_PASS = 'your-database-password';
$DB_NAME = 'your-database-name';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('Sorry, the database is unavailable right now. Please try again later.');
}

// Makes any text safe to print inside a web page
function h($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}