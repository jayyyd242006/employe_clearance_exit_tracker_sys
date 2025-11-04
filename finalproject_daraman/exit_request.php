<?php
include('database_config.php');
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

if (!isset($_SESSION['username'])) {
  header("Location: login.php");
  exit();
}

$username = $_SESSION['username'];
$role = $_SESSION['role'];

$page_title = 'Exit Request';

// Redirect admins
if ($role != 'employee') {
  header("Location: admin_dashboard.php");
  exit();
}

// Fetch employee ID based on logged-in username
$user_query = "SELECT department_id FROM users WHERE username = ?";
$stmt_user = $conn->prepare($user_query);
$stmt_user->bind_param("s", $username);
$stmt_user->execute();
$user_result = $stmt_user->get_result();
$user_data = $user_result->fetch_assoc();

$employee_id = null;
if ($user_data) {
  $department_id = $user_data['department_id'];

  // Extract first name from username (assuming format: firstname_employee)
  $name_parts = explode("_", $username);
  if (str_ends_with($username, "_employee")) {
    array_pop($name_parts);
  }
  $first_name = ucfirst(strtolower($name_parts[0]));

  // Query to find employee by first name and department_id
  $emp_query = "SELECT id FROM employees WHERE LOWER(first_name) = LOWER(?) AND department_id = ?";
  $stmt = $conn->prepare($emp_query);
  $stmt->bind_param("si", $first_name, $department_id);
  $stmt->execute();
  $emp_result = $stmt->get_result();
  $emp_data = $emp_result->fetch_assoc();
  $employee_id = $emp_data ? $emp_data['id'] : null;
}

$message = "";

// Handle form submission
if (isset($_POST['submit'])) {
  $reason = trim($_POST['reason']);

  if ($employee_id) {
    $check_pending = $conn->prepare("SELECT * FROM exit_requests WHERE employee_id = ? AND status = 'Pending'");
    $check_pending->bind_param("i", $employee_id);
    $check_pending->execute();
    $pending_result = $check_pending->get_result();

    if ($pending_result->num_rows > 0) {
      $message = "<p class='warning'>You already have a pending exit request. Please wait for approval.</p>";
    } else {
      $insert = $conn->prepare("INSERT INTO exit_requests (employee_id, reason) VALUES (?, ?)");
      $insert->bind_param("is", $employee_id, $reason);

      if ($insert->execute()) {
        $message = "<p class='success'>Exit request submitted successfully!</p>";
      } else {
        $message = "<p class='error'>Error submitting request. Please try again.</p>";
      }
    }
  } else {
    $message = "<p class='error'>Error: Unable to find your employee record.</p>";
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
  <link rel="stylesheet" href="exit_request.css">
  <title><?php echo htmlspecialchars($page_title); ?></title>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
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
    });
  </script>
</head>

<body>
  <!-- Navigation -->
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
        <a href="exit_request.php" class="active">Exit Request</a>
      <?php endif; ?>
      <div class="dropdown">
        <a href="#">Settings</a>
        <div class="dropdown-content">
          <a href="change_password.php">Change Password</a>
        </div>
      </div>
      <a href="logout.php">Logout</a>
    </div>
  </nav>

  <!-- Main Content -->
  <main style="padding-top: 150px;">
    <div class="container">
      <h1 class="animated-header">Submit Exit Request</h1>
      <p><strong>Date:</strong> <?php echo date("F j, Y"); ?></p>
      <p class="note"><b>Note:</b> Please provide a clear and honest reason for your exit. Your request will be reviewed by the admins before approval.</p>

      <?php if (!empty($message)) : ?>
        <div class="alert-message">
          <?= $message ?>
       </div>
      <?php endif; ?>
      
      <form method="post" class="exit-form">
        <label for="reason">Reason for Exit:</label>
        <textarea id="reason" name="reason" rows="4" cols="40" required></textarea>
        <button type="submit" name="submit" onclick="return confirm('Are you sure you want to submit this exit request?');">Submit Request</button>
      </form>

      <h2>Your Previous Exit Requests</h2>
      <table class="exit-requests-table">
        <thead>
          <tr>
            <th>Reason</th>
            <th>Date Submitted</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php
          if ($employee_id) {
            $req_stmt = $conn->prepare("SELECT reason, request_date, status FROM exit_requests WHERE employee_id = ? ORDER BY id DESC");
            $req_stmt->bind_param("i", $employee_id);
            $req_stmt->execute();
            $req_result = $req_stmt->get_result();

            if ($req_result->num_rows > 0) {
              while ($row = $req_result->fetch_assoc()) {
                $statusColor = $row['status'] === 'Approved' ? 'limegreen' :
                               ($row['status'] === 'Rejected' ? 'red' : 'gold');
                echo "<tr>
                        <td>" . htmlspecialchars($row['reason']) . "</td>
                        <td>" . htmlspecialchars($row['request_date']) . "</td>
                        <td style='color: $statusColor; font-weight: bold;'>" . htmlspecialchars($row['status']) . "</td>
                      </tr>";
              }
            } else {
              echo "<tr><td colspan='3'>No exit requests found.</td></tr>";
            }
          } else {
            echo "<tr><td colspan='3'>Unable to retrieve employee ID.</td></tr>";
          }
          ?>
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>
