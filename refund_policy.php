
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

    <title>Returns and Refunds Policy | Gateru Home Collection</title>

    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/refund_policy.css">
</head>

<body>

<div class="refund-container">

    <main class="refund-content">

        <h1>Returns and Refunds Policy</h1>

        <p class="last-updated">
            Last updated: 13 December 2026
        </p>

        <p>
            This policy provides internal guidance to authorised staff
            of Gateru Home Collection on handling customer returns,
            exchanges, refunds and sales adjustments.
        </p>

        <section>
            <h2>1. Purpose</h2>

            <p>
                The purpose of this policy is to ensure that all returns,
                refunds and exchanges are handled consistently,
                accurately and with proper authorisation.
            </p>
        </section>

        <section>
            <h2>2. Handling Customer Returns</h2>

            <p>
                When a customer requests to return a product, staff
                should:
            </p>

            <ul>
                <li>Request the original sales receipt where available.</li>
                <li>Identify the product and verify the original sale.</li>
                <li>Ask the customer for the reason for the return.</li>
                <li>Inspect the product and record its condition.</li>
                <li>Refer the request for approval where required.</li>
            </ul>
        </section>

        <section>
            <h2>3. Refund Processing</h2>

            <p>
                Refunds must be reviewed and authorised by the
                responsible administrator or designated manager
                before processing.
            </p>

            <p>Staff should ensure that:</p>

            <ul>
                <li>The original sale is verified.</li>
                <li>The refund amount is accurately recorded.</li>
                <li>The reason for the refund is documented.</li>
                <li>The approval is recorded where required.</li>
                <li>The sales records are updated accurately.</li>
            </ul>
        </section>

        <section>
            <h2>4. Product Exchanges</h2>

            <p>
                Exchanges should be recorded against the original
                transaction. Staff must document the returned product,
                the replacement product and any difference in price.
            </p>
        </section>

        <section>
            <h2>5. Damaged or Defective Products</h2>

            <p>
                Products reported as damaged or defective should be
                inspected and documented. Staff should record the
                reported problem and refer the matter to the
                administrator for an appropriate decision.
            </p>
        </section>

        <section>
            <h2>6. Stock and Sales Records</h2>

            <p>
                Every approved return or exchange must be reflected
                accurately in the system.
            </p>

            <ul>
                <li>Returned stock should only be restored after inspection.</li>
                <li>Damaged products should not be treated as saleable stock.</li>
                <li>Refunds must be reflected in the appropriate sales records.</li>
                <li>Staff must not alter completed transactions without authorisation.</li>
            </ul>
        </section>

        <section>
            <h2>7. Staff Responsibilities</h2>

            <ul>
                <li>Salespersons must record return requests accurately.</li>
                <li>Staff must not approve their own unauthorised refunds.</li>
                <li>Administrators must review and authorise refunds according to business procedures.</li>
                <li>All supporting transaction information must be kept confidential.</li>
            </ul>
        </section>

        <section>
            <h2>8. Customer Rights</h2>

            <p>
                This internal procedure does not remove or limit any
                rights customers may have under applicable Kenyan
                consumer protection laws.
            </p>

            <p>
                Any request involving a defective product, misleading
                information or a legally protected consumer right
                should be referred to the administrator for proper
                handling.
            </p>
        </section>

        <section>
            <h2>9. Policy Updates</h2>

            <p>
                Management may review and update this procedure when
                business operations or applicable legal requirements
                change.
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
