
<?php
require_once "../includes/auth_check.php";
requireRole("admin");

require_once "../config/database.php";

// Available expense categories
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

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Safe HTML output
function cleanExpense($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Register expense
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Invalid request. Please refresh the page and try again.";
    } else {

        $expenseTitle = trim($_POST['expense_title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $amount = $_POST['amount'] ?? '';
        $description = trim($_POST['description'] ?? '');
        $expenseDate = $_POST['expense_date'] ?? '';

        $validDate = false;

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $expenseDate)) {
            $dateParts = explode('-', $expenseDate);

            $validDate = checkdate(
                (int)$dateParts[1],
                (int)$dateParts[2],
                (int)$dateParts[0]
            );
        }

        if ($expenseTitle === '') {
            $error = "Please enter the expense title.";
        } elseif (!in_array($category, $expenseCategories, true)) {
            $error = "Please select a valid expense category.";
        } elseif (!is_numeric($amount) || (float)$amount <= 0) {
            $error = "Please enter a valid amount greater than zero.";
        } elseif (!$validDate) {
            $error = "Please enter a valid expense date.";
        } elseif ($expenseDate > date('Y-m-d')) {
            $error = "Expense date cannot be in the future.";
        } else {

            try {
                $stmt = $conn->prepare("
                    INSERT INTO expenses
                    (user_id, expense_title, category, amount, description, expense_date)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $_SESSION['user_id'],
                    $expenseTitle,
                    $category,
                    $amount,
                    $description,
                    $expenseDate
                ]);

                $message = "Expense recorded successfully.";

                // Clear submitted form values
                $_POST = [];

            } catch (PDOException $e) {
                $error = "Unable to record the expense. Please try again.";
            }
        }
    }
}

// Fetch total expenses
$totalExpenses = (float)$conn->query("
    SELECT COALESCE(SUM(amount), 0)
    FROM expenses
")->fetchColumn();

// Fetch today's expenses
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM expenses
    WHERE expense_date = ?
");

$stmt->execute([date('Y-m-d')]);
$todayExpenses = (float)$stmt->fetchColumn();

// Fetch latest 50 expenses
$stmt = $conn->query("
    SELECT
        e.id,
        e.expense_title,
        e.category,
        e.amount,
        e.description,
        e.expense_date,
        u.full_name
    FROM expenses e
    LEFT JOIN users u ON e.user_id = u.id
    ORDER BY e.expense_date DESC, e.id DESC
    LIMIT 50
");

$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

function expenseMoney($amount) {
    return 'KES ' . number_format((float)$amount, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Expense Management</title>

    <link rel="stylesheet" href="../assets/css/expenses.css">
</head>

<body>

<div class="expenses-container">

    <header class="expenses-header">

        <div>
            <h1>Expense Management</h1>
            <p>Record and monitor your business expenses.</p>
        </div>

        <a href="../admin/dashboard.php" class="back-link">
            ← Back to Dashboard
        </a>

    </header>

    <?php if ($message): ?>
        <div class="message success">
            <?= cleanExpense($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error">
            <?= cleanExpense($error) ?>
        </div>
    <?php endif; ?>

    <!-- Expense Summary -->
    <section class="expense-summary">

        <div class="summary-card">
            <span>Total Recorded Expenses</span>
            <h2><?= expenseMoney($totalExpenses) ?></h2>
        </div>

        <div class="summary-card">
            <span>Today's Expenses</span>
            <h2><?= expenseMoney($todayExpenses) ?></h2>
        </div>

    </section>

    <!-- Register Expense -->
    <section class="expense-panel">

        <h2>Record New Expense</h2>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= cleanExpense($_SESSION['csrf_token']) ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label for="expense_title">Expense Title</label>

                    <input
                        type="text"
                        id="expense_title"
                        name="expense_title"
                        placeholder="e.g. Electricity bill"
                        value="<?= cleanExpense($_POST['expense_title'] ?? '') ?>"
                        maxlength="255"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="category">Expense Category</label>

                    <select id="category" name="category" required>

                        <option value="">Select Category</option>

                        <?php foreach ($expenseCategories as $expenseCategory): ?>
                            <option
                                value="<?= cleanExpense($expenseCategory) ?>"
                                <?= (($_POST['category'] ?? '') === $expenseCategory) ? 'selected' : '' ?>
                            >
                                <?= cleanExpense($expenseCategory) ?>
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
                        placeholder="Enter amount"
                        min="0.01"
                        step="0.01"
                        value="<?= cleanExpense($_POST['amount'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="expense_date">Expense Date</label>

                    <input
                        type="date"
                        id="expense_date"
                        name="expense_date"
                        max="<?= date('Y-m-d') ?>"
                        value="<?= cleanExpense($_POST['expense_date'] ?? date('Y-m-d')) ?>"
                        required
                    >
                </div>

                <div class="form-group full-width">
                    <label for="description">Description (Optional)</label>

                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                        placeholder="Enter additional details about this expense..."
                    ><?= cleanExpense($_POST['description'] ?? '') ?></textarea>
                </div>

            </div>

            <button type="submit" class="submit-button">
                Record Expense
            </button>

        </form>

    </section>

    <!-- Expense History -->
    <section class="expense-panel">

        <h2>Expense History</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Expense Title</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Description</th>
                        <th>Date</th>
                        <th>Recorded By</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($expenses)): ?>

                        <tr>
                            <td colspan="8" class="empty-state">
                                No expenses have been recorded yet.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($expenses as $index => $expense): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= cleanExpense($expense['expense_title']) ?>
                                </td>

                                <td>
                                    <?= cleanExpense($expense['category']) ?>
                                </td>

                                <td class="expense-amount">
                                    <?= expenseMoney($expense['amount']) ?>
                                </td>

                                <td>
                                    <?= cleanExpense($expense['description'] ?: '-') ?>
                                </td>

                                <td>
                                    <?= cleanExpense($expense['expense_date']) ?>
                                </td>

                                <td>
                                    <?= cleanExpense($expense['full_name'] ?? 'Unknown') ?>
                                </td>

                                <td class="expense-actions">

                                    <a
                                        href="edit.php?id=<?= (int)$expense['id'] ?>"
                                        class="edit-button"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="delete.php"
                                        onsubmit="return confirm('Are you sure you want to delete this expense?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$expense['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= cleanExpense($_SESSION['csrf_token']) ?>"
                                        >

                                        <button type="submit" class="delete-button">
                                            Delete
                                        </button>

                                    </form>

                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <?php if (count($expenses) === 50): ?>
            <p class="table-note">
                Showing the latest 50 expenses.
            </p>
        <?php endif; ?>

    </section>

</div>

</body>
</html>
