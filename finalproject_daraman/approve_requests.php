<?php
include('database_config.php');

$id = $_GET['id'];
mysqli_query($conn, "UPDATE exit_requests SET status='Approved' WHERE id=$id");
echo "Request approved!";
?>
<br><a href="view_requests.php">Back</a>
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
