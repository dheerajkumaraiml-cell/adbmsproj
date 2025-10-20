<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];
$role = $user['role'];
$user_email = $user['email'];

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "employee_management";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

// Build query based on role
if ($role == "Admin") {
    // Admin sees all except other Admins
    $salary_query = "SELECT name, email, department, designation, role, salary FROM employees WHERE role!='Admin' ORDER BY role, name ASC";
} elseif ($role == "HR") {
    // HR sees self + Managers + Employees, not other HR or Admin
    $salary_query = "SELECT name, email, department, designation, role, salary 
                     FROM employees 
                     WHERE role='Manager' OR role='Employee' OR email='$user_email' 
                     ORDER BY role, name ASC";
} elseif ($role == "Manager") {
    // Manager sees self + Employees only
    $salary_query = "SELECT name, email, department, designation, role, salary 
                     FROM employees 
                     WHERE role='Employee' OR email='$user_email' 
                     ORDER BY name ASC";
} else {
    // Employee sees only self
    $salary_query = "SELECT name, email, department, designation, role, salary 
                     FROM employees 
                     WHERE email='$user_email'";
}

$result = $conn->query($salary_query);

if (!$result) {
    die("Query failed: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Salary View - Employee Management System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #e3e8f0;
            margin: 0;
            padding: 0;
        }
        .header {
            background: #003366;
            color: white;
            text-align: center;
            padding: 15px;
        }
        .container {
            width: 90%;
            max-width: 900px;
            background: white;
            margin: 40px auto;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0,0,0,0.2);
        }
        h2 { color: #003366; text-align: center; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 12px;
            text-align: center;
        }
        th { background: #003366; color: white; }
        tr:nth-child(even) { background: #f2f2f2; }
        .salary { color: #003366; font-weight: bold; }
        .footer {
            text-align: center;
            background: #003366;
            color: white;
            padding: 10px;
            position: fixed;
            bottom: 0;
            width: 100%;
        }

        /* Animation */
        .fade-row {
            opacity: 0;
            transform: translateY(20px);
            animation: slideIn 0.5s forwards;
        }
        @keyframes slideIn {
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<div class="header">
    <h1>Employee Salaries - <?php echo htmlspecialchars($role); ?></h1>
</div>

<div class="container">
    <h2>Salary Records</h2>

    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Department</th>
                <th>Designation</th>
                <th>Role</th>
                <th>Salary</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($result->num_rows > 0) {
                $delay = 0;
                while ($row = $result->fetch_assoc()) {
                    $salary_value = $row['salary'] ?? 0;
                    echo "<tr class='fade-row' style='animation-delay: {$delay}s'>
                            <td>".htmlspecialchars($row['name'])."</td>
                            <td>".htmlspecialchars($row['email'])."</td>
                            <td>".htmlspecialchars($row['department'])."</td>
                            <td>".htmlspecialchars($row['designation'])."</td>
                            <td>".htmlspecialchars($row['role'])."</td>
                            <td class='salary'>{$salary_value}</td>
                          </tr>";
                    $delay += 0.1; // stagger animation
                }
            } else {
                echo "<tr><td colspan='6'>No salary records found.</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<div class="footer">
    <p>&copy; <?php echo date("Y"); ?> Employee Management System</p>
</div>

</body>
</html>
