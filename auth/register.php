
<?php

session_start();
require_once "../config/database.php";

// Only allow registration before the first admin exists
$check = $conn->query(
    "SELECT id FROM users WHERE role = 'admin' LIMIT 1"
);

if ($check->fetch()) {
    die("Registration is closed. Please log in.");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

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

    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";

    } elseif (strlen($password) < 8) {
        $message = "Password must have at least 8 characters.";

    } else {

        try {

            $conn->beginTransaction();

            // Recheck registration availability
            $check = $conn->query(
                "SELECT id FROM users
                 WHERE role = 'admin' LIMIT 1 FOR UPDATE"
            );

            if ($check->fetch()) {
                throw new Exception("An Admin account already exists.");
            }

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Create owner account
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

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user_id;
            $_SESSION['full_name'] = $full_name;
            $_SESSION['role'] = 'admin';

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

            $message = "Registration failed. Check your username, email or business registration.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register Your Business</title>

    <link rel="stylesheet" href="../assets/css/login.css">
</head>

<body>

    <div class="login-container register-container">

        <h1>RETAIL SHOP</h1>

        <h2>Create Your Business Account</h2>

        <p>Register your business and create your owner account.</p>

        <?php if (!empty($message)): ?>
            <div class="error-message">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <h3 class="form-heading">Business Information</h3>

            <div class="form-group">
                <label>Business Name *</label>
                <input type="text" name="business_name"
                       placeholder="Enter business name" required>
            </div>

            <div class="form-group">
                <label>Business Phone</label>
                <input type="text" name="phone"
                       placeholder="Enter business phone">
            </div>

            <div class="form-group">
                <label>Business Address</label>
                <textarea name="address"
                          placeholder="Enter business address"></textarea>
            </div>

            <h3 class="form-heading">Owner Information</h3>

            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name"
                       placeholder="Enter your full name" required>
            </div>

            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username"
                       placeholder="Choose a username" required>
            </div>

            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email"
                       placeholder="Enter your email" required>
            </div>

            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password"
                       placeholder="Minimum 8 characters"
                       minlength="8" required>
            </div>

            <div class="form-group">
                <label>Confirm Password *</label>
                <input type="password" name="confirm_password"
                       placeholder="Confirm your password" required>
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
