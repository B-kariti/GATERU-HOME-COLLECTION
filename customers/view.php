
<?php

session_start();

if (
    !isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'], ['admin', 'salesperson'], true)
) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/database.php";

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$customer_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$customer_id || $customer_id < 1) {
    http_response_code(400);
    exit("Invalid customer ID.");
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
    http_response_code(404);
    exit("Customer not found.");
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

$dashboard = $_SESSION['role'] === 'admin'
    ? '../admin/dashboard.php'
    : '../salesperson/dashboard.php';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Profile | Gateru Home Collection</title>

    <link rel="stylesheet" href="../assets/css/customers.css">
</head>

<body>

<div class="container">

    <header class="profile-header">
        <div>
            <h1>Customer Profile</h1>
            <p>Customer information and purchase history.</p>
        </div>

        <div class="header-links">
            <a href="index.php">Back to Customers</a>
            <a href="<?= e($dashboard) ?>">Dashboard</a>
        </div>
    </header>

    <!-- Customer Information -->
    <section class="profile-section">

        <h2><?= e($customer['full_name']) ?></h2>

        <div class="customer-details">

            <div class="detail-item">
                <span>Phone Number</span>
                <strong><?= e($customer['phone'] ?: 'Not provided') ?></strong>
            </div>

            <div class="detail-item">
                <span>Email Address</span>
                <strong><?= e($customer['email'] ?: 'Not provided') ?></strong>
            </div>

            <div class="detail-item">
                <span>Address</span>
                <strong><?= e($customer['address'] ?: 'Not provided') ?></strong>
            </div>

            <div class="detail-item">
                <span>Customer Since</span>
                <strong><?= e($customer['created_at']) ?></strong>
            </div>

        </div>

        <p class="privacy-notice">
            This profile contains customer personal information and purchase
            records. Access it only for authorised shop activities.
            See our
            <a href="../privacy.php" target="_blank" rel="noopener noreferrer">
                Privacy Policy
            </a>
            for information about handling customer data.
        </p>

    </section>

    <!-- Purchase Summary -->
    <section class="purchase-section">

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

            <div class="summary-card balance-card">
                <h3>Outstanding Balance</h3>
                <p>KES <?= number_format($balance, 2) ?></p>
            </div>

        </div>

    </section>

    <!-- Purchase History -->
    <section class="history-section">

        <h2>Purchase History</h2>

        <?php if (count($sales) > 0): ?>

            <div class="table-container">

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

                            <td>
                                <span class="status">
                                    <?= e(ucfirst($sale['sale_status'])) ?>
                                </span>
                            </td>

                            <td>
                                <a
                                    class="invoice-link"
                                    href="../sales/view.php?id=<?= (int)$sale['id'] ?>"
                                >
                                    View Invoice
                                </a>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-state">
                <p>This customer has no recorded purchases yet.</p>
            </div>

        <?php endif; ?>

    </section>

    <footer class="profile-footer">
        <p>Gateru Home Collection &copy; <?= date('Y') ?></p>
    </footer>

</div>

</body>
</html>
