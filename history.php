<?php
session_start();
require_once 'config.php'; // assumes config.php has database connection

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch deposit history
$deposits = [];
$stmt = $conn->prepare("SELECT id, amount, trx_id, screenshot, status, created_at FROM deposits WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$dep_result = $stmt->get_result();
while ($row = $dep_result->fetch_assoc()) {
    $deposits[] = $row;
}
$stmt->close();

// Fetch withdrawal history
$withdrawals = [];
$stmt = $conn->prepare("SELECT id, amount, method, account_number, account_name, status, created_at FROM withdrawals WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$with_result = $stmt->get_result();
while ($row = $with_result->fetch_assoc()) {
    $withdrawals[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - Muslim Profit</title>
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
            max-width: 1200px;
            margin: 0 auto;
        }
        .card {
            background: rgba(255,255,255,0.95);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            backdrop-filter: blur(10px);
        }
        h2 {
            margin-bottom: 20px;
            color: #333;
            border-left: 4px solid #ec489a;
            padding-left: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            overflow-x: auto;
            display: block;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f2f2f2;
            font-weight: 600;
        }
        .status-pending {
            color: #f39c12;
            font-weight: bold;
        }
        .status-approved {
            color: #2ecc71;
            font-weight: bold;
        }
        .status-rejected {
            color: #e74c3c;
            font-weight: bold;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: white;
            text-decoration: none;
            background: rgba(0,0,0,0.2);
            padding: 8px 15px;
            border-radius: 20px;
            transition: 0.3s;
        }
        .back-link a:hover {
            background: rgba(0,0,0,0.4);
        }
        .no-data {
            text-align: center;
            padding: 20px;
            color: #777;
        }
        .view-screenshot {
            color: #3498db;
            text-decoration: none;
        }
        .view-screenshot:hover {
            text-decoration: underline;
        }
        @media (max-width: 768px) {
            .card {
                padding: 15px;
            }
            th, td {
                font-size: 12px;
                padding: 8px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <h2><i class="fas fa-history"></i> Deposit History</h2>
        <?php if (empty($deposits)): ?>
            <div class="no-data">No deposit requests found.</div>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>TRX ID</th>
                            <th>Screenshot</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($deposits as $dep): ?>
                        <tr>
                            <td><?php echo date('d-m-Y H:i', strtotime($dep['created_at'])); ?></td>
                            <td>Rs. <?php echo number_format($dep['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($dep['trx_id']); ?></td>
                            <td>
                                <?php if ($dep['screenshot']): ?>
                                    <a href="uploads/<?php echo $dep['screenshot']; ?>" target="_blank" class="view-screenshot">View</a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="status-<?php echo $dep['status']; ?>"><?php echo ucfirst($dep['status']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2><i class="fas fa-history"></i> Withdrawal History</h2>
        <?php if (empty($withdrawals)): ?>
            <div class="no-data">No withdrawal requests found.</div>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Account Number</th>
                            <th>Account Name</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($withdrawals as $wd): ?>
                        <tr>
                            <td><?php echo date('d-m-Y H:i', strtotime($wd['created_at'])); ?></td>
                            <td>Rs. <?php echo number_format($wd['amount'], 2); ?></td>
                            <td><?php echo strtoupper($wd['method']); ?></td>
                            <td><?php echo htmlspecialchars($wd['account_number']); ?></td>
                            <td><?php echo htmlspecialchars($wd['account_name']); ?></td>
                            <td class="status-<?php echo $wd['status']; ?>"><?php echo ucfirst($wd['status']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="back-link">
        <a href="dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>
</div>
</body>
</html>