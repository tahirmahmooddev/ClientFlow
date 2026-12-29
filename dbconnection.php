<?php
/**
 * Central MySQL connection.
 *
 * Set CLIENTFLOW_DB_HOST, CLIENTFLOW_DB_NAME, CLIENTFLOW_DB_USER and
 * CLIENTFLOW_DB_PASS in the hosting environment. Never commit credentials.
 */
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Read database configuration.
$dbHost = $_ENV['CLIENTFLOW_DB_HOST'] ?? '127.0.0.1';
$dbName = $_ENV['CLIENTFLOW_DB_NAME'] ?? 'crm';
$dbUser = $_ENV['CLIENTFLOW_DB_USER'] ?? '';
$dbPass = $_ENV['CLIENTFLOW_DB_PASS'] ?? '';

if ($dbUser === '' || $dbPass === false) {
    error_log('ClientFlow: database credentials are not configured.');
    http_response_code(500);
    exit('The application is temporarily unavailable. Please try again later.');
}

try {
    $con = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    $con->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    // Keep credentials and SQL details out of the response sent to visitors.
    error_log('ClientFlow database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('The application is temporarily unavailable. Please try again later.');
}
