
<?php

require_once "../includes/auth_check.php";
require_once "../config/database.php";

// Allow administrators and salespeople
if (
    !isset($_SESSION['role']) ||
    !in_array($_SESSION['role'], ['admin', 'salesperson'], true)
) {
    header("Location: ../auth/login.php");
    exit();
}

$isAdmin = $_SESSION['role'] === 'admin';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";
$generatedBarcode = "";

// Safely output HTML
function clean($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Generate a unique internal barcode
function generateInternalBarcode(PDO $conn): string {
    do {
        // GHC = Gateru Home Collection
        $barcode = 'GHC' . date('ymd') . strtoupper(bin2hex(random_bytes(5)));

        $check = $conn->prepare(
            "SELECT id FROM products WHERE barcode = ? LIMIT 1"
        );
        $check->execute([$barcode]);

    } while ($check->fetch());

    return $barcode;
}

// Product registration - ADMIN ONLY
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$isAdmin) {
        http_response_code(403);
        exit("Access denied. Only administrators can register products.");
    }

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        $error = "Invalid request. Please refresh the page and try again.";

    } else {

        $product_name = trim($_POST['product_name'] ?? '');
        $brand = trim($_POST['brand'] ?? '');
        $size = trim($_POST['size'] ?? '');
        $material = trim($_POST['material'] ?? '');
        $color = trim($_POST['color'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $barcode = trim($_POST['barcode'] ?? '');

        $category_id = ($_POST['category_id'] ?? '') !== ''
            ? filter_var($_POST['category_id'], FILTER_VALIDATE_INT)
            : null;

        $buying_price = $_POST['buying_price'] ?? '';
        $selling_price = $_POST['selling_price'] ?? '';
        $stock_quantity = $_POST['stock_quantity'] ?? '';
        $reorder_level = $_POST['reorder_level'] ?? '5';
        $pieces_per_set = trim($_POST['pieces_per_set'] ?? '');

        if (
            $product_name === '' ||
            $sku === '' ||
            !is_numeric($buying_price) ||
            !is_numeric($selling_price) ||
            filter_var($stock_quantity, FILTER_VALIDATE_INT) === false ||
            filter_var($reorder_level, FILTER_VALIDATE_INT) === false ||
            (
                $pieces_per_set !== '' &&
                filter_var($pieces_per_set, FILTER_VALIDATE_INT) === false
            ) ||
            ($category_id !== null && $category_id === false)
        ) {
            $error = "Please enter valid product details and quantities.";

        } elseif (
            (float)$buying_price < 0 ||
            (float)$selling_price < 0 ||
            (int)$stock_quantity < 0 ||
            (int)$reorder_level < 0 ||
            ($pieces_per_set !== '' && (int)$pieces_per_set <= 0) ||
            ($category_id !== null && $category_id <= 0)
        ) {
            $error = "Prices and stock cannot be negative. Pieces per set must be positive.";

        } else {

            try {

                $conn->beginTransaction();

                // Generate an internal barcode if none was scanned or entered
                if ($barcode === '') {
                    $barcode = generateInternalBarcode($conn);
                    $generatedBarcode = $barcode;
                }

                // Check barcode duplication before inserting
                $barcodeCheck = $conn->prepare(
                    "SELECT id FROM products WHERE barcode = ? LIMIT 1"
                );
                $barcodeCheck->execute([$barcode]);

                if ($barcodeCheck->fetch()) {
                    throw new RuntimeException(
                        "This barcode already belongs to another product. Scan or enter a different barcode."
                    );
                }

                // Check SKU duplication
                $skuCheck = $conn->prepare(
                    "SELECT id FROM products WHERE sku = ? LIMIT 1"
                );
                $skuCheck->execute([$sku]);

                if ($skuCheck->fetch()) {
                    throw new RuntimeException(
                        "This SKU already belongs to another product. Please use a unique SKU."
                    );
                }

                $sql = "INSERT INTO products (
                    category_id,
                    product_name,
                    brand,
                    size,
                    material,
                    color,
                    pieces_per_set,
                    sku,
                    barcode,
                    buying_price,
                    selling_price,
                    stock_quantity,
                    reorder_level,
                    status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $category_id,
                    $product_name,
                    $brand !== '' ? $brand : null,
                    $size !== '' ? $size : null,
                    $material !== '' ? $material : null,
                    $color !== '' ? $color : null,
                    $pieces_per_set !== '' ? (int)$pieces_per_set : null,
                    $sku,
                    $barcode,
                    $buying_price,
                    $selling_price,
                    (int)$stock_quantity,
                    (int)$reorder_level,
                    (int)$stock_quantity > 0 ? 'available' : 'unavailable'
                ]);

                $product_id = $conn->lastInsertId();

                // Record opening stock
                if ((int)$stock_quantity > 0) {

                    $movement = $conn->prepare("
                        INSERT INTO stock_movements
                        (product_id, user_id, movement_type, quantity, reference_note)
                        VALUES (?, ?, 'adjustment', ?, ?)
                    ");

                    $movement->execute([
                        $product_id,
                        $_SESSION['user_id'],
                        (int)$stock_quantity,
                        'Initial product stock'
                    ]);
                }

                $conn->commit();

                if ($generatedBarcode !== '') {
                    $message = "Product registered successfully. An internal barcode was generated.";
                } else {
                    $message = "Product registered successfully.";
                }

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            } catch (RuntimeException $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $error = $e->getMessage();

            } catch (PDOException $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                // Handles unique-index conflicts as well
                if ($e->getCode() === '23000') {
                    $error = "The SKU or barcode already exists. Please check and enter a unique value.";
                } else {
                    $error = "Could not register the product. Please check the details and database configuration.";
                }
            }
        }
    }
}

