<?php
session_start();
include('database_config.php');

// feedback variables
$error = "";
$success = "";

// keep what user typed
$first_name = $_POST['first_name'] ?? '';
$last_name = $_POST['last_name'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$department_selected = $_POST['department'] ?? '';
$position_selected = $_POST['position'] ?? '';
$role_selected = $_POST['role'] ?? '';
$username_input = $_POST['username'] ?? '';
$password_input = $_POST['password'] ?? '';

/* -------------------- LOGIN -------------------- */
if (isset($_POST['login'])) {
    $username = trim(strtolower($_POST['username']));
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        $query = "SELECT u.*, d.name AS department_name FROM users u LEFT JOIN departments d ON u.department_id = d.id WHERE u.username = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();

            // 🔧 just to check what’s in DB (for testing only)
            // echo "<pre>"; var_dump($user['password']); echo "</pre>";

            // 🔧 check if password in DB looks hashed or plain
            if (password_get_info($user['password'])['algo'] === 0) {
                // not hashed → user registered before we added hashing
                // so we check plain match, then re-hash it for future logins
                if ($password === $user['password']) {
                    $new_hash = password_hash($password, PASSWORD_DEFAULT);
                    $update = $conn->prepare("UPDATE users SET password=? WHERE username=?");
                    $update->bind_param("ss", $new_hash, $username);
                    $update->execute();
                } else {
                    $error = "Incorrect password.";
                }
            }

            // 🔧 now check password using password_verify
            if (password_verify($password, $user['password'])) {
                // login ok → save session info
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'] ?: 'employee'; // Default to employee if role is empty
                $_SESSION['department'] = $user['department_name']; // Store department name for display

                // redirect based on role
                if ($user['role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                    exit();
                } else {
                    header("Location: employee_dashboard.php");
                    exit();
                }
            } else {
                if (empty($error)) {
                    $error = "Incorrect password.";
                }
            }
        } else {
            $error = "User not found.";
        }
    } else {
        $error = "Please fill in all fields.";
    }
}

