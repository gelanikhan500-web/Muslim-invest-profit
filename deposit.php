<?php
session_start();

// ========== CONFIGURATION ==========
define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // change to your database username
define('DB_PASS', '');              // change to your database password
define('DB_NAME', 'muslimprofit');  // change to your database name
define('EASYPAISA_NUMBER', '03268946071');
define('EASYPAISA_NAME', 'Qambeer ali');
define('UPLOAD_DIR', __DIR__ . '/uploads/');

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

// Process deposit submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deposit'])) {
    $amount = floatval($_POST['amount']);
    $trx_id = trim($_POST['trx_id']);

    if ($amount <= 0) {
        $message = "<div class='message error'>Invalid amount.</div>";
    } elseif (empty($trx_id)) {
        $message = "<div class='message error'>Transaction ID is required.</div>";
    } elseif (!isset($_FILES['screenshot']) || $_FILES['screenshot']['error'] != 0) {
        $message = "<div class='message error'>Please upload a screenshot of the payment.</div>";
    } else {
        // Create uploads directory if not exists
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0777, true);
        }

        $ext = strtolower(pathinfo($_FILES['screenshot']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($ext, $allowed)) {
            $message = "<div class='message error'>Only JPG, PNG, GIF images are allowed.</div>";
        } else {
            $filename = time() . '_' . $_SESSION['user_id'] . '.' . $ext;
            $target_file = UPLOAD_DIR . $filename;

            if (move_uploaded_file($_FILES['screenshot']['tmp_name'], $target_file)) {
                $stmt = $conn->prepare("INSERT INTO deposits (user_id, amount, trx_id, screenshot) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("idss", $_SESSION['user_id'], $amount, $trx_id, $filename);
                if ($stmt->execute()) {
                    $message = "<div class='message success'>Deposit request submitted successfully. It will be processed soon.</div>";
                } else {
                    $message = "<div class='message error'>Database error: " . $conn->error . "</div>";
                }
                $stmt->close();
            } else {
                $message = "<div class='message error'>Failed to upload screenshot.</div>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposit - Muslim Profit</title>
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
        .account-info {
            background: linear-gradient(135deg, #f8f9fa, #fff);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            border: 1px solid #ec489a;
        }
        .account-info p {
            margin: 5px 0;
            font-size: 16px;
        }
        .account-info strong {
            color: #ec489a;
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
        .inputfield {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            outline: none;
            background: transparent;
        }
        .inputfield[type="file"] {
            padding: 12px 15px;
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
        <h2><i class="fas fa-upload"></i> Make a Deposit</h2>

        <div class="account-info">
            <p><strong><i class="fas fa-university"></i> Send money to:</strong></p>
            <p>📱 <strong>Easypaisa Number:</strong> <?php echo EASYPAISA_NUMBER; ?></p>
            <p>👤 <strong>Account Name:</strong> <?php echo EASYPAISA_NAME; ?></p>
            <p>💡 <strong>Note:</strong> After successful payment, fill the form below with transaction details.</p>
        </div>

        <?php echo $message; ?>

        <form method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label>Amount (PKR)</label>
                <div class="input-control">
                    <i class="fas fa-rupee-sign"></i>
                    <input class="inputfield" type="number" step="0.01" name="amount" required placeholder="Enter amount">
                </div>
            </div>

            <div class="form-group">
                <label>Transaction ID (TRX ID)</label>
                <div class="input-control">
                    <i class="fas fa-hashtag"></i>
                    <input class="inputfield" type="text" name="trx_id" required placeholder="Enter transaction ID">
                </div>
            </div>

            <div class="form-group">
                <label>Screenshot of Payment</label>
                <div class="input-control">
                    <i class="fas fa-image"></i>
                    <input class="inputfield" type="file" name="screenshot" accept="image/*" required>
                </div>
                <small style="color: #666;">Upload a clear screenshot of the payment confirmation.</small>
            </div>

            <button type="submit" name="deposit" class="btn_submit">Submit Deposit Request</button>
        </form>

        <div class="back-link">
            <a href="dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>
    </div>
</div>
</body>
</html>
<?php $conn->close(); ?>