<?php
session_start();
include '../db/database.php';

// Check user role and redirect if not logged in
if (!isset($_SESSION['user_role'])) {
    header('Location: ../index.php');
    exit();
}

$message = '';
$message_type = '';

// Get all items from database
$stmt = $pdo->query("SELECT * FROM items ORDER BY name");
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = date('Y-m-d');
    $transactions = $_POST['transactions'];
    
    try {
        $pdo->beginTransaction();
        
        // First, validate all transactions
        $validation_errors = [];
        foreach ($transactions as $item_id => $transaction) {
            $issue_qty = (int)$transaction['issue_qty'];
            $load_qty = (int)$transaction['load_qty'];
            
            if ($issue_qty > 0 || $load_qty > 0) {
                // Get current stock for validation
                $stmt = $pdo->prepare("SELECT quantity FROM items WHERE id = ?");
                $stmt->execute([$item_id]);
                $current_stock = $stmt->fetchColumn();
                
                // Validate: issue quantity should be <= current stock + load quantity
                if ($issue_qty > ($current_stock + $load_qty)) {
                    $item_name = '';
                    foreach ($items as $item) {
                        if ($item['id'] == $item_id) {
                            $item_name = $item['name'];
                            break;
                        }
                    }
                    $validation_errors[] = "Cannot issue $issue_qty of $item_name. Available stock after load: " . ($current_stock + $load_qty);
                }
            }
        }
        
        if (!empty($validation_errors)) {
            throw new Exception(implode("<br>", $validation_errors));
        }
        
        // Process transactions if validation passes
        foreach ($transactions as $item_id => $transaction) {
            $issue_qty = (int)$transaction['issue_qty'];
            $load_qty = (int)$transaction['load_qty'];
            $notes = $transaction['notes'];
            
            if ($issue_qty > 0 || $load_qty > 0) {
                // Update item stock
                $stmt = $pdo->prepare("UPDATE items SET quantity = quantity - ? + ? WHERE id = ?");
                $stmt->execute([$issue_qty, $load_qty, $item_id]);
                
                // Record transaction
                $stmt = $pdo->prepare("INSERT INTO transactions (item_id, date, issue_quantity, load_quantity, notes) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$item_id, $date, $issue_qty, $load_qty, $notes]);
            }
        }
        
        $pdo->commit();
        $message = "Transactions recorded successfully!";
        $message_type = 'success';
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $message = "Error recording transactions: " . $e->getMessage();
        $message_type = 'error';
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = $e->getMessage();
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
    <title>Daily Issue/Load - Cosmetics Store Management</title>
</head>
<body>
    <div class="container">
        <h1>Daily Issue and Load</h1>
        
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

        <form action="daily_issue_load.php" method="POST">
            <h2>Current Stock Levels</h2>
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Item Name</th>
                        <th>Current Stock</th>
                        <th>Issue Quantity</th>
                        <th>Load Quantity</th>
                        <th>Issue Quantity Price</th>
                        <th>Load Quantity Price</th>
                        <th>Net Quantity</th>
                        <th>Additional Notes</th>
                        
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <?php if (!empty($item['image'])): ?>
                                <img src="../images/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" width="50" height="50">
                            <?php else: ?>
                                No Image
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                        <td>
                            <input type="number" name="transactions[<?php echo $item['id']; ?>][issue_qty]" 
                                   min="0" value="0" 
                                   onchange="calculateNewStock(<?php echo $item['id']; ?>, <?php echo $item['quantity']; ?>)"
                                   id="issue_qty_<?php echo $item['id']; ?>">
                        </td>
                        <td>
                            <input type="number" name="transactions[<?php echo $item['id']; ?>][load_qty]" 
                                   min="0" value="0" 
                                   onchange="updateIssueMax(<?php echo $item['id']; ?>, <?php echo $item['quantity']; ?>); calculateNewStock(<?php echo $item['id']; ?>, <?php echo $item['quantity']; ?>)"
                                   id="load_qty_<?php echo $item['id']; ?>">
                        </td>
                        <td id="issue_price_<?php echo $item['id']; ?>">Rs. 0.00</td>
                        <td id="load_price_<?php echo $item['id']; ?>">Rs. 0.00</td>
                        <td id="new_stock_<?php echo $item['id']; ?>"><?php echo $item['quantity']; ?></td>
                        <td>
                            <input type="text" name="transactions[<?php echo $item['id']; ?>][notes]" 
                                   placeholder="Additional notes">
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div style="margin-top: 20px;">
                <button type="submit" class="btn btn-primary">Submit Transactions</button>
            </div>
        </form>
    </div>

    <script>
    function calculateNewStock(itemId, currentStock) {
        const issueQty = document.querySelector(`input[name="transactions[${itemId}][issue_qty]"]`).value || 0;
        const loadQty = document.querySelector(`input[name="transactions[${itemId}][load_qty]"]`).value || 0;
        const newStock = parseInt(currentStock) - parseInt(issueQty) + parseInt(loadQty);
        document.getElementById(`new_stock_${itemId}`).textContent = newStock;

        // Calculate prices
        const itemPrice = <?php echo json_encode($items); ?>.find(item => item.id == itemId).price;
        const issuePrice = issueQty * itemPrice;
        const loadPrice = loadQty * itemPrice;

        document.getElementById(`issue_price_${itemId}`).textContent = `Rs. ${issuePrice.toFixed(2)}`;
        document.getElementById(`load_price_${itemId}`).textContent = `Rs. ${loadPrice.toFixed(2)}`;
    }

    function updateIssueMax(itemId, currentStock) {
        const loadQty = document.getElementById(`load_qty_${itemId}`).value || 0;
        const issueInput = document.getElementById(`issue_qty_${itemId}`);
        const maxIssue = parseInt(currentStock) + parseInt(loadQty);
        
        // Update the max attribute
        issueInput.max = maxIssue;
        
        // If current issue quantity exceeds the new max, adjust it
        if (parseInt(issueInput.value) > maxIssue) {
            issueInput.value = maxIssue;
            calculateNewStock(itemId, currentStock);
        }
    }

    // Initialize max values on page load
    document.addEventListener('DOMContentLoaded', function() {
        <?php foreach ($items as $item): ?>
        updateIssueMax(<?php echo $item['id']; ?>, <?php echo $item['quantity']; ?>);
        <?php endforeach; ?>
    });
    </script>
</body>
</html>
