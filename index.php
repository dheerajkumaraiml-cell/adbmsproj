<?php
session_start();

// ---------------------------
// Database Connection
// ---------------------------
$servername = "localhost";
$username = "root";
$password = "";
$database = "employee_management";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

// ---------------------------
// Handle Registration
// ---------------------------
if (isset($_POST['register'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $pass = $_POST['password'];
    $department = $_POST['department'];
    $designation = $_POST['designation'];
    $role = $_POST['role'];

    $check = $conn->query("SELECT * FROM employees WHERE email='$email'");
    if ($check->num_rows > 0) {
        $reg_error = "Email already registered!";
        $show = "register";
    } else {
        $insert = "INSERT INTO employees (name, email, password, department, designation, role)
                   VALUES ('$name', '$email', '$pass', '$department', '$designation', '$role')";
        if ($conn->query($insert)) {
            $reg_success = "Registration successful! Please login now.";
            $show = "login";
        } else {
            $reg_error = "Error: " . $conn->error;
            $show = "register";
        }
    }
}

// ---------------------------
// Handle Login
// ---------------------------
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $pass = $_POST['password'];

    $query = "SELECT * FROM employees WHERE email='$email' AND password='$pass'";
    $result = $conn->query($query);

    if ($result->num_rows > 0) {
        $_SESSION['user'] = $result->fetch_assoc();
        header("Location: dashboard.php");
        exit();
    } else {
        $login_error = "Invalid Email or Password!";
        $show = "login";
    }
}

// ---------------------------
// Decide which form to show
// ---------------------------
if (!isset($show)) $show = "login";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employee Management System</title>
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
            width: 400px;
            background: white;
            margin: 80px auto;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0,0,0,0.2);
        }
        h2 {
            color: #003366;
            text-align: center;
        }
        label {
            display: block;
            margin-top: 10px;
            font-weight: bold;
        }
        input, select {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
        input[type="submit"], button {
            background: #003366;
            color: white;
            border: none;
            padding: 10px;
            border-radius: 6px;
            margin-top: 15px;
            width: 100%;
            cursor: pointer;
        }
        input[type="submit"]:hover, button:hover {
            background: #001f4d;
        }
        .link-btn {
            background: #0066cc;
        }
        .link-btn:hover {
            background: #004d99;
        }
        .success {
            color: green;
            text-align: center;
        }
        .error {
            color: red;
            text-align: center;
        }
        .footer {
            text-align: center;
            background: #003366;
            color: white;
            padding: 10px;
            position: fixed;
            bottom: 0;
            width: 100%;
        }
    </style>
    <script>
        function showRegister() {
            document.getElementById("loginForm").style.display = "none";
            document.getElementById("registerForm").style.display = "block";
        }
        function showLogin() {
            document.getElementById("registerForm").style.display = "none";
            document.getElementById("loginForm").style.display = "block";
        }
    </script>
</head>
<body>

<div class="header">
    <h1>Employee Management System</h1>
</div>

<div class="container">

    <!-- LOGIN FORM -->
    <div id="loginForm" style="display: <?php echo ($show == 'login') ? 'block' : 'none'; ?>;">
        <h2>Login</h2>
        <?php if (isset($login_error)) echo "<p class='error'>$login_error</p>"; ?>
        <?php if (isset($reg_success)) echo "<p class='success'>$reg_success</p>"; ?>

        <form method="POST">
            <label>Email:</label>
            <input type="email" name="email" required>

            <label>Password:</label>
            <input type="password" name="password" required>

            <input type="submit" name="login" value="Login">
        </form>
        <button class="link-btn" onclick="showRegister()">Don't have an account? Register Here</button>
    </div>

    <!-- REGISTRATION FORM -->
    <div id="registerForm" style="display: <?php echo ($show == 'register') ? 'block' : 'none'; ?>;">
        <h2>Register</h2>
        <?php if (isset($reg_error)) echo "<p class='error'>$reg_error</p>"; ?>

        <form method="POST">
            <label>Full Name:</label>
            <input type="text" name="name" required>

            <label>Email:</label>
            <input type="email" name="email" required>

            <label>Password:</label>
            <input type="password" name="password" required>

            <label>Department:</label>
            <input type="text" name="department" placeholder="e.g. HR, IT" required>

            <label>Designation:</label>
            <input type="text" name="designation" placeholder="e.g. Manager, Staff" required>

            <label>Role:</label>
            <select name="role" required>
                <option value="">-- Select Role --</option>
                <option value="Admin">Admin</option>
                <option value="HR">HR</option>
                <option value="Manager">Manager</option>
                <option value="Employee">Employee</option>
            </select>

            <input type="submit" name="register" value="Register">
        </form>
        <button class="link-btn" onclick="showLogin()">Already have an account? Login Here</button>
    </div>
</div>

<div class="footer">
    <p>&copy; <?php echo date("Y"); ?> Employee Management System</p>
</div>

</body>
</html>
