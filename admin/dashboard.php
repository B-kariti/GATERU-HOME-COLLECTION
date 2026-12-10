
<?php

require_once "../includes/auth_check.php";
requireRole('admin');

require_once "../config/database.php";

// Get total products
$totalProducts = $conn->query(
    "SELECT COUNT(*) FROM products"
)->fetchColumn();

// Get total completed sales
$totalSales = $conn->query(
    "SELECT COUNT(*) FROM sales WHERE sale_status = 'completed'"
)->fetchColumn();

// Get total salespeople
$totalStaff = $conn->query(
    "SELECT COUNT(*) FROM users WHERE role = 'salesperson'"
)->fetchColumn();

// Get total revenue
$totalRevenue = $conn->query(
    "SELECT COALESCE(SUM(total_amount), 0)
     FROM sales
     WHERE sale_status = 'completed'"
)->fetchColumn();

// Get total expenses
$totalExpenses = $conn->query(
    "SELECT COALESCE(SUM(amount), 0)
     FROM expenses"
)->fetchColumn();

// Safely format the logged-in user's name
$full_name = htmlspecialchars(
    $_SESSION['full_name'] ?? 'Administrator',
    ENT_QUOTES,
    'UTF-8'
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Owner Dashboard | GATERU HOME COLLECTION</title>

   <link rel="stylesheet" href="../assets/css/admin-dashboard.css">
<link rel="stylesheet" href="../assets/css/main.css">

</head>

<body>

<div class="dashboard-container">

    <?php require_once "../includes/header.php"; ?>

    <main>

        <!-- Dashboard Welcome -->
        <section class="dashboard-section">

            <h2>Owner Dashboard</h2>

            <p>
                Welcome back, <strong><?= $full_name ?></strong>.
                Here is an overview of your bedding business.
            </p>

        </section>

        <!-- Business Statistics -->
        <section class="dashboard-section">

            <h2>Business Overview</h2>

            <div class="stats-grid">

                <div class="stat-card">
                    <h3>Total Products</h3>
                    <p><?= number_format((int)$totalProducts) ?></p>
                </div>

                <div class="stat-card">
                    <h3>Total Transactions</h3>
                    <p><?= number_format((int)$totalSales) ?></p>
                </div>

                <div class="stat-card">
                    <h3>Total Salespeople</h3>
                    <p><?= number_format((int)$totalStaff) ?></p>
                </div>

                <div class="stat-card">
                    <h3>Total Revenue</h3>
                    <p>
                        KES <?= number_format((float)$totalRevenue, 2) ?>
                    </p>
                </div>

                <div class="stat-card">
                    <h3>Total Expenses</h3>
                    <p>
                        KES <?= number_format((float)$totalExpenses, 2) ?>
                    </p>
                </div>

            </div>

        </section>

        <!-- Staff Management -->
        <section class="dashboard-section">

            <h2>Staff Management</h2>

            <div class="management-grid">

                <a href="salespeople.php" class="management-card">

                    <h3>Manage Salespeople</h3>

                    <p>
                        Create and manage salesperson accounts.
                    </p>

                </a>

            </div>

        </section>

        <!-- Product and Inventory Management -->
        <section class="dashboard-section">

            <h2>Product and Inventory Management</h2>

            <div class="management-grid">

                <a href="../products/index.php" class="management-card">

                    <h3>Product Management</h3>

                    <p>
                        Add, edit and view bedding products.
                    </p>

                </a>

                <a href="../products/categories.php" class="management-card">

                    <h3>Product Categories</h3>

                    <p>
                        Manage bedding product categories.
                    </p>

                </a>

                <a href="../products/stock.php" class="management-card">

                    <h3>Stock Management</h3>

                    <p>
                        Monitor and adjust available stock.
                    </p>

                </a>

                <a href="../purchases/create.php" class="management-card">

                    <h3>Record Stock Purchase</h3>

                    <p>
                        Record new purchases from suppliers and update stock.
                    </p>

                </a>

                <a href="../purchases/index.php" class="management-card">

                    <h3>Purchase History</h3>

                    <p>
                        Review previous supplier purchases.
                    </p>

                </a>

            </div>

        </section>

        <!-- Sales Management -->
        <section class="dashboard-section">

            <h2>Sales Management</h2>

            <div class="management-grid">

                <a href="../sales/pos.php" class="management-card">

                    <h3>Point of Sale</h3>

                    <p>
                        Record customer purchases and process payments.
                    </p>

                </a>

                <a href="../sales/index.php" class="management-card">

                    <h3>Sales History</h3>

                    <p>
                        View all recorded shop transactions.
                    </p>

                </a>

                <a href="../customers/index.php" class="management-card">

                    <h3>Customer Management</h3>

                    <p>
                        Register customers and view their information.
                    </p>

                </a>

                <a href="../reports/index.php" class="management-card">

                    <h3>Business Reports</h3>

                    <p>
                        View sales, profits, expenses and stock reports.
                    </p>

                </a>

                <a href="../expenses/index.php" class="management-card">

                    <h3>Expense Management</h3>

                    <p>
                        Record and monitor business expenses.
                    </p>

                </a>

            </div>

        </section>

    </main>

    <?php require_once "../includes/footer.php"; ?>

</div>

</body>
</html>
