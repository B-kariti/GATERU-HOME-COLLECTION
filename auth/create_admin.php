
<?php

session_start();

require_once "../config/database.php";

// Check whether an admin already exists
$check = $conn->query(
    "SELECT id FROM users WHERE role = 'admin' LIMIT 1"
);

if ($check->fetch()) {
    die("Admin account already exists. Please use the login page.");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"]);
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    if (
        empty($full_name) ||
        empty($username) ||
        empty($password)
    ) {
        $message = "Please fill in all required fields.";

    } elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";

    } elseif (strlen($password) < 8) {

        $message = "Password must have at least 8 characters.";

    } else {

        try {

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $sql = "INSERT INTO users
                    (full_name, username, email, password, role)
                    VALUES
                    (:full_name, :username, :email, :password, 'admin')";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ":full_name" => $full_name,
                ":username" => $username,
                ":email" => $email !== "" ? $email : null,
                ":password" => $hashed_password
            ]);

            $message = "Admin account created successfully!";

        } catch (PDOException $e) {

            $message = "Registration failed. Username or email may already exist.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Admin Account</title>
</head>

<body>

    <h2>GATERU HOME COLLECTION - Admin Registration</h2>

    <p>
        <?= htmlspecialchars($message) ?>
    </p>

    <form method="POST">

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
        <input type="password" name="password" required>
        <br><br>

        <label>Confirm Password</label><br>
        <input type="password" name="confirm_password" required>
        <br><br>

        <button type="submit">Create Admin Account</button>

    </form>

</body>
</html>
