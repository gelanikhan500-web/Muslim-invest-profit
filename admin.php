<?php
session_start();

// ========== CONFIGURATION ==========
define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // change to your database username
define('DB_PASS', '');              // change to your database password
define('DB_NAME', 'muslimprofit');  // change to your database name

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ========== HELPER FUNCTIONS ==========
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && $_SESSION['is_admin'] == 1;
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function displayMessage($msg, $type = 'error') {
    return "<div class='message $type'>$msg</div>";
}

// ========== PROCESS ACTIONS ==========
$message = '';

// Admin Login
if (isset($_POST['admin_login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $stmt = $conn->prepare("SELECT id, username, password, full_name, is_admin FROM users WHERE username = ? AND is_admin = 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $admin = $result->fetch_assoc();
        if (password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            $_SESSION['is_admin'] = 1;
            redirect('admin.php');
        } else {
            $message = displayMessage("Invalid password.");
        }
    } else {
        $message = displayMessage("Admin not found.");
    }
    $stmt->close();
}

// Approve Deposit
if (isset($_POST['approve_deposit'])) {
    $deposit_id = intval($_POST['deposit_id']);
    $conn->begin_transaction();
    $stmt = $conn->prepare("SELECT user_id, amount FROM deposits WHERE id = ? AND status = 'pending'");
    $stmt->bind_param("i", $deposit_id);
    $stmt->execute();
    $deposit = $stmt->get_result()->fetch_assoc();
    if ($deposit) {
        $stmt2 = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
        $stmt2->bind_param("di", $deposit['amount'], $deposit['user_id']);
        $stmt2->execute();
        $stmt3 = $conn->prepare("UPDATE deposits SET status = 'approved' WHERE id = ?");
        $stmt3->bind_param("i", $deposit_id);
        $stmt3->execute();
        $conn->commit();
        $message = displayMessage("Deposit approved and balance updated.", 'success');
    } else {
        $conn->rollback();
        $message = displayMessage("Deposit not found or already processed.");
    }
}

// Reject Deposit
if (isset($_POST['reject_deposit'])) {
    $deposit_id = intval($_POST['deposit_id']);
    $stmt = $conn->prepare("UPDATE deposits SET status = 'rejected' WHERE id = ? AND status = 'pending'");
    $stmt->bind_param("i", $deposit_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $message = displayMessage("Deposit rejected.", 'success');
    } else {
        $message = displayMessage("Failed to reject deposit.");
    }
}

// Approve Withdrawal
if (isset($_POST['approve_withdraw'])) {
    $withdraw_id = intval($_POST['withdraw_id']);
    $conn->begin_transaction();
    $stmt = $conn->prepare("SELECT user_id, amount FROM withdrawals WHERE id = ? AND status = 'pending'");
    $stmt->bind_param("i", $withdraw_id);
    $stmt->execute();
    $withdraw = $stmt->get_result()->fetch_assoc();
    if ($withdraw) {
        $stmt2 = $conn->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
        $stmt2->bind_param("did", $withdraw['amount'], $withdraw['user_id'], $withdraw['amount']);
        $stmt2->execute();
        if ($stmt2->affected_rows > 0) {
            $stmt3 = $conn->prepare("UPDATE withdrawals SET status = 'approved' WHERE id = ?");
            $stmt3->bind_param("i", $withdraw_id);
            $stmt3->execute();
            $conn->commit();
            $message = displayMessage("Withdrawal approved.", 'success');
        } else {
            $conn->rollback();
            $message = displayMessage("Insufficient balance in user account.");
        }
    } else {
        $conn->rollback();
        $message = displayMessage("Withdrawal not found or already processed.");
    }
}

// Reject Withdrawal
if (isset($_POST['reject_withdraw'])) {
    $withdraw_id = intval($_POST['withdraw_id']);
    $stmt = $conn->prepare("UPDATE withdrawals SET status = 'rejected' WHERE id = ? AND status = 'pending'");
    $stmt->bind_param("i", $withdraw_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $message = displayMessage("Withdrawal rejected.", 'success');
    } else {
        $message = displayMessage("Failed to reject withdrawal.");
    }
}

// Edit User
if (isset($_POST['edit_user'])) {
    $user_id = intval($_POST['user_id']);
    $full_name = trim($_POST['full_name']);
    $mobile = trim($_POST['mobile']);
    $balance = floatval($_POST['balance']);
    $is_suspended = isset($_POST['is_suspended']) ? 1 : 0;
    $stmt = $conn->prepare("UPDATE users SET full_name=?, mobile=?, balance=?, is_suspended=? WHERE id=?");
    $stmt->bind_param("ssdii", $full_name, $mobile, $balance, $is_suspended, $user_id);
    if ($stmt->execute()) {
        $message = displayMessage("User updated successfully.", 'success');
    } else {
        $message = displayMessage("Error updating user.");
    }
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    redirect('admin.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Muslim Profit</title>
    <!-- Font Awesome for icons -->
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
            padding: 20px;
            min-height: 100vh;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        .navbar {
            background: rgba(255,255,255,0.95);
            border-radius: 15px;
            padding: 15px 25px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .navbar a {
            color: #ec489a;
            text-decoration: none;
            margin: 0 10px;
            font-weight: 500;
            transition: 0.3s;
        }
        .navbar a:hover {
            color: #a855f7;
            text-decoration: underline;
        }
        .card {
            background: rgba(255,255,255,0.95);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .card h2 {
            margin-bottom: 15px;
            color: #333;
            border-left: 4px solid #ec489a;
            padding-left: 15px;
        }
        .message {
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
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
        table {
            width: 100%;
            border-collapse: collapse;
            overflow-x: auto;
            display: block;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 10px;
            text-align: left;
        }
        th {
            background: #f2f2f2;
        }
        .btn {
            display: inline-block;
            padding: 5px 10px;
            background: linear-gradient(135deg, #a855f7, #ec489a);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            transition: 0.3s;
        }
        .btn:hover {
            background: linear-gradient(135deg, #c084fc, #f472b6);
            transform: translateY(-2px);
        }
        .btn-success {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
        }
        .btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }
        .form-group {
            margin-bottom: 10px;
        }
        .form-group input, .form-group select {
            padding: 5px;
            margin-right: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .row {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        .col {
            flex: 1;
            min-width: 300px;
        }
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 10px;
            }
            table {
                font-size: 12px;
            }
        }
        .admin-login {
            max-width: 400px;
            margin: 0 auto;
        }
        .admin-login .input-control {
            position: relative;
            display: flex;
            align-items: center;
            border: 2px solid #ec489a;
            border-radius: 12px;
            background: white;
            margin-bottom: 15px;
        }
        .admin-login .input-control i {
            position: absolute;
            left: 15px;
            font-size: 18px;
            color: #ec489a;
        }
        .admin-login .inputfield {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            outline: none;
        }
        .admin-login .btn_submit {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #a855f7, #ec489a);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            cursor: pointer;
        }
    </style>
</head>
<body>
<div class="container">
    <?php if (isAdminLoggedIn()): ?>
        <!-- Admin Panel Content -->
        <div class="navbar">
            <div><strong>Admin Panel</strong> | Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?></div>
            <div>
                <a href="admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="index.php" target="_blank"><i class="fas fa-globe"></i> User Site</a>
                <a href="admin.php?logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <?php if ($message) echo $message; ?>

        <div class="row">
            <!-- Pending Deposits -->
            <div class="col">
                <div class="card">
                    <h2><i class="fas fa-upload"></i> Pending Deposits</h2>
                    <?php
                    $result = $conn->query("SELECT d.*, u.username FROM deposits d JOIN users u ON d.user_id = u.id WHERE d.status = 'pending' ORDER BY d.created_at DESC");
                    if ($result->num_rows == 0): ?>
                        <p>No pending deposits.</p>
                    <?php else: ?>
                        <div style="overflow-x:auto;">
                            <table>
                                <thead>
                                    <tr><th>ID</th><th>User</th><th>Amount</th><th>TRX ID</th><th>Screenshot</th><th>Action</th></tr>
                                </thead>
                                <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                                        <td>Rs. <?php echo number_format($row['amount'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($row['trx_id']); ?></td>
                                        <td><a href="uploads/<?php echo $row['screenshot']; ?>" target="_blank">View</a></td>
                                        <td>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="deposit_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" name="approve_deposit" class="btn btn-success"><i class="fas fa-check"></i> Approve</button>
                                            </form>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="deposit_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" name="reject_deposit" class="btn btn-danger"><i class="fas fa-times"></i> Reject</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h2><i class="fas fa-download"></i> Pending Withdrawals</h2>
                    <?php
                    $result = $conn->query("SELECT w.*, u.username FROM withdrawals w JOIN users u ON w.user_id = u.id WHERE w.status = 'pending' ORDER BY w.created_at DESC");
                    if ($result->num_rows == 0): ?>
                        <p>No pending withdrawals.</p>
                    <?php else: ?>
                        <div style="overflow-x:auto;">
                            <table>
                                <thead>
                                    <tr><th>ID</th><th>User</th><th>Amount</th><th>Method</th><th>Account</th><th>Action</th></tr>
                                </thead>
                                <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                                        <td>Rs. <?php echo number_format($row['amount'], 2); ?></td>
                                        <td><?php echo strtoupper($row['method']); ?></td>
                                        <td><?php echo htmlspecialchars($row['account_number']); ?><br><?php echo htmlspecialchars($row['account_name']); ?></td>
                                        <td>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="withdraw_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" name="approve_withdraw" class="btn btn-success"><i class="fas fa-check"></i> Approve</button>
                                            </form>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="withdraw_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" name="reject_withdraw" class="btn btn-danger"><i class="fas fa-times"></i> Reject</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- All Users -->
            <div class="col">
                <div class="card">
                    <h2><i class="fas fa-users"></i> All Users</h2>
                    <?php
                    $users = $conn->query("SELECT id, username, full_name, mobile, balance, is_suspended, is_admin FROM users ORDER BY id DESC");
                    ?>
                    <div style="overflow-x:auto;">
                        <table>
                            <thead>
                                <tr><th>ID</th><th>Username</th><th>Full Name</th><th>Mobile</th><th>Balance</th><th>Status</th><th>Edit</th></tr>
                            </thead>
                            <tbody>
                            <?php while ($u = $users->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $u['id']; ?></td>
                                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                                    <td colspan="3">
                                        <form method="post" style="display:flex; gap:5px; flex-wrap:wrap;">
                                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($u['full_name']); ?>" style="width:120px;">
                                            <input type="text" name="mobile" value="<?php echo htmlspecialchars($u['mobile']); ?>" style="width:100px;">
                                            <input type="number" step="0.01" name="balance" value="<?php echo $u['balance']; ?>" style="width:100px;">
                                            <label><input type="checkbox" name="is_suspended" <?php echo $u['is_suspended'] ? 'checked' : ''; ?>> Suspend</label>
                                            <button type="submit" name="edit_user" class="btn">Update</button>
                                        </form>
                                    </td>
                                    <td><?php echo $u['is_suspended'] ? 'Suspended' : 'Active'; ?></td>
                                    <td><!-- edit form already inside previous column --></td>
                                </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- Admin Login Form -->
        <div class="card admin-login">
            <h2 style="text-align:center;">Admin Login</h2>
            <?php if ($message) echo $message; ?>
            <form method="post">
                <div class="input-control">
                    <i class="fas fa-user"></i>
                    <input class="inputfield" type="text" name="username" placeholder="Username" required>
                </div>
                <div class="input-control">
                    <i class="fas fa-lock"></i>
                    <input class="inputfield" type="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" name="admin_login" class="btn_submit">Login</button>
            </form>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
<?php $conn->close(