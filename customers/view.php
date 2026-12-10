
<?php

session_start();

if (!isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'], ['admin', 'salesperson'], true)) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/database.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$customer_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$customer_id) {
    die("Invalid customer ID.");
}

// Fetch customer details
$stmt = $conn->prepare("
    SELECT *
    FROM customers
    WHERE id = ?
");
$stmt->execute([$customer_id]);

$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    die("Customer not found.");
}

// Fetch customer purchase summary
$stmt = $conn->prepare("
    SELECT
        COUNT(DISTINCT s.id) AS total_purchases,
        COALESCE(SUM(s.total_amount), 0) AS total_spent,
        COALESCE(SUM(p.paid_amount), 0) AS total_paid
    FROM sales s
    LEFT JOIN (
        SELECT sale_id, SUM(amount) AS paid_amount
        FROM payments
        GROUP BY sale_id
    ) p ON p.sale_id = s.id
    WHERE s.customer_id = ?
    AND s.sale_status = 'completed'
");

$stmt->execute([$customer_id]);
$summary = $stmt->fetch(PDO::FETCH_ASSOC);

$totalSpent = (float)$summary['total_spent'];
$totalPaid = (float)$summary['total_paid'];
$balance = $totalSpent - $totalPaid;

// Fetch customer's sales history
$stmt = $conn->prepare("
    SELECT
        s.id,
        s.invoice_number,
        s.sale_date,
        s.total_amount,
        s.sale_status,
        u.full_name AS salesperson,
        COALESCE(p.paid_amount, 0) AS amount_paid
    FROM sales s
    LEFT JOIN users u ON s.salesperson_id = u.id
    LEFT JOIN (
        SELECT sale_id, SUM(amount) AS paid_amount
        FROM payments
        GROUP BY sale_id
    ) p ON p.sale_id = s.id
    WHERE s.customer_id = ?
    ORDER BY s.sale_date DESC
");

$stmt->execute([$customer_id]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Profile</title>

    <link rel="stylesheet" href="../assets/css/customers.css">
</head>

<body>

<div class="container">

    <h1>Customer Profile</h1>

    <p>
        <a href="index.php">Back to Customers</a>
    </p>

    <hr>

    <h2><?= e($customer['full_name']) ?></h2>

    <p><strong>Phone:</strong>
        <?= e($customer['phone'] ?: 'Not provided') ?>
    </p>

    <p><strong>Email:</strong>
        <?= e($customer['email'] ?: 'Not provided') ?>
    </p>

    <p><strong>Address:</strong>
        <?= e($customer['address'] ?: 'Not provided') ?>
    </p>

    <p><strong>Customer since:</strong>
        <?= e($customer['created_at']) ?>
    </p>

    <hr>

    <h2>Purchase Summary</h2>

    <div class="summary">

        <div class="summary-card">
            <h3>Total Purchases</h3>
            <p><?= (int)$summary['total_purchases'] ?></p>
        </div>

        <div class="summary-card">
            <h3>Total Spent</h3>
            <p>KES <?= number_format($totalSpent, 2) ?></p>
        </div>

        <div class="summary-card">
            <h3>Total Paid</h3>
            <p>KES <?= number_format($totalPaid, 2) ?></p>
        </div>

        <div class="summary-card">
            <h3>Outstanding Balance</h3>
            <p>KES <?= number_format($balance, 2) ?></p>
        </div>

    </div>

    <hr>

    <h2>Purchase History</h2>

    <?php if (count($sales) > 0): ?>

        <table>
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Date</th>
                    <th>Salesperson</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($sales as $sale): ?>

                <?php
                    $saleTotal = (float)$sale['total_amount'];
                    $salePaid = (float)$sale['amount_paid'];
                    $saleBalance = $saleTotal - $salePaid;
                ?>

                <tr>
                    <td><?= e($sale['invoice_number']) ?></td>

                    <td><?= e($sale['sale_date']) ?></td>

                    <td><?= e($sale['salesperson'] ?? 'Unknown') ?></td>

                    <td>KES <?= number_format($saleTotal, 2) ?></td>

                    <td>KES <?= number_format($salePaid, 2) ?></td>

                    <td>KES <?= number_format($saleBalance, 2) ?></td>

                    <td><?= e(ucfirst($sale['sale_status'])) ?></td>

                    <td>
                        <a href="../sales/view.php?id=<?= (int)$sale['id'] ?>">
                            View Invoice
                        </a>
                    </td>
                </tr>

            <?php endforeach; ?>

            </tbody>
        </table>

    <?php else: ?>

        <p>This customer has no recorded purchases yet.</p>

    <?php endif; ?>

</div>

</body>
</html>
