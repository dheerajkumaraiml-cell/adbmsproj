<?php
session_start();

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

// Handle approve/reject action (Manager/Admin cannot approve their own leave)
if (isset($_GET['action'], $_GET['id']) && ($role == "Admin" || $role == "Manager")) {
    $action = $_GET['action'];
    $leave_id = intval($_GET['id']);

    if (in_array($action, ['Approved','Rejected'])) {
        // Get leave email
        $check = $conn->query("SELECT employee_email FROM leaves WHERE id = $leave_id");
        $leave = $check->fetch_assoc();
        if ($leave['employee_email'] != $user_email) { // cannot approve own leave
            $stmt = $conn->prepare("UPDATE leaves l 
                                    JOIN employees e ON l.employee_email = e.email
                                    SET l.status = ? 
                                    WHERE l.id = ? AND e.role != 'Admin'");
            $stmt->bind_param("si", $action, $leave_id);
            $stmt->execute();
            $stmt->close();
        }
        header("Location: leave_view.php");
        exit();
    }
}

// Build query based on role
if ($role == "Admin") {
    $query = "SELECT l.id, l.employee_email, l.leave_type, l.start_date, l.end_date, l.reason, l.status, e.name, e.role 
              FROM leaves l 
              JOIN employees e ON l.employee_email = e.email
              WHERE e.role != 'Admin' 
              ORDER BY l.id DESC";
} elseif ($role == "Manager" || $role == "HR") {
    $query = "SELECT l.id, l.employee_email, l.leave_type, l.start_date, l.end_date, l.reason, l.status, e.name, e.role 
              FROM leaves l 
              JOIN employees e ON l.employee_email = e.email
              WHERE e.role != 'Admin'
              ORDER BY l.id DESC";
} else {
    // Employee
    $query = "SELECT l.id, l.employee_email, l.leave_type, l.start_date, l.end_date, l.reason, l.status, e.name, e.role 
              FROM leaves l 
              JOIN employees e ON l.employee_email = e.email
              WHERE l.employee_email = '$user_email'
              ORDER BY l.id DESC";
}

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Leave View - Employee Management System</title>
<style>
body { font-family: Arial; background: #e3e8f0; margin:0; padding:0; }
.header { background: #003366; color: white; text-align: center; padding: 15px; }
.container { width: 95%; max-width: 1100px; margin: 30px auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0px 4px 10px rgba(0,0,0,0.2); }
h2 { color: #003366; text-align: center; }
table { width: 100%; border-collapse: collapse; margin-top: 20px; }
th, td { border: 1px solid #ccc; padding: 12px; text-align: center; }
th { background: #003366; color: white; }
tr:nth-child(even) { background: #f2f2f2; }
.status-pending { color: orange; font-weight: bold; }
.status-approved { color: green; font-weight: bold; }
.status-rejected { color: red; font-weight: bold; }
.action-btn { padding: 5px 10px; border-radius: 5px; border:none; cursor:pointer; margin:2px; }
.approve { background: green; color: white; }
.reject { background: red; color: white; }
.footer { text-align: center; background: #003366; color: white; padding: 10px; position: fixed; width: 100%; bottom: 0; }
</style>
</head>
<body>

<div class="header"><h1>Leave Applications</h1></div>

<div class="container">
<h2>Leave Status</h2>

<table>
<thead>
<tr>
<th>ID</th>
<th>Name</th>
<th>Email</th>
<th>Role</th>
<th>Leave Type</th>
<th>Start Date</th>
<th>End Date</th>
<th>Reason</th>
<th>Status</th>
<?php if($role == "Admin" || $role == "Manager") echo "<th>Action</th>"; ?>
</tr>
</thead>
<tbody>
<?php
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $status_class = strtolower($row['status']);
        echo "<tr>
                <td>{$row['id']}</td>
                <td>{$row['name']}</td>
                <td>{$row['employee_email']}</td>
                <td>{$row['role']}</td>
                <td>{$row['leave_type']}</td>
                <td>{$row['start_date']}</td>
                <td>{$row['end_date']}</td>
                <td>{$row['reason']}</td>
                <td class='status-{$status_class}'>{$row['status']}</td>";

        if ($role == "Admin" || $role == "Manager") {
            if($row['status'] == "Pending" && $row['employee_email'] != $user_email) {
                echo "<td>
                        <a href='?action=Approved&id={$row['id']}'><button class='action-btn approve'>Approve</button></a>
                        <a href='?action=Rejected&id={$row['id']}'><button class='action-btn reject'>Reject</button></a>
                      </td>";
            } else {
                echo "<td>-</td>";
            }
        }

        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='10'>No leave records found.</td></tr>";
}
?>
</tbody>
</table>
</div>

<div class="footer">&copy; <?php echo date("Y"); ?> Employee Management System</div>

</body>
</html>
