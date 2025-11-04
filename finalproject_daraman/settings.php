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

$page_title = 'Settings';
include('database_config.php');

$message = "";

// Fetch current user settings
$query = $conn->prepare("SELECT email, phone, theme, notifications, session_timeout FROM users WHERE username = ?");
if ($query === false) {
  die("Prepare failed: " . $conn->error);
}
$query->bind_param("s", $username);
$query->execute();
$result = $query->get_result();
$user_settings = $result->fetch_assoc();

// Change Password
if (isset($_POST['change_password'])) {
  $old_pass = trim($_POST['old_password']);
  $new_pass = trim($_POST['new_password']);
  $confirm_pass = trim($_POST['confirm_password']);

  // Fetch the stored hashed password
  $stmt_password = $conn->prepare("SELECT password FROM users WHERE username = ?");
  $stmt_password->bind_param("s", $username);
  $stmt_password->execute();
  $result = $stmt_password->get_result();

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

// Update Profile Settings
if (isset($_POST['update_profile'])) {
  $email = trim($_POST['email']);
  $phone = trim($_POST['phone']);

  $update = $conn->prepare("UPDATE users SET email = ?, phone = ? WHERE username = ?");
  $update->bind_param("sss", $email, $phone, $username);
  $update->execute();

  $message = "<p style='color:#86efac;'>Profile updated successfully!</p>";
}

// Update Preferences
if (isset($_POST['update_preferences'])) {
  $theme = $_POST['theme'];
  $notifications = isset($_POST['notifications']) ? 1 : 0;
  $session_timeout = intval($_POST['session_timeout']);

  $update = $conn->prepare("UPDATE users SET theme = ?, notifications = ?, session_timeout = ? WHERE username = ?");
  $update->bind_param("siis", $theme, $notifications, $session_timeout, $username);
  $update->execute();

  $message = "<p style='color:#86efac;'>Preferences updated successfully!</p>";
}

// Delete Account
if (isset($_POST['delete_account'])) {
  $delete = $conn->prepare("DELETE FROM users WHERE username = ?");
  $delete->bind_param("s", $username);
  $delete->execute();

  $message = "<p style='color:#86efac;'>Account deleted successfully!</p>";
  session_destroy();
  header("Refresh: 2; url=login.php");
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
  <style>
    <?php if (($user_settings['theme'] ?? 'light') == 'dark'): ?>
    body {
      background-color: #000000 !important;
    }
    <?php endif; ?>
  </style>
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
    <div class="container">
      <div class="change-password-container">
        <h2 style="color: #000000;">Settings</h2>
        <p class="subtitle">Manage your account settings</p>

        <!-- Profile Settings -->
        <h3>Profile Settings</h3>
        <form method="post">
          <div class="input-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_settings['email'] ?? ''); ?>">
          </div>
          <div class="input-group">
            <label for="phone">Phone</label>
            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user_settings['phone'] ?? ''); ?>">
          </div>
          <button type="submit" name="update_profile" style="background: #800000; box-shadow: 0 4px 15px rgba(128, 0, 0, 0.2); border: 1px solid #800000;">Update Profile</button>
        </form>

        <!-- Preferences -->
        <h3>Preferences</h3>
        <form method="post">
          <div class="input-group">
            <label for="theme">Theme</label>
            <select id="theme" name="theme">
              <option value="light" <?php echo ($user_settings['theme'] ?? 'light') == 'light' ? 'selected' : ''; ?>>Light</option>
              <option value="dark" <?php echo ($user_settings['theme'] ?? 'light') == 'dark' ? 'selected' : ''; ?>>Dark</option>
            </select>
          </div>
          <div class="input-group">
            <label for="notifications">
              <input type="checkbox" id="notifications" name="notifications" <?php echo ($user_settings['notifications'] ?? 1) ? 'checked' : ''; ?>> Enable Notifications
            </label>
          </div>
          <div class="input-group">
            <label for="session_timeout">Session Timeout (minutes)</label>
            <input type="number" id="session_timeout" name="session_timeout" min="5" max="120" value="<?php echo htmlspecialchars($user_settings['session_timeout'] ?? 30); ?>">
          </div>
          <button type="submit" name="update_preferences" style="background: #800000; box-shadow: 0 4px 15px rgba(128, 0, 0, 0.2); border: 1px solid #800000;">Update Preferences</button>
        </form>

        <!-- Change Password -->
        <h3>Change Password</h3>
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
          <button type="submit" name="change_password" style="background: #800000; box-shadow: 0 4px 15px rgba(128, 0, 0, 0.2); border: 1px solid #800000;">Update Password</button>
        </form>

        <!-- Account Settings -->
        <h3>Account Settings</h3>
        <form method="post" onsubmit="return confirm('Are you sure you want to delete your account? This action cannot be undone.');">
          <button type="submit" name="delete_account" style="background: #dc2626; box-shadow: 0 4px 15px rgba(220, 38, 38, 0.2); border: 1px solid #dc2626;">Delete Account</button>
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
