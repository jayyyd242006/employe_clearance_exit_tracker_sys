CREATE DATABASE employee_tracker_db;
USE employee_tracker_db;

CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE positions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    department_id INT DEFAULT NULL,
    CONSTRAINT fk_positions_department
        FOREIGN KEY (department_id)
        REFERENCES departments(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'employee') NOT NULL,
    department_id INT NOT NULL,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    email VARCHAR(255) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    theme ENUM('light', 'dark') DEFAULT 'light',
    notifications BOOLEAN DEFAULT TRUE,
    session_timeout INT DEFAULT 30,
    CONSTRAINT fk_users_department
        FOREIGN KEY (department_id)
        REFERENCES departments(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    department_id INT NOT NULL,
    position_id INT NOT NULL,
    status ENUM('Active', 'Cleared') DEFAULT 'Active',
    role ENUM('admin', 'employee') DEFAULT 'employee',
    CONSTRAINT fk_employees_department
        FOREIGN KEY (department_id)
        REFERENCES departments(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_employees_position
        FOREIGN KEY (position_id)
        REFERENCES positions(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE exit_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    reason TEXT,
    request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    CONSTRAINT fk_exitrequests_employee
        FOREIGN KEY (employee_id)
        REFERENCES employees(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    status ENUM('read', 'unread') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO departments (name) VALUES
('IT'),
('HR'),
('Finance'),
('Marketing'),
('Operations');

INSERT INTO positions (name, department_id) VALUES
('Software Engineer', (SELECT id FROM departments WHERE name = 'IT')),
('HR Manager', (SELECT id FROM departments WHERE name = 'HR')),
('Accountant', (SELECT id FROM departments WHERE name = 'Finance')),
('Marketing Specialist', (SELECT id FROM departments WHERE name = 'Marketing')),
('Operations Manager', (SELECT id FROM departments WHERE name = 'Operations')),
('Developer', (SELECT id FROM departments WHERE name = 'IT')),
('Analyst', (SELECT id FROM departments WHERE name = 'Finance'));

INSERT INTO users (username, password, role, department_id)
VALUES ('admin_admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',
(SELECT id FROM departments WHERE name = 'IT'));

INSERT INTO employees (first_name, last_name, department_id, position_id, status, role)
VALUES ('John', 'Doe',
(SELECT id FROM departments WHERE name = 'IT'),
(SELECT id FROM positions WHERE name = 'Software Engineer'),
'Active', 'employee');
