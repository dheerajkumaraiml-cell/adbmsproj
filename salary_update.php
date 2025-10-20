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

// ---------------------------
// Handle Salary Update
// ---------------------------
$update_success = $update_error = '';

if (isset($_POST['update_salary']) && ($role == "Admin" || $role == "HR")) {
    $email = $_POST['email'];
    $salary = $_POST['salary'];

    $update_query = "UPDATE employees SET salary='$salary' WHERE email='$email'";
    if ($conn->query($update_query)) {
        $update_success = "Salary updated successfully!";
    } else {
        $update_error = "Error: " . $conn->error;
    }
}

// ---------------------------
// Fetch employee salaries
// ---------------------------
if ($role == "Admin" || $role == "HR") {
    $salary_query = "SELECT name, email, department, designation, salary FROM employees ORDER BY name ASC";
} else {
    $salary_query = "SELECT name, email, department, designation, salary FROM employees WHERE email='$user_email'";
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
    <title>Salary Management - Employee Management System</title>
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
            max-width: 1000px;
            background: white;
            margin: 40px auto;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0,0,0,0.2);
        }
        h2 {
            color: #003366;
            text-align: center;
        }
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
        th {
            background: #003366;
            color: white;
        }
        tr:nth-child(even) {
            background: #f2f2f2;
        }
        input[type="number"] {
            width: 100px;
            padding: 6px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        input[type="submit"] {
            padding: 8px 12px;
            background: #003366;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        input[type="submit"]:hover {
            background: #001f4d;
        }
        .success { color: green; text-align: center; }
        .error { color: red; text-align: center; }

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
    <h1>Salary Management</h1>
</div>

<div class="container">
    <h2>Employee Salaries</h2>

    <?php
    if ($update_success) echo "<p class='success'>$update_success</p>";
    if ($update_error) echo "<p class='error'>$update_error</p>";
    ?>

    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Department</th>
                <th>Designation</th>
                <th>Salary</th>
                <?php if ($role == "Admin" || $role == "HR") echo "<th>Update</th>"; ?>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($result->num_rows > 0) {
                $delay = 0;
                while ($row = $result->fetch_assoc()) {
                    $salary_value = $row['salary'] ?? 0;
                    echo "<tr class='fade-row' style='animation-delay: {$delay}s'>
                            <td>{$row['name']}</td>
                            <td>{$row['email']}</td>
                            <td>{$row['department']}</td>
                            <td>{$row['designation']}</td>
                            <td>{$salary_value}</td>";
                    if ($role == "Admin" || $role == "HR") {
                        echo "<td>
                                <form method='POST' style='margin:0;'>
                                    <input type='hidden' name='email' value='{$row['email']}'>
                                    <input type='number' name='salary' value='{$salary_value}' required>
                                    <input type='submit' name='update_salary' value='Update'>
                                </form>
                              </td>";
                    }
                    echo "</tr>";
                    $delay += 0.1;
                }
            } else {
                echo "<tr><td colspan='6'>No employee records found.</td></tr>";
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
