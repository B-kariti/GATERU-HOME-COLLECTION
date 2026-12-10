
<?php
session_start();

require_once "../config/database.php";
require_once "../includes/auth_check.php";

requireRole('admin');

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Helper function for safe HTML output
function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Register product
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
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
            ? (int)$_POST['category_id']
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
            !filter_var($stock_quantity, FILTER_VALIDATE_INT) ||
            !filter_var($reorder_level, FILTER_VALIDATE_INT) ||
            ($pieces_per_set !== '' &&
                !filter_var($pieces_per_set, FILTER_VALIDATE_INT))
        ) {
            $error = "Please enter valid product details and quantities.";

        } elseif (
            (float)$buying_price < 0 ||
            (float)$selling_price < 0 ||
            (int)$stock_quantity < 0 ||
            (int)$reorder_level < 0 ||
            ($pieces_per_set !== '' && (int)$pieces_per_set <= 0)
        ) {
            $error = "Prices and stock cannot be negative. Pieces per set must be positive.";

        } else {

            try {
                $conn->beginTransaction();

                $sql = "INSERT INTO products
                    (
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
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $conn->prepare($sql);

                $stmt->execute([
                    $category_id,
                    $product_name,
                    $brand ?: null,
                    $size ?: null,
                    $material ?: null,
                    $color ?: null,
                    $pieces_per_set !== '' ? (int)$pieces_per_set : null,
                    $sku,
                    $barcode ?: null,
                    $buying_price,
                    $selling_price,
                    $stock_quantity,
                    $reorder_level,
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
                        $stock_quantity,
                        'Initial product stock'
                    ]);
                }

                $conn->commit();

                $message = "Product registered successfully!";

            } catch (PDOException $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $error = "Could not register product. Check that the SKU and barcode are unique and all details are valid.";
            }
        }
    }
}

// Fetch categories
$categoryStmt = $conn->query("
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
");

$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch products
$productStmt = $conn->query("
    SELECT p.*, c.category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.id DESC
");

$products = $productStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Bedding Product Management</title>

    <link rel="stylesheet" href="../assets/css/products.css">
</head>

<body>

<div class="page-container">

    <h1>Bedding Product Management</h1>

    <a class="back-link" href="../admin/dashboard.php">
        ← Back to Dashboard
    </a>

    <?php if ($message): ?>
        <div class="message success">
            <?= clean($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error">
            <?= clean($error) ?>
        </div>
    <?php endif; ?>

    <h2>Register New Product</h2>

    <form method="POST" class="product-form">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= clean($_SESSION['csrf_token']) ?>"
        >

        <div class="form-grid">

            <div class="form-group">
                <label>Product Name</label>
                <input type="text" name="product_name" required>
            </div>

            <div class="form-group">
                <label>Category</label>
                <select name="category_id">
                    <option value="">Select Category</option>

                    <?php foreach ($categories as $category): ?>
                        <option value="<?= clean($category['id']) ?>">
                            <?= clean($category['category_name']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Brand</label>
                <input type="text" name="brand">
            </div>

            <div class="form-group">
                <label>Size</label>
                <input
                    type="text"
                    name="size"
                    placeholder="e.g. 4x6, 5x6, 6x6, Standard"
                >
            </div>

            <div class="form-group">
                <label>Material</label>
                <input
                    type="text"
                    name="material"
                    placeholder="e.g. Cotton, Microfiber, Polyester"
                >
            </div>

            <div class="form-group">
                <label>Colour</label>
                <input type="text" name="color">
            </div>

            <div class="form-group">
                <label>Pieces Per Set</label>
                <input
                    type="number"
                    name="pieces_per_set"
                    min="1"
                    placeholder="Leave blank for individual products"
                >
            </div>

            <div class="form-group">
                <label>SKU (Unique Product Code)</label>
                <input type="text" name="sku" required>
            </div>

            <div class="form-group">
                <label>Barcode</label>
                <input type="text" name="barcode">
            </div>

            <div class="form-group">
                <label>Buying Price (KES)</label>
                <input
                    type="number"
                    name="buying_price"
                    min="0"
                    step="0.01"
                    required
                >
            </div>

            <div class="form-group">
                <label>Selling Price (KES)</label>
                <input
                    type="number"
                    name="selling_price"
                    min="0"
                    step="0.01"
                    required
                >
            </div>

            <div class="form-group">
                <label>Opening Stock Quantity</label>
                <input
                    type="number"
                    name="stock_quantity"
                    min="0"
                    required
                >
            </div>

            <div class="form-group">
                <label>Reorder Level</label>
                <input
                    type="number"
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
                    <th>Buying Price</th>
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
                            <td>KES <?= number_format((float)$product['buying_price'], 2) ?></td>
                            <td>KES <?= number_format((float)$product['selling_price'], 2) ?></td>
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
                        <td colspan="12">No bedding products registered yet.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<!-- JavaScript -->
<script src="/retail_shop/assets/js/script.js"></script>

</body>
</html>
