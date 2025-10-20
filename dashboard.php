<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];

// Database Connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "employee_management";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

// Fetch employees data based on role
if ($user['role'] == 'Admin' || $user['role'] == 'HR') {
    $result = $conn->query("SELECT * FROM employees ORDER BY id ASC");
} elseif ($user['role'] == 'Manager') {
    $result = $conn->query("SELECT * FROM employees WHERE role!='Admin' ORDER BY id ASC");
} else {
    $email = $user['email'];
    $result = $conn->query("SELECT * FROM employees WHERE email='$email'");
}

// Logout
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Employee Management System</title>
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
        .logout-btn {
            background: red;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
        }
        .logout-btn:hover { background: darkred; }

        .menu {
            background: #00509e;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            padding: 10px;
        }
        .menu a { text-decoration: none; }
        .menu button {
            background: white;
            border: none;
            color: #003366;
            padding: 10px 18px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }
        .menu button:hover { background: #003366; color: white; }

        .container {
            width: 95%;
            max-width: 1200px;
            margin: 30px auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0,0,0,0.2);
        }
        h2 { color: #003366; text-align: center; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 12px;
            text-align: center;
        }
        th { background: #003366; color: white; }
        tr:nth-child(even) { background: #f2f2f2; }
        .info { text-align: center; color: #333; margin-top: 15px; }
        .footer {
            background: #003366;
            color: white;
            text-align: center;
            padding: 10px;
            position: fixed;
            width: 100%;
            bottom: 0;
        }
        @media (max-width: 768px) {
            .menu { flex-direction: column; align-items: center; }
            .menu button { width: 90%; }
        }
    </style>
</head>
<body>

<div class="header">
    <h1>Employee Dashboard</h1>
    <form method="POST" style="margin:0;">
        <input type="submit" name="logout" value="Logout" class="logout-btn">
    </form>
</div>

<!-- Menu Buttons -->
<div class="menu">
    <a href="details_update.php"><button>Details Update</button></a>

    <?php if ($user['role'] == 'Admin' || $user['role'] == 'HR'): ?>
        <a href="user_approval.php"><button>User Registration Approve</button></a>
        <a href="attendance_upload.php"><button>Attendance Upload</button></a>
        <a href="attendance_view.php"><button>Attendance View</button></a>
        <a href="salary_update.php"><button>Salary Update</button></a>
        <a href="salary_view.php"><button>Salary View</button></a>
        <a href="leave_apply.php"><button>Leave Apply</button></a>
        <a href="leave_view.php"><button>Leave View</button></a>
    <?php elseif ($user['role'] == 'Manager'): ?>
        <a href="attendance_upload.php"><button>Attendance Upload</button></a>
        <a href="attendance_view.php"><button>Attendance View</button></a>
        <a href="salary_view.php"><button>Salary View</button></a>
        <a href="leave_apply.php"><button>Leave Apply</button></a>
        <a href="leave_view.php"><button>Leave View</button></a>
    <?php else: ?>
        <a href="attendance_view.php"><button>Attendance View</button></a>
        <a href="salary_view.php"><button>Salary View</button></a>
        <a href="leave_apply.php"><button>Leave Apply</button></a>
        <a href="leave_view.php"><button>Leave View</button></a>
    <?php endif; ?>
</div>

<div class="container">
    <h2>Welcome, <?php echo htmlspecialchars($user['name']); ?> (<?php echo $user['role']; ?>)</h2>

    <?php if ($user['role'] == 'Admin' || $user['role'] == 'HR'): ?>
        <p class="info">You have full access to view and manage all employee records.</p>
    <?php elseif ($user['role'] == 'Manager'): ?>
        <p class="info">You can view and manage employee records except Admins.</p>
    <?php else: ?>
        <p class="info">You can view your own records and limited access features.</p>
    <?php endif; ?>

    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Department</th>
            <th>Designation</th>
            <th>Role</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo $row['id']; ?></td>
            <td><?php echo htmlspecialchars($row['name']); ?></td>
            <td><?php echo htmlspecialchars($row['email']); ?></td>
            <td><?php echo htmlspecialchars($row['department']); ?></td>
            <td><?php echo htmlspecialchars($row['designation']); ?></td>
            <td><?php echo htmlspecialchars($row['role']); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<div class="footer">
    <p>&copy; <?php echo date("Y"); ?> Employee Management System</p>
</div>

</body>
</html>
