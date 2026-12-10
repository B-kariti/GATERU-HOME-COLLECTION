
<?php
session_start();

require_once "../config/database.php";
require_once "../includes/auth_check.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if (!in_array($_SESSION['role'], ['admin', 'salesperson'], true)) {
    header("Location: ../auth/login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

$products = $conn->query("
    SELECT id, product_name, brand, size, color, sku,
           selling_price, stock_quantity
    FROM products
    WHERE status = 'available'
      AND stock_quantity > 0
    ORDER BY product_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$customers = $conn->query("
    SELECT id, full_name, phone
    FROM customers
    ORDER BY full_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $productIds = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];

        $customerId = !empty($_POST['customer_id'])
            ? (int) $_POST['customer_id']
            : null;

        $discount = filter_var(
            $_POST['discount'] ?? 0,
            FILTER_VALIDATE_FLOAT
        );

        $amountReceived = filter_var(
            $_POST['amount_received'] ?? 0,
            FILTER_VALIDATE_FLOAT
        );

        $paymentMethod = $_POST['payment_method'] ?? 'cash';
        $paymentReference = trim($_POST['payment_reference'] ?? '');

        $allowedMethods = ['cash', 'mpesa', 'card', 'bank', 'other'];

        if (!is_array($productIds) || !is_array($quantities) || count($productIds) === 0) {
            $error = "Please add at least one product.";
        } elseif ($discount === false || $discount < 0 ||
                  $amountReceived === false || $amountReceived < 0) {
            $error = "Enter valid discount and payment amounts.";
        } elseif (!in_array($paymentMethod, $allowedMethods, true)) {
            $error = "Invalid payment method.";
        } else {

            try {
                $conn->beginTransaction();

                $cart = [];
                $subtotal = 0;

                foreach ($productIds as $index => $productId) {

                    $productId = (int) $productId;
                    $quantity = filter_var(
                        $quantities[$index] ?? 0,
                        FILTER_VALIDATE_INT
                    );

                    if ($productId <= 0 || $quantity === false || $quantity <= 0) {
                        throw new Exception("Invalid product or quantity.");
                    }

                    // Lock the product row to prevent overselling.
                    $stmt = $conn->prepare("
                        SELECT id, product_name, selling_price,
                               buying_price, stock_quantity
                        FROM products
                        WHERE id = ?
                        FOR UPDATE
                    ");
                    $stmt->execute([$productId]);

                    $product = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$product) {
                        throw new Exception("A selected product was not found.");
                    }

                    if ($product['stock_quantity'] < $quantity) {
                        throw new Exception(
                            "Insufficient stock for " . $product['product_name'] .
                            ". Available: " . $product['stock_quantity']
                        );
                    }

                    // Prevent the same product appearing twice in the cart.
                    if (isset($cart[$productId])) {
                        throw new Exception("A product was added more than once. Please use one row per product.");
                    }

                    $lineTotal = (float) $product['selling_price'] * $quantity;
                    $subtotal += $lineTotal;

                    $cart[$productId] = [
                        'product' => $product,
                        'quantity' => $quantity,
                        'line_total' => $lineTotal
                    ];
                }

                if ($discount > $subtotal) {
                    throw new Exception("Discount cannot exceed the subtotal.");
                }

                $totalAmount = $subtotal - $discount;

                if ($amountReceived > $totalAmount) {
                    throw new Exception("Amount received cannot exceed the sale total.");
                }

                if ($customerId !== null) {
                    $stmt = $conn->prepare("SELECT id FROM customers WHERE id = ?");
                    $stmt->execute([$customerId]);

                    if (!$stmt->fetch()) {
                        throw new Exception("Selected customer does not exist.");
                    }
                }

                $invoiceNumber = "INV-" . date("YmdHis") . "-" . random_int(100, 999);

                $stmt = $conn->prepare("
                    INSERT INTO sales
                    (invoice_number, salesperson_id, customer_id,
                     subtotal, discount, total_amount, sale_status, sale_date)
                    VALUES (?, ?, ?, ?, ?, ?, 'completed', NOW())
                ");

                $stmt->execute([
                    $invoiceNumber,
                    $_SESSION['user_id'],
                    $customerId,
                    $subtotal,
                    $discount,
                    $totalAmount
                ]);

                $saleId = $conn->lastInsertId();

                foreach ($cart as $productId => $item) {

                    $product = $item['product'];
                    $quantity = $item['quantity'];

                    $stmt = $conn->prepare("
                        INSERT INTO sale_items
                        (sale_id, product_id, quantity, unit_price,
                         unit_cost, discount, line_total)
                        VALUES (?, ?, ?, ?, ?, 0, ?)
                    ");

                    $stmt->execute([
                        $saleId,
                        $productId,
                        $quantity,
                        $product['selling_price'],
                        $product['buying_price'],
                        $item['line_total']
                    ]);

                    $stmt = $conn->prepare("
                        UPDATE products
                        SET stock_quantity = stock_quantity - ?,
                            status = CASE
                                WHEN stock_quantity - ? <= 0 THEN 'unavailable'
                                ELSE 'available'
                            END
                        WHERE id = ?
                    ");

                    $stmt->execute([$quantity, $quantity, $productId]);

                    $stmt = $conn->prepare("
                        INSERT INTO stock_movements
                        (product_id, user_id, movement_type,
                         quantity, reference_note, movement_date)
                        VALUES (?, ?, 'sale', ?, ?, NOW())
                    ");

                    $stmt->execute([
                        $productId,
                        $_SESSION['user_id'],
                        -$quantity,
                        "Sale invoice: " . $invoiceNumber
                    ]);
                }

                if ($amountReceived > 0) {
                    $stmt = $conn->prepare("
                        INSERT INTO payments
                        (sale_id, amount, payment_method,
                         payment_reference, payment_date)
                        VALUES (?, ?, ?, ?, NOW())
                    ");

                    $stmt->execute([
                        $saleId,
                        $amountReceived,
                        $paymentMethod,
                        $paymentReference ?: null
                    ]);
                }

                $conn->commit();

                $message = "Sale completed successfully. Invoice: " . $invoiceNumber;

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                // Refresh products after stock deduction.
                $products = $conn->query("
                    SELECT id, product_name, brand, size, color, sku,
                           selling_price, stock_quantity
                    FROM products
                    WHERE status = 'available'
                      AND stock_quantity > 0
                    ORDER BY product_name ASC
                ")->fetchAll(PDO::FETCH_ASSOC);

            } catch (Exception $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $error = $e->getMessage();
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
    <title>Point of Sale</title>
    <link rel="stylesheet" href="../assets/css/pos.css">
</head>
<body>

<div class="container">

    <h1>Point of Sale</h1>
    <p>Record a sale containing multiple bedding products.</p>

    <a href="../index.php">Back to Dashboard</a>

    <?php if ($message): ?>
        <div class="success">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="saleForm">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <h2>Add Products</h2>

        <div id="cart">

            <div class="cart-row">

                <select name="product_id[]" class="product-select" required>
                    <option value="">Select Product</option>

                    <?php foreach ($products as $product): ?>
                        <option
                            value="<?= $product['id'] ?>"
                            data-price="<?= htmlspecialchars($product['selling_price']) ?>"
                            data-stock="<?= (int)$product['stock_quantity'] ?>"
                        >
                            <?= htmlspecialchars($product['product_name']) ?>
                            <?= $product['size'] ? ' - ' . htmlspecialchars($product['size']) : '' ?>
                            | Stock: <?= (int)$product['stock_quantity'] ?>
                            | KES <?= number_format($product['selling_price'], 2) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <input type="number" name="quantity[]"
                       class="quantity" min="1" value="1" required>

                <span class="line-total">KES 0.00</span>

                <button type="button" class="remove-row">Remove</button>

            </div>

        </div>

        <button type="button" id="addProduct">+ Add Another Product</button>

        <hr>

        <h2>Sale Details</h2>

        <label>Customer (Optional)</label>

        <select name="customer_id">
            <option value="">Walk-in Customer</option>

            <?php foreach ($customers as $customer): ?>
                <option value="<?= $customer['id'] ?>">
                    <?= htmlspecialchars($customer['full_name']) ?>
                    - <?= htmlspecialchars($customer['phone'] ?? '') ?>
                </option>
            <?php endforeach; ?>

        </select>

        <label>Subtotal (KES)</label>
        <input type="text" id="subtotal" readonly value="0.00">

        <label>Discount (KES)</label>
        <input type="number" name="discount" id="discount"
               min="0" step="0.01" value="0" required>

        <label>Total Amount (KES)</label>
        <input type="text" id="total" readonly value="0.00">

        <label>Amount Received (KES)</label>
        <input type="number" name="amount_received"
               id="amountReceived" min="0" step="0.01"
               value="0" required>

        <label>Payment Method</label>

        <select name="payment_method" required>
            <option value="cash">Cash</option>
            <option value="mpesa">M-Pesa</option>
            <option value="card">Card</option>
            <option value="bank">Bank</option>
            <option value="other">Other</option>
        </select>

        <label>Payment Reference (Optional)</label>
        <input type="text" name="payment_reference">

        <button type="submit" class="submit-btn">Complete Sale</button>

    </form>

</div>

<script>
const cart = document.getElementById('cart');

function updateTotals() {
    let subtotal = 0;

    document.querySelectorAll('.cart-row').forEach(row => {
        const select = row.querySelector('.product-select');
        const quantityInput = row.querySelector('.quantity');
        const selected = select.options[select.selectedIndex];

        const price = Number(selected?.dataset.price || 0);
        const stock = Number(selected?.dataset.stock || 0);
        const quantity = Number(quantityInput.value || 0);

        if (selected.value && quantity > stock) {
            quantityInput.setCustomValidity(
                'Only ' + stock + ' units are available.'
            );
        } else {
            quantityInput.setCustomValidity('');
        }

        const lineTotal = price * quantity;
        subtotal += lineTotal;

        row.querySelector('.line-total').textContent =
            'KES ' + lineTotal.toFixed(2);
    });

    const discount = Number(document.getElementById('discount').value || 0);
    const total = Math.max(0, subtotal - discount);

    document.getElementById('subtotal').value = subtotal.toFixed(2);
    document.getElementById('total').value = total.toFixed(2);
}

function updateProductOptions() {
    const selects = [...document.querySelectorAll('.product-select')];
    const chosen = selects.map(select => select.value).filter(Boolean);

    selects.forEach(select => {
        [...select.options].forEach(option => {
            if (!option.value) return;

            option.disabled = chosen.includes(option.value) &&
                select.value !== option.value;
        });
    });
}

function attachRowEvents(row) {
    row.querySelector('.product-select').addEventListener('change', () => {
        updateProductOptions();
        updateTotals();
    });

    row.querySelector('.quantity').addEventListener('input', updateTotals);

    row.querySelector('.remove-row').addEventListener('click', () => {
        if (document.querySelectorAll('.cart-row').length > 1) {
            row.remove();
            updateProductOptions();
            updateTotals();
        } else {
            alert('At least one product row is required.');
        }
    });
}

attachRowEvents(document.querySelector('.cart-row'));

document.getElementById('addProduct').addEventListener('click', () => {
    const firstRow = document.querySelector('.cart-row');
    const newRow = firstRow.cloneNode(true);

    newRow.querySelector('.product-select').value = '';
    newRow.querySelector('.quantity').value = 1;
    newRow.querySelector('.line-total').textContent = 'KES 0.00';

    cart.appendChild(newRow);
    attachRowEvents(newRow);
    updateProductOptions();
    updateTotals();
});

document.getElementById('discount').addEventListener('input', updateTotals);

document.getElementById('saleForm').addEventListener('submit', function(event) {
    updateTotals();

    const total = Number(document.getElementById('total').value);
    const received = Number(document.getElementById('amountReceived').value);
    const discount = Number(document.getElementById('discount').value);
    const subtotal = Number(document.getElementById('subtotal').value);

    if (discount > subtotal) {
        event.preventDefault();
        alert('Discount cannot exceed subtotal.');
    } else if (received > total) {
        event.preventDefault();
        alert('Amount received cannot exceed total.');
    }
});

updateTotals();
</script>

</body>
</html>
