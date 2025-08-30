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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];
    
    // Handle image upload
    $image = '';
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
            $stmt = $pdo->prepare("INSERT INTO items (name, quantity, price, image) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $quantity, $price, $image]);
            $message = "Item added successfully!";
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = "Error adding item: " . $e->getMessage();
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
    <title>Add Item - Cosmetics Store Management</title>
</head>
<body>
    <div class="container">
        <h1>Add New Item</h1>
        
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

        <form action="add_item.php" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="name">Item Name:</label>
                <input type="text" id="name" name="name" required>
            </div>
            
            <div class="form-group">
                <label for="quantity">Quantity:</label>
                <input type="number" id="quantity" name="quantity" min="0" required>
            </div>
            
            <div class="form-group">
                <label for="price">Price per Item:</label>
                <input type="number" id="price" name="price" step="0.01" min="0" required>
            </div>
            
            <div class="form-group">
                <label for="image">Item Image:</label>
                <input type="file" id="image" name="image" accept="image/*">
            </div>
            
            <button type="submit" class="btn btn-primary">Submit</button>
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </form>
    </div>
</body>
</html>
