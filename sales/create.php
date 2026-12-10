
<?php

session_start();

require_once "../includes/auth_check.php";

if (!isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'], ['admin', 'salesperson'], true)) {
    header("Location: ../auth/login.php");
    exit();
}

require_once "../config/database.php";

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$error = "";
$message = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch available products
$productStmt = $conn->query("
    SELECT id, product_name, sku, size, color,
           selling_price, buying_price, stock_quantity
    FROM products
    WHERE status = 'available'
      AND stock_quantity > 0
    ORDER BY product_name ASC
");

$products = $productStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch customers
$customerStmt = $conn->query("
    SELECT id, full_name, phone
    FROM customers
    ORDER BY full_name ASC
");

$customers = $customerStmt->fetchAll(PDO::FETCH_ASSOC);


// Process sale
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Refresh the page and try again.";

    } else {

        $product_id = filter_var(
            $_POST['product_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $_POST['quantity'] ?? '',
            FILTER_VALIDATE_INT
        );

        $customer_id = ($_POST['customer_id'] ?? '') !== ''
            ? filter_var($_POST['customer_id'], FILTER_VALIDATE_INT)
            : null;

        $discount = $_POST['discount'] ?? '0';
        $payment_method = $_POST['payment_method'] ?? '';
        $payment_amount = $_POST['payment_amount'] ?? '0';
        $payment_reference = trim($_POST['payment_reference'] ?? '');

        if (
            !$product_id ||
            $product_id <= 0 ||
            $quantity === false ||
            $quantity < 1 ||
            !is_numeric($discount) ||
            !is_numeric($payment_amount) ||
            (float)$discount < 0 ||
            (float)$payment_amount < 0 ||
            !in_array($payment_method, ['cash', 'mpesa', 'card', 'bank', 'other'], true)
        ) {
            $error = "Please enter valid sale information.";

        } else {

            try {

                $conn->beginTransaction();

                // Lock product record to prevent overselling
                $stmt = $conn->prepare("
                    SELECT *
                    FROM products
                    WHERE id = ?
                    FOR UPDATE
                ");

                $stmt->execute([$product_id]);

                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$product || $product['status'] !== 'available') {
                    throw new Exception("Selected product is unavailable.");
                }

                $current_stock = (int)$product['stock_quantity'];

                if ($quantity > $current_stock) {
                    throw new Exception(
                        "Insufficient stock. Available quantity: " .
                        $current_stock
                    );
                }

                // Validate customer
                if ($customer_id !== null) {

                    if (!$customer_id || $customer_id <= 0) {
                        throw new Exception("Invalid customer selected.");
                    }

                    $checkCustomer = $conn->prepare("
                        SELECT id FROM customers WHERE id = ?
                    ");

                    $checkCustomer->execute([$customer_id]);

                    if (!$checkCustomer->fetch()) {
                        throw new Exception("Selected customer does not exist.");
                    }
                }

                // Calculate sale
                $unit_price = (float)$product['selling_price'];
                $unit_cost = (float)$product['buying_price'];

                $subtotal = $unit_price * $quantity;
                $discount = (float)$discount;

                if ($discount > $subtotal) {
                    throw new Exception("Discount cannot exceed subtotal.");
                }

                $total = $subtotal - $discount;

                $payment_amount = (float)$payment_amount;

                if ($payment_amount > $total) {
                    throw new Exception("Payment cannot exceed the sale total.");
                }

                // Generate invoice number
                $invoice_number = 'INV-' . date('YmdHis') . '-' .
                    strtoupper(bin2hex(random_bytes(3)));

                // Create sale
                $saleStmt = $conn->prepare("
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

                $saleStmt->execute([
                    $invoice_number,
                    $_SESSION['user_id'],
                    $customer_id,
                    $subtotal,
                    $discount,
                    $total
                ]);

                $sale_id = $conn->lastInsertId();

                // Create sale item
                $itemStmt = $conn->prepare("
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
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");

                $itemStmt->execute([
                    $sale_id,
                    $product_id,
                    $quantity,
                    $unit_price,
                    $unit_cost,
                    $discount,
                    $total
                ]);

                // Deduct stock
                $new_stock = $current_stock - $quantity;

                $updateStock = $conn->prepare("
                    UPDATE products
                    SET stock_quantity = ?,
                        status = ?
                    WHERE id = ?
                ");

                $updateStock->execute([
                    $new_stock,
                    $new_stock > 0 ? 'available' : 'unavailable',
                    $product_id
                ]);

                // Record stock movement
                $movementStmt = $conn->prepare("
                    INSERT INTO stock_movements
                    (
                        product_id,
                        user_id,
                        movement_type,
                        quantity,
                        reference_note
                    )
                    VALUES (?, ?, 'sale', ?, ?)
                ");

                $movementStmt->execute([
                    $product_id,
                    $_SESSION['user_id'],
                    -$quantity,
                    "Sale invoice: " . $invoice_number
                ]);

                // Record payment if money was received
                if ($payment_amount > 0) {

                    $paymentStmt = $conn->prepare("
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

                    $paymentStmt->execute([
                        $sale_id,
                        $payment_amount,
                        $payment_method,
                        $payment_reference ?: null
                    ]);
                }

                $conn->commit();

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                $message = "Sale recorded successfully! Invoice: " .
                    $invoice_number .
                    ". Remaining stock: " . $new_stock;

            } catch (PDOException $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $error = "Unable to record sale. Please try again.";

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

    <title>Record Bedding Sale</title>

</head>

<body>

    <h1>Bedding Shop - Record Sale</h1>

    <p>
        <a href="../index.php">Home</a> |
        <a href="../products/index.php">Products</a>
    </p>

    <?php if ($message): ?>

        <p style="color:green;">
            <?= clean($message) ?>
        </p>

    <?php endif; ?>

    <?php if ($error): ?>

        <p style="color:red;">
            <?= clean($error) ?>
        </p>

    <?php endif; ?>


    <h2>New Sale</h2>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= clean($_SESSION['csrf_token']) ?>"
        >

        <label>Select Product</label><br>

        <select name="product_id" required>

            <option value="">Choose Product</option>

            <?php foreach ($products as $product): ?>

                <option value="<?= (int)$product['id'] ?>">

                    <?= clean($product['product_name']) ?>
                    - <?= clean($product['sku']) ?>
                    - <?= clean($product['size'] ?? '') ?>
                    - <?= clean($product['color'] ?? '') ?>
                    - KES <?= number_format((float)$product['selling_price'], 2) ?>
                    - Stock: <?= (int)$product['stock_quantity'] ?>

                </option>

            <?php endforeach; ?>

        </select>

        <br><br>


        <label>Quantity</label><br>

        <input
            type="number"
            name="quantity"
            min="1"
            required
        >

        <br><br>


        <label>Customer</label><br>

        <select name="customer_id">

            <option value="">Walk-in Customer</option>

            <?php foreach ($customers as $customer): ?>

                <option value="<?= (int)$customer['id'] ?>">

                    <?= clean($customer['full_name']) ?>
                    - <?= clean($customer['phone'] ?? '') ?>

                </option>

            <?php endforeach; ?>

        </select>

        <br><br>


        <label>Discount (KES)</label><br>

        <input
            type="number"
            name="discount"
            min="0"
            step="0.01"
            value="0"
            required
        >

        <br><br>


        <label>Payment Method</label><br>

        <select name="payment_method" required>

            <option value="">Choose Payment Method</option>

            <option value="cash">Cash</option>

            <option value="mpesa">M-Pesa</option>

            <option value="card">Card</option>

            <option value="bank">Bank</option>

            <option value="other">Other</option>

        </select>

        <br><br>


        <label>Amount Received (KES)</label><br>

        <input
            type="number"
            name="payment_amount"
            min="0"
            step="0.01"
            value="0"
            required
        >

        <br><br>


        <label>Payment Reference (Optional)</label><br>

        <input
            type="text"
            name="payment_reference"
            placeholder="e.g. M-Pesa transaction code"
        >

        <br><br>


        <button type="submit">
            Complete Sale
        </button>

    </form>

</body>

</html>
