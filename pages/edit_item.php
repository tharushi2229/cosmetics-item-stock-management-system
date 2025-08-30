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
$item = null;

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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $item) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $current_image = $item['image'];
    
    // Handle image upload
    $image = $current_image;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "../images/";
        $image = basename($_FILES['image']['name']);
        $target_file = $target_dir . $image;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        // Check if image file is a actual image
        $check = getimagesize($_FILES['image']['tmp_name']);
        if ($check !== false) {
            // Allow certain file formats
            if ($imageFileType == "jpg" || $imageFileType == "png" || $imageFileType == "jpeg" || $imageFileType == "gif") {
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                    // Image uploaded successfully
                    // Delete old image if it's different from new one
                    if ($current_image && $current_image !== $image && file_exists($target_dir . $current_image)) {
                        unlink($target_dir . $current_image);
                    }
                } else {
                    $message = "Sorry, there was an error uploading your file.";
                    $message_type = 'error';
                }
            } else {
                $message = "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
                $message_type = 'error';
            }
        } else {
            $message = "File is not an image.";
            $message_type = 'error';
        }
    }
    
    if (empty($message)) {
        try {
            $stmt = $pdo->prepare("UPDATE items SET name = ?, price = ?, image = ? WHERE id = ?");
            $stmt->execute([$name, $price, $image, $item_id]);
            $message = "Item updated successfully!";
            $message_type = 'success';
            
            // Refresh item data
            $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
            $stmt->execute([$item_id]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $message = "Error updating item: " . $e->getMessage();
            $message_type = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/styles.css">
    <title>Edit Item - Cosmetics Store Management</title>
</head>
<body>
    <div class="container">
        <h1>Edit Item</h1>
        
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

        <?php if ($item): ?>
        <form action="edit_item.php?id=<?php echo $item_id; ?>" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="name">Item Name:</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($item['name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="quantity">Quantity (Cannot be edited):</label>
                <input type="number" id="quantity" name="quantity" value="<?php echo htmlspecialchars($item['quantity']); ?>" readonly disabled style="background-color: #f0f0f0;">
            </div>
            
            <div class="form-group">
                <label for="price">Price per Item:</label>
                <input type="number" id="price" name="price" step="0.01" min="0" value="<?php echo htmlspecialchars($item['price']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="image">Current Image:</label>
                <?php if (!empty($item['image'])): ?>
                    <img src="../images/<?php echo htmlspecialchars($item['image']); ?>" alt="Current image" style="max-width: 200px; display: block; margin-bottom: 10px;">
                <?php else: ?>
                    <p>No image uploaded</p>
                <?php endif; ?>
                <label for="image">Upload New Image (optional):</label>
                <input type="file" id="image" name="image" accept="image/*">
            </div>
            
            <button type="submit" class="btn btn-primary">Update Item</button>
            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
        </form>
        <?php else: ?>
            <p>Item not found or invalid item ID.</p>
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        <?php endif; ?>
    </div>
</body>
</html>
