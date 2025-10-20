<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];

// Allow only Admin and HR
if ($user['role'] != 'Admin' && $user['role'] != 'HR') {
    echo "<h2 style='color:red;text-align:center;'>Access Denied! Only Admin and HR can access this page.</h2>";
    exit();
}

// Database Connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "employee_management";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

// Handle Actions
if (isset($_POST['approve'])) {
    $id = $_POST['id'];
    $conn->query("UPDATE employees SET status='Approved' WHERE id='$id'");
} elseif (isset($_POST['disapprove'])) {
    $id = $_POST['id'];
    $conn->query("UPDATE employees SET status='Pending' WHERE id='$id'");
} elseif (isset($_POST['delete'])) {
    $id = $_POST['id'];
    $conn->query("DELETE FROM employees WHERE id='$id'");
} elseif (isset($_POST['update'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $department = $_POST['department'];
    $designation = $_POST['designation'];
    $role = $_POST['role'];
    $conn->query("UPDATE employees SET name='$name', email='$email', department='$department', designation='$designation', role='$role' WHERE id='$id'");
}

// Fetch all employees
$result = $conn->query("SELECT * FROM employees ORDER BY id ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Approval - Employee Management System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #eef2f7;
            margin: 0;
            padding: 0;
        }
        .header {
            background: #003366;
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 { margin: 0; }
        .back-btn {
            background: #00509e;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            cursor: pointer;
        }
        .back-btn:hover { background: #002d5a; }

        .container {
            width: 90%;
            margin: 40px auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0,0,0,0.2);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: center;
        }
        th {
            background: #003366;
            color: white;
        }
        tr:nth-child(even) { background: #f9f9f9; }

        input[type="text"], input[type="email"] {
            width: 100%;
            padding: 5px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        select {
            padding: 5px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }

        .approve { background: #28a745; color: white; }
        .disapprove { background: #ffc107; color: black; }
        .delete { background: #dc3545; color: white; }
        .update { background: #007bff; color: white; }

        .approve:hover { background: #218838; }
        .disapprove:hover { background: #e0a800; }
        .delete:hover { background: #c82333; }
        .update:hover { background: #0069d9; }

        .footer {
            background: #003366;
            color: white;
            text-align: center;
            padding: 10px;
            position: fixed;
            width: 100%;
            bottom: 0;
        }
    </style>
</head>
<body>

<div class="header">
    <h1>User Approval Panel</h1>
    <button class="back-btn" onclick="window.location.href='dashboard.php'">⬅ Back to Dashboard</button>
</div>

<div class="container">
    <h2 style="text-align:center;color:#003366;">Manage Employee Accounts</h2>

    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Department</th>
            <th>Designation</th>
            <th>Role</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <form method="POST">
                <td><?php echo $row['id']; ?><input type="hidden" name="id" value="<?php echo $row['id']; ?>"></td>
                <td><input type="text" name="name" value="<?php echo htmlspecialchars($row['name']); ?>"></td>
                <td><input type="email" name="email" value="<?php echo htmlspecialchars($row['email']); ?>"></td>
                <td><input type="text" name="department" value="<?php echo htmlspecialchars($row['department']); ?>"></td>
                <td><input type="text" name="designation" value="<?php echo htmlspecialchars($row['designation']); ?>"></td>
                <td>
                    <select name="role">
                        <option <?php if($row['role']=='Admin') echo 'selected'; ?>>Admin</option>
                        <option <?php if($row['role']=='HR') echo 'selected'; ?>>HR</option>
                        <option <?php if($row['role']=='Manager') echo 'selected'; ?>>Manager</option>
                        <option <?php if($row['role']=='Employee') echo 'selected'; ?>>Employee</option>
                    </select>
                </td>
                <td><?php echo $row['status'] ?? 'Pending'; ?></td>
                <td>
                    <button type="submit" name="approve" class="action-btn approve">Approve</button>
                    <button type="submit" name="disapprove" class="action-btn disapprove">Disapprove</button>
                    <button type="submit" name="update" class="action-btn update">Edit</button>
                    <button type="submit" name="delete" class="action-btn delete" onclick="return confirm('Are you sure you want to delete this user?');">Delete</button>
                </td>
            </form>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<div class="footer">
    <p>&copy; <?php echo date("Y"); ?> Employee Management System</p>
</div>

</body>
</html>
