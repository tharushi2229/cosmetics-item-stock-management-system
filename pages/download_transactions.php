<?php
session_start();
include '../db/database.php';

use Dompdf\Dompdf;
require_once '../vendor/autoload.php';

// Check if user is manager
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'manager') {
    header('Location: ../index.php');
    exit();
}

// Get filter parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Get transactions with prices
$query = "SELECT t.*, i.name as item_name, i.price as price 
          FROM transactions t 
          JOIN items i ON t.item_id = i.id 
          WHERE t.date BETWEEN ? AND ? 
          ORDER BY t.date DESC, t.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$start_date, $end_date]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Generate HTML content
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Transactions Report - <?php echo $start_date; ?> to <?php echo $end_date; ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9f9f9; color: #333; }
        h1, h3, p { color: #2c3e50; }
        table { width: 100%; border-collapse: collapse; box-shadow: 0 2px 8px rgba(0,0,0,0.1); background-color: #fff; }
        th, td { border: 1px solid #ddd; padding: 12px 15px; text-align: left; }
        th { background-color: #2980b9; color: #fff; font-weight: 600; }
        tbody tr:nth-child(even) { background-color: #f2f6fc; }
        tbody tr:hover { background-color: #d6e9f8; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { font-size: 28px; margin-bottom: 5px; }
        .header h3 { font-size: 20px; margin-bottom: 5px; }
        .header p { font-size: 14px; color: #7f8c8d; }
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
                <th>Issue Quantity Price</th>
                <th>Load Quantity Price</th>
                <th>Net Quantity</th>
                <th>Additional Notes</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($transactions)): ?>
                <tr>
                    <td colspan="8" style="text-align: center;">No transactions found</td>
                </tr>
            <?php else: ?>
                <?php foreach ($transactions as $transaction): ?>
                <tr>
                    <td><?php echo htmlspecialchars($transaction['date']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['item_name']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['issue_quantity']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['load_quantity']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['issue_quantity'] * $transaction['price']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['load_quantity'] * $transaction['price']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['load_quantity'] - $transaction['issue_quantity']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['additional_notes'] ?? ''); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
<?php
$content = ob_get_clean();

// Generate PDF
$dompdf = new Dompdf();
$dompdf->loadHtml($content);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('transactions_report_' . $start_date . '_to_' . $end_date . '.pdf');
?>
