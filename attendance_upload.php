<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];

$servername = "localhost";
$username = "root";
$password = "";
$database = "employee_management";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) die("Connection Failed: " . $conn->connect_error);

// Handle Attendance Upload
$success = $error = "";
if (isset($_POST['save_attendance'])) {
    $date = $_POST['date'];
    foreach ($_POST['status'] as $email => $status) {
        $check = $conn->query("SELECT * FROM attendance WHERE email='$email' AND date='$date'");
        if ($check && $check->num_rows == 0) {
            $stmt = $conn->prepare("INSERT INTO attendance (email, date, status, uploaded_by) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $email, $date, $status, $user['email']);
            $stmt->execute();
            $stmt->close();
        }
    }
    $success = "Attendance saved successfully!";
}

// Fetch employees based on role
if ($user['role'] == 'Admin') {
    $employees = $conn->query("SELECT * FROM employees ORDER BY name ASC");
} else {
    $employees = $conn->query("SELECT * FROM employees WHERE role!='Admin' ORDER BY name ASC");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Mark Attendance</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(to bottom, #4facfe, #00f2fe);
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            min-height: 100vh;
            align-items: center;
        }
        .attendance-card {
            background: #0d1b2a;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.4);
            width: 600px;
            color: white;
            animation: fadeIn 0.8s ease forwards;
        }
        @keyframes fadeIn {
            from {opacity:0; transform: translateY(-30px);}
            to {opacity:1; transform: translateY(0);}
        }
        h2 {
            text-align: center;
            color: #00ffff;
            margin-bottom: 20px;
        }
        label { font-weight: bold; }
        input[type="date"] {
            padding: 8px;
            border-radius: 6px;
            border: none;
            margin-bottom: 20px;
        }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { padding: 12px; text-align: center; border-bottom: 1px solid #00ffff33; }
        th { color: #00ffff; }
        select {
            padding: 6px;
            border-radius: 6px;
            border: none;
        }
        .btn {
            padding: 12px 20px;
            margin: 5px 0;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }
        .btn-save { background: #00ffff; color: #0d1b2a; }
        .btn-save:hover { background: #00d6d6; }
        .btn-back { background: #00d6d6; color: #0d1b2a; }
        .btn-back:hover { background: #00bfbf; }
        .success { color: #00ff00; text-align: center; margin-bottom: 15px; }
        .error { color: #ff3333; text-align: center; margin-bottom: 15px; }
    </style>
</head>
<body>

<div class="attendance-card">
    <h2>Mark Attendance</h2>

    <?php if($success) echo "<p class='success'>$success</p>"; ?>
    <?php if($error) echo "<p class='error'>$error</p>"; ?>

    <form method="POST">
        <label>Select Date: </label>
        <input type="date" name="date" required value="<?php echo date('Y-m-d'); ?>">

        <table>
            <tr>
                <th>User Name</th>
                <th>Status</th>
            </tr>
            <?php while($row = $employees->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td>
                    <select name="status[<?php echo $row['email']; ?>]" required>
                        <option value="Present">Present</option>
                        <option value="Absent">Absent</option>
                        <option value="Leave">Leave</option>
                    </select>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>

        <button type="submit" name="save_attendance" class="btn btn-save">Save Attendance</button>
        <a href="dashboard.php" class="btn btn-back">Back to Dashboard</a>
    </form>
</div>

</body>
</html>
