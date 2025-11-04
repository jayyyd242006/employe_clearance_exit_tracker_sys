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

$page_title = 'Process Clearance';
include('database_config.php');

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php");
  exit();
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
  $id = (int)$_GET['id'];

  $stmt = $conn->prepare("UPDATE employees SET status='Cleared' WHERE id=?");
  $stmt->bind_param("i", $id);

  if ($stmt->execute()) {
    echo "Employee clearance processed successfully.";
  } else {
    echo "Error processing clearance.";
  }

  $stmt->close();
} else {
  echo "Invalid employee ID.";
}
?>
<br><a href="employees.php">Back</a>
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
