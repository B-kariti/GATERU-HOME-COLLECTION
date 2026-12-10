
<?php

date_default_timezone_set('Africa/Nairobi');

require_once "../includes/auth_check.php";
requireRole("admin");

require_once "../config/database.php";

// Expense categories
$expenseCategories = [
    "Rent",
    "Electricity and Water",
    "Salaries and Wages",
    "Transport",
    "Stock Transportation",
    "Internet and Communication",
    "Repairs and Maintenance",
    "Marketing and Advertising",
    "Other"
];

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function cleanExpenseEdit($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$error = "";

// Get expense ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please refresh the page and try again.");
    }

    $title = trim($_POST['expense_title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $amount = $_POST['amount'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $expenseDate = $_POST['expense_date'] ?? '';

    // Validate input
    if (!$id || $id < 1) {
        $error = "Invalid expense ID.";
    } elseif ($title === '') {
        $error = "Please enter the expense title.";
    } elseif (!in_array($category, $expenseCategories, true)) {
        $error = "Please select a valid expense category.";
    } elseif (!is_numeric($amount) || (float)$amount <= 0) {
        $error = "Please enter a valid expense amount.";
    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expenseDate) ||
        !checkdate(
            (int)substr($expenseDate, 5, 2),
            (int)substr($expenseDate, 8, 2),
            (int)substr($expenseDate, 0, 4)
        )
    ) {
        $error = "Please enter a valid expense date.";
    } elseif ($expenseDate > date('Y-m-d')) {
        $error = "Expense date cannot be in the future.";
    } else {
        try {
            $stmt = $conn->prepare("
                UPDATE expenses
                SET
                    expense_title = ?,
                    category = ?,
                    amount = ?,
                    description = ?,
                    expense_date = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $title,
                $category,
                (float)$amount,
                $description,
                $expenseDate,
                $id
            ]);

            header("Location: index.php?updated=1");
            exit();

        } catch (PDOException $e) {
            $error = "Unable to update the expense. Please try again.";
        }
    }

} else {
    if (!$id || $id < 1) {
        die("Invalid expense ID.");
    }

    // Fetch existing expense
    $stmt = $conn->prepare("
        SELECT *
        FROM expenses
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$id]);
    $expense = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$expense) {
        die("Expense record not found.");
    }

    $title = $expense['expense_title'];
    $category = $expense['category'] ?? 'Other';
    $amount = $expense['amount'];
    $description = $expense['description'];
    $expenseDate = $expense['expense_date'];
}

// Fetch expense again if a POST validation error occurred
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
    $stmt = $conn->prepare("
        SELECT id
        FROM expenses
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$id]);

    if (!$stmt->fetch()) {
        die("Expense record not found.");
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Expense</title>

    <link rel="stylesheet" href="../assets/css/expenses.css">

</head>

<body>

<div class="expenses-container">

    <header class="expenses-header">

        <div>
            <h1>Edit Expense</h1>
            <p>Update the details of this business expense.</p>
        </div>

        <a href="index.php" class="back-link">
            ← Back to Expenses
        </a>

    </header>

    <?php if ($error): ?>

        <div class="message error">
            <?= cleanExpenseEdit($error) ?>
        </div>

    <?php endif; ?>

    <section class="expense-panel">

        <h2>Expense Details</h2>

        <form method="POST">

            <input
                type="hidden"
                name="id"
                value="<?= (int)$id ?>"
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= cleanExpenseEdit($_SESSION['csrf_token']) ?>"
            >

            <div class="form-grid">

                <div class="form-group">

                    <label for="expense_title">Expense Title</label>

                    <input
                        type="text"
                        id="expense_title"
                        name="expense_title"
                        value="<?= cleanExpenseEdit($title ?? '') ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="category">Expense Category</label>

                    <select
                        id="category"
                        name="category"
                        required
                    >

                        <option value="">Select Category</option>

                        <?php foreach ($expenseCategories as $expenseCategory): ?>

                            <option
                                value="<?= cleanExpenseEdit($expenseCategory) ?>"
                                <?= ($category ?? '') === $expenseCategory ? 'selected' : '' ?>
                            >
                                <?= cleanExpenseEdit($expenseCategory) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label for="amount">Amount (KES)</label>

                    <input
                        type="number"
                        id="amount"
                        name="amount"
                        min="0.01"
                        step="0.01"
                        value="<?= cleanExpenseEdit($amount ?? '') ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="expense_date">Expense Date</label>

                    <input
                        type="date"
                        id="expense_date"
                        name="expense_date"
                        value="<?= cleanExpenseEdit(substr($expenseDate ?? date('Y-m-d'), 0, 10)) ?>"
                        max="<?= date('Y-m-d') ?>"
                        required
                    >

                </div>

                <div class="form-group full-width">

                    <label for="description">Description</label>

                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                    ><?= cleanExpenseEdit($description ?? '') ?></textarea>

                </div>

            </div>

            <button type="submit" class="submit-button">
                Update Expense
            </button>

        </form>

    </section>

</div>

</body>
</html>
