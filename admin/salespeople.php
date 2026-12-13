
<?php

require_once "../includes/auth_check.php";
requireRole('admin');

require_once "../config/database.php";

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "";

// Safe output
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Create salesperson account
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {

        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";

    } else {

        $full_name = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (
            $full_name === "" ||
            $username === "" ||
            $password === ""
        ) {

            $message = "Please fill in all required fields.";
            $messageType = "error";

        } elseif (strlen($password) < 8) {

            $message = "Password must have at least 8 characters.";
            $messageType = "error";

        } elseif (
            $email !== "" &&
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {

            $message = "Enter a valid email address.";
            $messageType = "error";

        } else {

            try {

                $conn->beginTransaction();

                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare("
                    INSERT INTO users
                    (full_name, username, email, password, role)
                    VALUES (?, ?, ?, ?, 'salesperson')
                ");

                $stmt->execute([
                    $full_name,
                    $username,
                    $email !== "" ? $email : null,
                    $hashed_password
                ]);

                $stmt = $conn->prepare("
                    INSERT INTO audit_logs
                    (user_id, action, details)
                    VALUES (?, ?, ?)
                ");

                $stmt->execute([
                    $_SESSION['user_id'],
                    'Created salesperson',
                    'Created account for ' . $username
                ]);

                $conn->commit();

                $message = "Salesperson account created successfully!";
                $messageType = "success";

                // Generate a new CSRF token after successful registration
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            } catch (PDOException $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $message = "Registration failed. Username or email may already exist.";
                $messageType = "error";
            }
        }
    }
}

// Fetch all salespeople
$stmt = $conn->query("
    SELECT id, full_name, username, email, status, created_at
    FROM users
    WHERE role = 'salesperson'
    ORDER BY id DESC
");

$salespeople = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Salesperson Management | Gateru Home Collection</title>

    <link rel="stylesheet" href="../assets/css/staff.css">
</head>

<body>

<div class="container">

    <header class="page-header">

        <div>
            <h1>Salesperson Management</h1>
            <p>Manage salesperson accounts and employee records.</p>
        </div>

        <a href="dashboard.php" class="dashboard-link">
            Back to Dashboard
        </a>

    </header>

    <div class="welcome-message">
        Welcome, <?= e($_SESSION['full_name'] ?? 'Administrator') ?>
    </div>

    <?php if ($message): ?>
        <div class="<?= e($messageType) ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <section class="form-section">

        <h2>Create Salesperson Account</h2>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <label for="full_name">Full Name *</label>
            <input
                type="text"
                id="full_name"
                name="full_name"
                maxlength="150"
                placeholder="Enter salesperson's full name"
                required
            >

            <label for="username">Username *</label>
            <input
                type="text"
                id="username"
                name="username"
                maxlength="100"
                placeholder="Choose a username"
                required
            >

            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                maxlength="150"
                placeholder="Enter email address"
            >

            <label for="password">Password *</label>
            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                autocomplete="new-password"
                placeholder="Minimum 8 characters"
                required
            >

            <p class="privacy-notice">
                Employee information is collected to create and manage
                authorised staff accounts and maintain shop records.
                Read our
                <a href="../privacy.php" target="_blank" rel="noopener noreferrer">
                    Privacy Policy
                </a>
                to understand how personal information is handled.
            </p>

            <button type="submit">
                Create Salesperson
            </button>

        </form>

    </section>

    <section class="staff-section">

        <h2>Registered Salespeople</h2>

        <?php if (count($salespeople) > 0): ?>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Date Created</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($salespeople as $person): ?>

                            <tr>
                                <td><?= (int)$person['id'] ?></td>

                                <td><?= e($person['full_name']) ?></td>

                                <td><?= e($person['username']) ?></td>

                                <td><?= e($person['email'] ?: '-') ?></td>

                                <td>
                                    <span class="status">
                                        <?= e(ucfirst($person['status'])) ?>
                                    </span>
                                </td>

                                <td><?= e($person['created_at']) ?></td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p class="empty-message">
                No salespeople have been registered yet.
            </p>

        <?php endif; ?>

    </section>

    <footer class="page-footer">

        <a href="dashboard.php">Back to Dashboard</a>

        <a href="../auth/logout.php">Logout</a>

        <p>Gateru Home Collection &copy; <?= date('Y') ?></p>

    </footer>

</div>

</body>
</html>
