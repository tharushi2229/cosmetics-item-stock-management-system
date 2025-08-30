<?php
session_start();
include '../db/database.php';

// Check if user is manager, redirect if not
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'manager') {
    header('Location: ../index.php');
    exit();
}

// Get all items with current stock
$stmt = $pdo->query("SELECT * FROM items ORDER BY name");
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_items = count($items);
$total_stock = 0;
$total_value = 0;

foreach ($items as $item) {
    $total_stock += $item['quantity'];
    $total_value += $item['quantity'] * $item['price'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/styles.css">
    <title>Summary - Cosmetics Store Management</title>
</head>
<body>
    <div class="container">
        <h1>Inventory Summary</h1>
        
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

        <!-- Summary Statistics -->
        <div style="background: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 20px;">
            <h2>Summary Statistics</h2>
            <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                <div style="background: white; padding: 15px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <h3>Total Items</h3>
                    <p style="font-size: 24px; font-weight: bold; color: #007bff;"><?php echo $total_items; ?></p>
                </div>
                <div style="background: white; padding: 15px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <h3>Total Stock</h3>
                    <p style="font-size: 24px; font-weight: bold; color: #28a745;"><?php echo $total_stock; ?></p>
                </div>
                <div style="background: white; padding: 15px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <h3>Total Value</h3>
                    <p style="font-size: 24px; font-weight: bold; color: #dc3545;">Rs. <?php echo number_format($total_value, 2); ?></p>
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <h2>All Items in Database</h2>
        <table>
            <thead>
                <tr>
                    <th>Item Name</th>
                    <th>Current Stock</th>
                    <th>Price per Item</th>
                    <th>Total Value</th>
                    <th>Image</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                    <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                    <td>Rs. <?php echo number_format($item['price'], 2); ?></td>
                    <td>Rs. <?php echo number_format($item['quantity'] * $item['price'], 2); ?></td>
                    <td>
                        <?php if (!empty($item['image'])): ?>
                            <img src="../images/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" width="50" height="50">
                        <?php else: ?>
                            No Image
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Download Button -->
        <div style="margin-top: 20px;">
            <a href="download_summary.php" class="btn btn-success">Download Summary as PDF</a>
        </div>
    </div>
</body>
</html>
