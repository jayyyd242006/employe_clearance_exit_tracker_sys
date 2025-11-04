<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

if (!isset($_SESSION['username'])) {
  header("Location: login.php");
  exit();
}

$username = $_SESSION['username'];
$role = $_SESSION['role'];

$page_title = 'Admin Dashboard';
include('database_config.php');

// Fetch user theme preference
$user_theme_query = $conn->prepare("SELECT theme FROM users WHERE username = ?");
$user_theme_query->bind_param("s", $username);
$user_theme_query->execute();
$user_theme_result = $user_theme_query->get_result();
$user_theme = $user_theme_result->fetch_assoc()['theme'] ?? 'light';

// Extract display name from username (assuming format: firstname_admin or similar)
if ($role === 'admin') {
    $display_name = 'Administrator';
} else {
    $name_parts = explode("_", $username);
    if (str_ends_with($username, "_admin")) {
        array_pop($name_parts);
    }
    $display_name = ucfirst(strtolower($name_parts[0]));
}

// Redirect non-admins
if ($role !== 'admin') {
  header("Location: login.php");
  exit();
}

// Count exit requests
$query_total = "SELECT COUNT(*) AS total FROM exit_requests";
$stmt_total = $conn->prepare($query_total);
$stmt_total->execute();
$total_requests = $stmt_total->get_result()->fetch_assoc()['total'];

// Count approved (cleared)
$query_cleared = "SELECT COUNT(*) AS total FROM exit_requests WHERE status = ?";
$stmt_cleared = $conn->prepare($query_cleared);
$status_approved = 'Approved';
$stmt_cleared->bind_param("s", $status_approved);
$stmt_cleared->execute();
$cleared = $stmt_cleared->get_result()->fetch_assoc()['total'];

// Count rejected
$query_rejected = "SELECT COUNT(*) AS total FROM exit_requests WHERE status = ?";
$stmt_rejected = $conn->prepare($query_rejected);
$status_rejected = 'Rejected';
$stmt_rejected->bind_param("s", $status_rejected);
$stmt_rejected->execute();
$rejected = $stmt_rejected->get_result()->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="base.css">
  <link rel="stylesheet" href="header.css">
  <link rel="stylesheet" href="dashboard.css">
  <title><?php echo isset($page_title) ? $page_title : 'Employee Clearance Exit'; ?></title>
  <style>
    <?php if ($user_theme == 'dark'): ?>
    body {
      background-color: #000000 !important;
    }
    <?php endif; ?>
  </style>
  <script>
    window.addEventListener('scroll', function() {
      const header = document.getElementById('header-nav');
      if (window.scrollY > 50) {
        header.classList.add('scrolled');
      } else {
        header.classList.remove('scrolled');
      }
    });
  </script>
</head>
<body>
  <nav class="nav" id="header-nav">
    <div class="nav-links">
      <?php if ($role === 'admin'): ?>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="employees.php">Employees</a>
        <a href="add_employee.php">Add Employee</a>
        <a href="view_requests.php">View Requests</a>
        <a href="search_employee.php">Search Employee</a>
        <a href="department_it.php">IT Department</a>
        <a href="department_hr.php">HR Department</a>
        <a href="department_finance.php">Finance Department</a>
      <?php endif; ?>

      <a href="settings.php">Settings</a>
      <a href="logout.php">Logout</a>
    </div>
  </nav>

  <main style="padding-top: 150px;">
    <div class="container">
      <h1 class="animated-header" style="color: #000000;"><?php echo ucfirst($role); ?> Dashboard</h1>
      <p class="welcome-message">Welcome, <?php echo htmlspecialchars($display_name); ?></p>
      <p class="subtitle">Overview of exit requests and system management</p>

      <div class="dashboard-cards">
        <div class="card">
          <h2><?php echo $total_requests; ?></h2>
          <p>Total Exit Requests</p>
        </div>

        <div class="card">
          <h2><?php echo $cleared; ?></h2>
          <p>Approved (Cleared)</p>
        </div>

        <div class="card">
          <h2><?php echo $rejected; ?></h2>
          <p>Rejected Requests</p>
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
