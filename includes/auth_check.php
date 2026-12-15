
<?php

// Start session if it has not already started
if (session_status() === PHP_SESSION_NONE) {

    session_start();

}

// Check whether the user is logged in
function requireRole($requiredRole) {

    // Redirect unauthenticated users
    if (
        !isset($_SESSION['user_id']) ||
        !isset($_SESSION['role'])
    ) {

        header("Location: ../auth/login.php");
        exit();

    }

    // Validate the user's role
    if ($_SESSION['role'] !== $requiredRole) {

        header("Location: ../auth/login.php");
        exit();

    }

}

// Check whether a user has one of several allowed roles
function requireAnyRole($allowedRoles) {

    if (
        !isset($_SESSION['user_id']) ||
        !isset($_SESSION['role'])
    ) {

        header("Location: ../auth/login.php");
        exit();

    }

    if (!in_array($_SESSION['role'], $allowedRoles, true)) {

        header("Location: ../auth/login.php");
        exit();

    }

}

?>
