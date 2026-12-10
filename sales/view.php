
<?php

session_start();

require_once "../includes/auth_check.php";
require_once "../config/database.php";

if (
    !isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'], ['admin', 'salesperson'], true)
) {
    header("Location: ../auth/login.php");
    exit();
}

$saleId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$saleId || $saleId <= 0) {
    exit("Invalid invoice.");
}

// Fetch invoice. Salespeople can only access their own invoices.
if ($_SESSION['role'] === 'admin') {
    $stmt = $conn->prepare("
        SELECT
            s.*,
            u.full_name AS salesperson_name,
            c.full_name AS customer_name,
            c.phone AS customer_phone,
            c.address AS customer_address
        FROM sales s
        LEFT JOIN users u ON s.salesperson_id = u.id
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.id = ?
    ");

    $stmt->execute([$saleId]);

} else {
    $stmt = $conn->prepare("
        SELECT
            s.*,
            u.full_name AS salesperson_name,
            c.full_name AS customer_name,
            c.phone AS customer_phone,
            c.address AS customer_address
        FROM sales s
        LEFT JOIN users u ON s.salesperson_id = u.id
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.id = ? AND s.salesperson_id = ?
    ");

    $stmt->execute([$saleId, $_SESSION['user_id']]);
}

$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    http_response_code(404);
    exit("Invoice not found or you are not allowed to view it.");
}

// Fetch products on this invoice
$stmt = $conn->prepare("
    SELECT
        si.quantity,
        si.unit_price,
        si.unit_cost,
        si.line_total,
        p.product_name,
        p.brand,
        p.size,
        p.color
    FROM sale_items si
    INNER JOIN products p ON si.product_id = p.id
    WHERE si.sale_id = ?
");

$stmt->execute([$saleId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch payments
$stmt = $conn->prepare("
    SELECT amount, payment_method, payment_reference, payment_date
    FROM payments
    WHERE sale_id = ?
    ORDER BY payment_date ASC
");

$stmt->execute([$saleId]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalPaid = 0;

foreach ($payments as $payment) {
    $totalPaid += (float)$payment['amount'];
}

$balance = max(0, (float)$sale['total_amount'] - $totalPaid);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Invoice <?= htmlspecialchars($sale['invoice_number']) ?></title>

    <link rel="stylesheet" href="../assets/css/invoice.css">
</head>

<body>

<div class="invoice">

    <div class="invoice-header">

        <div>
            <h1>RETAIL SHOP</h1>
            <p>Bedding Products</p>
        </div>

        <div class="invoice-title">
            <h2>SALES INVOICE</h2>
            <p>
                <strong>Invoice:</strong>
                <?= htmlspecialchars($sale['invoice_number']) ?>
            </p>

            <p>
                <strong>Date:</strong>
                <?= htmlspecialchars($sale['sale_date']) ?>
            </p>
        </div>

    </div>

    <hr>

    <div class="details">

        <div>
            <h3>Customer Details</h3>

            <p>
                <?= htmlspecialchars(
                    $sale['customer_name'] ?? 'Walk-in Customer'
                ) ?>
            </p>

            <?php if (!empty($sale['customer_phone'])): ?>
                <p>
                    Phone: <?= htmlspecialchars($sale['customer_phone']) ?>
                </p>
            <?php endif; ?>

            <?php if (!empty($sale['customer_address'])): ?>
                <p>
                    Address: <?= htmlspecialchars($sale['customer_address']) ?>
                </p>
            <?php endif; ?>

        </div>

        <div>
            <h3>Salesperson</h3>
            <p>
                <?= htmlspecialchars($sale['salesperson_name'] ?? 'Unknown') ?>
            </p>

            <p>
                Status:
                <?= htmlspecialchars(ucfirst($sale['sale_status'])) ?>
            </p>
        </div>

    </div>

    <h3>Products Purchased</h3>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>Product</th>
                    <th>Details</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Line Total</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($items as $item): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($item['product_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                implode(' / ', array_filter([
                                    $item['brand'],
                                    $item['size'],
                                    $item['color']
                                ])) ?: 'N/A'
                            ) ?>
                        </td>

                        <td><?= (int)$item['quantity'] ?></td>

                        <td>
                            KES <?= number_format((float)$item['unit_price'], 2) ?>
                        </td>

                        <td>
                            KES <?= number_format((float)$item['line_total'], 2) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <div class="totals">

        <p>
            Subtotal:
            <strong>
                KES <?= number_format((float)$sale['subtotal'], 2) ?>
            </strong>
        </p>

        <p>
            Discount:
            <strong>
                KES <?= number_format((float)$sale['discount'], 2) ?>
            </strong>
        </p>

        <h2>
            Total:
            KES <?= number_format((float)$sale['total_amount'], 2) ?>
        </h2>

        <p>
            Amount Paid:
            <strong>
                KES <?= number_format($totalPaid, 2) ?>
            </strong>
        </p>

        <h3>
            Balance Due:
            KES <?= number_format($balance, 2) ?>
        </h3>

    </div>

    <h3>Payment History</h3>

    <?php if (count($payments) > 0): ?>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Reference</th>
                        <th>Amount</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($payments as $payment): ?>

                        <tr>
                            <td><?= htmlspecialchars($payment['payment_date']) ?></td>

                            <td><?= htmlspecialchars(strtoupper($payment['payment_method'])) ?></td>

                            <td><?= htmlspecialchars($payment['payment_reference'] ?? '-') ?></td>

                            <td>
                                KES <?= number_format((float)$payment['amount'], 2) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <p>No payments have been recorded.</p>

    <?php endif; ?>

    <div class="footer">
        <p>Thank you for shopping with us!</p>
        <p>We appreciate your business.</p>
    </div>

    <div class="actions">

        <button onclick="window.print()">Print Invoice</button>

        <a href="index.php">Back to Sales History</a>

    </div>

</div>

</body>
</html>
