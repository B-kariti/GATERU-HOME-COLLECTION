
<?php

session_start();

require_once "../includes/auth_check.php";
require_once "../config/database.php";

// Allow only Admin and Salesperson
if (
    !isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'], ['admin', 'salesperson'], true)
) {
    header("Location: ../auth/login.php");
    exit();
}

$role = $_SESSION['role'];
$userId = $_SESSION['user_id'];

// Admin sees all sales.
// Salesperson sees only their own sales.
if ($role === 'admin') {

    $stmt = $conn->query("
        SELECT
            s.id,
            s.invoice_number,
            s.sale_date,
            s.total_amount,
            s.sale_status,
            u.full_name AS salesperson_name,
            c.full_name AS customer_name,
            COALESCE(p.amount_paid, 0) AS amount_paid
        FROM sales s
        LEFT JOIN users u ON s.salesperson_id = u.id
        LEFT JOIN customers c ON s.customer_id = c.id
        LEFT JOIN (
            SELECT sale_id, SUM(amount) AS amount_paid
            FROM payments
            GROUP BY sale_id
        ) p ON s.id = p.sale_id
        ORDER BY s.sale_date DESC
    ");

} else {

    $stmt = $conn->prepare("
        SELECT
            s.id,
            s.invoice_number,
            s.sale_date,
            s.total_amount,
            s.sale_status,
            u.full_name AS salesperson_name,
            c.full_name AS customer_name,
            COALESCE(p.amount_paid, 0) AS amount_paid
        FROM sales s
        LEFT JOIN users u ON s.salesperson_id = u.id
        LEFT JOIN customers c ON s.customer_id = c.id
        LEFT JOIN (
            SELECT sale_id, SUM(amount) AS amount_paid
            FROM payments
            GROUP BY sale_id
        ) p ON s.id = p.sale_id
        WHERE s.salesperson_id = ?
        ORDER BY s.sale_date DESC
    ");

    $stmt->execute([$userId]);
}

$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalTransactions = count($sales);
$totalRevenue = 0;
$totalPaid = 0;

foreach ($sales as $sale) {
    if ($sale['sale_status'] === 'completed') {
        $totalRevenue += (float)$sale['total_amount'];
        $totalPaid += (float)$sale['amount_paid'];
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sales History</title>

    <link rel="stylesheet" href="../assets/css/sales.css">
</head>

<body>

<div class="container">

    <h1>Sales History</h1>

    <p>
        <?= $role === 'admin'
            ? 'View all business transactions.'
            : 'View your recorded transactions.' ?>
    </p>

    <a href="<?= $role === 'admin'
        ? '../admin/dashboard.php'
        : '../salesperson/dashboard.php' ?>">
        Back to Dashboard
    </a>

    <div class="summary">

        <div class="summary-card">
            <h3>Total Transactions</h3>
            <p><?= $totalTransactions ?></p>
        </div>

        <div class="summary-card">
            <h3>Total Sales</h3>
            <p>KES <?= number_format($totalRevenue, 2) ?></p>
        </div>

        <div class="summary-card">
            <h3>Total Payments Received</h3>
            <p>KES <?= number_format($totalPaid, 2) ?></p>
        </div>

    </div>

    <h2>Transaction Records</h2>

    <?php if (count($sales) > 0): ?>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Invoice Number</th>
                        <th>Date</th>
                        <?php if ($role === 'admin'): ?>
                            <th>Salesperson</th>
                        <?php endif; ?>
                        <th>Customer</th>
                        <th>Total (KES)</th>
                        <th>Paid (KES)</th>
                        <th>Balance (KES)</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($sales as $sale): ?>

                        <?php
                        $balance = max(
                            0,
                            (float)$sale['total_amount'] -
                            (float)$sale['amount_paid']
                        );
                        ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars($sale['invoice_number']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($sale['sale_date']) ?>
                            </td>

                            <?php if ($role === 'admin'): ?>
                                <td>
                                    <?= htmlspecialchars($sale['salesperson_name'] ?? 'Unknown') ?>
                                </td>
                            <?php endif; ?>

                            <td>
                                <?= htmlspecialchars($sale['customer_name'] ?? 'Walk-in Customer') ?>
                            </td>

                            <td>
                                <?= number_format((float)$sale['total_amount'], 2) ?>
                            </td>

                            <td>
                                <?= number_format((float)$sale['amount_paid'], 2) ?>
                            </td>

                            <td>
                                <?= number_format($balance, 2) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(ucfirst($sale['sale_status'])) ?>
                            </td>

                            <td>
                                <a href="view.php?id=<?= (int)$sale['id'] ?>">
                                    View Invoice
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <p>No sales transactions have been recorded yet.</p>

    <?php endif; ?>

    <br>

    <a href="pos.php" class="button">Record New Sale</a>

    <br><br>

    <a href="../auth/logout.php">Logout</a>

</div>

</body>
</html>
