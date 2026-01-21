<?php
include '../config/db.php';
session_start();
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $e = mysqli_real_escape_string($conn, $_POST['email']);
    $p = mysqli_real_escape_string($conn, $_POST['password']);
    $res = mysqli_query($conn, "SELECT * FROM employees WHERE email='$e' AND password='$p'");
    if (mysqli_num_rows($res) > 0) { $_SESSION['employee'] = $e; header("Location: dashboard.php"); }
}
?>
<!DOCTYPE html>
<html>
<head><link rel="stylesheet" href="../assets/style.css"></head>
<body>
    <div class="container" style="max-width:400px; margin-top:100px;">
        <h2 style="text-align:center;">Staff Login</h2>
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>