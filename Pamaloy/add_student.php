<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

require_login();

$errors = [];

// Load courses for the dropdown (normalized courses table)
$courses = $pdo->query('SELECT id, course_name FROM courses ORDER BY course_name')->fetchAll();

if (isset($_POST['add'])) {

    csrf_verify($_POST['csrf_token'] ?? null);

    // --- Server-side validation (never trust client-side alone) -------
    $student_id = trim($_POST['student_id'] ?? '');
    $fullname   = trim($_POST['fullname'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $course_id  = $_POST['course_id'] ?? '';

    if ($student_id === '' || $fullname === '' || $email === '' || $course_id === '') {
        $errors[] = 'All fields are required.';
    }
    if ($student_id !== '' && !preg_match('/^[A-Za-z0-9\-]{1,50}$/', $student_id)) {
        $errors[] = 'Student ID may only contain letters, numbers, and dashes.';
    }
    if ($fullname !== '' && !preg_match('/^[\p{L}\s.\'-]{1,100}$/u', $fullname)) {
        $errors[] = 'Full name contains invalid characters.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid email address.';
    }
    if ($course_id !== '' && !ctype_digit((string) $course_id)) {
        $errors[] = 'Invalid course selected.';
    }

    if (empty($errors)) {
        // --- Prepared statement, no raw string concatenation ----------
        $stmt = $pdo->prepare('
            INSERT INTO students (student_id, fullname, email, course_id)
            VALUES (:student_id, :fullname, :email, :course_id)
        ');
        try {
            $stmt->execute([
                'student_id' => $student_id,
                'fullname'   => $fullname,
                'email'      => $email,
                'course_id'  => (int) $course_id,
            ]);
            header('Location: dashboard.php');
            exit();
        } catch (PDOException $e) {
            error_log('Insert failed: ' . $e->getMessage());
            $errors[] = 'Could not save the student. It may already exist.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Add Student</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<h2>Add Student</h2>

<?php foreach ($errors as $err): ?>
    <p style="color:red;"><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endforeach; ?>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">

    Student ID: <input type="text" name="student_id" required maxlength="50"
                    value="<?php echo htmlspecialchars($_POST['student_id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><br>

    Full Name: <input type="text" name="fullname" required maxlength="100"
                    value="<?php echo htmlspecialchars($_POST['fullname'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><br>

    Email: <input type="email" name="email" required maxlength="100"
                    value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><br>

    Course:
    <select name="course_id" required>
        <option value="">-- Select course --</option>
        <?php foreach ($courses as $c): ?>
            <option value="<?php echo (int) $c['id']; ?>">
                <?php echo htmlspecialchars($c['course_name'], ENT_QUOTES, 'UTF-8'); ?>
            </option>
        <?php endforeach; ?>
    </select><br>

    <button name="add">Add</button>
</form>

<p><a href="dashboard.php">Back to Dashboard</a></p>

</body>
</html>
