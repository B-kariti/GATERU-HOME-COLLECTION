
<?php

require_once "includes/auth_check.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

$dashboard = ($_SESSION['role'] === 'admin')
    ? "admin/dashboard.php"
    : "salesperson/dashboard.php";

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cookie Policy | Gateru Home Collection</title>

    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/cookie_policy.css">
</head>

<body>

<div class="cookie-container">

    <main class="cookie-content">

        <h1>Cookie Policy</h1>

        <p class="last-updated">
            Last updated: 13 December 2026
        </p>

        <p>
            This Cookie Policy explains how Gateru Home Collection
            uses cookies when authorised staff access the internal
            management system.
        </p>

        <section>
            <h2>1. What Are Cookies?</h2>

            <p>
                Cookies are small text files stored in a user's browser.
                They help websites remember information and maintain
                certain functions between requests.
            </p>
        </section>

        <section>
            <h2>2. Cookies We Use</h2>

            <p>
                The system may use essential session cookies to support
                user authentication and maintain logged-in sessions.
            </p>

            <ul>
                <li>
                    <strong>Session cookies:</strong>
                    Help the system recognise an authenticated user
                    while they navigate between pages.
                </li>
            </ul>

            <p>
                These cookies support essential system functions,
                including access control and account sessions.
            </p>
        </section>

        <section>
            <h2>3. Why We Use Cookies</h2>

            <p>Essential cookies help us to:</p>

            <ul>
                <li>Keep authorised users logged in.</li>
                <li>Maintain user sessions while navigating the system.</li>
                <li>Support secure access to restricted pages.</li>
                <li>Prevent unauthorised access to staff accounts.</li>
            </ul>
        </section>

        <section>
            <h2>4. Third-Party Cookies</h2>

            <p>
                This system is intended for internal business management.
                It does not intentionally use advertising or analytics
                cookies.
            </p>

            <p>
                If third-party services are introduced in the future,
                this policy will be reviewed and updated accordingly.
            </p>
        </section>

        <section>
            <h2>5. Managing Cookies</h2>

            <p>
                Users can manage or delete cookies through their browser
                settings. However, disabling essential session cookies
                may prevent the system from functioning correctly or
                may require users to log in again.
            </p>
        </section>

        <section>
            <h2>6. Changes to This Policy</h2>

            <p>
                Gateru Home Collection may update this Cookie Policy
                when system functionality or cookie usage changes.
                The latest version will be available on this page.
            </p>
        </section>

        <section>
            <h2>7. Related Policies</h2>

            <p>
                For more information about how the system handles
                personal information, read our
                <a href="privacy.php">Privacy Policy</a>.
            </p>

            <p>
                You can also review our
                <a href="terms.php">Terms and Conditions</a>.
            </p>
        </section>

        <a href="<?php echo htmlspecialchars($dashboard); ?>"
           class="back-button">
            Back to Dashboard
        </a>

    </main>

</div>

</body>
</html>
