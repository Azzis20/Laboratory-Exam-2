<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

require_login(); // blocks direct/unauthenticated access

// Normalized query: course now comes from a proper courses table (see schema)
$stmt = $pdo->query('
    SELECT s.id, s.student_id, s.fullname, s.email, c.course_name
    FROM students s
    LEFT JOIN courses c ON s.course_id = c.id
    ORDER BY s.id DESC
');
$students = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<h2>Welcome <?php echo htmlspecialchars($_SESSION['user'], ENT_QUOTES, 'UTF-8'); ?></h2>

<a href="add_student.php">Add Student</a> |
<a href="logout.php">Logout</a>

<h3>Student List</h3>

<table border="1">
<tr>
    <th>ID</th>
    <th>Student ID</th>
    <th>Full Name</th>
    <th>Email</th>
    <th>Course</th>
    <th>Action</th>
</tr>

<?php foreach ($students as $row): ?>
<tr>
    <td><?php echo htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8'); ?></td>
    <td><?php echo htmlspecialchars($row['student_id'], ENT_QUOTES, 'UTF-8'); ?></td>
    <td><?php echo htmlspecialchars($row['fullname'], ENT_QUOTES, 'UTF-8'); ?></td>
    <td><?php echo htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8'); ?></td>
    <td><?php echo htmlspecialchars($row['course_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
    <td>
        <!-- Delete is now a POST form with a CSRF token, not a bare GET link,
             so it can't be triggered by a malicious <img>/link (CSRF) and
             isn't an IDOR-friendly bare integer link either without the token. -->
        <form action="delete_student.php" method="POST" onsubmit="return confirm('Delete this student?');" style="display:inline;">
            <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
            <button type="submit">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>

</table>

</body>
</html>
