
<?php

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

// Prevent already logged-in users from accessing registration
if (isset($_SESSION['user_id'])) {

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

// Check whether an administrator already exists
$check = $conn->query(
    "SELECT id FROM users WHERE role = 'admin' LIMIT 1"
);

if ($check->fetch()) {

    die("Registration is closed. An administrator account already exists.");

}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $message = "Invalid form submission. Please refresh and try again.";

    } else {

        $business_name = trim($_POST['business_name'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (
            $business_name === "" ||
            $full_name === "" ||
            $username === "" ||
            $email === "" ||
            $password === ""
        ) {

            $message = "Please fill in all required fields.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $message = "Enter a valid email address.";

        } elseif (strlen($username) < 3 || strlen($username) > 50) {

            $message = "Username must be between 3 and 50 characters.";

        } elseif (!preg_match('/^[a-zA-Z0-9_.-]+$/', $username)) {

            $message = "Username can only contain letters, numbers, dots, underscores and hyphens.";

        } elseif (strlen($password) < 8) {

            $message = "Password must have at least 8 characters.";

        } elseif ($password !== $confirm_password) {

            $message = "Passwords do not match.";

        } else {

            try {

                $conn->beginTransaction();

                // Recheck that no admin exists
                $check = $conn->query(
                    "SELECT id FROM users
                     WHERE role = 'admin'
                     LIMIT 1
                     FOR UPDATE"
                );

                if ($check->fetch()) {

                    throw new Exception("Registration is closed. An administrator already exists.");

                }

                // Check whether username or email already exists
                $stmt = $conn->prepare(
                    "SELECT id FROM users
                     WHERE username = ? OR email = ?
                     LIMIT 1"
                );

                $stmt->execute([$username, $email]);

                if ($stmt->fetch()) {

                    throw new Exception("Username or email is already registered.");

                }

                // Hash password
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Create administrator account
                $stmt = $conn->prepare(
                    "INSERT INTO users
                    (full_name, username, email, password, role)
                    VALUES (?, ?, ?, ?, 'admin')"
                );

                $stmt->execute([
                    $full_name,
                    $username,
                    $email,
                    $hashed_password
                ]);

                $user_id = $conn->lastInsertId();

                // Save business information
                $stmt = $conn->prepare(
                    "INSERT INTO business_profile
                    (id, business_name, phone, address)
                    VALUES (1, ?, ?, ?)"
                );

                $stmt->execute([
                    $business_name,
                    $phone,
                    $address
                ]);

                $conn->commit();

                // Start authenticated administrator session
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user_id;
                $_SESSION['full_name'] = $full_name;
                $_SESSION['role'] = 'admin';

                unset($_SESSION['csrf_token']);

                header("Location: ../admin/dashboard.php");
                exit();

            } catch (Exception $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                $message = $e->getMessage();

            } catch (PDOException $e) {

                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }

                error_log("Admin registration error: " . $e->getMessage());

                $message = "Registration failed. Please check your information and try again.";

            }

        }

    }

}

// Escape output
function e($value) {

    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gateru Home Collection - Business Registration</title>

    <link rel="stylesheet" href="../assets/css/login.css">

</head>

<body>

    <div class="login-container register-container">

        <h1>GATERU HOME COLLECTION</h1>

        <h2>Create Your Business Account</h2>

        <p>Register your business and create your owner account.</p>

        <?php if (!empty($message)): ?>

            <div class="error-message" role="alert">
                <?= e($message) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <h3 class="form-heading">Business Information</h3>

            <div class="form-group">

                <label for="business_name">Business Name *</label>

                <input
                    type="text"
                    id="business_name"
                    name="business_name"
                    placeholder="Enter business name"
                    maxlength="150"
                    required
                >

            </div>

            <div class="form-group">

                <label for="phone">Business Phone</label>

                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    placeholder="Enter business phone"
                    maxlength="30"
                >

            </div>

            <div class="form-group">

                <label for="address">Business Address</label>

                <textarea
                    id="address"
                    name="address"
                    placeholder="Enter business address"
                    maxlength="255"
                ></textarea>

            </div>

            <h3 class="form-heading">Owner Information</h3>

            <div class="form-group">

                <label for="full_name">Full Name *</label>

                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    placeholder="Enter your full name"
                    maxlength="150"
                    required
                >

            </div>

            <div class="form-group">

                <label for="username">Username *</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Choose a username"
                    minlength="3"
                    maxlength="50"
                    autocomplete="username"
                    required
                >

            </div>

            <div class="form-group">

                <label for="email">Email *</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    maxlength="150"
                    autocomplete="email"
                    required
                >

            </div>

            <div class="form-group">

                <label for="password">Password *</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Minimum 8 characters"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

            </div>

            <div class="form-group">

                <label for="confirm_password">Confirm Password *</label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Confirm your password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

            </div>

            <button type="submit" class="login-button">
                Register Business
            </button>

        </form>

        <div class="login-footer">

            Already registered?

            <a href="login.php">Login here</a>

            <p>Bedding Retail Management System</p>

        </div>

    </div>

</body>

</html>
