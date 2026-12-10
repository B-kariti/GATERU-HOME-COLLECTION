
<?php

session_start();

require_once "../includes/auth_check.php";
requireRole("admin");

require_once "../config/database.php";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Helper function
function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$error = "";
$message = "";

// Validate product ID
$product_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$product_id || $product_id <= 0) {
    exit("Invalid product ID.");
}

// Fetch product
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    exit("Product not found.");
}

// Fetch categories
$categories = $conn->query("
    SELECT id, category_name
    FROM categories
    ORDER BY category_name ASC
")->fetchAll(PDO::FETCH_ASSOC);


// Update product
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // CSRF validation
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $error = "Invalid request. Please refresh the page.";

    } else {

        // Collect form data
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
        $reorder_level = $_POST['reorder_level'] ?? '';
        $pieces_per_set = trim($_POST['pieces_per_set'] ?? '');

        $status = $_POST['status'] ?? '';

        // Validate numeric values
        $validReorder = filter_var(
            $reorder_level,
            FILTER_VALIDATE_INT
        );

        $validPieces = $pieces_per_set === ''
            ? true
            : filter_var($pieces_per_set, FILTER_VALIDATE_INT);

        // Validate all information
        if (
            $product_name === '' ||
            $sku === '' ||
            !is_numeric($buying_price) ||
            !is_numeric($selling_price) ||
            $validReorder === false ||
            $validPieces === false ||
            ($category_id !== null &&
                ($category_id === false || $category_id <= 0))
        ) {

            $error = "Please enter valid product information.";

        } elseif (
            (float)$buying_price < 0 ||
            (float)$selling_price < 0 ||
            (int)$reorder_level < 0 ||
            ($pieces_per_set !== '' && (int)$pieces_per_set < 1) ||
            !in_array($status, ['available', 'unavailable'], true)
        ) {

            $error = "Prices and reorder level cannot be negative. Please check all fields.";

        } else {

            try {

                // Check selected category exists
                if ($category_id !== null) {

                    $checkCategory = $conn->prepare("
                        SELECT id FROM categories WHERE id = ?
                    ");

                    $checkCategory->execute([$category_id]);

                    if (!$checkCategory->fetch()) {
                        throw new Exception("Selected category does not exist.");
                    }
                }

                // Update product details
                $update = $conn->prepare("
                    UPDATE products SET
                        category_id = ?,
                        product_name = ?,
                        brand = ?,
                        size = ?,
                        material = ?,
                        color = ?,
                        pieces_per_set = ?,
                        sku = ?,
                        barcode = ?,
                        buying_price = ?,
                        selling_price = ?,
                        reorder_level = ?,
                        status = ?
                    WHERE id = ?
                ");

                $update->execute([

                    $category_id,
                    $product_name,
                    $brand !== '' ? $brand : null,
                    $size !== '' ? $size : null,
                    $material !== '' ? $material : null,
                    $color !== '' ? $color : null,
                    $pieces_per_set !== ''
                        ? (int)$pieces_per_set
                        : null,
                    $sku,
                    $barcode !== '' ? $barcode : null,
                    $buying_price,
                    $selling_price,
                    $reorder_level,
                    $status,
                    $product_id

                ]);

                $message = "Product updated successfully!";

                // Refresh product information
                $stmt->execute([$product_id]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                // Generate a new CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            } catch (PDOException $e) {

                if ($e->getCode() === "23000") {
                    $error = "SKU or barcode already exists. Use unique values.";
                } else {
                    $error = "Unable to update product. Please try again.";
                }

            } catch (Exception $e) {

                $error = $e->getMessage();

            }

            // Keep submitted values visible if validation fails
            if ($error !== "") {

                $product = array_merge($product, [
                    'product_name' => $product_name,
                    'brand' => $brand,
                    'category_id' => $category_id,
                    'size' => $size,
                    'material' => $material,
                    'color' => $color,
                    'pieces_per_set' => $pieces_per_set,
                    'sku' => $sku,
                    'barcode' => $barcode,
                    'buying_price' => $buying_price,
                    'selling_price' => $selling_price,
                    'reorder_level' => $reorder_level,
                    'status' => $status
                ]);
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

    <title>Edit Bedding Product</title>

</head>

<body>

    <h1>Edit Bedding Product</h1>

    <p>
        <a href="index.php">Back to Products</a>
    </p>

    <?php if ($message): ?>

        <p style="color: green;">
            <?= clean($message) ?>
        </p>

    <?php endif; ?>

    <?php if ($error): ?>

        <p style="color: red;">
            <?= clean($error) ?>
        </p>

    <?php endif; ?>


    <h2>Product Information</h2>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= clean($_SESSION['csrf_token']) ?>"
        >


        <label>Product Name</label><br>

        <input
            type="text"
            name="product_name"
            value="<?= clean($product['product_name']) ?>"
            required
        >

        <br><br>


        <label>Brand</label><br>

        <input
            type="text"
            name="brand"
            value="<?= clean($product['brand'] ?? '') ?>"
        >

        <br><br>


        <label>Category</label><br>

        <select name="category_id">

            <option value="">Select Category</option>

            <?php foreach ($categories as $category): ?>

                <option
                    value="<?= (int)$category['id'] ?>"
                    <?= (string)$product['category_id'] ===
                        (string)$category['id'] ? 'selected' : '' ?>
                >

                    <?= clean($category['category_name']) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <br><br>


        <label>Size</label><br>

        <input
            type="text"
            name="size"
            placeholder="e.g. 4x6, 5x6, 6x6"
            value="<?= clean($product['size'] ?? '') ?>"
        >

        <br><br>


        <label>Material</label><br>

        <input
            type="text"
            name="material"
            placeholder="e.g. Cotton, Microfiber, Polyester"
            value="<?= clean($product['material'] ?? '') ?>"
        >

        <br><br>


        <label>Colour</label><br>

        <input
            type="text"
            name="color"
            value="<?= clean($product['color'] ?? '') ?>"
        >

        <br><br>


        <label>Pieces Per Set</label><br>

        <input
            type="number"
            name="pieces_per_set"
            min="1"
            value="<?= clean($product['pieces_per_set'] ?? '') ?>"
        >

        <br><br>


        <label>SKU (Unique Product Code)</label><br>

        <input
            type="text"
            name="sku"
            value="<?= clean($product['sku']) ?>"
            required
        >

        <br><br>


        <label>Barcode</label><br>

        <input
            type="text"
            name="barcode"
            value="<?= clean($product['barcode'] ?? '') ?>"
        >

        <br><br>


        <label>Buying Price (KES)</label><br>

        <input
            type="number"
            name="buying_price"
            min="0"
            step="0.01"
            value="<?= clean($product['buying_price']) ?>"
            required
        >

        <br><br>


        <label>Selling Price (KES)</label><br>

        <input
            type="number"
            name="selling_price"
            min="0"
            step="0.01"
            value="<?= clean($product['selling_price']) ?>"
            required
        >

        <br><br>


        <label>Reorder Level</label><br>

        <input
            type="number"
            name="reorder_level"
            min="0"
            value="<?= clean($product['reorder_level']) ?>"
            required
        >

        <br><br>


        <label>Product Status</label><br>

        <select name="status">

            <option
                value="available"
                <?= $product['status'] === 'available'
                    ? 'selected' : '' ?>
            >
                Available
            </option>

            <option
                value="unavailable"
                <?= $product['status'] === 'unavailable'
                    ? 'selected' : '' ?>
            >
                Unavailable
            </option>

        </select>

        <br><br>


        <p>
            Current Stock:
            <strong>
                <?= clean($product['stock_quantity']) ?>
            </strong>
        </p>

        <p>
            Stock is managed separately through Stock Management.
        </p>

        <button type="submit">
            Save Changes
        </button>

    </form>

    <!-- JavaScript -->
    <script src="/retail_shop/assets/js/script.js"></script>

</body>

</html>
