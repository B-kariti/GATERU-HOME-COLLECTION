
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

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {

        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";

    } else {

        $action = $_POST['action'] ?? '';

        /*
        |--------------------------------------------------------------------------
        | DEACTIVATE OR REACTIVATE SALESPERSON
        |--------------------------------------------------------------------------
        */

        if ($action === 'update_status') {

            $personId = filter_input(INPUT_POST, 'person_id', FILTER_VALIDATE_INT);
            $newStatus = $_POST['new_status'] ?? '';

            if (!$personId || !in_array($newStatus, ['active', 'inactive'], true)) {

                $message = "Invalid salesperson or status.";
                $messageType = "error";

            } else {

                try {

                    $conn->beginTransaction();

                    // Confirm the account exists and belongs to a salesperson
                    $stmt = $conn->prepare("
                        SELECT id, username, status
                        FROM users
                        WHERE id = ?
                        AND role = 'salesperson'
                        FOR UPDATE
                    ");

                    $stmt->execute([$personId]);
                    $person = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$person) {

                        $conn->rollBack();

                        $message = "Salesperson account was not found.";
                        $messageType = "error";

                    } elseif ($person['status'] === $newStatus) {

                        $conn->rollBack();

                        $message = "This salesperson account is already " . $newStatus . ".";
                        $messageType = "error";

                    } else {

                        // Update account status without deleting the account
                        $stmt = $conn->prepare("
                            UPDATE users
                            SET status = ?
                            WHERE id = ?
                            AND role = 'salesperson'
                        ");

                        $stmt->execute([
                            $newStatus,
                            $personId
                        ]);

                        // Record the action in the audit log
                        $actionDescription = $newStatus === 'inactive'
                            ? 'Deactivated salesperson'
                            : 'Reactivated salesperson';

                        $details = ucfirst($newStatus)
                            . ' account for '
                            . $person['username'];

                        $stmt = $conn->prepare("
                            INSERT INTO audit_logs
                            (user_id, action, details)
                            VALUES (?, ?, ?)
                        ");

                        $stmt->execute([
                            $_SESSION['user_id'],
                            $actionDescription,
                            $details
                        ]);

                        $conn->commit();

                        $message = $newStatus === 'inactive'
                            ? "Salesperson account deactivated successfully."
                            : "Salesperson account reactivated successfully.";

                        $messageType = "success";

                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    }

                } catch (PDOException $e) {

                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }

                    $message = "Unable to update salesperson status. Please try again.";
                    $messageType = "error";
                }
            }

        }

        /*
        |--------------------------------------------------------------------------
        | CREATE SALESPERSON ACCOUNT
        |--------------------------------------------------------------------------
        */

        elseif ($action === 'create_salesperson') {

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

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                } catch (PDOException $e) {

                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }

                    $message = "Registration failed. Username or email may already exist.";
                    $messageType = "error";
                }
            }

        } else {

            $message = "Invalid form submission.";
            $messageType = "error";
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
        <div class="<?= e($messageType) ?>" role="alert">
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

            <input
                type="hidden"
                name="action"
                value="create_salesperson"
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
                            <th>Action</th>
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
                                    <span class="status <?= $person['status'] === 'active' ? 'status-active' : 'status-inactive' ?>">
                                        <?= e(ucfirst($person['status'])) ?>
                                    </span>
                                </td>

                                <td><?= e($person['created_at']) ?></td>

                                <td>

                                    <?php if ($person['status'] === 'active'): ?>

                                        <form
                                            method="POST"
                                            class="status-form"
                                            onsubmit="return confirm('Are you sure you want to deactivate this salesperson account?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION['csrf_token']) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="update_status"
                                            >

                                            <input
                                                type="hidden"
                                                name="person_id"
                                                value="<?= (int)$person['id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="new_status"
                                                value="inactive"
                                            >

                                            <button type="submit" class="deactivate-button">
                                                Deactivate
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <form
                                            method="POST"
                                            class="status-form"
                                            onsubmit="return confirm('Are you sure you want to reactivate this salesperson account?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION['csrf_token']) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="update_status"
                                            >

                                            <input
                                                type="hidden"
                                                name="person_id"
                                                value="<?= (int)$person['id'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="new_status"
                                                value="active"
                                            >

                                            <button type="submit" class="activate-button">
                                                Reactivate
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                </td>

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
