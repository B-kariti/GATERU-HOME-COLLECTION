
<?php
require_once "includes/auth_check.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy | Gateru Home Collection</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container">

    <h1>Privacy Policy</h1>
    <p><strong>Gateru Home Collection</strong></p>
    <p>Effective Date: 13 December 2026</p>

    <h2>1. Introduction</h2>
    <p>
        Gateru Home Collection respects the privacy of individuals
        whose personal information is processed through its internal
        Retail Shop Management System.
    </p>
    <p>
        This policy explains how staff, customer and supplier
        information is collected, used, stored and protected.
    </p>

    <h2>2. Information We Collect</h2>
    <p>We collect information necessary for business operations, including:</p>

    <h3>Staff Information</h3>
    <ul>
        <li>Full names</li>
        <li>Usernames</li>
        <li>Email addresses, where provided</li>
        <li>Securely hashed login credentials</li>
        <li>User roles and account status</li>
    </ul>

    <h3>Customer Information</h3>
    <ul>
        <li>Full names</li>
        <li>Phone numbers</li>
        <li>Email addresses, where provided</li>
        <li>Physical addresses, where necessary</li>
        <li>Sales and transaction records</li>
    </ul>

    <h3>Supplier Information</h3>
    <ul>
        <li>Supplier names</li>
        <li>Contact telephone numbers</li>
        <li>Email addresses</li>
        <li>Physical addresses</li>
        <li>Purchase records</li>
    </ul>

    <h2>3. Purpose of Data Collection</h2>
    <p>Information is collected and processed to:</p>
    <ul>
        <li>Manage staff accounts and access permissions.</li>
        <li>Register and manage customer records.</li>
        <li>Manage supplier information.</li>
        <li>Process and record sales.</li>
        <li>Manage purchases and inventory.</li>
        <li>Prepare business reports.</li>
        <li>Maintain accurate business records.</li>
        <li>Protect the system against unauthorised access.</li>
        <li>Meet applicable legal obligations.</li>
    </ul>

    <h2>4. Lawful Processing</h2>
    <p>
        Personal information is processed in accordance with the
        Kenya Data Protection Act, 2019.
    </p>
    <p>
        Depending on the activity, processing may be based on
        contractual necessity, legal obligations, legitimate interests
        or consent where appropriate.
    </p>

    <h2>5. Sharing of Information</h2>
    <p>
        Personal information is accessible only to authorised
        personnel who require it for legitimate business purposes.
    </p>
    <p>
        Information may be shared where required by law or with
        authorised service providers subject to appropriate safeguards.
    </p>
    <p>We do not sell personal information.</p>

    <h2>6. Data Security</h2>
    <p>
        We take reasonable technical and organisational measures
        to protect personal information against unauthorised access,
        loss, alteration, disclosure or misuse.
    </p>
    <p>
        Access is controlled through user accounts and assigned roles.
        Passwords should be stored using secure password hashing.
    </p>

    <h2>7. Data Retention</h2>
    <p>
        Personal information is retained only for as long as necessary
        for the purpose for which it was collected, subject to applicable
        legal and financial record-retention requirements.
    </p>
    <p>
        Information that is no longer required should be securely
        deleted or anonymised where legally permitted.
    </p>

    <h2>8. Rights of Individuals</h2>
    <p>Subject to applicable law, individuals have the right to:</p>
    <ul>
        <li>Be informed about the use of their personal information.</li>
        <li>Request access to their personal information.</li>
        <li>Request correction of inaccurate information.</li>
        <li>Request deletion where legally permitted.</li>
        <li>Object to certain forms of processing.</li>
        <li>Exercise other rights provided under applicable law.</li>
    </ul>

    <h2>9. Cookies and Login Sessions</h2>
    <p>
        The system may use essential session cookies to maintain
        authenticated staff sessions and support login functionality.
        Further information is provided in our Cookie Policy.
    </p>

    <h2>10. Policy Updates</h2>
    <p>
        Gateru Home Collection may update this policy when business
        operations, system functionality or applicable legal
        requirements change.
    </p>

    <h2>11. Contact Information</h2>
    <p><strong>Business:</strong> Gateru Home Collection</p>
    <p><strong>Telephone:</strong> [Insert business telephone]</p>
    <p><strong>Email:</strong> [Insert business email]</p>
    <p><strong>Address:</strong> [Insert business address]</p>

    <p>
        <strong>Governing legislation:</strong>
        Data Protection Act, 2019 (Kenya), and applicable regulations.
    </p>

    <a href="index.php">Back to Dashboard</a>

</div>

</body>
</html>
