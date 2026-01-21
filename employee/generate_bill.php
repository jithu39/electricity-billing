<?php
include '../config/db.php';
include '../helpers/functions.php';
session_start();

if (!isset($_SESSION['employee'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sn = mysqli_real_escape_string($conn, $_POST['service_number']);
    $prev = intval($_POST['prev_reading']);
    $curr = intval($_POST['curr_reading']);
    $period = mysqli_real_escape_string($conn, $_POST['period']);
    $due = $_POST['due_date'];

    // Validation: Current reading cannot be less than previous
    if ($curr < $prev) {
        echo "<script>alert('Error: Current reading cannot be less than previous reading.');</script>";
    } else {
        $u_res = mysqli_query($conn, "SELECT type FROM users WHERE service_number='$sn'");
        if ($u = mysqli_fetch_assoc($u_res)) {
            $units = $curr - $prev;
            $amount = calculateSlabBill($units, $u['type']);

            $sql = "INSERT INTO bills (service_number, prev_reading, curr_reading, billing_period, due_date, amount, status) 
                    VALUES ('$sn', '$prev', '$curr', '$period', '$due', '$amount', 'Unpaid')";

            if (mysqli_query($conn, $sql)) {
                // Update the user table with the latest reading for the next cycle
                mysqli_query($conn, "UPDATE users SET current_reading = '$curr' WHERE service_number = '$sn'");
                echo "<script>alert('Bill Generated: $units units | Total: ₹$amount'); window.location='dashboard.php';</script>";
            }
        } else {
            echo "<script>alert('Error: Invalid Service Number');</script>";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="header-nav" style="background: #2980b9;">
        <div class="nav-brand">Billing Desk</div>
        <div>
            <a href="dashboard.php">🏠 Dashboard</a>
            <a href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h2>Generate Monthly Bill</h2>
        <form method="POST">
            <label>Service Number:</label>
            <input type="text" name="service_number" placeholder="e.g. SRV12345" required>
            
            <div style="display:flex; gap:15px;">
                <div style="flex:1;">
                    <label>Previous Reading:</label>
                    <input type="number" name="prev_reading" placeholder="0" required>
                </div>
                <div style="flex:1;">
                    <label>Current Reading:</label>
                    <input type="number" name="curr_reading" placeholder="0" required>
                </div>
            </div>

            <label>Billing Period:</label>
            <input type="text" name="period" placeholder="e.g. January 2026" required>
            
            <label>Due Date:</label>
            <input type="date" name="due_date" required>
            
            <button type="submit">Calculate & Issue Bill</button>
        </form>

        <div style="margin-top:30px; padding:15px; background:#fff3cd; border: 1px solid #ffeeba; border-radius:5px; font-size:13px;">
            <strong>Current Tariff Guide:</strong><br>
            <ul style="margin: 5px 0; padding-left: 20px;">
                <li><strong>Household:</strong> ₹8.0 (0-200), ₹12.0 (201-450), ₹18.0 (451+)</li>
                <li><strong>Commercial:</strong> ₹5.0 flat rate</li>
                <li><strong>Industrial:</strong> ₹3.0 flat rate</li>
                <li><strong>Fixed Maintenance:</strong> ₹150.00 (applied if 0 units)</li>
            </ul>
        </div>
    </div>
</body>
</html>