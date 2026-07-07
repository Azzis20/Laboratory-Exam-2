<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$error = '';

// --- Basic login attempt limiting (mitigates brute force) -------------
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['lockout_until'] = 0;
}

if (isset($_POST['login'])) {

    csrf_verify($_POST['csrf_token'] ?? null);

    if (time() < $_SESSION['lockout_until']) {
        $wait = $_SESSION['lockout_until'] - time();
        $error = "Too many failed attempts. Try again in {$wait} seconds.";
    } else {

        // --- Input validation --------------------------------------
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Username and password are required.';
        } elseif (strlen($username) > 100) {
            $error = 'Invalid username.';
        } else {

            // --- Prepared statement, no string concatenation --------
            $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = :username LIMIT 1');
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();

            // --- Verify hashed password -------------------------------
            if ($user && password_verify($password, $user['password_hash'])) {

                // Reset throttling
                $_SESSION['login_attempts'] = 0;

                // --- Regenerate session ID to prevent session fixation ---
                session_regenerate_id(true);

                $_SESSION['user_id']  = $user['id'];
                $_SESSION['user']     = $user['username'];
                $_SESSION['last_activity'] = time();

                header('Location: dashboard.php');
                exit();
            } else {
                $_SESSION['login_attempts']++;
                if ($_SESSION['login_attempts'] >= 5) {
                    $_SESSION['lockout_until'] = time() + 60; // 60s lockout
                    $_SESSION['login_attempts'] = 0;
                }
                // Generic message — does not reveal whether the
                // username or the password was wrong.
                $error = 'Invalid username or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2>Admin Login</h2>

    <?php if (isset($_GET['timeout'])): ?>
        <p style="color:orange;">Your session expired. Please log in again.</p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p style="color:red;"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
        <input type="text" name="username" placeholder="Username" required maxlength="100"><br>
        <input type="password" name="password" placeholder="Password" required><br>
        <button name="login">Login</button>
    </form>
</div>

</body>
</html>
