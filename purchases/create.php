
<?php

session_start();

require_once "../includes/auth_check.php";
requireRole('admin');

require_once "../config/database.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success = "";
$error = "";

// Fetch suppliers
$suppliers = $conn->query("
    SELECT id, supplier_name
    FROM suppliers
    ORDER BY supplier_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch products
$products = $conn->query("
    SELECT id, product_name, sku, stock_quantity
    FROM products
    ORDER BY product_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Process purchase
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please try again.";

    } else {

        $supplier_id = $_POST['supplier_id'] ?? '';
        $product_ids = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $unit_costs = $_POST['unit_cost'] ?? [];

        if (!is_array($product_ids) ||
            !is_array($quantities) ||
            !is_array($unit_costs) ||
            count($product_ids) === 0 ||
            count($product_ids) !== count($quantities) ||
            count($product_ids) !== count($unit_costs)) {

            $error = "Please add at least one valid product.";

        } else {

            $items = [];
            $seenProducts = [];
            $totalAmount = 0;

            foreach ($product_ids as $i => $productId) {

                $productId = filter_var($productId, FILTER_VALIDATE_INT);
                $quantity = filter_var($quantities[$i], FILTER_VALIDATE_INT);
                $unitCost = $unit_costs[$i];

                if (!$productId || !$quantity || $quantity < 1 ||
                    !is_numeric($unitCost) || !is_finite((float)$unitCost) ||
                    (float)$unitCost < 0) {

                    $error = "Check the product, quantity and unit cost.";
                    break;
                }

                if (isset($seenProducts[$productId])) {
                    $error = "You have selected the same product more than once.";
                    break;
                }

                $seenProducts[$productId] = true;

                $unitCost = round((float)$unitCost, 2);
                $lineTotal = round($quantity * $unitCost, 2);

                $items[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'line_total' => $lineTotal
                ];

                $totalAmount += $lineTotal;
            }

            $supplierId = null;

            if ($error === "" && $supplier_id !== "") {
                $supplierId = filter_var($supplier_id, FILTER_VALIDATE_INT);

                if (!$supplierId) {
                    $error = "Invalid supplier selected.";
                }
            }

            if ($error === "" && $supplierId !== null) {
                $checkSupplier = $conn->prepare("
                    SELECT id FROM suppliers WHERE id = ?
                ");
                $checkSupplier->execute([$supplierId]);

                if (!$checkSupplier->fetchColumn()) {
                    $error = "Selected supplier does not exist.";
                }
            }

            if ($error === "" && $totalAmount <= 0) {
                $error = "The purchase total must be greater than zero.";
            }

            if ($error === "") {

                try {

                    $conn->beginTransaction();

                    // Lock and verify all products
                    foreach ($items as $item) {

                        $checkProduct = $conn->prepare("
                            SELECT id
                            FROM products
                            WHERE id = ?
                            FOR UPDATE
                        ");

                        $checkProduct->execute([$item['product_id']]);

                        if (!$checkProduct->fetchColumn()) {
                            throw new Exception("A selected product does not exist.");
                        }
                    }

                    // Generate purchase reference
                    $purchaseNumber = 'PUR-' .
                        date('YmdHis') . '-' .
                        strtoupper(bin2hex(random_bytes(3)));

                    // Save purchase
                    $stmt = $conn->prepare("
                        INSERT INTO purchases
                        (supplier_id, purchase_number, total_amount, status, purchase_date)
                        VALUES (?, ?, ?, 'received', NOW())
                    ");

                    $stmt->execute([
                        $supplierId,
                        $purchaseNumber,
                        round($totalAmount, 2)
                    ]);

                    $purchaseId = $conn->lastInsertId();

                    foreach ($items as $item) {

                        // Save purchase item
                        $stmt = $conn->prepare("
                            INSERT INTO purchase_items
                            (purchase_id, product_id, quantity, unit_cost, line_total)
                            VALUES (?, ?, ?, ?, ?)
                        ");

                        $stmt->execute([
                            $purchaseId,
                            $item['product_id'],
                            $item['quantity'],
                            $item['unit_cost'],
                            $item['line_total']
                        ]);

                        // Increase product stock
                        $stmt = $conn->prepare("
                            UPDATE products
                            SET stock_quantity = stock_quantity + ?,
                                status = 'available'
                            WHERE id = ?
                        ");

                        $stmt->execute([
                            $item['quantity'],
                            $item['product_id']
                        ]);

                        // Record stock movement
                        $stmt = $conn->prepare("
                            INSERT INTO stock_movements
                            (product_id, user_id, movement_type, quantity, reference_note, movement_date)
                            VALUES (?, ?, 'purchase', ?, ?, NOW())
                        ");

                        $stmt->execute([
                            $item['product_id'],
                            $_SESSION['user_id'],
                            $item['quantity'],
                            "Purchase: " . $purchaseNumber
                        ]);
                    }

                    $conn->commit();

                    $success = "Purchase recorded successfully. Reference: " . $purchaseNumber;

                } catch (Throwable $ex) {

                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }

                    $error = "Purchase could not be recorded. Please check your entries and try again.";
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Purchase</title>
    <link rel="stylesheet" href="../assets/css/purchases.css">
</head>

<body>

<div class="container">

    <h1>Record Stock Purchase</h1>

    <p>
        <a href="../admin/dashboard.php">Back to Dashboard</a>
    </p>

    <?php if ($success): ?>
        <p class="success"><?= e($success) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="POST" id="purchaseForm">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION['csrf_token']) ?>"
        >

        <label>Supplier</label>

        <select name="supplier_id">
            <option value="">Select supplier (optional)</option>

            <?php foreach ($suppliers as $supplier): ?>
                <option value="<?= (int)$supplier['id'] ?>">
                    <?= e($supplier['supplier_name']) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <h2>Products Purchased</h2>

        <div id="productRows">

            <div class="product-row">

                <select name="product_id[]" required>
                    <option value="">Select product</option>

                    <?php foreach ($products as $product): ?>
                        <option value="<?= (int)$product['id'] ?>">
                            <?= e($product['product_name']) ?>
                            (<?= e($product['sku']) ?>)
                        </option>
                    <?php endforeach; ?>

                </select>

                <input
                    type="number"
                    name="quantity[]"
                    min="1"
                    step="1"
                    placeholder="Quantity"
                    required
                >

                <input
                    type="number"
                    name="unit_cost[]"
                    min="0.01"
                    step="0.01"
                    placeholder="Buying price per item"
                    required
                >

                <button type="button" class="remove-btn" onclick="removeRow(this)">
                    Remove
                </button>

            </div>

        </div>

        <button type="button" onclick="addRow()">
            + Add Another Product
        </button>

        <h3>Estimated Purchase Total: KES <span id="total">0.00</span></h3>

        <button type="submit">
            Record Purchase and Update Stock
        </button>

    </form>

</div>

<script>

function addRow() {

    const container = document.getElementById('productRows');
    const firstRow = container.querySelector('.product-row');
    const newRow = firstRow.cloneNode(true);

    newRow.querySelectorAll('input').forEach(input => {
        input.value = '';
    });

    newRow.querySelector('select').selectedIndex = 0;

    container.appendChild(newRow);

    updateTotal();
}

function removeRow(button) {

    const container = document.getElementById('productRows');

    if (container.querySelectorAll('.product-row').length > 1) {
        button.closest('.product-row').remove();
        updateTotal();
    } else {
        alert('At least one product is required.');
    }
}

function updateTotal() {

    let total = 0;

    document.querySelectorAll('.product-row').forEach(row => {

        const quantity = parseFloat(
            row.querySelector('[name="quantity[]"]').value
        ) || 0;

        const cost = parseFloat(
            row.querySelector('[name="unit_cost[]"]').value
        ) || 0;

        total += quantity * cost;
    });

    document.getElementById('total').textContent = total.toFixed(2);
}

document.getElementById('productRows').addEventListener('input', updateTotal);

</script>

</body>
</html>
