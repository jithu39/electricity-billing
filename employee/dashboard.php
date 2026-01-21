<?php
session_start();
if (!isset($_SESSION['employee'])) { header("Location: login.php"); exit(); }
?>
<!DOCTYPE html>
<html>
<head><link rel="stylesheet" href="../assets/style.css"></head>
<body>
    <div class="header-nav" style="background:#2980b9;">
        <div style="font-size:20px; font-weight:bold;">Staff Dashboard</div>
        <a href="../logout.php">Logout</a>
    </div>
    <div class="container" style="text-align:center;">
        <button style="max-width:300px;" onclick="location.href='generate_bill.php'">Issue New Bill</button>
    </div>
</body>
</html>