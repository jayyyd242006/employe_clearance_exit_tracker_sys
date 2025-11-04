<?php
include('database_config.php');

// Default admin credentials
$first_name = 'Admin';
$last_name = 'User';
$username = 'admin';
$password = 'Admin@123';
$role = 'admin';
$department = 'Administration';
$position = 'System Administrator';
$status = 'Active';

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// --- Insert into users table ---
$user_stmt = $conn->prepare("INSERT INTO users (username, password, role, department) VALUES (?, ?, ?, ?)");
$user_stmt->bind_param("ssss", $username, $hashed_password, $role, $department);

if ($user_stmt->execute()) {
    echo "✅ User account created for Admin.<br>";

    // --- Check and insert position if not exists ---
    $pos_check = $conn->prepare("SELECT * FROM positions WHERE LOWER(name) = LOWER(?)");
    $pos_check->bind_param("s", $position);
    $pos_check->execute();
    $pos_result = $pos_check->get_result();
    if ($pos_result->num_rows === 0) {
        $pos_insert = $conn->prepare("INSERT INTO positions (name) VALUES (?)");
        $pos_insert->bind_param("s", $position);
        $pos_insert->execute();
    }

    // --- Create employee record if not exists ---
    $emp_check = $conn->prepare("SELECT * FROM employees WHERE LOWER(first_name) = LOWER(?) AND LOWER(last_name) = LOWER(?)");
    $emp_check->bind_param("ss", $first_name, $last_name);
    $emp_check->execute();
    $emp_result = $emp_check->get_result();

    if ($emp_result->num_rows === 0) {
        $emp_stmt = $conn->prepare("INSERT INTO employees (first_name, last_name, department, position, status) VALUES (?, ?, ?, ?, ?)");
        $emp_stmt->bind_param("sssss", $first_name, $last_name, $department, $position, $status);
        $emp_stmt->execute();
        echo "✅ Employee record created for Admin.<br>";
    } else {
        echo "ℹ️ Employee record already exists.<br>";
    }

    echo "<br><strong>Login credentials:</strong><br>";
    echo "Username: <code>$username</code><br>";
    echo "Password: <code>$password</code><br>";
} else {
    echo "⚠️ Error creating admin account: " . $user_stmt->error;
}
?>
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
