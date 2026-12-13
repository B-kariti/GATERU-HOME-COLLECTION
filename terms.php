
<?php

require_once "includes/auth_check.php";

// Restrict access to authenticated staff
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

    <title>Terms of Use | Gateru Home Collection</title>

    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/terms.css">

</head>

<body>

<div class="terms-container">

    <?php require_once "includes/header.php"; ?>

    <main class="terms-content">

        <h1>Terms and Conditions</h1>

        <p class="policy-subtitle">
            Gateru Home Collection – Internal Management System
        </p>

        <p class="effective-date">
            Effective Date: 13 December 2026
        </p>

        <section>
            <h2>1. Introduction</h2>

            <p>
                These Terms and Conditions govern the use of the
                Gateru Home Collection Retail Shop Management System.
                The system is intended for authorised business personnel,
                including administrators and salespeople.
            </p>

            <p>
                By accessing or using the system, authorised users
                agree to follow these terms and the applicable
                business policies.
            </p>
        </section>

        <section>
            <h2>2. Authorised Access</h2>

            <ul>
                <li>
                    Access is restricted to authorised administrators
                    and salespeople.
                </li>

                <li>
                    Each user must access the system using their
                    assigned account.
                </li>

                <li>
                    Users must not share their login credentials.
                </li>

                <li>
                    Users must not attempt to access functions or
                    information outside their assigned permissions.
                </li>

                <li>
                    The business may review and update user access
                    permissions when necessary.
                </li>
            </ul>
        </section>

        <section>
            <h2>3. Account Security</h2>

            <p>Every authorised user is responsible for:</p>

            <ul>
                <li>Keeping their password confidential.</li>
                <li>Using a strong and secure password.</li>
                <li>Logging out after completing their work.</li>
                <li>Reporting suspected unauthorised account access.</li>
                <li>Not allowing unauthorised individuals to use their account.</li>
            </ul>
        </section>

        <section>
            <h2>4. Acceptable Use</h2>

            <p>
                Users must use the system only for legitimate
                Gateru Home Collection business activities.
            </p>

            <p>Users must not:</p>

            <ul>
                <li>
                    Enter false, misleading or unauthorised business records.
                </li>

                <li>
                    Deliberately alter or delete records without
                    proper business authorisation.
                </li>

                <li>
                    Access another user's account without permission.
                </li>

                <li>
                    Attempt to bypass security controls or user permissions.
                </li>

                <li>
                    Use the system for illegal or unauthorised activities.
                </li>

                <li>
                    Disclose confidential business or customer information
                    without proper authorisation.
                </li>
            </ul>
        </section>

        <section>
            <h2>5. Accuracy of Business Records</h2>

            <p>
                Users must ensure that information entered into the
                system is accurate, complete and relevant to the
                business activity being recorded.
            </p>

            <p>
                Sales, purchases, stock movements, expenses and
                customer records must be entered honestly and
                updated when corrections are properly authorised.
            </p>
        </section>

        <section>
            <h2>6. Confidentiality and Data Protection</h2>

            <p>
                Users must protect customer, supplier, employee and
                business information accessed through the system.
            </p>

            <p>
                Personal information must only be accessed or used
                for legitimate business purposes and in accordance
                with the Kenya Data Protection Act, 2019 and the
                applicable business Privacy Policy.
            </p>

            <p>
                Users must not copy, disclose, transfer or use
                confidential information for unauthorised personal
                or external purposes.
            </p>
        </section>

        <section>
            <h2>7. System Availability and Maintenance</h2>

            <p>
                The system may occasionally require maintenance,
                updates or technical troubleshooting.
            </p>

            <p>
                Temporary interruptions may occur during such activities.
                Users should report technical problems to the
                responsible administrator.
            </p>
        </section>

        <section>
            <h2>8. Reporting Security Incidents</h2>

            <p>
                Users must promptly report suspected security incidents,
                including lost credentials, unauthorised access,
                accidental disclosure of personal information or
                suspicious system activity.
            </p>

            <p>
                Users must not attempt to conceal security incidents
                or independently alter records to hide an incident.
            </p>
        </section>

        <section>
            <h2>9. Suspension or Removal of Access</h2>

            <p>
                The business may restrict, suspend or deactivate
                a user account where access is no longer authorised,
                employment or assigned duties change, or a security
                concern requires action.
            </p>

            <p>
                Any action involving employee accounts should be
                handled in accordance with applicable employment
                laws and business procedures.
            </p>
        </section>

        <section>
            <h2>10. Violations</h2>

            <p>
                Failure to comply with these terms may result in
                access restrictions or appropriate internal
                disciplinary action, subject to applicable law
                and fair procedures.
            </p>
        </section>

        <section>
            <h2>11. Changes to These Terms</h2>

            <p>
                Gateru Home Collection may update these terms when
                business procedures, system functionality or
                applicable legal requirements change.
            </p>

            <p>
                Users should review updated terms when notified
                of changes.
            </p>
        </section>

        <section>
            <h2>12. Contact Information</h2>

            <p>
                For questions concerning these terms, contact
                the business administrator.
            </p>

            <p><strong>Business:</strong> Gateru Home Collection</p>

            <p>
                <strong>Email:</strong>
                [Insert verified business email]
            </p>

            <p>
                <strong>Telephone:</strong>
                [Insert verified business telephone]
            </p>
        </section>

        <div class="terms-note">
            <p>
                These terms should be read together with the
                Gateru Home Collection Privacy Policy.
            </p>
        </div>

    </main>

    <?php require_once "includes/footer.php"; ?>

</div>

</body>
</html>