// Fetch categories for administrators
$categories = [];

if ($isAdmin) {
    $categoryStmt = $conn->query("
        SELECT id, category_name
        FROM categories
        ORDER BY category_name ASC
    ");

    $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch products for both roles
$productStmt = $conn->query("
    SELECT p.*, c.category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.id DESC
");

$products = $productStmt->fetchAll(PDO::FETCH_ASSOC);

// Role-specific dashboard link
$dashboardLink = $isAdmin
    ? "../admin/dashboard.php"
    : "../salesperson/dashboard.php";

$dashboardLabel = $isAdmin
    ? "Back to Admin Dashboard"
    : "Back to Salesperson Dashboard";

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Bedding Product Management | Gateru Home Collection</title>

    <link rel="stylesheet" href="../assets/css/products.css">
</head>

<body>

<div class="page-container">

    <h1>Bedding Product Management</h1>

    <a class="back-link" href="<?= clean($dashboardLink) ?>">
        &larr; <?= clean($dashboardLabel) ?>
    </a>

    <?php if ($message): ?>
        <div class="message success" role="alert">
            <?= clean($message) ?>

            <?php if ($generatedBarcode !== ''): ?>
                <div class="generated-barcode">
                    Generated barcode:
                    <strong><?= clean($generatedBarcode) ?></strong>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error" role="alert">
            <?= clean($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>

        <h2>Register New Product</h2>

        <form method="POST" class="product-form" autocomplete="off">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= clean($_SESSION['csrf_token']) ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label for="product_name">Product Name</label>
                    <input
                        type="text"
                        id="product_name"
                        name="product_name"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="category_id">Category</label>
                    <select name="category_id" id="category_id">
                        <option value="">Select Category</option>

                        <?php foreach ($categories as $category): ?>
                            <option value="<?= clean($category['id']) ?>">
                                <?= clean($category['category_name']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="brand">Brand</label>
                    <input type="text" id="brand" name="brand">
                </div>

                <div class="form-group">
                    <label for="size">Size</label>
                    <input
                        type="text"
                        id="size"
                        name="size"
                        placeholder="e.g. 4x6, 5x6, 6x6, Standard"
                    >
                </div>

                <div class="form-group">
                    <label for="material">Material</label>
                    <input
                        type="text"
                        id="material"
                        name="material"
                        placeholder="e.g. Cotton, Microfiber, Polyester"
                    >
                </div>

                <div class="form-group">
                    <label for="color">Colour</label>
                    <input type="text" id="color" name="color">
                </div>

                <div class="form-group">
                    <label for="pieces_per_set">Pieces Per Set</label>
                    <input
                        type="number"
                        id="pieces_per_set"
                        name="pieces_per_set"
                        min="1"
                        placeholder="Leave blank for individual products"
                    >
                </div>

                <div class="form-group">
                    <label for="sku">SKU (Unique Product Code)</label>
                    <input
                        type="text"
                        id="sku"
                        name="sku"
                        required
                    >
                </div>

                <div class="form-group barcode-group">
                    <label for="barcode">Barcode</label>

                    <input
                        type="text"
                        id="barcode"
                        name="barcode"
                        maxlength="100"
                        placeholder="Scan barcode or enter it manually"
                        autocomplete="off"
                    >

                    <small>
                        Scan using a USB barcode scanner, type the barcode,
                        or leave this field blank to generate one automatically.
                    </small>
                </div>

                <div class="form-group">
                    <label for="buying_price">Buying Price (KES)</label>
                    <input
                        type="number"
                        id="buying_price"
                        name="buying_price"
                        min="0"
                        step="0.01"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="selling_price">Selling Price (KES)</label>
                    <input
                        type="number"
                        id="selling_price"
                        name="selling_price"
                        min="0"
                        step="0.01"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="stock_quantity">Opening Stock Quantity</label>
                    <input
                        type="number"
                        id="stock_quantity"
                        name="stock_quantity"
                        min="0"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="reorder_level">Reorder Level</label>
                    <input
                        type="number"
                        id="reorder_level"
                        name="reorder_level"
                        min="0"
                        value="5"
                        required
                    >
                </div>

            </div>

            <button type="submit" class="submit-button">
                Register Product
            </button>

        </form>

    <?php else: ?>

        <div class="message">
            You are viewing the product catalogue. Only administrators can register new products.
        </div>

    <?php endif; ?>

    <h2>Available Bedding Products</h2>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Brand</th>
                    <th>Size</th>
                    <th>Material</th>
                    <th>Colour</th>
                    <th>Pieces/Set</th>
                    <th>Barcode</th>

                    <?php if ($isAdmin): ?>
                        <th>Buying Price</th>
                    <?php endif; ?>

                    <th>Selling Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($products) > 0): ?>

                    <?php foreach ($products as $product): ?>

                        <tr>
                            <td><?= clean($product['id']) ?></td>
                            <td><?= clean($product['product_name']) ?></td>
                            <td><?= clean($product['category_name'] ?? 'Uncategorised') ?></td>
                            <td><?= clean($product['brand'] ?? '-') ?></td>
                            <td><?= clean($product['size'] ?? '-') ?></td>
                            <td><?= clean($product['material'] ?? '-') ?></td>
                            <td><?= clean($product['color'] ?? '-') ?></td>
                            <td><?= clean($product['pieces_per_set'] ?? '-') ?></td>
                            <td><?= clean($product['barcode'] ?? '-') ?></td>

                            <?php if ($isAdmin): ?>
                                <td>
                                    KES <?= number_format((float)$product['buying_price'], 2) ?>
                                </td>
                            <?php endif; ?>

                            <td>
                                KES <?= number_format((float)$product['selling_price'], 2) ?>
                            </td>

                            <td><?= clean($product['stock_quantity']) ?></td>

                            <td>
                                <span class="status <?= clean($product['status']) ?>">
                                    <?= clean(ucfirst($product['status'])) ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="<?= $isAdmin ? 13 : 12 ?>">
                            No bedding products registered yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<script src="/retail_shop/assets/js/script.js"></script>

</body>
</html>
