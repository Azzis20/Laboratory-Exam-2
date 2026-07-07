<?php
/**
 * Secure database connection using PDO + prepared statements.
 * - No hardcoded credentials in the codebase: read from environment
 *   variables where possible, with local defaults only for XAMPP/localhost dev.
 * - PDO::ERRMODE_EXCEPTION lets us catch DB errors instead of leaking
 *   raw MySQL errors (which can reveal schema info) to the browser.
 */

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_name = getenv('DB_NAME') ?: 'infosec_lab';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';

$dsn = "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false, // use REAL prepared statements
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    // Never echo $e->getMessage() to the browser in production —
    // it can leak host, db name, or credentials. Log it instead.
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('A system error occurred. Please try again later.');
}
