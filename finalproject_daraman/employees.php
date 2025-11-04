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

$page_title = 'Employees';
include('database_config.php');

if ($_SESSION['role'] != 'admin') {
  header("Location: exit_request.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="base.css">
  <link rel="stylesheet" href="header.css">
  <link rel="stylesheet" href="employees.css">
  <title><?php echo isset($page_title) ? $page_title : 'Employee Clearance Exit'; ?></title>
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
      <h1 class="animated-header" style="color: #000000;">Employee List</h1>
      <p class="subtitle">Manage and view all employees in the system</p>

      <div class="table-container">
        <table>
          <tr>
            <th>Name</th><th>Department</th><th>Status</th><th>Action</th>
          </tr>

          <?php
          $query = "SELECT e.*, d.name AS department_name FROM employees e LEFT JOIN departments d ON e.department_id = d.id";
          $stmt = $conn->prepare($query);
          $stmt->execute();
          $result = $stmt->get_result();
          while ($row = $result->fetch_assoc()) {
            echo "<tr>
              <td>{$row['first_name']} {$row['last_name']}</td>
              <td>{$row['department_name']}</td>
              <td>{$row['status']}</td>
              <td class='action-buttons'>
                <a href='edit_employee.php?id={$row['id']}' class='btn'>Edit</a>
                <a href='delete_employee.php?id={$row['id']}' class='btn' onclick=\"return confirm('Are you sure you want to delete this employee?');\">Delete</a>
              </td>
            </tr>";
          }
          ?>
        </table>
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
