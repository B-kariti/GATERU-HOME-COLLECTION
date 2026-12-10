
<?php

require_once "../includes/auth_check.php";
requireRole("admin");

require_once "../config/database.php";

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit();
}

// Verify CSRF token
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    die("Invalid request. Please refresh the page and try again.");
}

// Validate expense ID
$expenseId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$expenseId || $expenseId < 1) {
    die("Invalid expense ID.");
}

// Check whether the expense exists
$stmt = $conn->prepare("
    SELECT id
    FROM expenses
    WHERE id = ?
");
$stmt->execute([$expenseId]);

if (!$stmt->fetch()) {
    header("Location: index.php?error=not_found");
    exit();
}

// Delete expense
try {

    $stmt = $conn->prepare("
        DELETE FROM expenses
        WHERE id = ?
    ");

    $stmt->execute([$expenseId]);

    header("Location: index.php?deleted=1");
    exit();

} catch (PDOException $e) {

    die("Unable to delete this expense. Please try again.");

}
