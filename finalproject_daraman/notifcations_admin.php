<?php
session_start();
include('database_config.php');

if ($_SESSION['role'] !== 'admin') {
  header("Location: login.php");
  exit();
}

// Mark all as read
$conn->query("UPDATE notifications SET status='read' WHERE status='unread'");

// Fetch notifications
$result = $conn->query("SELECT * FROM notifications ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Notifications</title>
  <link rel="stylesheet" href="base.css">
  <link rel="stylesheet" href="dashboard.css">
</head>
<body>
  <div class="container">
    <h1 class="animated-header">Notifications</h1>
    <?php if ($result->num_rows > 0): ?>
      <ul class="notif-list">
        <?php while ($n = $result->fetch_assoc()): ?>
          <li class="<?= $n['status'] === 'unread' ? 'unread' : '' ?>">
            <p><?= htmlspecialchars($n['message']) ?></p>
            <small><?= $n['created_at'] ?></small>
          </li>
        <?php endwhile; ?>
      </ul>
    <?php else: ?>
      <p>No notifications available.</p>
    <?php endif; ?>
  </div>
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
