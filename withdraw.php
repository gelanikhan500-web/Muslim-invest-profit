<?php
session_start();

// ========== CONFIGURATION ==========
define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // change to your database username
define('DB_PASS', '');              // change to your database password
define('DB_NAME', 'muslimprofit');  // change to your database name

// Create database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Get current balance from database (to ensure accuracy)
$stmt = $conn->prepare("SELECT balance FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$current_balance = $user['balance'];
$stmt->close();

// Update session balance
$_SESSION['balance'] = $current_balance;

// Process withdrawal submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['withdraw'])) {
    $amount = floatval($_POST['amount']);
    $method = $_POST['method'];
    $account_number = trim($_POST['account_number']);
    $account_name = trim($_POST['account_name']);

    if ($amount <= 0) {
        $message = "<div class='message error'>Invalid amount.</div>";
    } elseif ($amount > $current_balance) {
        $message = "<div class='message error'>Insufficient balance. Your balance is Rs. " . number_format($current_balance, 2) . "</div>";
    } elseif (empty($account_number)) {
        $message = "<div class='message error'>Account number is required.</div>";
    } elseif (empty($account_name)) {
        $message = "<div class='message error'>Account holder name is required.</div>";
    } else {
        $stmt = $conn->prepare("INSERT INTO withdrawals (user_id, amount, method, account_number, account_name) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("idsss", $_SESSION['user_id'], $amount, $method, $account_number, $account_name);
        if ($stmt->execute()) {
            $message = "<div class='message success'>Withdrawal request submitted successfully. It will be processed soon.</div>";
        } else {
            $message = "<div class='message error'>Database error: " . $conn->error . "</div>";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdraw - Muslim Profit</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #a855f7, #ec489a, #c084fc);
            background-attachment: fixed;
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 500px;
            margin: 0 auto;
        }
        .card {
            background: rgba(255,255,255,0.95);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            backdrop-filter: blur(10px);
        }
        .card h2 {
            margin-bottom: 20px;
            color: #333;
            text-align: center;
            border-left: 4px solid #ec489a;
            padding-left: 15px;
        }
        .balance-info {
            background: linear-gradient(135deg, #f8f9fa, #fff);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            border: 1px solid #ec489a;
            text-align: center;
        }
        .balance-info p {
            margin: 5px 0;
            font-size: 18px;
        }
        .balance-info strong {
            color: #ec489a;
            font-size: 24px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
        }
        .input-control {
            position: relative;
            display: flex;
            align-items: center;
            border: 2px solid #ec489a;
            border-radius: 12px;
            transition: all 0.3s ease;
            background: white;
        }
        .input-control:focus-within {
            border-color: #a855f7;
            box-shadow: 0 0 0 3px rgba(236, 72, 153, 0.2);
        }
        .input-control i {
            position: absolute;
            left: 15px;
            font-size: 18px;
            color: #ec489a;
        }
        .inputfield, select.inputfield {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            outline: none;
            background: transparent;
            appearance: none;
        }
        select.inputfield {
            cursor: pointer;
        }
        .btn_submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #a855f7, #ec489a);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn_submit:hover {
            background: linear-gradient(135deg, #c084fc, #f472b6);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(236, 72, 153, 0.4);
        }
        .message {
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            background: rgba(0,0,0,0.2);
            padding: 8px 15px;
            border-radius: 20px;
            transition: 0.3s;
        }
        .back-link a:hover {
            background: rgba(0,0,0,0.4);
            text-decoration: none;
        }
        @media (max-width: 768px) {
            .card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h2><i class="fas fa-download"></i> Withdraw Funds</h2>

        <div class="balance-info">
            <p>Your Current Balance</p>
            <p><strong>Rs. <?php echo number_format($current_balance, 2); ?></strong></p>
        </div>

        <?php echo $message; ?>

        <form method="post">
            <div class="form-group">
                <label>Amount (PKR)</label>
                <div class="input-control">
                    <i class="fas fa-rupee-sign"></i>
                    <input class="inputfield" type="number" step="0.01" name="amount" required placeholder="Enter amount to withdraw" max="<?php echo $current_balance; ?>">
                </div>
                <small style="color: #666;">Maximum withdrawable: Rs. <?php echo number_format($current_balance, 2); ?></small>
            </div>

            <div class="form-group">
                <label>Withdrawal Method</label>
                <div class="input-control">
                    <i class="fas fa-credit-card"></i>
                    <select class="inputfield" name="method" required>
                        <option value="easypaisa">Easypaisa</option>
                        <option value="jazzcash">JazzCash</option>
                        <option value="nayapay">Nayapay</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Account Number</label>
                <div class="input-control">
                    <i class="fas fa-phone"></i>
                    <input class="inputfield" type="text" name="account_number" required placeholder="Enter account number (e.g., 03xxxxxxxxx)">
                </div>
            </div>

            <div class="form-group">
                <label>Account Holder Name</label>
                <div class="input-control">
                    <i class="fas fa-user"></i>
                    <input class="inputfield" type="text" name="account_name" required placeholder="Enter full name as per account">
                </div>
            </div>

            <button type="submit" name="withdraw" class="btn_submit">Request Withdrawal</button>
        </form>

        <div class="back-link">
            <a href="dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>
    </div>
</div>
</body>
</html>
<?php $conn->close(); ?>