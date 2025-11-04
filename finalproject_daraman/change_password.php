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

$page_title = 'Change Password';
include('database_config.php');

$message = "";

// Change Password
if (isset($_POST['submit'])) {
  $old_pass = trim($_POST['old_password']);
  $new_pass = trim($_POST['new_password']);
  $confirm_pass = trim($_POST['confirm_password']);

  // Fetch the stored hashed password
  $query = $conn->prepare("SELECT password FROM users WHERE username = ?");
  $query->bind_param("s", $username);
  $query->execute();
  $result = $query->get_result();

  if ($result->num_rows == 1) {
    $user = $result->fetch_assoc();

    // Verify old password
    if (password_verify($old_pass, $user['password'])) {
      if ($new_pass == $confirm_pass) {
        // Hash new password before saving
        $hashed_new_pass = password_hash($new_pass, PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
        $update->bind_param("ss", $hashed_new_pass, $username);
        $update->execute();

        $message = "<p style='color:#86efac;'>Password changed successfully! Please log in again.</p>";

        // Log user out for safety
        session_destroy();
        header("Refresh: 2; url=login.php");
      } else {
        $message = "<p style='color:#fca5a5;'>New passwords do not match.</p>";
      }
    } else {
      $message = "<p style='color:#fca5a5;'>Old password is incorrect.</p>";
    }
  }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="base.css">
  <link rel="stylesheet" href="header.css">
  <link rel="stylesheet" href="change_password.css">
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
      <a href="change_password.php">Change Password</a>
      <a href="logout.php">Logout</a>
    </div>
  </nav>
  <main style="padding-top: 150px;">
    <div class="container">
      <div class="change-password-container">
        <h2 style="color: #000000;">Change Password</h2>
        <p class="subtitle">Enter your current and new password details</p>
        <form method="post">
          <div class="input-group">
            <label for="old_password">Old Password</label>
            <input type="password" id="old_password" name="old_password" required>
          </div>

          <div class="input-group">
            <label for="new_password">New Password</label>
            <input type="password" id="new_password" name="new_password" required>
          </div>

          <div class="input-group">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
          </div>

          <button type="submit" name="submit" style="background: #800000; box-shadow: 0 4px 15px rgba(128, 0, 0, 0.2); border: 1px solid #800000;">Update Password</button>
        </form>
        <div class="message">
          <?php echo $message; ?>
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
