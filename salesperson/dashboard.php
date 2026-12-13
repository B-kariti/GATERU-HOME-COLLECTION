
<?php

session_start();

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'salesperson'
) {
    header("Location: ../auth/login.php");
    exit();
}

$full_name = htmlspecialchars(
    $_SESSION['full_name'],
    ENT_QUOTES,
    'UTF-8'
);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Salesperson Dashboard</title>

    <link rel="stylesheet" href="../assets/css/salesperson-dashboard.css">
</head>

<body>

<div class="dashboard-container">

    <header class="dashboard-header">

        <h1>Retail Shop Management System</h1>

        <p>Welcome back, <?= $full_name ?>.</p>

        <span class="role">Salesperson Dashboard</span>

    </header>

    <section class="dashboard-section">

        <h2>Sales Operations</h2>

        <div class="management-grid">

            <a href="../sales/pos.php" class="management-card">
                <h3>Point of Sale</h3>
                <p>Record customer purchases and process payments.</p>
            </a>

            <a href="../sales/index.php" class="management-card">
                <h3>My Sales</h3>
                <p>View your recorded transactions and sales history.</p>
            </a>

        </div>

    </section>

    <section class="dashboard-section">

        <h2>Customer and Product Management</h2>

        <div class="management-grid">

            <a href="../customers/index.php" class="management-card">
                <h3>Customers</h3>
                <p>Register customers and view their information.</p>
            </a>

            <a href="../products/index.php" class="management-card">
                <h3>View Products</h3>
                <p>Browse available bedding products and their prices.</p>
            </a>

        </div>

    </section>

   <footer class="dashboard-footer">

    <div class="footer-policy-links">

        <a href="../privacy.php">Privacy Policy</a>

        <a href="../terms.php">Terms of Use</a>

    </div>

    <a href="../auth/logout.php" class="logout-btn">
        Logout
    </a>

</footer>

</div>

</body>
</html>
