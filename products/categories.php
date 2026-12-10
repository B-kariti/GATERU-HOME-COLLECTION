
<?php

require_once "../includes/auth_check.php";
requireRole('admin');

require_once "../config/database.php";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        die("Invalid request.");
    }

    $category_name = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($category_name === "") {

        $message = "Category name is required.";

    } else {

        try {

            $stmt = $conn->prepare(
                "INSERT INTO categories
                (category_name, description)
                VALUES (?, ?)"
            );

            $stmt->execute([
                $category_name,
                $description
            ]);

            $message = "Category added successfully!";

        } catch (PDOException $e) {

            $message = "Category already exists or could not be added.";

        }
    }
}

$stmt = $conn->query(
    "SELECT * FROM categories ORDER BY id DESC"
);

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Product Categories</title>

    <link rel="stylesheet" href="../assets/css/products.css">

</head>

<body>

<div class="page-container">

    <h1>Product Categories</h1>

    <a href="../admin/dashboard.php" class="back-link">
        ← Back to Dashboard
    </a>

    <?php if (!empty($message)): ?>
        <div class="message <?= strpos($message, 'successfully') !== false ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <h2>Add New Category</h2>

    <form method="POST" class="product-form">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <div class="form-group">

            <label>Category Name</label>

            <input
                type="text"
                name="category_name"
                placeholder="e.g. Bedsheets, Duvets, Pillows"
                required
            >

        </div>

        <div class="form-group">

            <label>Description</label>

            <textarea
                name="description"
                rows="4"
                placeholder="Enter category description..."
            ></textarea>

        </div>

        <button type="submit" class="submit-button">
            Add Category
        </button>

    </form>

    <h2>Available Categories</h2>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Category Name</th>
                    <th>Description</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($categories) > 0): ?>

                    <?php foreach ($categories as $category): ?>

                        <tr>

                            <td>
                                <?= (int)$category['id'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($category['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="3">
                            No categories have been registered yet.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <br>

    <a href="index.php" class="back-link">
        Product Management
    </a>

</div>

</body>
</html>
