<?php
session_start();
include '../db/database.php';

// Check if user is manager
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'manager') {
    header('Location: ../index.php');
    exit();
}

// Get filter parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Get transactions
$query = "SELECT t.*, i.name as item_name 
          FROM transactions t 
          JOIN items i ON t.item_id = i.id 
          WHERE t.date BETWEEN ? AND ? 
          ORDER BY t.date DESC, t.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$start_date, $end_date]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Generate PDF content
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Transactions Report - <?php echo $start_date; ?> to <?php echo $end_date; ?></title>
    <style>
        body { font-family: Arial, sans-serif; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .header { text-align: center; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Transactions Report</h1>
        <h3>Period: <?php echo $start_date; ?> to <?php echo $end_date; ?></h3>
        <p>Generated on: <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Item Name</th>
                <th>Issue Quantity</th>
                <th>Load Quantity</th>
                <th>Net Change</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($transactions)): ?>
                <tr>
                    <td colspan="6" style="text-align: center;">No transactions found</td>
                </tr>
            <?php else: ?>
                <?php foreach ($transactions as $transaction): ?>
                <tr>
                    <td><?php echo htmlspecialchars($transaction['date']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['item_name']); ?></td>
                    <td>Rs. <?php echo htmlspecialchars($transaction['issue_quantity']); ?></td>
                    <td>Rs. <?php echo htmlspecialchars($transaction['load_quantity']); ?></td>
                    <td>Rs. <?php echo ($transaction['load_quantity'] - $transaction['issue_quantity']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['notes']); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
<?php
$html = ob_get_clean();

// Set headers for PDF download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="transactions_report_' . $start_date . '_to_' . $end_date . '.pdf"');

// Use external service to convert HTML to PDF (you might want to use a proper PDF library)
// For now, we'll output HTML that can be printed as PDF
echo $html;
?>
