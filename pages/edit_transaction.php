<?php
session_start();
include '../db/database.php';

// Check if user is manager, redirect if not
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'manager') {
    header('Location: ../index.php');
    exit();
}

$message = '';
$message_type = '';

// Get transaction details
if (isset($_GET['id'])) {
    $transaction_id = (int)$_GET['id'];
    
    $stmt = $pdo->prepare("SELECT t.*, i.name as item_name, i.price as price 
                          FROM transactions t 
                          JOIN items i ON t.item_id = i.id 
                          WHERE t.id = ?");
    $stmt->execute([$transaction_id]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$transaction) {
        header('Location: transaction.php?error=Transaction not found');
        exit();
    }
}

// Get all items for dropdown
$stmt = $pdo->query("SELECT * FROM items ORDER BY name");
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transaction_id = (int)$_POST['transaction_id'];
    $item_id = (int)$_POST['item_id'];
    $date = $_POST['date'];
    $issue_quantity = (int)$_POST['issue_quantity'];
    $load_quantity = (int)$_POST['load_quantity'];
    $notes = $_POST['notes'];
    
    try {
        $pdo->beginTransaction();
        
        // Get original transaction details
        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ?");
        $stmt->execute([$transaction_id]);
        $original_transaction = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$original_transaction) {
            throw new Exception("Transaction not found.");
        }
        
        // First, reverse the original transaction's effect on stock
        $stmt = $pdo->prepare("UPDATE items SET quantity = quantity + ? - ? WHERE id = ?");
        $stmt->execute([$original_transaction['issue_quantity'], $original_transaction['load_quantity'], $original_transaction['item_id']]);
        
        // Validate new quantities
        $stmt = $pdo->prepare("SELECT quantity FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $current_stock = $stmt->fetchColumn();
        
        // Validate: issue quantity should be <= current stock + load quantity
        if ($issue_quantity > ($current_stock + $load_quantity)) {
            throw new Exception("Cannot issue $issue_quantity items. Available stock after load: " . ($current_stock + $load_quantity));
        }
        
        // Apply the new transaction to stock
        $stmt = $pdo->prepare("UPDATE items SET quantity = quantity - ? + ? WHERE id = ?");
        $stmt->execute([$issue_quantity, $load_quantity, $item_id]);
        
        // Update the transaction
        $stmt = $pdo->prepare("UPDATE transactions SET item_id = ?, date = ?, issue_quantity = ?, load_quantity = ?, notes = ? WHERE id = ?");
        $stmt->execute([$item_id, $date, $issue_quantity, $load_quantity, $notes, $transaction_id]);
        
        $pdo->commit();
        
        $message = "Transaction updated successfully!";
        $message_type = 'success';
        
        // Refresh transaction data
        $stmt = $pdo->prepare("SELECT t.*, i.name as item_name, i.price as price 
                              FROM transactions t 
                              JOIN items i ON t.item_id = i.id 
                              WHERE t.id = ?");
        $stmt->execute([$transaction_id]);
        $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Error updating transaction: " . $e->getMessage();
        $message_type = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/styles.css">
    <title>Edit Transaction - Cosmetics Store Management</title>
</head>
<body>
    <div class="container">
        <h1>Edit Transaction</h1>
        
        <!-- Navigation Menu -->
        <div class="nav-menu">
            <a href="dashboard.php">Dashboard</a>
            <a href="add_item.php">Add Item</a>
            <a href="daily_issue_load.php">Daily Issue/Load</a>
            <?php if ($_SESSION['user_role'] === 'manager'): ?>
                <a href="transaction.php">Transactions</a>
                <a href="summary.php">Summary</a>
            <?php endif; ?>
            <a href="../logout.php" style="margin-left: auto;">Logout</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type === 'success' ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($transaction)): ?>
        <form action="edit_transaction.php" method="POST">
            <input type="hidden" name="transaction_id" value="<?php echo $transaction['id']; ?>">
            
            <div class="form-group">
                <label for="date">Date:</label>
                <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($transaction['date']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="item_id">Item:</label>
                <select id="item_id" name="item_id" required>
                    <?php foreach ($items as $item): ?>
                        <option value="<?php echo $item['id']; ?>" <?php echo $item['id'] == $transaction['item_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($item['name']); ?> (Current Stock: <?php echo $item['quantity']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="issue_quantity">Issue Quantity:</label>
                <input type="number" id="issue_quantity" name="issue_quantity" min="0" value="<?php echo htmlspecialchars($transaction['issue_quantity']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="load_quantity">Load Quantity:</label>
                <input type="number" id="load_quantity" name="load_quantity" min="0" value="<?php echo htmlspecialchars($transaction['load_quantity']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="notes">Notes:</label>
                <textarea id="notes" name="notes" placeholder="Additional notes"><?php echo htmlspecialchars($transaction['notes'] ?? ''); ?></textarea>
            </div>
            
            <div style="margin-top: 20px;">
                <button type="submit" class="btn btn-primary">Update Transaction</button>
                <a href="transaction.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
        <?php else: ?>
            <p>Transaction not found.</p>
            <a href="transaction.php" class="btn btn-secondary">Back to Transactions</a>
        <?php endif; ?>
    </div>
</body>
</html>
