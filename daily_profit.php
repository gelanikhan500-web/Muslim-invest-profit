<?php
// daily_profit.php – run via cron (e.g., 0 0 * * * php /path/to/daily_profit.php)

require_once 'config.php'; // assumes config.php has database connection

// Disable time limit for long execution
set_time_limit(0);

// Start transaction
$conn->begin_transaction();

try {
    // Get all active users (not suspended)
    $users = $conn->query("SELECT id, balance FROM users WHERE is_suspended = 0");

    if ($users->num_rows == 0) {
        echo "No active users found.\n";
        $conn->commit();
        exit;
    }

    $today = date('Y-m-d H:i:s');
    $updated = 0;

    while ($user = $users->fetch_assoc()) {
        $user_id = $user['id'];
        $current_balance = floatval($user['balance']);
        $profit = $current_balance * 0.10; // 10%

        if ($profit <= 0) {
            continue; // no profit for zero balance
        }

        $new_balance = $current_balance + $profit;

        // Update user balance
        $stmt = $conn->prepare("UPDATE users SET balance = ?, last_profit_date = ? WHERE id = ?");
        $stmt->bind_param("dsi", $new_balance, $today, $user_id);
        $stmt->execute();

        // Insert profit record
        $stmt2 = $conn->prepare("INSERT INTO profits (user_id, amount, balance_before, balance_after) VALUES (?, ?, ?, ?)");
        $stmt2->bind_param("iddd", $user_id, $profit, $current_balance, $new_balance);
        $stmt2->execute();

        $updated++;
    }

    $conn->commit();
    echo "Profit credited to $updated users at " . date('Y-m-d H:i:s') . "\n";

} catch (Exception $e) {
    $conn->rollback();
    echo "Error: " . $e->getMessage() . "\n";
}
?>