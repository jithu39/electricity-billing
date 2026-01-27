<?php
include '../config/db.php';
include '../modules/validation.php';
include '../modules/billing.php';
include '../modules/header.php';
include '../modules/footer.php';
session_start();

if (!isset($_SESSION['employee'])) {
    header("Location: login.php");
    exit();
}

$errors = array();
$generated = false;
$bill_output = null;

function preserve($key) {
    return isset($_POST[$key]) ? htmlspecialchars($_POST[$key]) : '';
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sn = trim(mysqli_real_escape_string($conn, $_POST['service_number']));
    $name = trim(mysqli_real_escape_string($conn, $_POST['name'] ?? ''));
    $phone = trim(mysqli_real_escape_string($conn, $_POST['phone'] ?? ''));
    $prev = intval($_POST['prev_reading'] ?? 0);
    $curr = intval($_POST['curr_reading'] ?? 0);
    $period = trim(mysqli_real_escape_string($conn, $_POST['period'] ?? ''));
    $due = $_POST['due_date'] ?? '';
    $type = $_POST['type'] ?? 'household';

    // Basic validations
    if ($sn == '') { $errors[] = 'Service number is required.'; }
    if ($curr < $prev) { $errors[] = 'Current reading cannot be less than previous reading.'; }
    if ($name !== '' && !validateName($name)) { $errors[] = 'Name must contain only alphabets and spaces.'; }
    if ($phone !== '' && !validatePhone($phone)) { $errors[] = 'Phone must be exactly 10 digits.'; }
    if ($due == '') { $errors[] = 'Due date is required.'; }

    $u_res = mysqli_query($conn, "SELECT * FROM users WHERE service_number='$sn'");
    $user = mysqli_fetch_assoc($u_res);

    if (!$user) {
        if ($name == '') { $errors[] = 'Consumer name is required for new service number.'; }
        if ($phone == '') { $errors[] = 'Phone is required for new consumer.'; }
    }

    if (empty($errors)) {
        if (!$user) {
            $ins = "INSERT INTO users (service_number, name, address, phone, pincode, email, current_reading, type) 
                    VALUES ('$sn', '$name', '', '$phone', '', '', '$curr', '$type')";
            if (!mysqli_query($conn, $ins)) {
                $errors[] = 'Failed to create consumer record.';
            } else {
                $u_res = mysqli_query($conn, "SELECT * FROM users WHERE service_number='$sn'");
                $user = mysqli_fetch_assoc($u_res);
            }
        }
    }

    if (empty($errors)) {
        $details = computeBillDetails($prev, $curr);
        $units = $details['units'];
        $amount = $details['amount'];
        $fine = $details['fine'];

        $previous_pending = getPreviousPending($conn, $sn);

        $amt_esc = mysqli_real_escape_string($conn, $amount);
        $sql = "INSERT INTO bills (service_number, prev_reading, curr_reading, billing_period, due_date, amount, status) 
                VALUES ('$sn', '$prev', '$curr', '$period', '$due', '$amt_esc', 'Unpaid')";

        if (mysqli_query($conn, $sql)) {
            // Update current reading on user
            mysqli_query($conn, "UPDATE users SET current_reading = '$curr' WHERE service_number = '$sn'");

            $generated = true;
            $bill_output = array(
                'name' => $user['name'],
                'service_number' => $sn,
                'date' => date('Y-m-d'),
                'units' => $units,
                'amount' => $amount,
                'previous_pending' => $previous_pending,
                'due_date' => $due,
                'amount_with_fine' => $amount + $fine,
                'total_now' => $amount + $previous_pending,
                'total_after_due' => $amount + $previous_pending + $fine,
            );
        } else {
            $errors[] = 'Failed to create bill record.';
        }
    }
}
?>
<?php renderHeader('Billing Desk', 'Employee'); ?>
        <h2>Generate Monthly Bill</h2>

        <?php if (!empty($errors)): ?>
            <div style="background:#f8d7da;padding:12px;border:1px solid #f5c6cb;color:#721c24;margin-bottom:15px;">
                <ul style="margin:0;padding-left:18px;">
                    <?php foreach($errors as $e) echo '<li>'.htmlspecialchars($e).'</li>'; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label>Service Number:</label>
            <input type="text" name="service_number" value="<?php echo preserve('service_number'); ?>" placeholder="e.g. SRV12345" required>

            <div style="display:flex; gap:15px;">
                <div style="flex:1;">
                    <label>Consumer Name (alphabets only)</label>
                    <input type="text" name="name" value="<?php echo preserve('name'); ?>" placeholder="Full Name">
                </div>
                <div style="flex:1;">
                    <label>Phone (10 digits)</label>
                    <input type="text" name="phone" value="<?php echo preserve('phone'); ?>" placeholder="9876543210">
                </div>
            </div>

            <div style="display:flex; gap:15px; margin-top:10px;">
                <div style="flex:1;">
                    <label>Previous Reading:</label>
                    <input type="number" name="prev_reading" value="<?php echo preserve('prev_reading'); ?>" placeholder="0" required>
                </div>
                <div style="flex:1;">
                    <label>Current Reading:</label>
                    <input type="number" name="curr_reading" value="<?php echo preserve('curr_reading'); ?>" placeholder="0" required>
                </div>
            </div>

            <label>Billing Period:</label>
            <input type="text" name="period" value="<?php echo preserve('period'); ?>" placeholder="e.g. January 2026" required>
            
            <label>Due Date:</label>
            <input type="date" name="due_date" value="<?php echo preserve('due_date'); ?>" required>

            <label>Connection Type (if creating new consumer)</label>
            <select name="type">
                <option value="household">Household</option>
                <option value="commercial">Commercial</option>
                <option value="industrial">Industrial</option>
            </select>
            
            <button type="submit" style="margin-top:12px;">Calculate & Issue Bill</button>
        </form>

        <?php if ($generated && $bill_output): ?>
            <div style="margin-top:30px; padding:20px; border:1px solid #ddd; background:#fff;">
                <h3>Generated Bill</h3>
                <p><strong>Consumer:</strong> <?php echo htmlspecialchars($bill_output['name']); ?></p>
                <p><strong>Service Number:</strong> <?php echo htmlspecialchars($bill_output['service_number']); ?></p>
                <p><strong>Date:</strong> <?php echo htmlspecialchars($bill_output['date']); ?></p>
                <p><strong>Units Consumed:</strong> <?php echo htmlspecialchars($bill_output['units']); ?> units</p>
                <p><strong>Previous Pending:</strong> ₹<?php echo number_format($bill_output['previous_pending'],2); ?></p>
                <p><strong>Amount (without fine):</strong> ₹<?php echo number_format($bill_output['amount'],2); ?></p>
                <p><strong>Due Date (no fine):</strong> <?php echo htmlspecialchars($bill_output['due_date']); ?></p>
                <p><strong>Amount after due (with fine ₹150):</strong> ₹<?php echo number_format($bill_output['total_after_due'],2); ?></p>
                <p><strong>Total Payable Now (including pending):</strong> ₹<?php echo number_format($bill_output['total_now'],2); ?></p>
            </div>
        <?php endif; ?>
<?php renderFooter(); ?>