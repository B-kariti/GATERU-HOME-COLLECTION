
<?php

// Configure session cookies before starting the session
if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();

}

require_once "../config/database.php";

// Redirect already logged-in users
if (isset($_SESSION['user_id'], $_SESSION['role'])) {

    if ($_SESSION['role'] === 'admin') {

        header("Location: ../admin/dashboard.php");

    } elseif ($_SESSION['role'] === 'salesperson') {

        header("Location: ../salesperson/dashboard.php");

    } else {

        session_unset();
        session_destroy();

        header("Location: login.php");

    }

    exit();

}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $message = "Please enter your username and password.";

    } else {

        $sql = "SELECT id, username, full_name, password, role, status
                FROM users
                WHERE username = :username
                LIMIT 1";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            'username' => $username
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            $user &&
            password_verify($password, $user['password']) &&
            $user['status'] === 'active' &&
            in_array($user['role'], ['admin', 'salesperson'], true)
        ) {

            // Regenerate session ID after successful login
            session_regenerate_id(true);

            // Store authenticated user information
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            // Redirect according to role
            if ($user['role'] === 'admin') {

                header("Location: ../admin/dashboard.php");

            } else {

                header("Location: ../salesperson/dashboard.php");

            }

            exit();

        } else {

            $message = "Invalid username or password.";

        }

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

            <div class="error-message" role="alert">

                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>

            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-group">

                <label for="username">Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Enter your username"
                    required
                    autocomplete="username"
                    maxlength="100"
                >

            </div>

            <div class="form-group">

                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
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
