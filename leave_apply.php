<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$user = $_SESSION['user'];
$user_email = $user['email'];

$servername = "localhost";
$username = "root";
$password = "";
$database = "employee_management";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

$message = "";
if (isset($_POST['apply_leave'])) {
    $leave_type = $_POST['leave_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $reason = $_POST['reason'];

    if (empty($leave_type) || empty($start_date) || empty($end_date) || empty($reason)) {
        $message = "<p style='color:red;'>All fields are required!</p>";
    } elseif ($start_date > $end_date) {
        $message = "<p style='color:red;'>Start date cannot be after end date!</p>";
    } else {
        $stmt = $conn->prepare("INSERT INTO leaves (employee_email, leave_type, start_date, end_date, reason, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
        if ($stmt === false) {
            die("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param("sssss", $user_email, $leave_type, $start_date, $end_date, $reason);
        if ($stmt->execute()) {
            $message = "<p style='color:green;'>Leave applied successfully!</p>";
        } else {
            $message = "<p style='color:red;'>Error applying leave: " . $stmt->error . "</p>";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Apply Leave</title>
<style>
body { font-family: Arial; background: #e3e8f0; margin: 0; padding: 0; }
.header { background: #003366; color: white; text-align: center; padding: 15px; }
.container { width: 400px; background: white; margin: 50px auto; padding: 25px; border-radius: 10px; box-shadow: 0px 4px 10px rgba(0,0,0,0.2); }
h2 { text-align: center; color: #003366; }
label { display: block; margin-top: 10px; font-weight: bold; }
input, select, textarea { width: 100%; padding: 10px; margin-top: 5px; border-radius: 6px; border: 1px solid #ccc; }
input[type="submit"] { background: #003366; color: white; border: none; padding: 10px; margin-top: 15px; width: 100%; cursor: pointer; border-radius: 6px; font-weight: bold; }
input[type="submit"]:hover { background: #001f4d; }
.message { text-align: center; margin-top: 10px; }
.back-btn { text-decoration: none; display: block; margin-top: 15px; text-align: center; color: #003366; font-weight: bold; }
.back-btn:hover { color: #001f4d; }
</style>
</head>
<body>

<div class="header"><h1>Apply Leave</h1></div>

<div class="container">
<h2>Leave Application</h2>
<div class="message"><?php echo $message; ?></div>

<form method="POST">
<label>Leave Type:</label>
<select name="leave_type" required>
<option value="">--Select Type--</option>
<option value="Sick Leave">Sick Leave</option>
<option value="Casual Leave">Casual Leave</option>
<option value="Paid Leave">Paid Leave</option>
</select>

<label>Start Date:</label>
<input type="date" name="start_date" required>

<label>End Date:</label>
<input type="date" name="end_date" required>

<label>Reason:</label>
<textarea name="reason" rows="4" required></textarea>

<input type="submit" name="apply_leave" value="Apply Leave">
</form>

<a href="dashboard.php" class="back-btn">Back to Dashboard</a>
</div>

</body>
</html>
