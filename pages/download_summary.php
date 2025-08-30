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

// Get all items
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

// Generate HTML content
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Inventory Summary Report</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f9f9f9; color: #333; }
        h1, h2, h3, p { color: #2c3e50; }
        table { width: 100%; border-collapse: collapse; box-shadow: 0 2px 8px rgba(0,0,0,0.1); background-color: #fff; margin-bottom: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px 15px; text-align: left; }
        th { background-color: #2980b9; color: #fff; font-weight: 600; }
        tbody tr:nth-child(even) { background-color: #f2f6fc; }
        tbody tr:hover { background-color: #d6e9f8; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { font-size: 28px; margin-bottom: 5px; }
        .header h3 { font-size: 20px; margin-bottom: 5px; }
        .header p { font-size: 14px; color: #7f8c8d; }
        .summary-stats { margin-bottom: 30px; text-align: center; }
        .stat-box { 
            display: inline-block; 
            margin: 15px; 
            padding: 20px; 
            border: 2px solid #2980b9; 
            border-radius: 8px;
            text-align: center;
            min-width: 140px;
            background-color: #fff;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        .stat-box h3 { color: #2980b9; margin-bottom: 10px; font-size: 16px; }
        .stat-box p { font-size: 24px; font-weight: bold; color: #2c3e50; margin: 0; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Inventory Summary Report</h1>
        <h3>Generated on: <?php echo date('Y-m-d H:i:s'); ?></h3>
    </div>
    
    <div class="summary-stats" style="text-align: center;">
        <div class="stat-box">
            <h3>Total Items</h3>
            <p style="font-size: 24px; font-weight: bold;"><?php echo $total_items; ?></p>
        </div>
        <div class="stat-box">
            <h3>Total Stock</h3>
            <p style="font-size: 24px; font-weight: bold;"><?php echo $total_stock; ?></p>
        </div>
        <div class="stat-box">
            <h3>Total Value</h3>
            <p style="font-size: 24px; font-weight: bold;">$<?php echo number_format($total_value, 2); ?></p>
        </div>
    </div>

    <h2>All Items Details</h2>
    <table>
        <thead>
            <tr>
                <th>Item Name</th>
                <th>Current Stock</th>
                <th>Price per Item</th>
                <th>Total Value</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['name']); ?></td>
                <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                <td>Rs. <?php echo number_format($item['price'], 2); ?></td>
                <td>Rs. <?php echo number_format($item['quantity'] * $item['price'], 2); ?></td>
            </tr>
            <?php endforeach; ?>
            <tr style="font-weight: bold;">
                <td colspan="3" style="text-align: right;">Grand Total:</td>
                <td>$<?php echo number_format($total_value, 2); ?></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
<?php
$html = ob_get_clean();

// Initialize Dompdf and load HTML
$dompdf = new Dompdf();
$dompdf->loadHtml($html);

// (Optional) Setup paper size and orientation
$dompdf->setPaper('A4', 'portrait');

// Render the HTML as PDF
$dompdf->render();

// Output the generated PDF to browser for download
$dompdf->stream("inventory_summary_" . date('Y-m-d') . ".pdf", ["Attachment" => true]);
exit();
?>
