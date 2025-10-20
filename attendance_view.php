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

// -----------------------------
// Check if Admin clicked a user
// -----------------------------
$selected_user_email = '';
if ($role == 'Admin' && isset($_GET['email'])) {
    $selected_user_email = $conn->real_escape_string($_GET['email']);
}

// Handle per-day salary update (Admin only)
$update_message = '';
if ($role == 'Admin' && isset($_POST['update_salary']) && $selected_user_email) {
    $new_salary = floatval($_POST['per_day_salary']);
    $monthly_salary = $new_salary * 30;
    $stmt = $conn->prepare("UPDATE employees SET salary=? WHERE email=?");
    $stmt->bind_param("ds", $monthly_salary, $selected_user_email);
    if ($stmt->execute()) {
        $update_message = "<p style='color:green;'>Per-day salary updated successfully!</p>";
    } else {
        $update_message = "<p style='color:red;'>Error: ".$stmt->error."</p>";
    }
    $stmt->close();
}

// Handle attendance update (Admin only)
if ($role == 'Admin' && isset($_POST['update_attendance']) && $selected_user_email) {
    $date_to_update = $_POST['attendance_date'];
    $new_status = $_POST['status'];

    // Check if record exists
    $stmt = $conn->prepare("SELECT * FROM attendance WHERE email=? AND date=?");
    $stmt->bind_param("ss", $selected_user_email, $date_to_update);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        // Update existing
        $stmt2 = $conn->prepare("UPDATE attendance SET status=? WHERE email=? AND date=?");
        $stmt2->bind_param("sss", $new_status, $selected_user_email, $date_to_update);
        $stmt2->execute();
        $stmt2->close();
        $update_message = "<p style='color:green;'>Attendance updated successfully!</p>";
    } else {
        // Insert new
        $stmt2 = $conn->prepare("INSERT INTO attendance (email, date, status) VALUES (?, ?, ?)");
        $stmt2->bind_param("sss", $selected_user_email, $date_to_update, $new_status);
        $stmt2->execute();
        $stmt2->close();
        $update_message = "<p style='color:green;'>Attendance added successfully!</p>";
    }
    $stmt->close();
}

