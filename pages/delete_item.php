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

// Get item ID from URL parameter
if (isset($_GET['id'])) {
    $item_id = $_GET['id'];
    
    // Fetch item details
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$item) {
        $message = "Item not found!";
        $message_type = 'error';
    }
} else {
    $message = "No item specified!";
    $message_type = 'error';
}

// Handle deletion confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm']) && $item) {
    if ($_POST['confirm'] === 'yes') {
        try {
            // Delete item image file if exists
            if ($item['image']) {
                $image_path = "../images/" . $item['image'];
                if (file_exists($image_path)) {
                    unlink($image_path);
                }
            }
            
            // Delete item from database
            $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
            $stmt->execute([$item_id]);
            
            header('Location: dashboard.php?message=Item+deleted+successfully');
            exit();
        } catch (PDOException $e) {
            $message = "Error deleting item: " . $e->getMessage();
            $message_type = 'error';
        }
    } else {
        // Redirect back to dashboard if deletion cancelled
        header('Location: dashboard.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/styles.css">
    <title>Delete Item - Cosmetics Store Management</title>
</head>
<body>
    <div class="container">
        <h1>Delete Item</h1>
        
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
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        <?php elseif ($item): ?>
            <p>Are you sure you want to delete the item: <strong><?php echo htmlspecialchars($item['name']); ?></strong>?</p>
            <form method="POST" action="delete_item.php?id=<?php echo $item_id; ?>">
                <button type="submit" name="confirm" value="yes" class="btn btn-danger">Yes, Delete</button>
                <button type="submit" name="confirm" value="no" class="btn btn-secondary">Cancel</button>
            </form>
        <?php else: ?>
            <p>Invalid item ID.</p>
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        <?php endif; ?>
    </div>
</body>
</html>
