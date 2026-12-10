
<?php

require_once "../includes/auth_check.php";
requireRole('admin');

require_once "../config/database.php";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        die("Invalid request.");
    }

    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (
        $full_name === "" ||
        $username === "" ||
        $password === ""
    ) {
        $message = "Please fill in all required fields.";

    } elseif (strlen($password) < 8) {

        $message = "Password must have at least 8 characters.";

    } elseif ($email !== "" &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Enter a valid email address.";

    } else {

        try {

            $conn->beginTransaction();

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, username, email, password, role)
                VALUES (?, ?, ?, ?, 'salesperson')"
            );

            $stmt->execute([
                $full_name,
                $username,
                $email !== "" ? $email : null,
                $hashed_password
            ]);

            $stmt = $conn->prepare(
                "INSERT INTO audit_logs
                (user_id, action, details)
                VALUES (?, ?, ?)"
            );

            $stmt->execute([
                $_SESSION['user_id'],
                'Created salesperson',
                'Created account for ' . $username
            ]);

            $conn->commit();

            $message = "Salesperson account created successfully!";

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $message = "Registration failed. Username or email may already exist.";
        }
    }
}

// Fetch all salespeople
$stmt = $conn->query(
    "SELECT id, full_name, username, email, status, created_at
     FROM users
     WHERE role = 'salesperson'
     ORDER BY id DESC"
);

$salespeople = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Salespeople</title>
</head>

<body>

    <h1>Salesperson Management</h1>

    <p>
        Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?>
    </p>

    <p>
        <?= htmlspecialchars($message) ?>
    </p>

    <h2>Create Salesperson Account</h2>

    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <label>Full Name</label><br>
        <input type="text" name="full_name" required>
        <br><br>

        <label>Username</label><br>
        <input type="text" name="username" required>
        <br><br>

        <label>Email</label><br>
        <input type="email" name="email">
        <br><br>

        <label>Password</label><br>
        <input type="password" name="password" minlength="8" required>
        <br><br>

        <button type="submit">
            Create Salesperson
        </button>

    </form>

    <hr>

    <h2>Registered Salespeople</h2>

    <table border="1" cellpadding="10">

        <tr>
            <th>ID</th>
            <th>Full Name</th>
            <th>Username</th>
            <th>Email</th>
            <th>Status</th>
            <th>Date Created</th>
        </tr>

        <?php foreach ($salespeople as $person): ?>

        <tr>
            <td><?= (int)$person['id'] ?></td>

            <td>
                <?= htmlspecialchars($person['full_name']) ?>
            </td>

            <td>
                <?= htmlspecialchars($person['username']) ?>
            </td>

            <td>
                <?= htmlspecialchars($person['email'] ?? '') ?>
            </td>

            <td>
                <?= htmlspecialchars($person['status']) ?>
            </td>

            <td>
                <?= htmlspecialchars($person['created_at']) ?>
            </td>
        </tr>

        <?php endforeach; ?>

    </table>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

    <br><br>

    <a href="../auth/logout.php">Logout</a>

</body>
</html>
