
<?php

session_start();

require_once "../includes/auth_check.php";
require_once "../config/database.php";

// Allow Admin and Salesperson
if (
    !isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'], ['admin', 'salesperson'], true)
) {
    header("Location: ../auth/login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Register customer
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($fullName === '') {
            $error = "Customer name is required.";
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {

            try {
                $stmt = $conn->prepare("
                    INSERT INTO customers
                    (full_name, phone, email, address)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $fullName,
                    $phone ?: null,
                    $email ?: null,
                    $address ?: null
                ]);

                $message = "Customer registered successfully.";

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            } catch (PDOException $e) {
                $error = "Unable to register customer. Please check the details and try again.";
            }
        }
    }
}

// Search customers
$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    $stmt = $conn->prepare("
        SELECT *
        FROM customers
        WHERE full_name LIKE ?
           OR phone LIKE ?
           OR email LIKE ?
        ORDER BY created_at DESC
    ");

    $term = "%$search%";
    $stmt->execute([$term, $term, $term]);

} else {

    $stmt = $conn->query("
        SELECT *
        FROM customers
        ORDER BY created_at DESC
    ");
}

$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalCustomers = $conn->query("
    SELECT COUNT(*) FROM customers
")->fetchColumn();

$dashboard = $_SESSION['role'] === 'admin'
    ? '../admin/dashboard.php'
    : '../salesperson/dashboard.php';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Management</title>

    <link rel="stylesheet" href="../assets/css/customers.css">
</head>

<body>

<div class="container">

    <header>
        <h1>Customer Management</h1>
        <p>Register and manage your shop customers.</p>

        <a href="<?= $dashboard ?>">Back to Dashboard</a>
    </header>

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

    <div class="summary-card">
        <h3>Total Registered Customers</h3>
        <p><?= (int)$totalCustomers ?></p>
    </div>

    <section class="form-section">

        <h2>Register New Customer</h2>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
            >

            <label>Customer Full Name *</label>
            <input
                type="text"
                name="full_name"
                maxlength="150"
                placeholder="Enter customer name"
                required
            >

            <label>Phone Number</label>
            <input
                type="text"
                name="phone"
                maxlength="30"
                placeholder="Enter phone number"
            >

            <label>Email Address</label>
            <input
                type="email"
                name="email"
                maxlength="150"
                placeholder="Enter email address"
            >

            <label>Address</label>
            <textarea
                name="address"
                placeholder="Enter customer address"
            ></textarea>

            <button type="submit">Register Customer</button>

        </form>

    </section>

    <section class="customers-section">

        <h2>Customer Records</h2>

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search by name, phone or email"
                value="<?= htmlspecialchars($search) ?>"
            >

            <button type="submit">Search</button>

            <a href="index.php">Clear</a>

        </form>

        <?php if (count($customers) > 0): ?>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Full Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Address</th>
                            <th>Date Registered</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($customers as $index => $customer): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($customer['full_name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($customer['phone'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($customer['email'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($customer['address'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($customer['created_at']) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p>No customers found.</p>

        <?php endif; ?>

    </section>

    <br>
   <p><a href="view.php?id=<?= (int)$customer['id'] ?>">View Profile</a></p>
    <a href="../sales/pos.php">Go to Point of Sale</a>

</div>

</body>
</html>
