<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$database = "employee_management";
$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

// Fetch latest user data
$email = $user['email'];
$result = $conn->query("SELECT * FROM employees WHERE email='$email'");
$current = $result->fetch_assoc();

// Update details
if (isset($_POST['update'])) {
    $name = $_POST['name'];
    $department = $_POST['department'];
    $password = $_POST['password'];

    // If Admin, allow designation & role update
    if ($user['role'] == 'Admin') {
        $designation = $_POST['designation'];
        $role = $_POST['role'];
        $update = "UPDATE employees 
                   SET name='$name', department='$department', designation='$designation', role='$role', password='$password'
                   WHERE email='$email'";
    } else {
        // Non-admin cannot change designation & role
        $update = "UPDATE employees 
                   SET name='$name', department='$department', password='$password'
                   WHERE email='$email'";
    }

    if ($conn->query($update)) {
        $success = "Details updated successfully!";
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['department'] = $department;
        if ($user['role'] == 'Admin') {
            $_SESSION['user']['designation'] = $designation;
            $_SESSION['user']['role'] = $role;
        }
    } else {
        $error = "Error updating details: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Details - Employee Management System</title>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #1a73e8, #00bfa6);
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
            overflow: hidden;
        }

        .card {
            width: 400px;
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            padding: 30px;
            animation: fadeIn 1s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        h2 {
            text-align: center;
            color: #1a73e8;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-top: 12px;
            font-weight: bold;
            color: #333;
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin-top: 6px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 14px;
            transition: 0.3s;
        }

        input:focus, select:focus {
            border-color: #1a73e8;
            box-shadow: 0 0 8px rgba(26,115,232,0.3);
        }

        input[readonly], select[disabled] {
            background: #f0f0f0;
            color: #777;
            cursor: not-allowed;
        }

        button {
            width: 100%;
            background: #1a73e8;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.4s, transform 0.2s;
        }

        button:hover {
            background: #155ab6;
            transform: translateY(-3px);
        }

        .msg {
            text-align: center;
            font-weight: bold;
            margin-bottom: 15px;
            animation: fadeMsg 1s ease-in-out;
        }

        @keyframes fadeMsg {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }

        .success { color: green; }
        .error { color: red; }

        .back-btn {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #1a73e8;
            font-weight: bold;
            text-decoration: none;
            transition: color 0.3s;
        }

        .back-btn:hover {
            color: #155ab6;
        }

        .footer {
            position: absolute;
            bottom: 10px;
            color: white;
            font-size: 14px;
        }
    </style>
</head>
<body>

<div class="card">
    <h2>Update Your Details</h2>

    <?php 
    if (isset($success)) echo "<p class='msg success'>$success</p>"; 
    if (isset($error)) echo "<p class='msg error'>$error</p>"; 
    ?>

    <form method="POST">
        <label>Full Name:</label>
        <input type="text" name="name" value="<?php echo htmlspecialchars($current['name']); ?>" required>

        <label>Email (Read Only):</label>
        <input type="email" value="<?php echo htmlspecialchars($current['email']); ?>" readonly>

        <label>Department:</label>
        <input type="text" name="department" value="<?php echo htmlspecialchars($current['department']); ?>" required>

        <label>Designation:</label>
        <input type="text" name="designation" 
               value="<?php echo htmlspecialchars($current['designation']); ?>" 
               <?php if($user['role'] != 'Admin') echo 'readonly'; ?>>

        <label>Role:</label>
        <select name="role" <?php if($user['role'] != 'Admin') echo 'disabled'; ?>>
            <option value="Admin" <?php if($current['role']=='Admin') echo 'selected'; ?>>Admin</option>
            <option value="HR" <?php if($current['role']=='HR') echo 'selected'; ?>>HR</option>
            <option value="Manager" <?php if($current['role']=='Manager') echo 'selected'; ?>>Manager</option>
            <option value="Employee" <?php if($current['role']=='Employee') echo 'selected'; ?>>Employee</option>
        </select>

        <label>Password:</label>
        <input type="password" name="password" value="<?php echo htmlspecialchars($current['password']); ?>" required>

        <button type="submit" name="update">Update Details</button>
    </form>

    <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
</div>

<div class="footer">
    &copy; <?php echo date("Y"); ?> Employee Management System
</div>

</body>
</html>
