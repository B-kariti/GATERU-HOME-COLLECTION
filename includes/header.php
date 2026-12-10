
<?php

// Get logged-in user's information
$headerName = htmlspecialchars(
    $_SESSION['full_name'] ?? 'User',
    ENT_QUOTES,
    'UTF-8'
);

$headerRole = htmlspecialchars(
    ucfirst($_SESSION['role'] ?? 'User'),
    ENT_QUOTES,
    'UTF-8'
);

?>

<header class="main-header">

    <div class="header-brand">

        <h1>GATERU HOME COLLECTION</h1>

        <p>Bedding Shop Management System</p>

    </div>

    <div class="header-user">

        <span>Welcome, <?= $headerName ?></span>

        <span class="header-role">
            <?= $headerRole ?>
        </span>

    </div>

    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>

        <nav class="main-navigation">

            <a href="/retail_shop/admin/dashboard.php">
                Dashboard
            </a>

            <a href="/retail_shop/products/index.php">
                Products
            </a>

            <a href="/retail_shop/products/categories.php">
                Categories
            </a>

            <a href="/retail_shop/products/stock.php">
                Stock
            </a>

            <a href="/retail_shop/purchases/index.php">
                Purchases
            </a>

            <a href="/retail_shop/sales/index.php">
                Sales
            </a>

            <a href="/retail_shop/customers/index.php">
                Customers
            </a>

            <a href="/retail_shop/reports/index.php">
                Reports
            </a>

            <a href="/retail_shop/expenses/index.php">
                Expenses
            </a>

            <a href="/retail_shop/admin/salespeople.php">
                Staff
            </a>

        </nav>

    <?php endif; ?>

</header>
