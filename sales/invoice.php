
<?php
require_once "../includes/auth_check.php";

if (!in_array($_SESSION['role'], ['admin', 'salesperson'], true)) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/database.php";

$sale_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$sale_id) {
    exit("Invalid invoice.");
}

// Fetch sale
if ($_SESSION['role'] === 'admin') {
    $stmt = $conn->prepare("
        SELECT
            s.*,
            u.full_name AS salesperson,
            c.full_name AS customer,
            c.phone AS customer_phone
        FROM sales s
        JOIN users u ON s.salesperson_id = u.id
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.id = ?
    ");
    $stmt->execute([$sale_id]);
} else {
    $stmt = $conn->prepare("
        SELECT
            s.*,
            u.full_name AS salesperson,
            c.full_name AS customer,
            c.phone AS customer_phone
        FROM sales s
        JOIN users u ON s.salesperson_id = u.id
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.id = ? AND s.salesperson_id = ?
    ");
    $stmt->execute([$sale_id, $_SESSION['user_id']]);
}

$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    exit("Invoice not found or you are not authorized to view it.");
}

// Fetch sale items
$itemStmt = $conn->prepare("
    SELECT
        si.quantity,
        si.unit_price,
        si.line_total,
        p.product_name,
        p.brand,
        p.size,
        p.color,
        p.sku
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    WHERE si.sale_id = ?
");

$itemStmt->execute([$sale_id]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch payments
$paymentStmt = $conn->prepare("
    SELECT amount, payment_method, payment_reference, payment_date
    FROM payments
    WHERE sale_id = ?
    ORDER BY payment_date ASC
");

$paymentStmt->execute([$sale_id]);
$payments = $paymentStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch business details
$businessStmt = $conn->query("
    SELECT business_name, phone, address
    FROM business_profile
    WHERE id = 1
");

$business = $businessStmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?= htmlspecialchars($sale['invoice_number']) ?></title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
            color: #222;
        }

        .invoice {
            max-width: 850px;
            margin: auto;
            padding: 25px;
            border: 1px solid #ddd;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .details {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #eee;
        }

        .totals {
            width: 300px;
            margin-left: auto;
            margin-top: 20px;
        }

        .totals p {
            display: flex;
            justify-content: space-between;
        }

        .actions {
            margin: 20px auto;
            text-align: center;
        }

        @media print {
            .actions {
                display: none;
            }

            body {
                margin: 0;
            }

            .invoice {
                border: none;
            }
        }
    </style>
</head>

<body>

<div class="actions">
    <button onclick="window.print()">Print Invoice</button>
    <a href="index.php">Back to Sales History</a>
</div>

<div class="invoice">

    <div class="header">
        <h1><?= htmlspecialchars($business['business_name'] ?? 'Bedding Shop') ?></h1>

        <?php if (!empty($business['phone'])): ?>
            <p>Phone: <?= htmlspecialchars($business['phone']) ?></p>
        <?php endif; ?>

        <?php if (!empty($business['address'])): ?>
            <p><?= htmlspecialchars($business['address']) ?></p>
        <?php endif; ?>

        <h2>SALES INVOICE</h2>
    </div>

    <div class="details">
        <div>
            <strong>Invoice Number:</strong>
            <?= htmlspecialchars($sale['invoice_number']) ?><br>

            <strong>Date:</strong>
            <?= htmlspecialchars($sale['sale_date']) ?><br>

            <strong>Salesperson:</strong>
            <?= htmlspecialchars($sale['salesperson']) ?>
        </div>

        <div>
            <strong>Customer:</strong>
            <?= htmlspecialchars($sale['customer'] ?? 'Walk-in Customer') ?><br>

            <strong>Phone:</strong>
            <?= htmlspecialchars($sale['customer_phone'] ?? 'N/A') ?>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>SKU</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>Total</th>
            </tr>
        </thead>

        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td>
                    <?= htmlspecialchars($item['product_name']) ?>

                    <?php if (!empty($item['brand'])): ?>
                        - <?= htmlspecialchars($item['brand']) ?>
                    <?php endif; ?>

                    <?php if (!empty($item['size'])): ?>
                        (<?= htmlspecialchars($item['size']) ?>)
                    <?php endif; ?>

                    <?php if (!empty($item['color'])): ?>
                        - <?= htmlspecialchars($item['color']) ?>
                    <?php endif; ?>
                </td>

                <td><?= htmlspecialchars($item['sku']) ?></td>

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

    <div class="totals">

        <p>
            <span>Subtotal:</span>
            <strong>KES <?= number_format((float)$sale['subtotal'], 2) ?></strong>
        </p>

        <p>
            <span>Discount:</span>
            <strong>KES <?= number_format((float)$sale['discount'], 2) ?></strong>
        </p>

        <hr>

        <p>
            <strong>Grand Total:</strong>
            <strong>KES <?= number_format((float)$sale['total_amount'], 2) ?></strong>
        </p>

    </div>

    <h3>Payment Details</h3>

    <?php if (empty($payments)): ?>
        <p>No payment recorded.</p>
    <?php else: ?>

        <?php foreach ($payments as $payment): ?>
            <p>
                Method: <?= htmlspecialchars(ucfirst($payment['payment_method'])) ?><br>
                Amount: KES <?= number_format((float)$payment['amount'], 2) ?><br>

                Reference:
                <?= htmlspecialchars($payment['payment_reference'] ?? 'N/A') ?><br>

                Date: <?= htmlspecialchars($payment['payment_date']) ?>
            </p>
            <hr>
        <?php endforeach; ?>

    <?php endif; ?>

    <p style="text-align:center; margin-top:40px;">
        Thank you for shopping with us!
    </p>

</div>

</body>
</html>
