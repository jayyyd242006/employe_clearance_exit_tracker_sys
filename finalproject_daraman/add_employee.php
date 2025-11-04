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

$page_title = 'Add User';
include('database_config.php');

if ($_SESSION['role'] != 'admin') {
  header("Location: exit_request.php");
  exit();
}

if (isset($_POST['submit'])) {
  $fname = $_POST['first_name'];
  $lname = $_POST['last_name'];
  $role = $_POST['role'];
  $dept = $_POST['department'];
  $position = isset($_POST['position']) ? $_POST['position'] : '';

  // Create user account with default password
  $user_username = strtolower($fname) . "_" . $role;
  $default_password = password_hash("password123", PASSWORD_DEFAULT);

  $user_stmt = $conn->prepare("INSERT INTO users (username, password, role, department) VALUES (?, ?, ?, ?)");
  $user_stmt->bind_param("ssss", $user_username, $default_password, $role, $dept);

  if ($user_stmt->execute()) {
    // Only create employee record if role is employee
    if ($role === 'employee') {
      if (empty($position)) {
        echo "<p>Error: Position is required for employees.</p>";
      } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO employees (first_name, last_name, department, position, status, role) VALUES (?, ?, ?, ?, 'Active', 'employee')");
        mysqli_stmt_bind_param($stmt, "ssss", $fname, $lname, $dept, $position);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
      }
    }
    // Success - message will be displayed at top of form
  } else {
    echo "<p>Error creating user account: " . $user_stmt->error . "</p>";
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
  <link rel="stylesheet" href="add_employee.css">
  <title><?php echo isset($page_title) ? $page_title : 'Employee Clearance Exit'; ?></title>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const roleSelect = document.getElementById('role');
      const positionGroup = document.getElementById('position-group');

      roleSelect.addEventListener('change', function() {
        if (this.value === 'employee') {
          positionGroup.style.display = 'block';
          document.getElementById('position').required = true;
        } else {
          positionGroup.style.display = 'none';
          document.getElementById('position').required = false;
        }
      });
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
      <div class="left-panel">
        <div class="logo"></div>
        <div class="wave"></div>
      </div>
      <div class="right-panel">
        <?php if (isset($_POST['submit'])): ?>
          <div class="success-message">
            <p>User added successfully!</p>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($fname . ' ' . $lname); ?></p>
            <p><strong>Role:</strong> <?php echo htmlspecialchars(ucfirst($role)); ?></p>
            <p><strong>Login Username:</strong> <?php echo htmlspecialchars($user_username); ?></p>
            <p><strong>Default Password:</strong> password123</p>
          </div>
        <?php endif; ?>
        <div class="add-employee-container">
          <h2>Add User</h2>
          <p class="subtitle">Enter user information below</p>
          <form method="post">
            <div class="input-group">
              <label for="first_name">First Name</label>
              <input type="text" id="first_name" name="first_name" required>
            </div>

            <div class="input-group">
              <label for="last_name">Last Name</label>
              <input type="text" id="last_name" name="last_name" required>
            </div>

            <div class="input-group">
              <label for="role">Role</label>
              <select id="role" name="role" required>
                <option value="employee">Employee</option>
                <option value="admin">Admin</option>
              </select>
            </div>

            <div class="input-group" id="position-group" style="display: none;">
              <label for="position">Position</label>
              <input type="text" id="position" name="position" list="positions" placeholder="e.g., Software Engineer">
              <datalist id="positions">
                <option value="Software Engineer">
                <option value="Data Analyst">
                <option value="Project Manager">
                <option value="HR Specialist">
                <option value="Accountant">
                <option value="Marketing Coordinator">
                <option value="System Administrator">
                <option value="Business Analyst">
                <option value="Graphic Designer">
                <option value="Operations Manager">
              </datalist>
            </div>

            <div class="input-group">
              <label for="department">Department</label>
              <select id="department" name="department" required>
                <option value="IT">IT</option>
                <option value="Finance">Finance</option>
                <option value="HR">HR</option>
                <option value="Administration">Administration</option>
              </select>
            </div>

            <button type="submit" name="submit" style="background: #800000; box-shadow: 0 4px 15px rgba(128, 0, 0, 0.2); border: 1px solid #800000;">Add User</button>
          </form>

          <div class="links">
            <a href="admin_dashboard.php" class="back-link">← Back to Dashboard</a>
          </div>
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
