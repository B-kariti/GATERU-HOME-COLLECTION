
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

// Register supplier
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please try again.";
    } else {

        $supplier_name = trim($_POST['supplier_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($supplier_name === '') {
            $error = "Supplier name is required.";
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {

            try {
                $stmt = $conn->prepare("
                    INSERT INTO suppliers
                    (supplier_name, phone, email, address)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $supplier_name,
                    $phone ?: null,
                    $email ?: null,
                    $address ?: null
                ]);

                $success = "Supplier registered successfully.";

            } catch (PDOException $e) {
                $error = "Could not register supplier. Please try again.";
            }
        }
    }
}

// Search suppliers
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = $conn->prepare("
        SELECT *
        FROM suppliers
        WHERE supplier_name LIKE ?
           OR phone LIKE ?
           OR email LIKE ?
        ORDER BY id DESC
    ");

    $term = "%$search%";
    $stmt->execute([$term, $term, $term]);

} else {
    $stmt = $conn->query("
        SELECT *
        FROM suppliers
        ORDER BY id DESC
    ");
}

$suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalSuppliers = $conn->query("
    SELECT COUNT(*) FROM suppliers
")->fetchColumn();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Suppliers Management</title>

    <link rel="stylesheet" href="../assets/css/suppliers.css">
</head>

<body>

<div class="container">

    <h1>Suppliers Management</h1>

    <p>
        <a href="../admin/dashboard.php">Back to Dashboard</a>
    </p>

    <?php if ($success): ?>
        <p class="success"><?= e($success) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <section class="form-section">

        <h2>Register New Supplier</h2>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <label>Supplier Name</label>
            <input
                type="text"
                name="supplier_name"
                required
            >

            <label>Phone Number</label>
            <input
                type="text"
                name="phone"
            >

            <label>Email Address</label>
            <input
                type="email"
                name="email"
            >

            <label>Physical Address</label>
            <textarea name="address"></textarea>

            <button type="submit">Register Supplier</button>

        </form>

    </section>

    <section class="list-section">

        <h2>Registered Suppliers</h2>

        <p>
            Total Suppliers: <strong><?= (int)$totalSuppliers ?></strong>
        </p>

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search supplier..."
                value="<?= e($search) ?>"
            >

            <button type="submit">Search</button>

            <a href="index.php">Clear</a>

        </form>

        <table>

            <thead>
                <tr>
                    <th>#</th>
                    <th>Supplier Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th>Date Registered</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($suppliers) > 0): ?>

                <?php foreach ($suppliers as $index => $supplier): ?>

                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= e($supplier['supplier_name']) ?></td>
                        <td><?= e($supplier['phone'] ?: 'N/A') ?></td>
                        <td><?= e($supplier['email'] ?: 'N/A') ?></td>
                        <td><?= e($supplier['address'] ?: 'N/A') ?></td>
                        <td><?= e($supplier['created_at'] ?? 'N/A') ?></td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6">No suppliers found.</td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </section>

</div>

</body>
</html>
