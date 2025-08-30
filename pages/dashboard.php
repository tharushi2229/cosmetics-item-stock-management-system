<?php
session_start();
include '../db/database.php';

// Check user role and redirect if not logged in
if (!isset($_SESSION['user_role'])) {
    header('Location: ../index.php');
    exit();
}

// Get all items from database
$stmt = $pdo->query("SELECT * FROM items ORDER BY name");
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/styles.css">
    <title>Dashboard - Cosmetics Store Management</title>
</head>
<body>
    <div class="container">
        <h1>Dashboard</h1>
        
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

        <!-- Search Bar -->
        <div class="search-bar">
            <input type="text" id="searchInput" placeholder="Search items...">
            <button onclick="searchItems()" style="margin-left: 10px; padding: 8px 12px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">Search</button>
        </div>

        <!-- Items Cards -->
        <h2>Item Details</h2>
        <div style="display: flex; flex-wrap: wrap; gap: 20px;">
            <?php foreach ($items as $item): ?>
            <div class="item-card" style="background: #f9f9f9; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); width: 300px; padding: 15px; box-sizing: border-box;">
                <?php if (!empty($item['image'])): ?>
                    <img src="../images/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 100%; height: auto; border-radius: 5px;">
                <?php else: ?>
                    <div style="width: 100%; height: 150px; background: #ddd; display: flex; align-items: center; justify-content: center; border-radius: 5px;">No Image</div>
                <?php endif; ?>
                <h3 style="margin-top: 10px;"><?php echo htmlspecialchars($item['name']); ?></h3>
                <p><strong>Quantity:</strong> <?php echo htmlspecialchars($item['quantity']); ?></p>
                <p><strong>Price per item:</strong> Rs. <?php echo number_format($item['price'], 2); ?></p>
                <p><strong>Total Cost:</strong> Rs. <?php echo number_format($item['quantity'] * $item['price'], 2); ?></p>
                <div style="display: flex; gap: 10px; margin-top: 10px;">
                    <a href="edit_item.php?id=<?php echo $item['id']; ?>" style="flex: 1; background-color: #f0ad4e; border: none; padding: 8px; color: white; border-radius: 4px; cursor: pointer; text-decoration: none; text-align: center;">Edit</a>
                    <a href="delete_item.php?id=<?php echo $item['id']; ?>" style="flex: 1; background-color: #d9534f; border: none; padding: 8px; color: white; border-radius: 4px; cursor: pointer; text-decoration: none; text-align: center;">Delete</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
    function searchItems() {
        var input, filter, cards, card, h3, i, txtValue;
        input = document.getElementById("searchInput");
        filter = input.value.toUpperCase();
        // Select all item cards by class
        cards = document.querySelectorAll('.item-card');
        
        for (i = 0; i < cards.length; i++) {
            card = cards[i];
            h3 = card.getElementsByTagName("h3")[0];
            if (h3) {
                txtValue = h3.textContent || h3.innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    card.style.display = "";
                } else {
                    card.style.display = "none";
                }
            }       
        }
    }
    </script>
</body>
</html>
