
<?php
require_once "../includes/auth_check.php";
requireRole("admin");

require_once "../config/database.php";

$message = "";
$error = "";

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Process stock adjustment
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $product_id = (int)($_POST['product_id'] ?? 0);
        $movement = $_POST['movement'] ?? '';
        $quantity = (int)($_POST['quantity'] ?? 0);
        $note = trim($_POST['reference_note'] ?? '');

        if (
            $product_id < 1 ||
            !in_array($movement, ['add', 'remove'], true) ||
            $quantity < 1
        ) {
            $error = "Please provide valid stock adjustment details.";
        } else {

            try {
                $conn->beginTransaction();

                // Lock product row while adjusting stock
                $stmt = $conn->prepare("
                    SELECT id, product_name, stock_quantity
                    FROM products
                    WHERE id = ?
                    FOR UPDATE
                ");
                $stmt->execute([$product_id]);

                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$product) {
                    throw new Exception("Product not found.");
                }

                $current_stock = (int)$product['stock_quantity'];

                if ($movement === 'remove' && $quantity > $current_stock) {
                    throw new Exception("You cannot remove more stock than is available.");
                }

                $signed_quantity = ($movement === 'add')
                    ? $quantity
                    : -$quantity;

                $new_stock = $current_stock + $signed_quantity;

                // Update product stock
                $update = $conn->prepare("
                    UPDATE products
                    SET stock_quantity = ?
                    WHERE id = ?
                ");
                $update->execute([$new_stock, $product_id]);

                // Record stock movement
                $record = $conn->prepare("
                    INSERT INTO stock_movements
                    (product_id, user_id, movement_type, quantity, reference_note)
                    VALUES (?, ?, 'adjustment', ?, ?)
                ");

                $record->execute([
                    $product_id,
                    $_SESSION['user_id'],
                    $signed_quantity,
                    $note ?: ($movement === 'add'
                        ? 'Stock added'
                        : 'Stock removed')
                ]);

                $conn->commit();

                $message = "Stock updated successfully. New stock: " . $new_stock;

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            } catch (Exception $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $error = $e instanceof PDOException
                    ? "Unable to update stock. Please try again."
                    : $e->getMessage();
            }
        }
    }
}

// Fetch products
$products = $conn->query("
    SELECT id, product_name, brand, size, color, sku, stock_quantity
    FROM products
    ORDER BY product_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch recent stock movements
$history = $conn->query("
    SELECT
        sm.quantity,
        sm.reference_note,
        sm.movement_date,
        p.product_name,
        p.sku,
        u.full_name
    FROM stock_movements sm
    JOIN products p ON sm.product_id = p.id
    LEFT JOIN users u ON sm.user_id = u.id
    ORDER BY sm.movement_date DESC, sm.id DESC
    LIMIT 30
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Stock Management</title>

    <link rel="stylesheet" href="../assets/css/products.css">
</head>

<body>

<div class="page-container">

    <div class="page-header">
        <div>
            <h1>Stock Management</h1>
            <p>Manage inventory levels and monitor stock movements.</p>
        </div>
    </div>

    <div class="back-link">
        <a href="../admin/dashboard.php">← Back to Dashboard</a>
        <span>|</span>
        <a href="index.php">Product Management</a>
    </div>

    <?php if ($message): ?>
        <div class="message success">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- Stock Adjustment -->
    <section class="stock-section">

        <h2>Adjust Stock</h2>

        <p class="section-description">
            Add new stock or remove stock from your inventory.
        </p>

        <form method="POST" class="product-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label>Select Product</label>

                    <select name="product_id" required>
                        <option value="">Choose a product</option>

                        <?php foreach ($products as $product): ?>
                            <option value="<?= (int)$product['id'] ?>">
                                <?= htmlspecialchars(
                                    $product['product_name'] . ' - ' .
                                    $product['sku'] . ' (Stock: ' .
                                    $product['stock_quantity'] . ')'
                                ) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Stock Movement</label>

                    <select name="movement" required>
                        <option value="">Select movement</option>
                        <option value="add">Add Stock</option>
                        <option value="remove">Remove Stock</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Quantity</label>

                    <input
                        type="number"
                        name="quantity"
                        min="1"
                        required
                        placeholder="Enter quantity"
                    >
                </div>

                <div class="form-group">
                    <label>Reason / Reference Note</label>

                    <textarea
                        name="reference_note"
                        rows="3"
                        placeholder="e.g. New delivery, damaged bedding, stock correction"
                    ></textarea>
                </div>

            </div>

            <button type="submit" class="submit-button">
                Update Stock
            </button>

        </form>

    </section>

    <!-- Current Inventory -->
    <section class="stock-section">

        <h2>Current Inventory</h2>

        <p class="section-description">
            Overview of the available stock for all products.
        </p>

        <div class="table-container">

            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Size</th>
                        <th>Colour</th>
                        <th>Current Stock</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="5" class="empty-state">
                                No products found.
                            </td>
                        </tr>
                    <?php else: ?>

                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($product['product_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($product['sku']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($product['size'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($product['color'] ?? '') ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= (int)$product['stock_quantity'] ?>
                                    </strong>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </section>

    <!-- Stock Movement History -->
    <section class="stock-section">

        <h2>Recent Stock Movement History</h2>

        <p class="section-description">
            The latest 30 stock movements recorded in the system.
        </p>

        <div class="table-container">

            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Quantity Change</th>
                        <th>Reason</th>
                        <th>Recorded By</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="6" class="empty-state">
                                No stock movements recorded yet.
                            </td>
                        </tr>
                    <?php else: ?>

                        <?php foreach ($history as $item): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($item['movement_date']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['product_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['sku']) ?>
                                </td>

                                <td>
                                    <span class="<?= (int)$item['quantity'] > 0 ? 'stock-added' : 'stock-removed' ?>">
                                        <?= (int)$item['quantity'] > 0 ? '+' : '' ?>
                                        <?= (int)$item['quantity'] ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['reference_note'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['full_name'] ?? 'Unknown') ?>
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