/* -------------------- REGISTER -------------------- */
if (isset($_POST['register'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    $department_selected = trim($_POST['department']);
    $position_selected = trim($_POST['position']);
    $selected_role = trim($_POST['role'] ?? 'employee');

    if ($selected_role === 'admin') {
        $new_username = strtolower($first_name . '_admin');
    } else {
        $new_username = strtolower($first_name . '_' . $last_name);
    }

    if (!empty($first_name) && !empty($last_name) && !empty($new_password) &&
        !empty($confirm_password) && !empty($department_selected) &&
        !empty($position_selected) && !empty($selected_role)) {

        if ($new_password === $confirm_password) {
            $check_query = "SELECT * FROM users WHERE username = ?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param("s", $new_username);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($check_result->num_rows === 0) {
                // 🔧 hash password before saving (for secure login later)
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                // Get department_id
                $dept_query = "SELECT id FROM departments WHERE name = ?";
                $dept_stmt = $conn->prepare($dept_query);
                $dept_stmt->bind_param("s", $department_selected);
                $dept_stmt->execute();
                $dept_result = $dept_stmt->get_result();
                $dept_row = $dept_result->fetch_assoc();
                $department_id = $dept_row['id'];

                // Insert or get position_id
                $pos_query = "SELECT id FROM positions WHERE name = ?";
                $pos_stmt = $conn->prepare($pos_query);
                $pos_stmt->bind_param("s", $position_selected);
                $pos_stmt->execute();
                $pos_result = $pos_stmt->get_result();
                if ($pos_result->num_rows > 0) {
                    $pos_row = $pos_result->fetch_assoc();
                    $position_id = $pos_row['id'];
                } else {
                    // Insert new position
                    $insert_pos = "INSERT INTO positions (name, department_id) VALUES (?, ?)";
                    $pos_insert_stmt = $conn->prepare($insert_pos);
                    $pos_insert_stmt->bind_param("si", $position_selected, $department_id);
                    $pos_insert_stmt->execute();
                    $position_id = $conn->insert_id;
                }

                $insert_query = "INSERT INTO users (username, password, role, department_id, status) VALUES (?, ?, ?, ?, 'Active')";
                $insert_stmt = $conn->prepare($insert_query);
                $insert_stmt->bind_param("ssis", $new_username, $hashed_password, $selected_role, $department_id);

                if ($insert_stmt->execute()) {
                    // 🔧 also insert into employees table for record
                    $emp_stmt = $conn->prepare("INSERT INTO employees (first_name, last_name, department_id, position_id, status, role) VALUES (?, ?, ?, ?, 'Active', ?)");
                    $emp_stmt->bind_param("ssiis", $first_name, $last_name, $department_id, $position_id, $selected_role);
                    $emp_stmt->execute();

                    // auto-login after register
                    $_SESSION['username'] = $new_username;
                    $_SESSION['role'] = $selected_role;
                    $_SESSION['department'] = $department_selected;

                    if ($selected_role === 'admin') {
                        header("Location: admin_dashboard.php");
                    } else {
                        header("Location: employee_dashboard.php");
                    }
                    exit();
                } else {
                    $error = "Registration failed. Try again.";
                }
            } else {
                $error = "Username already exists.";
            }
        } else {
            $error = "Passwords do not match.";
        }
    } else {
        $error = "Please fill in all fields.";
    }
}

/* -------------------- GET DEPARTMENTS -------------------- */
$departments_result = $conn->query("SELECT name FROM departments ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login - Employee Clearance Exit</title>
  <link rel="stylesheet" href="base.css">
  <link rel="stylesheet" href="login.css">
</head>
<body>
  <div class="container">
    <div class="left-panel">
      <div class="logo">WELCOME</div>
      <p>Welcome to the Employee Clearance Exit System. Please log in or register to continue.</p>
      <div class="wave"></div>
    </div>

    <div class="right-panel">
      <?php if (isset($_GET['action']) && $_GET['action'] == 'register'): ?>
        <div class="register-container">
          <h2>Register</h2>
          <p class="subtitle">Create your account to get started.</p>

          <form method="post">
            <div class="input-group">
              <label for="first_name">First Name</label>
              <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($first_name) ?>" required>
            </div>

            <div class="input-group">
              <label for="last_name">Last Name</label>
              <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($last_name) ?>" required>
            </div>

            <div class="input-group">
              <label for="new_password">Password</label>
              <input type="password" id="new_password" name="new_password" required>
            </div>

            <div class="input-group">
              <label for="confirm_password">Confirm Password</label>
              <input type="password" id="confirm_password" name="confirm_password" required>
            </div>

            <div class="input-group">
              <label for="role">Role</label>
              <select id="role" name="role" required>
                <option value="">-- Select Role --</option>
                <option value="employee" <?= ($role_selected == 'employee') ? 'selected' : '' ?>>Employee</option>
                <option value="admin" <?= ($role_selected == 'admin') ? 'selected' : '' ?>>Admin</option>
              </select>
            </div>

            <div class="input-group">
              <label for="position">Position</label>
              <input type="text" id="position" name="position" list="positions" value="<?= htmlspecialchars($position_selected) ?>" placeholder="e.g., Software Engineer" required>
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
                <option value="">-- Select Department --</option>
                <?php while ($dept = $departments_result->fetch_assoc()): ?>
                  <option value="<?= htmlspecialchars($dept['name']) ?>" <?= ($department_selected == $dept['name']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($dept['name']) ?>
                  </option>
                <?php endwhile; ?>
              </select>
            </div>

            <button type="submit" name="register">REGISTER</button>
          </form>

          <div class="links">
            <span>Already have an account? <a href="login.php" class="login-link">Login</a></span>
          </div>
        </div>
      <?php else: ?>
        <div class="login-container">
          <h2>Login</h2>
          <p class="subtitle">Employee Clearance Exit</p>

          <form method="post">
            <div class="input-group">
              <label for="username">Username (firstname_lastname)</label>
              <input type="text" id="username" name="username" value="<?= htmlspecialchars($username_input) ?>" required>
            </div>

            <div class="input-group">
              <label for="password">Password</label>
              <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" name="login">LOGIN</button>
          </form>

          <div class="links">
            <span>New User? <a href="login.php?action=register" class="signup-link">Register</a></span>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($error)): ?>
    <div class="message error-msg"><?= $error ?></div>
  <?php elseif (!empty($success)): ?>
    <div class="message success-msg"><?= $success ?></div>
  <?php endif; ?>
</body>
</html>
