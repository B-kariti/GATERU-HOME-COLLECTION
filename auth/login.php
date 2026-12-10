
<?php

session_start();

require_once "../config/database.php";

// Redirect users who are already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: ../admin/dashboard.php");
    } else {
        header("Location: ../salesperson/dashboard.php");
    }
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $sql = "SELECT * FROM users
            WHERE username = :username
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->execute(['username' => $username]);

    $user = $stmt->fetch();

    if (
        $user &&
        password_verify($password, $user['password']) &&
        $user['status'] === 'active'
    ) {

        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];

        if ($user['role'] === 'admin') {
            header("Location: ../admin/dashboard.php");
        } elseif ($user['role'] === 'salesperson') {
            header("Location: ../salesperson/dashboard.php");
        }

        exit();

    } else {

        $message = "Invalid username or password.";

    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>GATERU HOME COLLECTION - Login</title>

    <link rel="stylesheet" href="../assets/css/login.css">
</head>

<body>

    <div class="login-container">

        <h1>GATERU HOME COLLECTION</h1>

        <h2>Welcome Back</h2>

        <p>Login to your account to continue.</p>

        <?php if (!empty($message)): ?>
            <div class="error-message">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Username</label>

                <input
                    type="text"
                    name="username"
                    placeholder="Enter your username"
                    required
                    autocomplete="username"
                >
            </div>

            <div class="form-group">
                <label>Password</label>

                <input
                    type="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" class="login-button">
                Login
            </button>

        </form>

        <div class="login-footer">
            New business?
            <a href="register.php">Create an Admin Account</a>

            <p>Bedding Retail Management System</p>
        </div>

    </div>

</body>
</html>
