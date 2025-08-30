<?php
session_start();
include '../db/database.php';

// Check if user is manager, redirect if not
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'manager') {
    header('Location: ../index.php');
    exit();
}

// Get filter parameters with validation
$filter_type = $_GET['filter_type'] ?? 'daily';
$start_date = $_GET['start_date'] ?? date('Y-m-d');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Handle different filter types with input validation
if ($filter_type === 'daily' && isset($_GET['date'])) {
    // Validate date format (YYYY-MM-DD)
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'])) {
        $start_date = $_GET['date'];
        $end_date = $_GET['date'];
    }
} elseif ($filter_type === 'monthly' && isset($_GET['month'])) {
    // Validate month format (YYYY-MM)
    if (preg_match('/^\d{4}-\d{2}$/', $_GET['month'])) {
        $month = $_GET['month'];
        $start_date = date('Y-m-01', strtotime($month));
        $end_date = date('Y-m-t', strtotime($month));
    }
} elseif ($filter_type === 'annually' && isset($_GET['year'])) {
    // Validate year format (YYYY)
    if (preg_match('/^\d{4}$/', $_GET['year'])) {
        $year = $_GET['year'];
        $start_date = $year . '-01-01';
        $end_date = $year . '-12-31';
    }
}

// Get transactions with filters and current quantity
$query = "SELECT t.*, i.name as item_name, i.price as price, i.quantity as current_quantity 
          FROM transactions t 
          JOIN items i ON t.item_id = i.id 
          WHERE t.date BETWEEN ? AND ? 
          ORDER BY t.date DESC, t.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$start_date, $end_date]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/styles.css">
    <title>Transactions - Cosmetics Store Management</title>
</head>
<body>
    <div class="container">
        <h1>Transaction History</h1>
        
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

        <!-- Filter Form -->
        <div class="search-bar">
            <form method="GET" action="transaction.php" id="filterForm" style="display: flex; align-items: center; gap: 10px;">
                <div style="margin-bottom: 10px; flex-grow: 1;">
                    <button type="button" class="btn btn-secondary" onclick="setFilterType('daily')">Daily</button>
                    <button type="button" class="btn btn-secondary" onclick="setFilterType('monthly')">Monthly</button>
                    <button type="button" class="btn btn-secondary" onclick="setFilterType('annually')">Annually</button>
                </div>
                <div id="filterInputs" style="flex-grow: 2;">
                    <!-- Filter inputs will be injected here -->
                </div>
                <input type="hidden" id="filter_type" name="filter_type" value="daily">
                <div style="display: flex; gap: 10px; align-items: center;">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="transaction.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <!-- Transactions Table -->
        <h2>Transaction Details (<?php echo $start_date; ?> to <?php echo $end_date; ?>)</h2>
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
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center;">No transactions found for the selected period.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($transaction['date']); ?></td>
                        <td><?php echo htmlspecialchars($transaction['item_name']); ?></td>
                        <td><?php echo htmlspecialchars($transaction['issue_quantity']); ?></td>
                        <td><?php echo htmlspecialchars($transaction['load_quantity']); ?></td>
<td id="issue_price_<?php echo $transaction['item_id']; ?>">Rs. <?php echo number_format(($transaction['issue_quantity']) * ($transaction['price'] ?? 0), 2); ?></td>
<td id="load_price_<?php echo $transaction['item_id']; ?>">Rs. <?php echo number_format(($transaction['load_quantity']) * ($transaction['price'] ?? 0), 2); ?></td>
<td><?php echo htmlspecialchars(($transaction['current_quantity'] + $transaction['load_quantity'] - $transaction['issue_quantity'])); ?></td>
                        <td><?php echo htmlspecialchars($transaction['notes'] ?? ''); ?></td>
                        <td>
                            <button class="btn btn-warning btn-sm" onclick="editTransaction(<?php echo $transaction['id']; ?>)">Edit</button>
                            <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?php echo $transaction['id']; ?>)">Delete</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        <a href="#" id="downloadLink" class="btn btn-success" style="display: none; margin-top: 10px;">Download PDF</a>
    </div>

    <script>
        function setFilterType(type) {
            const filterTypeInput = document.getElementById('filter_type');
            const filterInputsDiv = document.getElementById('filterInputs');
            filterTypeInput.value = type;

            // Preserve current input values if present
            let currentDate = document.getElementById('date') ? document.getElementById('date').value : '<?php echo $_GET['date'] ?? date('Y-m-d'); ?>';
            let currentMonth = document.getElementById('month') ? document.getElementById('month').value : '<?php echo $_GET['month'] ?? date('Y-m'); ?>';
            let currentYear = document.getElementById('year') ? document.getElementById('year').value : '<?php echo $_GET['year'] ?? date('Y'); ?>';

            if (type === 'daily') {
                filterInputsDiv.innerHTML = `
                    <label for="date">Date:</label>
                    <input type="date" id="date" name="date" value="${currentDate}" required>
                `;
            } else if (type === 'monthly') {
                filterInputsDiv.innerHTML = `
                    <label for="month">Month:</label>
                    <input type="month" id="month" name="month" value="${currentMonth}" required>
                `;
            } else if (type === 'annually') {
                filterInputsDiv.innerHTML = `
                    <label for="year">Year:</label>
                    <input type="number" id="year" name="year" min="2000" max="<?php echo date('Y'); ?>" value="${currentYear}" required>
                `;
            }
            updateDownloadLink();
            toggleDownloadButton();
        }

        function updateDownloadLink() {
            const filterType = document.getElementById('filter_type').value;
            let url = '';
            if (filterType === 'daily') {
                const date = document.getElementById('date').value;
                url = `download_daily_transactions.php?date=${date}`;
            } else if (filterType === 'monthly') {
                const month = document.getElementById('month').value;
                url = `download_monthly_transactions.php?month=${month}`;
            } else if (filterType === 'annually') {
                const year = document.getElementById('year').value;
                url = `download_annual_transactions.php?year=${year}`;
            }
            document.getElementById('downloadLink').href = url;
        }

        function toggleDownloadButton() {
            const filterType = document.getElementById('filter_type').value;
            const downloadLink = document.getElementById('downloadLink');
            // Show download button only if filter parameters are present in URL
            const urlParams = new URLSearchParams(window.location.search);
            if (
                (filterType === 'daily' && urlParams.has('date')) ||
                (filterType === 'monthly' && urlParams.has('month')) ||
                (filterType === 'annually' && urlParams.has('year'))
            ) {
                downloadLink.style.display = 'inline-block';
            } else {
                downloadLink.style.display = 'none';
            }
        }

        document.getElementById('filterForm').addEventListener('input', updateDownloadLink);

        // Initialize filter inputs on page load
        window.onload = function() {
            setFilterType('<?php echo $_GET['filter_type'] ?? 'daily'; ?>');
        };

        function editTransaction(transactionId) {
            // Redirect to edit page or show modal
            window.location.href = `edit_transaction.php?id=${transactionId}`;
        }

        function confirmDelete(transactionId) {
            if (confirm('Are you sure you want to delete this transaction? This action cannot be undone and will affect stock levels.')) {
                // Redirect to delete script
                window.location.href = `delete_transaction.php?id=${transactionId}`;
            }
        }
    </script>
</body>
</html>