// Fetch attendance for selected employee (Admin) or logged-in employee
if ($selected_user_email || $role != 'Admin') {
    $email_to_fetch = ($role == 'Admin') ? $selected_user_email : $user_email;
    $stmt = $conn->prepare("SELECT e.name, e.email, e.department, e.designation, e.salary, a.date, a.status
                            FROM employees e
                            LEFT JOIN attendance a ON e.email = a.email
                            WHERE e.email=?
                            ORDER BY a.date DESC");
    $stmt->bind_param("s", $email_to_fetch);
    $stmt->execute();
    $result = $stmt->get_result();

    $total_present = 0;
    $employee_name = '';
    $employee_designation = '';
    $employee_department = '';
    $salary_per_day = 0;

    while ($row = $result->fetch_assoc()) {
        if (!$employee_name) { 
            $employee_name = $row['name'];
            $employee_designation = $row['designation'];
            $employee_department = $row['department'];
            $salary_per_day = $row['salary'] / 30;
        }
        if ($row['status'] == 'Present') $total_present++;
    }
    $result->data_seek(0); 
} else {
    // Admin sees employee list
    $query = "SELECT id, name, email, department, designation, salary FROM employees ORDER BY name ASC";
    $result = $conn->query($query);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Attendance View - Employee Management System</title>
<style>
body { font-family: Arial; background: #e3e8f0; margin:0; padding:0; }
.header { background: #003366; color: white; text-align: center; padding: 15px; }
.container { width: 95%; max-width: 1200px; margin: 30px auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0px 4px 10px rgba(0,0,0,0.2); }
h2 { color: #003366; text-align: center; }
table { width: 100%; border-collapse: collapse; margin-top: 20px; }
th, td { border: 1px solid #ccc; padding: 12px; text-align: center; }
th { background: #003366; color: white; }
tr:nth-child(even) { background: #f2f2f2; }
.present { color: green; font-weight: bold; }
.absent { color: red; font-weight: bold; }
.footer { text-align: center; background: #003366; color: white; padding: 10px; position: fixed; width: 100%; bottom: 0; }
a { text-decoration: none; color: #003366; font-weight: bold; }
a:hover { color: #001f4d; }
input[type="number"], input[type="date"], select { padding:5px; margin-right:10px; }
input[type="submit"] { padding:5px 10px; }
.message { margin-top: 10px; }
form.inline { display: inline-block; }
</style>
</head>
<body>

<div class="header">
<h1>Employee Attendance</h1>
</div>

<div class="container">
<?php if ($selected_user_email || $role != 'Admin'): ?>
    <h2>Attendance Details: <?php echo htmlspecialchars($employee_name); ?></h2>
    <p><strong>Department:</strong> <?php echo htmlspecialchars($employee_department); ?> | 
       <strong>Designation:</strong> <?php echo htmlspecialchars($employee_designation); ?></p>

    <?php if ($role == 'Admin'): ?>
        <form method="POST" style="margin-bottom:20px;">
            <label>Per Day Salary:</label>
            <input type="number" step="0.01" name="per_day_salary" value="<?php echo number_format($salary_per_day,2); ?>" required>
            <input type="submit" name="update_salary" value="Update Salary">
        </form>
        <div class="message"><?php echo $update_message; ?></div>
        <p><strong>Total Present Days:</strong> <?php echo $total_present; ?> | 
           <strong>Total Salary:</strong> <?php echo number_format($total_present * $salary_per_day,2); ?></p>
    <?php endif; ?>

    <table>
    <thead>
    <tr>
        <th>Date</th>
        <th>Status</th>
        <?php if ($role == 'Admin'): ?><th>Action</th><?php endif; ?>
    </tr>
    </thead>
    <tbody>
    <?php
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $status_class = ($row['status'] == 'Present') ? 'present' : 'absent';
            $date = $row['date'] ?? '-';
            $status = $row['status'] ?? 'Absent';
            echo "<tr>
                    <td>{$date}</td>
                    <td class='{$status_class}'>{$status}</td>";
            if ($role == 'Admin') {
                // Form to update attendance
                echo "<td>
                        <form method='POST' class='inline'>
                            <input type='hidden' name='attendance_date' value='{$date}'>
                            <select name='status'>
                                <option value='Present' ".($status=='Present'?'selected':'').">Present</option>
                                <option value='Absent' ".($status=='Absent'?'selected':'').">Absent</option>
                            </select>
                            <input type='submit' name='update_attendance' value='Update'>
                        </form>
                      </td>";
            }
            echo "</tr>";
        }
    } else {
        echo "<tr><td colspan='".($role=='Admin'?3:2)."'>No attendance records found.</td></tr>";
    }
    ?>
    </tbody>
    </table>

    <?php if ($role == 'Admin'): ?>
        <a href="attendance_view.php">Back to Employee List</a>
    <?php endif; ?>

<?php else: ?>
    <h2>Employee List</h2>
    <table>
    <thead>
    <tr>
        <th>Name</th>
        <th>Email</th>
        <th>Department</th>
        <th>Designation</th>
        <th>View Attendance</th>
    </tr>
    </thead>
    <tbody>
    <?php
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo "<tr>
                    <td>{$row['name']}</td>
                    <td>{$row['email']}</td>
                    <td>{$row['department']}</td>
                    <td>{$row['designation']}</td>
                    <td><a href='?email={$row['email']}'>View Details</a></td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='5'>No employees found.</td></tr>";
    }
    ?>
    </tbody>
    </table>
<?php endif; ?>
</div>

<div class="footer">
<p>&copy; <?php echo date("Y"); ?> Employee Management System</p>
</div>

</body>
</html>
