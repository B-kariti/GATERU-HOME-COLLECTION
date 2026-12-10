
<?php
// Use Kenya local time
date_default_timezone_set('Africa/Nairobi');

require_once "../includes/auth_check.php";
requireRole("admin");

require_once "../config/database.php";

// Default reporting period: first day of current month to today
$today = date('Y-m-d');
$firstDay = date('Y-m-01');

$startDate = $_GET['start_date'] ?? $firstDay;
$endDate = $_GET['end_date'] ?? $today;

// Validate dates
function validDate($date) {
    if (!is_string($date)) {
        return false;
    }

    $parts = explode('-', $date);

    return count($parts) === 3
        && checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0])
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
}

if (
    !validDate($startDate) ||
    !validDate($endDate) ||
    $startDate > $endDate ||
    $endDate > $today
) {
    $startDate = $firstDay;
    $endDate = $today;
    $dateError = "Invalid date range. Please select valid dates.";
} else {
    $dateError = "";
}

$params = [$startDate, $endDate];

// Total sales and number of transactions
$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_transactions,
        COALESCE(SUM(total_amount), 0) AS total_sales
    FROM sales
    WHERE sale_status = 'completed'
      AND DATE(sale_date) BETWEEN ? AND ?
");

$stmt->execute($params);
$salesData = $stmt->fetch(PDO::FETCH_ASSOC);

$totalSales = (float)$salesData['total_sales'];
$totalTransactions = (int)$salesData['total_transactions'];

// Cost of goods sold
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(si.quantity * si.unit_cost), 0)
    FROM sale_items si
    INNER JOIN sales s ON si.sale_id = s.id
    WHERE s.sale_status = 'completed'
      AND DATE(s.sale_date) BETWEEN ? AND ?
");

$stmt->execute($params);
$costOfGoods = (float)$stmt->fetchColumn();

// Gross profit
$grossProfit = $totalSales - $costOfGoods;

// Total expenses
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM expenses
    WHERE DATE(expense_date) BETWEEN ? AND ?
");

$stmt->execute($params);
$totalExpenses = (float)$stmt->fetchColumn();

// Expense breakdown by category
$stmt = $conn->prepare("
    SELECT
        COALESCE(NULLIF(category, ''), 'Other') AS category,
        COUNT(*) AS expense_count,
        COALESCE(SUM(amount), 0) AS category_total
    FROM expenses
    WHERE DATE(expense_date) BETWEEN ? AND ?
    GROUP BY COALESCE(NULLIF(category, ''), 'Other')
    ORDER BY category_total DESC
");

$stmt->execute($params);
$expenseBreakdown = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Net profit
$netProfit = $grossProfit - $totalExpenses;

// Payments received for sales in the selected period
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(p.amount), 0)
    FROM payments p
    INNER JOIN sales s ON p.sale_id = s.id
    WHERE s.sale_status = 'completed'
      AND DATE(s.sale_date) BETWEEN ? AND ?
");

$stmt->execute($params);
$totalPayments = (float)$stmt->fetchColumn();

