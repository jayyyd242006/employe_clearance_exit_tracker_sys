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

$page_title = 'Approve Request';
include('database_config.php');

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php");
  exit();
}

if (isset($_GET['id'])) {
  $id = $_GET['id'];
  mysqli_query($conn, "UPDATE exit_requests SET status='Approved' WHERE id=$id");
  $message = "Exit request has been approved successfully!";
}
?>

<div class="container">
  <h2>Approve Exit Request</h2>

  <?php if (isset($message)) { ?>
    <p class="success-message"><?php echo $message; ?></p>
  <?php } ?>

  <a href="view_requests.php" class="back-button">Back to Requests</a>
</div>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="base.css">
  <link rel="stylesheet" href="header.css">
  <link rel="stylesheet" href="approve_request.css">
  <title><?php echo isset($page_title) ? $page_title : 'Employee Clearance Exit'; ?></title>
  <script>
    let lastScrollTop = 0;
    const nav = document.querySelector('.nav');

    window.addEventListener('scroll', function() {
      const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

      if (scrollTop > lastScrollTop) {
        // Scrolling down
        nav.classList.add('hidden');
      } else {
        // Scrolling up
        nav.classList.remove('hidden');
      }

      lastScrollTop = scrollTop <= 0 ? 0 : scrollTop; // For Mobile or negative scrolling
    });
  </script>
</head>
<body>
  <nav class="nav">
    <div class="nav-links">

      <?php if ($role == 'admin'): ?>
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="employees.php">Employees</a>
        <a href="add_employee.php">Add Employee</a>
        <a href="view_requests.php">View Requests</a>
        <a href="search_employee.php">Search Employee</a>
        <a href="department_it.php">IT Department</a>
        <a href="department_hr.php">HR Department</a>
        <a href="department_finance.php">Finance Department</a>
      <?php else: ?>
        <a href="employee_dashboard.php">Dashboard</a>
        <a href="exit_request.php">Exit Request</a>
      <?php endif; ?>
      <a href="settings.php">Settings</a>
      <a href="logout.php">Logout</a>
    </div>
  </nav>
  <main style="padding-top: 150px;">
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
