<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

require_login();

// Only accept POST — a bare GET link (as in the original) lets an attacker
// trigger deletion via a crafted <img src="delete_student.php?id=5"> (CSRF/IDOR-style abuse).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Method not allowed.');
}

csrf_verify($_POST['csrf_token'] ?? null);

// --- Validate the id is actually numeric before using it -------------
$id = $_POST['id'] ?? '';
if (!ctype_digit((string) $id)) {
    http_response_code(400);
    die('Invalid student id.');
}

// --- Prepared statement — no query built with string concatenation ----
$stmt = $pdo->prepare('DELETE FROM students WHERE id = :id');
$stmt->execute(['id' => (int) $id]);

header('Location: dashboard.php');
exit();
