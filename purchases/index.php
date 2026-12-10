
<?php

session_start();

require_once "../includes/auth_check.php";
requireRole('admin');

require_once "../config/database.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        p.id,
        p.purchase_number,
        p.total_amount,
        p.status,
        p.purchase_date,
        s.supplier_name,
        COUNT(pi.id) AS total_items
    FROM purchases p
    LEFT JOIN suppliers s ON p.supplier_id = s.id
    LEFT JOIN purchase_items pi ON p.id = pi.purchase_id
";

$params = [];

if ($search !== '') {
    $sql .= "
        WHERE p.purchase_number LIKE ?
        OR s.supplier_name LIKE ?
        OR p.status LIKE ?
    ";

    $term = "%{$search}%";
    $params = [$term, $term, $term];
}

$sql .= "
    GROUP BY
        p.id,
        p.purchase_number,
        p.total_amount,
        p.status,
        p.purchase_date,
        s.supplier_name
    ORDER BY p.purchase_date DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalPurchases = $conn->query("
    SELECT COUNT(*) FROM purchases
")->fetchColumn();

$totalCost = $conn->query("
    SELECT COALESCE(SUM(total_amount), 0)
    FROM purchases
    WHERE status = 'received'
")->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase History</title>
    <link rel="stylesheet" href="../assets/css/purchases.css">
</head>

<body>

<div class="container">

    <h1>Purchase History</h1>

    <p>
        <a href="../admin/dashboard.php">Back to Dashboard</a> |
        <a href="create.php">Record New Purchase</a>
    </p>

    <div class="summary-box">
        <div class="summary-card">
            <h3>Total Purchases</h3>
            <p><?= (int)$totalPurchases ?></p>
        </div>

        <div class="summary-card">
            <h3>Total Received Purchase Cost</h3>
            <p>KES <?= number_format((float)$totalCost, 2) ?></p>
        </div>
    </div>

    <h2>All Purchases</h2>

    <form method="GET" class="search-form">
        <input
            type="text"
            name="search"
            placeholder="Search reference, supplier or status"
            value="<?= e($search) ?>"
        >

        <button type="submit">Search</button>
        <a href="index.php">Clear</a>
    </form>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Purchase Reference</th>
                    <th>Supplier</th>
                    <th>Items</th>
                    <th>Total Cost</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($purchases): ?>

                <?php foreach ($purchases as $index => $purchase): ?>

                    <tr>
                        <td><?= $index + 1 ?></td>

                        <td><?= e($purchase['purchase_number']) ?></td>

                        <td>
                            <?= e($purchase['supplier_name'] ?? 'Not specified') ?>
                        </td>

                        <td><?= (int)$purchase['total_items'] ?></td>

                        <td>
                            KES <?= number_format((float)$purchase['total_amount'], 2) ?>
                        </td>

                        <td><?= e($purchase['purchase_date']) ?></td>

                        <td><?= e(ucfirst($purchase['status'])) ?></td>

                        <td>
                            <a href="view.php?id=<?= (int)$purchase['id'] ?>">
                                View Details
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8">No purchases found.</td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

</body>
</html>
