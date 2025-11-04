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

$page_title = 'Edit Employee';
include('database_config.php');

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php");
  exit();
}

$id = $_GET['id'];
$result = mysqli_query($conn, "SELECT * FROM employees WHERE id=$id");
$row = mysqli_fetch_assoc($result);

if (isset($_POST['update'])) {
  $fname = $_POST['first_name'];
  $lname = $_POST['last_name'];
  $dept = $_POST['department'];
  $status = $_POST['status'];
  $role = $_POST['role'];

  // Update employees table (removed position)
  $update_emp = "UPDATE employees SET first_name=?, last_name=?, department=?, status=?, role=? WHERE id=?";
  $stmt_emp = $conn->prepare($update_emp);
  $stmt_emp->bind_param("sssssi", $fname, $lname, $dept, $status, $role, $id);
  $stmt_emp->execute();

  // Update users table role (construct username as first_name_role)
  $username = strtolower($fname) . "_" . $role;
  $check_user = $conn->prepare("SELECT id FROM users WHERE username=?");
  $check_user->bind_param("s", $username);
  $check_user->execute();
  $check_result = $check_user->get_result();
  if ($check_result->num_rows > 0) {
    $update_user = "UPDATE users SET role=?, department=? WHERE username=?";
    $stmt_user = $conn->prepare($update_user);
    $stmt_user->bind_param("sss", $role, $dept, $username);
    $stmt_user->execute();
  }

  header("Location: employees.php");
  exit();
}
?>

<div class="container">
  <div class="left-panel">
    </div>
  <div class="right-panel">
    <div class="edit-employee-container">
      <h2>Edit Employee</h2>
      <p class="subtitle">Update employee information below</p>
      <form method="post">
        <div class="input-group">
          <label for="first_name">First Name</label>
          <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($row['first_name']); ?>" required>
        </div>

        <div class="input-group">
          <label for="last_name">Last Name</label>
          <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($row['last_name']); ?>" required>
        </div>

        <div class="input-group">
          <label for="department">Department</label>
          <select id="department" name="department" required>
            <option value="IT" <?php if($row['department']=='IT') echo 'selected'; ?>>IT</option>
            <option value="Finance" <?php if($row['department']=='Finance') echo 'selected'; ?>>Finance</option>
            <option value="HR" <?php if($row['department']=='HR') echo 'selected'; ?>>HR</option>
            <option value="Administration" <?php if($row['department']=='Administration') echo 'selected'; ?>>Administration</option>
          </select>
        </div>

        <div class="input-group">
          <label for="status">Status</label>
          <input type="text" id="status" name="status" value="<?php echo htmlspecialchars($row['status']); ?>" required>
        </div>

        <div class="input-group">
          <label for="role">Role</label>
          <select id="role" name="role" required>
            <option value="employee" <?php if($row['role']=='employee') echo 'selected'; ?>>Employee</option>
            <option value="admin" <?php if($row['role']=='admin') echo 'selected'; ?>>Admin</option>
          </select>
        </div>

        <button type="submit" name="update">Update Employee</button>
      </form>
      <div class="links">
        <a href="employees.php" class="back-link">← Back to Employee List</a>
      </div>
    </div>
  </div>
</div>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="base.css">
  <link rel="stylesheet" href="header.css">
  <link rel="stylesheet" href="edit_employee.css">
  <title><?php echo isset($page_title) ? $page_title : 'Employee Clearance Exit'; ?></title>
  <script>
    let lastScrollTop = 0;
    const nav = document.querySelector('.nav');

    window.addEventListener('scroll', function() {
      const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
      if (scrollTop > lastScrollTop) {
        nav.classList.add('hidden');
      } else {
        nav.classList.remove('hidden');
      }
      lastScrollTop = scrollTop <= 0 ? 0 : scrollTop;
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
  <main style="padding-top: 150px;"></main>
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