// Outstanding balances for sales in the selected period
$stmt = $conn->prepare("
    SELECT COALESCE(
        SUM(GREATEST(s.total_amount - COALESCE(p.paid_amount, 0), 0)),
        0
    )
    FROM sales s
    LEFT JOIN (
        SELECT sale_id, SUM(amount) AS paid_amount
        FROM payments
        GROUP BY sale_id
    ) p ON p.sale_id = s.id
    WHERE s.sale_status = 'completed'
      AND DATE(s.sale_date) BETWEEN ? AND ?
");

$stmt->execute($params);
$outstandingPayments = (float)$stmt->fetchColumn();

// Current inventory figures
$totalProducts = (int)$conn->query("
    SELECT COUNT(*) FROM products
")->fetchColumn();

$totalStockUnits = (int)$conn->query("
    SELECT COALESCE(SUM(stock_quantity), 0)
    FROM products
")->fetchColumn();

$lowStockCount = (int)$conn->query("
    SELECT COUNT(*)
    FROM products
    WHERE stock_quantity <= reorder_level
")->fetchColumn();

// Products requiring restocking
$lowStockProducts = $conn->query("
    SELECT product_name, sku, stock_quantity, reorder_level
    FROM products
    WHERE stock_quantity <= reorder_level
    ORDER BY stock_quantity ASC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Recent sales in selected period
$stmt = $conn->prepare("
    SELECT
        s.invoice_number,
        s.sale_date,
        s.total_amount,
        u.full_name AS salesperson,
        c.full_name AS customer
    FROM sales s
    INNER JOIN users u ON s.salesperson_id = u.id
    LEFT JOIN customers c ON s.customer_id = c.id
    WHERE s.sale_status = 'completed'
      AND DATE(s.sale_date) BETWEEN ? AND ?
    ORDER BY s.sale_date DESC
    LIMIT 10
");

$stmt->execute($params);
$recentSales = $stmt->fetchAll(PDO::FETCH_ASSOC);

function money($amount) {
    return 'KES ' . number_format((float)$amount, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Business Reports</title>

    <link rel="stylesheet" href="../assets/css/reports.css">
</head>

<body>

<div class="reports-container">

    <!-- Page Header -->
    <header class="reports-header">

        <div>
            <h1>Business Reports</h1>
            <p>Monitor sales, profitability, payments and inventory.</p>
        </div>

        <div class="header-actions">

            <a href="../admin/dashboard.php" class="back-link">
                ← Back to Dashboard
            </a>

            <button
                type="button"
                onclick="window.print()"
                class="print-button"
            >
                Print Report
            </button>

        </div>

    </header>

    <?php if ($dateError): ?>
        <div class="report-message error">
            <?= htmlspecialchars($dateError) ?>
        </div>
    <?php endif; ?>

    <!-- Date Filter -->
    <section class="report-panel">

        <h2>Report Period</h2>

        <form method="GET" class="date-filter">

            <div class="filter-group">
                <label for="start_date">Start Date</label>

                <input
                    type="date"
                    id="start_date"
                    name="start_date"
                    value="<?= htmlspecialchars($startDate) ?>"
                    max="<?= htmlspecialchars($today) ?>"
                    required
                >
            </div>

            <div class="filter-group">
                <label for="end_date">End Date</label>

                <input
                    type="date"
                    id="end_date"
                    name="end_date"
                    value="<?= htmlspecialchars($endDate) ?>"
                    max="<?= htmlspecialchars($today) ?>"
                    required
                >
            </div>

            <button type="submit" class="filter-button">
                Generate Report
            </button>

        </form>

        <p class="period-label">
            Showing reports from
            <strong><?= htmlspecialchars($startDate) ?></strong>
            to
            <strong><?= htmlspecialchars($endDate) ?></strong>
        </p>

    </section>

    <!-- Financial Summary -->
    <section class="report-section">

        <h2>Financial Summary</h2>

        <div class="report-grid">

            <div class="report-card">
                <span class="card-label">Total Sales</span>
                <h3><?= money($totalSales) ?></h3>
                <p><?= $totalTransactions ?> transactions</p>
            </div>

            <div class="report-card">
                <span class="card-label">Cost of Goods Sold</span>
                <h3><?= money($costOfGoods) ?></h3>
                <p>Cost of products sold</p>
            </div>

            <div class="report-card">
                <span class="card-label">Gross Profit</span>
                <h3><?= money($grossProfit) ?></h3>
                <p>Sales minus product costs</p>
            </div>

            <div class="report-card">
                <span class="card-label">Total Expenses</span>
                <h3><?= money($totalExpenses) ?></h3>
                <p>Recorded business expenses</p>
            </div>

            <div class="report-card highlight-card">
                <span class="card-label">Net Profit</span>
                <h3><?= money($netProfit) ?></h3>
                <p>Gross profit minus expenses</p>
            </div>

            <div class="report-card">
                <span class="card-label">Payments Received</span>
                <h3><?= money($totalPayments) ?></h3>
                <p>Payments against selected sales</p>
            </div>

            <div class="report-card">
                <span class="card-label">Outstanding Payments</span>
                <h3><?= money($outstandingPayments) ?></h3>
                <p>Unpaid balances on selected sales</p>
            </div>

        </div>

    </section>

    <!-- Expense Breakdown -->
    <section class="report-panel">

        <h2>Expense Breakdown by Category</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Number of Expenses</th>
                        <th>Total Amount</th>
                        <th>Percentage</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($expenseBreakdown)): ?>

                        <tr>
                            <td colspan="4" class="empty-state">
                                No expenses recorded for this period.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($expenseBreakdown as $expense): ?>

                            <?php
                            $categoryPercentage = $totalExpenses > 0
                                ? ((float)$expense['category_total'] / $totalExpenses) * 100
                                : 0;
                            ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars($expense['category']) ?>
                                </td>

                                <td>
                                    <?= (int)$expense['expense_count'] ?>
                                </td>

                                <td>
                                    <?= money($expense['category_total']) ?>
                                </td>

                                <td>
                                    <?= number_format($categoryPercentage, 1) ?>%
                                </td>
                            </tr>

                        <?php endforeach; ?>

                        <tr>
                            <th colspan="2">Total Expenses</th>
                            <th><?= money($totalExpenses) ?></th>
                            <th><?= $totalExpenses > 0 ? '100%' : '0%' ?></th>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- Inventory Summary -->
    <section class="report-section">

        <h2>Current Inventory Summary</h2>

        <div class="report-grid inventory-grid">

            <div class="report-card">
                <span class="card-label">Total Products</span>
                <h3><?= number_format($totalProducts) ?></h3>
            </div>

            <div class="report-card">
                <span class="card-label">Total Stock Units</span>
                <h3><?= number_format($totalStockUnits) ?></h3>
            </div>

            <div class="report-card warning-card">
                <span class="card-label">Low Stock Products</span>
                <h3><?= number_format($lowStockCount) ?></h3>
                <p>Products at or below reorder level</p>
            </div>

        </div>

    </section>

    <!-- Low Stock Products -->
    <section class="report-panel">

        <h2>Products Requiring Restocking</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Available Stock</th>
                        <th>Reorder Level</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($lowStockProducts)): ?>

                        <tr>
                            <td colspan="4" class="empty-state">
                                All products have sufficient stock.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($lowStockProducts as $product): ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars($product['product_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($product['sku']) ?>
                                </td>

                                <td class="low-stock-value">
                                    <?= (int)$product['stock_quantity'] ?>
                                </td>

                                <td>
                                    <?= (int)$product['reorder_level'] ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- Recent Sales -->
    <section class="report-panel">

        <h2>Recent Sales</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Invoice Number</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Salesperson</th>
                        <th>Total Amount</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($recentSales)): ?>

                        <tr>
                            <td colspan="5" class="empty-state">
                                No sales found for this period.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($recentSales as $sale): ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars($sale['invoice_number']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($sale['sale_date']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($sale['customer'] ?? 'Walk-in Customer') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($sale['salesperson']) ?>
                                </td>

                                <td>
                                    <?= money($sale['total_amount']) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

</body>
</html>
