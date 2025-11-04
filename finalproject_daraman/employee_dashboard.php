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
$page_title = 'Employee Dashboard';

// Fetch user theme preference
$user_theme_query = $conn->prepare("SELECT theme FROM users WHERE username = ?");
$user_theme_query->bind_param("s", $username);
$user_theme_query->execute();
$user_theme_result = $user_theme_query->get_result();
$user_theme = $user_theme_result->fetch_assoc()['theme'] ?? 'light';

// Redirect if not employee
if ($role !== 'employee') {
  header("Location: admin_dashboard.php");
  exit();
}

// Get department_id from users table and join with departments to get department name
$user_query = "SELECT u.department_id, d.name AS department_name FROM users u JOIN departments d ON u.department_id = d.id WHERE u.username = ?";
$stmt_user = $conn->prepare($user_query);
$stmt_user->bind_param("s", $username);
$stmt_user->execute();
$user_result = $stmt_user->get_result();
$user_data = $user_result->fetch_assoc();

$emp_data = null;
if ($user_data) {
  $department_id = $user_data['department_id'];
  $department_name = trim($user_data['department_name']);

  // Extract first name from username (assuming format: firstname_employee)
  $name_parts = explode("_", $username);
  if (str_ends_with($username, "_employee")) {
    array_pop($name_parts);
  }
  $first_name = ucfirst(strtolower($name_parts[0]));

  // Query to find employee by first name and department_id
  $emp_query = "SELECT e.*, d.name AS department, p.name AS position FROM employees e JOIN departments d ON e.department_id = d.id JOIN positions p ON e.position_id = p.id WHERE LOWER(e.first_name) = LOWER(?) AND e.department_id = ?";
  $stmt = $conn->prepare($emp_query);
  $stmt->bind_param("si", $first_name, $department_id);
  $stmt->execute();
  $emp_result = $stmt->get_result();
  if ($emp_result->num_rows > 0) {
    $emp_data = $emp_result->fetch_assoc();
  } else {
    // If no exact match, try to find by username in users table and match employee
    $user_emp_query = "SELECT e.*, d.name AS department, p.name AS position FROM employees e JOIN users u ON e.first_name = ? AND e.department_id = u.department_id AND u.username = ? JOIN departments d ON e.department_id = d.id JOIN positions p ON e.position_id = p.id";
    $stmt_user_emp = $conn->prepare($user_emp_query);
    $stmt_user_emp->bind_param("ss", $first_name, $username);
    $stmt_user_emp->execute();
    $user_emp_result = $stmt_user_emp->get_result();
    $emp_data = $user_emp_result->fetch_assoc();
  }
}

// Fallback name
$display_name = $emp_data
  ? htmlspecialchars($emp_data['first_name'] . ' ' . $emp_data['last_name'])
  : htmlspecialchars(ucfirst(explode('_', $username)[0]));
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="base.css">
  <link rel="stylesheet" href="header.css">
  <link rel="stylesheet" href="dashboard.css">
  <title><?= htmlspecialchars($page_title) ?></title>
  <style>
    <?php if ($user_theme == 'dark'): ?>
    body {
      background-color: #000000 !important;
    }
    <?php endif; ?>
  </style>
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
</head>

<body>
  <nav class="nav">
    <div class="nav-links">
      <a href="employee_dashboard.php" class="active">Dashboard</a>
      <a href="exit_request.php">Exit Request</a>
      <a href="settings.php">Settings</a>
      <a href="logout.php">Logout</a>
    </div>
  </nav>

  <main style="padding-top: 150px;">
    <div class="container">
      <h1 class="animated-header employee-dashboard-title">Employee Dashboard</h1>
      <p class="welcome-message">Welcome, <?= $display_name ?> (<?= htmlspecialchars($role) ?>)</p>
      <p class="subtitle">Welcome to your personal dashboard</p>

      <div class="dashboard-cards">
        <div class="card">
          <h3><i class="fas fa-user"></i> Your Profile</h3>
          <?php if ($emp_data): ?>
            <p><strong>Name:</strong> <?= htmlspecialchars($emp_data['first_name'] . ' ' . $emp_data['last_name']) ?></p>
            <p><strong>Department:</strong> <?= htmlspecialchars($emp_data['department']) ?></p>
            <p><strong>Position:</strong> <?= htmlspecialchars($emp_data['position']) ?></p>
            <p><strong>Status:</strong> <?= htmlspecialchars($emp_data['status']) ?></p>
          <?php else: ?>
            <p class="warning">⚠️ Profile not found in the database.</p>
          <?php endif; ?>
        </div>

        <div class="card">
          <h3><i class="fas fa-tasks"></i> Quick Actions</h3>
          <a href="exit_request.php" class="button"><i class="fas fa-sign-out-alt"></i> Submit Exit Request</a><br><br>
          <a href="settings.php" class="button"><i class="fas fa-cog"></i> Settings</a>
        </div>
      </div>
    </div>
  </main>
</body>
</html>
