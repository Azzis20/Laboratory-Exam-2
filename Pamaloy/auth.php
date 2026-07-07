<?php
/**
 * Session bootstrap + access-control helpers.
 * Include this at the TOP of every protected page, before any output.
 */

// --- Harden session cookies before session_start() -------------------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => isset($_SERVER['HTTPS']), // only send over HTTPS if available
        'httponly' => true,   // JS (and thus XSS) cannot read the session cookie
        'samesite' => 'Lax',  // basic CSRF mitigation for cross-site requests
    ]);
    session_start();
}

// --- Idle session timeout (30 minutes) --------------------------------
define('SESSION_TIMEOUT', 1800);
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
    $_SESSION = [];
    session_destroy();
    header("Location: login.php?timeout=1");
    exit();
}
$_SESSION['last_activity'] = time();

/**
 * Call this at the top of any page that requires a logged-in user.
 * Redirects to login.php and stops execution if not authenticated.
 */
function require_login(): void
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Generate (once per session) and return the CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate a submitted CSRF token using a timing-safe comparison.
 * Kills the request with a 403 if it doesn't match.
 */
function csrf_verify(?string $submittedToken): void
{
    if (!$submittedToken || empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(403);
        die('Invalid or missing CSRF token.');
    }
}
