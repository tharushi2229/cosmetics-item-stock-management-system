<?php
session_start();
include '../db/database.php';

// Check if user is manager, redirect if not
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'manager') {
    header('Location: ../index.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: transaction.php');
    exit();
}

$transaction_id = (int)$_GET['id'];

try {
    $pdo->beginTransaction();

    // Get transaction details
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ?");
    $stmt->execute([$transaction_id]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$transaction) {
        throw new Exception("Transaction not found.");
    }

    // Update stock: reverse the transaction
    $stmt = $pdo->prepare("UPDATE items SET quantity = quantity + ? - ? WHERE id = ?");
    $stmt->execute([$transaction['issue_quantity'], $transaction['load_quantity'], $transaction['item_id']]);

    // Delete the transaction
    $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
    $stmt->execute([$transaction_id]);

    $pdo->commit();

    header('Location: transaction.php?message=Transaction deleted successfully');
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    $error_message = $e->getMessage();
    header('Location: transaction.php?error=' . urlencode($error_message));
    exit();
}
?>
