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

$page_title = 'View Exit Requests';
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
  <link rel="stylesheet" href="view_requests.css">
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
    <div class="container">
      <h1 class="animated-header" style="color: #000000;">All Exit Requests</h1>

      <table>
        <tr>
          <th>Employee Name</th>
          <th>Reason</th>
          <th>Date Submitted</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
        <?php
        $result = mysqli_query($conn, "SELECT er.*, e.first_name, e.last_name FROM exit_requests er JOIN employees e ON er.employee_id = e.id");
        while ($row = mysqli_fetch_assoc($result)) {
          $employee_name = htmlspecialchars($row['first_name'] . ' ' . $row['last_name']);
          echo "
          <tr>
            <td>{$employee_name}</td>
            <td>{$row['reason']}</td>
            <td>{$row['request_date']}</td>
            <td>{$row['status']}</td>
            <td class='action-buttons'>";

            if ($row['status'] == 'Pending') {
              echo "
              <a class='btn' href='reject_request.php?id={$row['id']}'>Reject</a>
              <a class='btn' href='approve_request.php?id={$row['id']}'>Approve</a>";
            } else {
              echo "
              <a class='btn' href='delete_request.php?id={$row['id']}' onclick=\"return confirm('Are you sure you want to remove this request?');\">Remove</a>";
            }

          echo "</td>
          </tr>";
        }
        ?>
      </table>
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
