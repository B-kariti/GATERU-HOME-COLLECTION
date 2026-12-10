
<?php

session_start();

require_once "../includes/auth_check.php";
requireRole('admin');

require_once "../config/database.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$purchaseId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$purchaseId) {
    die("Invalid purchase ID.");
}

// Fetch purchase details
$stmt = $conn->prepare("
    SELECT
        p.*,
        s.supplier_name,
        s.phone AS supplier_phone,
        s.email AS supplier_email
    FROM purchases p
    LEFT JOIN suppliers s ON p.supplier_id = s.id
    WHERE p.id = ?
");

$stmt->execute([$purchaseId]);
$purchase = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$purchase) {
    die("Purchase not found.");
}

// Fetch purchased products
$stmt = $conn->prepare("
    SELECT
        pi.quantity,
        pi.unit_cost,
        pi.line_total,
        pr.product_name,
        pr.sku,
        pr.brand,
        pr.size,
        pr.color
    FROM purchase_items pi
    INNER JOIN products pr ON pi.product_id = pr.id
    WHERE pi.purchase_id = ?
");

$stmt->execute([$purchaseId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Details</title>
    <link rel="stylesheet" href="../assets/css/purchases.css">
</head>

<body>

<div class="container">

    <h1>Purchase Details</h1>

    <p>
        <a href="index.php">Back to Purchase History</a>
    </p>

    <hr>

    <h2>Purchase Information</h2>

    <p>
        <strong>Reference:</strong>
        <?= e($purchase['purchase_number']) ?>
    </p>

    <p>
        <strong>Supplier:</strong>
        <?= e($purchase['supplier_name'] ?? 'Not specified') ?>
    </p>

    <p>
        <strong>Supplier Phone:</strong>
        <?= e($purchase['supplier_phone'] ?? 'Not provided') ?>
    </p>

    <p>
        <strong>Supplier Email:</strong>
        <?= e($purchase['supplier_email'] ?? 'Not provided') ?>
    </p>

    <p>
        <strong>Purchase Date:</strong>
        <?= e($purchase['purchase_date']) ?>
    </p>

    <p>
        <strong>Status:</strong>
        <?= e(ucfirst($purchase['status'])) ?>
    </p>

    <hr>

    <h2>Products Purchased</h2>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Brand</th>
                    <th>Size</th>
                    <th>Color</th>
                    <th>Quantity</th>
                    <th>Unit Cost</th>
                    <th>Line Total</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($items as $item): ?>

                <tr>
                    <td><?= e($item['product_name']) ?></td>
                    <td><?= e($item['sku']) ?></td>
                    <td><?= e($item['brand'] ?? 'N/A') ?></td>
                    <td><?= e($item['size'] ?? 'N/A') ?></td>
                    <td><?= e($item['color'] ?? 'N/A') ?></td>
                    <td><?= (int)$item['quantity'] ?></td>

                    <td>
                        KES <?= number_format((float)$item['unit_cost'], 2) ?>
                    </td>

                    <td>
                        KES <?= number_format((float)$item['line_total'], 2) ?>
                    </td>
                </tr>

            <?php endforeach; ?>

            </tbody>
        </table>

    </div>

    <h2 class="purchase-total">
        Total Purchase Cost:
        KES <?= number_format((float)$purchase['total_amount'], 2) ?>
    </h2>

    <button onclick="window.print()" class="print-button">
        Print Purchase Record
    </button>

</div>

</body>
</html>
