
<?php

session_start();

require_once "../config/database.php";
require_once "../includes/auth_check.php";

// Authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if (!in_array($_SESSION['role'], ['admin', 'salesperson'], true)) {
    header("Location: ../auth/login.php");
    exit();
}

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Fetch available products
function getAvailableProducts($conn) {
    return $conn->query("
        SELECT id, product_name, brand, size, color, sku, barcode,
               selling_price, stock_quantity
        FROM products
        WHERE status = 'available'
          AND stock_quantity > 0
        ORDER BY product_name ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

$products = getAvailableProducts($conn);

// Fetch customers
$customers = $conn->query("
    SELECT id, full_name, phone
    FROM customers
    ORDER BY full_name ASC
")->fetchAll(PDO::FETCH_ASSOC);


// PROCESS SALE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {

        $error = "Invalid request. Please refresh the page.";

    } else {

        $productIds = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];

        $customerId = !empty($_POST['customer_id'])
            ? filter_var($_POST['customer_id'], FILTER_VALIDATE_INT)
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

        $allowedMethods = [
            'cash',
            'mpesa',
            'card',
            'bank',
            'other'
        ];

        if (
            !is_array($productIds) ||
            !is_array($quantities)
        ) {

            $error = "Invalid product information.";

        } elseif (
            $discount === false ||
            $discount < 0 ||
            $amountReceived === false ||
            $amountReceived < 0
        ) {

            $error = "Enter valid discount and payment amounts.";

        } elseif (
            !in_array($paymentMethod, $allowedMethods, true)
        ) {

            $error = "Invalid payment method.";

        } elseif (
            $customerId !== null && $customerId === false
        ) {

            $error = "Invalid customer selected.";

        } else {

            try {

                // Validate and combine product rows.
                // Empty rows are ignored.
                $requestedProducts = [];

                foreach ($productIds as $index => $rawProductId) {

                    $rawProductId = trim((string)$rawProductId);

                    if ($rawProductId === '') {
                        continue;
                    }

                    $productId = filter_var(
                        $rawProductId,
                        FILTER_VALIDATE_INT
                    );

                    $quantity = filter_var(
                        $quantities[$index] ?? null,
                        FILTER_VALIDATE_INT
                    );

                    if (
                        $productId === false ||
                        $productId <= 0 ||
                        $quantity === false ||
                        $quantity <= 0
                    ) {
                        throw new Exception(
                            "Invalid product or quantity."
                        );
                    }

                    // Combine duplicate product rows.
                    if (!isset($requestedProducts[$productId])) {
                        $requestedProducts[$productId] = 0;
                    }

                    $requestedProducts[$productId] += $quantity;
                }

                if (empty($requestedProducts)) {
                    throw new Exception(
                        "Please add at least one product."
                    );
                }

                $conn->beginTransaction();

                $cart = [];
                $subtotal = 0;

                // Verify products and lock their database rows.
                foreach ($requestedProducts as $productId => $quantity) {

                    $stmt = $conn->prepare("
                        SELECT id, product_name, selling_price,
                               buying_price, stock_quantity, status
                        FROM products
                        WHERE id = ?
                        FOR UPDATE
                    ");

                    $stmt->execute([$productId]);

                    $product = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$product) {
                        throw new Exception(
                            "A selected product was not found."
                        );
                    }

                    if ($product['status'] !== 'available') {
                        throw new Exception(
                            $product['product_name'] .
                            " is currently unavailable."
                        );
                    }

                    if ((int)$product['stock_quantity'] < $quantity) {
                        throw new Exception(
                            "Insufficient stock for " .
                            $product['product_name'] .
                            ". Available: " .
                            $product['stock_quantity']
                        );
                    }

                    $lineTotal =
                        (float)$product['selling_price'] * $quantity;

                    $subtotal += $lineTotal;

                    $cart[$productId] = [
                        'product' => $product,
                        'quantity' => $quantity,
                        'line_total' => $lineTotal
                    ];
                }

                // Validate discount.
                if ($discount > $subtotal) {
                    throw new Exception(
                        "Discount cannot exceed the subtotal."
                    );
                }

                $totalAmount = $subtotal - $discount;

                // Validate amount received.
                if ($amountReceived > $totalAmount) {
                    throw new Exception(
                        "Amount received cannot exceed the sale total."
                    );
                }

                // Validate customer.
                if ($customerId !== null) {

                    $stmt = $conn->prepare("
                        SELECT id
                        FROM customers
                        WHERE id = ?
                    ");

                    $stmt->execute([$customerId]);

                    if (!$stmt->fetch()) {
                        throw new Exception(
                            "Selected customer does not exist."
                        );
                    }
                }

                // Generate invoice number.
                $invoiceNumber =
                    "INV-" .
                    date("YmdHis") .
                    "-" .
                    random_int(100, 999);

                // Save sale.
                $stmt = $conn->prepare("
                    INSERT INTO sales
                    (
                        invoice_number,
                        salesperson_id,
                        customer_id,
                        subtotal,
                        discount,
                        total_amount,
                        sale_status,
                        sale_date
                    )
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

                // Save sale items and update stock.
                foreach ($cart as $productId => $item) {

                    $product = $item['product'];
                    $quantity = $item['quantity'];

                    $stmt = $conn->prepare("
                        INSERT INTO sale_items
                        (
                            sale_id,
                            product_id,
                            quantity,
                            unit_price,
                            unit_cost,
                            discount,
                            line_total
                        )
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

                    // Deduct stock.
                    $stmt = $conn->prepare("
                        UPDATE products
                        SET stock_quantity = stock_quantity - ?,
                            status = CASE
                                WHEN stock_quantity - ? <= 0
                                THEN 'unavailable'
                                ELSE 'available'
                            END
                        WHERE id = ?
                    ");

                    $stmt->execute([
                        $quantity,
                        $quantity,
                        $productId
                    ]);

                    // Record stock movement.
                    $stmt = $conn->prepare("
                        INSERT INTO stock_movements
                        (
                            product_id,
                            user_id,
                            movement_type,
                            quantity,
                            reference_note,
                            movement_date
                        )
                        VALUES (?, ?, 'sale', ?, ?, NOW())
                    ");

                    $stmt->execute([
                        $productId,
                        $_SESSION['user_id'],
                        -$quantity,
                        "Sale invoice: " . $invoiceNumber
                    ]);
                }

                // Record payment.
                if ($amountReceived > 0) {

                    $stmt = $conn->prepare("
                        INSERT INTO payments
                        (
                            sale_id,
                            amount,
                            payment_method,
                            payment_reference,
                            payment_date
                        )
                        VALUES (?, ?, ?, ?, NOW())
                    ");

                    $stmt->execute([
                        $saleId,
                        $amountReceived,
                        $paymentMethod,
                        $paymentReference ?: null
                    ]);
                }

                // Complete transaction.
                $conn->commit();

                $message =
                    "Sale completed successfully. Invoice: " .
                    $invoiceNumber;

                // Generate a new CSRF token.
                $_SESSION['csrf_token'] =
                    bin2hex(random_bytes(32));

                // Refresh available products.
                $products = getAvailableProducts($conn);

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

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Point of Sale | Gateru Home Collection</title>

    <link rel="stylesheet" href="../assets/css/pos.css">

</head>

<body>

<div class="container">

    <h1>Record a Sale</h1>

    <p>Record a sale containing multiple bedding products.</p>

    <a href="../index.php">Back to Dashboard</a>

    <?php if ($message): ?>

        <div class="success">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>


    <form method="POST" id="saleForm">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(
                $_SESSION['csrf_token'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >


        <h2>Add Products</h2>

        <!-- Barcode scanner and manual entry -->

        <div class="barcode-entry">

            <label for="barcodeInput">
                Scan or Enter Barcode / SKU
            </label>

            <div class="barcode-entry-controls">

                <input
                    type="text"
                    id="barcodeInput"
                    placeholder="Scan barcode or type barcode/SKU"
                    autocomplete="off"
                    inputmode="text"
                >

                <button
                    type="button"
                    id="barcodeAddButton"
                >
                    Add Item
                </button>

            </div>

            <p
                id="barcodeMessage"
                role="status"
                aria-live="polite"
            >
                Ready to scan. You can also type a barcode or SKU manually.
            </p>

        </div>


        <!-- Product cart -->

        <div id="cart">

            <div class="cart-row">

                <select
                    name="product_id[]"
                    class="product-select"
                    required
                >

                    <option value="">Select Product</option>

                    <?php foreach ($products as $product): ?>

                        <option
                            value="<?= (int)$product['id'] ?>"
                            data-price="<?= htmlspecialchars(
                                $product['selling_price'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            data-stock="<?= (int)$product['stock_quantity'] ?>"
                            data-barcode="<?= htmlspecialchars(
                                $product['barcode'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            data-sku="<?= htmlspecialchars(
                                $product['sku'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >

                            <?= htmlspecialchars(
                                $product['product_name'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                            <?= !empty($product['size'])
                                ? ' - ' . htmlspecialchars(
                                    $product['size'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                )
                                : '' ?>

                            | Stock:
                            <?= (int)$product['stock_quantity'] ?>

                            | KES
                            <?= number_format(
                                $product['selling_price'],
                                2
                            ) ?>

                        </option>

                    <?php endforeach; ?>

                </select>


                <input
                    type="number"
                    name="quantity[]"
                    class="quantity"
                    min="1"
                    value="1"
                    required
                >


                <span class="line-total">
                    KES 0.00
                </span>


                <button
                    type="button"
                    class="remove-row"
                >
                    Remove
                </button>

            </div>

        </div>


        <button type="button" id="addProduct">
            + Add Another Product
        </button>


        <hr>


        <h2>Sale Details</h2>


        <label>Customer (Optional)</label>

        <select name="customer_id">

            <option value="">Walk-in Customer</option>

            <?php foreach ($customers as $customer): ?>

                <option value="<?= (int)$customer['id'] ?>">

                    <?= htmlspecialchars(
                        $customer['full_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                    -
                    <?= htmlspecialchars(
                        $customer['phone'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </option>

            <?php endforeach; ?>

        </select>


        <label>Subtotal (KES)</label>

        <input
            type="text"
            id="subtotal"
            readonly
            value="0.00"
        >


        <label>Discount (KES)</label>

        <input
            type="number"
            name="discount"
            id="discount"
            min="0"
            step="0.01"
            value="0"
            required
        >


        <label>Total Amount (KES)</label>

        <input
            type="text"
            id="total"
            readonly
            value="0.00"
        >


        <label>Amount Received (KES)</label>

        <input
            type="number"
            name="amount_received"
            id="amountReceived"
            min="0"
            step="0.01"
            value="0"
            required
        >


        <label>Payment Method</label>

        <select name="payment_method" required>

            <option value="cash">Cash</option>
            <option value="mpesa">M-Pesa</option>
            <option value="card">Card</option>
            <option value="bank">Bank</option>
            <option value="other">Other</option>

        </select>


        <label>Payment Reference (Optional)</label>

        <input
            type="text"
            name="payment_reference"
        >


        <button
            type="submit"
            class="submit-btn"
        >
            Complete Sale
        </button>

    </form>

</div>


<script src="../assets/js/pos.js" defer></script>

</body>
</html>
