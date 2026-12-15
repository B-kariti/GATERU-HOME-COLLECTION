
<?php

$host = "127.0.0.1";
$port = "3307";
$dbname = "retail_shop_system";
$username = "root";
$password = "";

try {

    $conn = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            PDO::ATTR_EMULATE_PREPARES => false,

            PDO::ATTR_STRINGIFY_FETCHES => false
        ]
    );

} catch (PDOException $e) {

    // Record technical details in the PHP error log
    error_log("Database connection error: " . $e->getMessage());

    // Display a generic message to the user
    http_response_code(500);

    exit("The system is temporarily unavailable. Please try again later.");

}

?>
