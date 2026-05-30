<?php
// Database connection configuration for Mangata Hub
define('DB_HOST', 'localhost'); // Usually localhost on cPanel / PHP environments
define('DB_USER', 'mrvir111_MrV');
define('DB_PASS', 'gB3(td@~iji9H2~d');
define('DB_NAME', 'mrvir111_mangata_db');

$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    // If localhost doesn't work, let's gracefully output a JSON or beautiful HTML error later
    $conn = null;
} else {
    $conn->set_charset("utf8mb4");
}

function getDbConnection() {
    global $conn;
    return $conn;
}
?>
