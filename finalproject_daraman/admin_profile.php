<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include('database_config.php');

$username = $_SESSION['username'];
$role = $_SESSION['role'];
$page_title = 'Admin Profile';

// Allow only admin
if ($role !== 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch admin user details
$user_stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
$user_stmt->bind_param("s", $username);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// Fetch additional employee info if exists
$emp_stmt = $conn->prepare("SELECT * FROM employees WHERE first_name = ? AND department = ?");
$emp_stmt->bind_param("ss", $user['username'], $user['department']);
$emp_stmt->execute();
$emp_result = $emp_stmt->get_result();
$employee = $emp_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="stylesheet" href="base.css">
    <link rel="stylesheet" href="header.css">
    <link rel="stylesheet" href="profile.css">
</head>
<body>
<nav class="nav">
    <div class="nav-links">
        <?php if ($role === 'admin'): ?>
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="employees.php">Employees</a>
            <a href="add_employee.php">Add Employee</a>
            <a href="view_requests.php">View Requests</a>
        <?php endif; ?>
        <a href="settings.php">Settings</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<main style="padding-top: 150px;">
    <div class="container">
        <h1 class="animated-header">Admin Profile</h1>
        <p class="subtitle">View and manage your account information</p>

        <div class="profile-card">
            <h2><?= htmlspecialchars($username) ?></h2>
            <p><strong>Role:</strong> <?= htmlspecialchars($role) ?></p>
            <p><strong>Department:</strong> <?= htmlspecialchars($user['department']) ?></p>

            <?php if ($employee): ?>
                <p><strong>First Name:</strong> <?= htmlspecialchars($employee['first_name']) ?></p>
                <p><strong>Last Name:</strong> <?= htmlspecialchars($employee['last_name']) ?></p>
                <p><strong>Position:</strong> <?= htmlspecialchars($employee['position']) ?></p>
                <p><strong>Status:</strong> <?= htmlspecialchars($employee['status']) ?></p>
            <?php endif; ?>

            <div class="profile-actions">
                <a href="change_password.php" class="btn">Change Password</a>
                <a href="admin_dashboard.php" class="btn">Back to Dashboard</a>
            </div>
        </div>
    </div>
</main>
<script>
    document.addEventListener('DOMContentLoaded', () => {
      let lastScrollTop = 0;
      const nav = document.querySelector('.nav');
      window.addEventListener('scroll', () => {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        nav.classList.toggle('hidden', scrollTop > lastScrollTop);
        lastScrollTop = scrollTop <= 0 ? 0 : scrollTop;
      });
    });
  </script>
</body>
</html>
