<?php

//$servername = "localhost"; // Update with your server's IP
$servername = "10.2.0.9"; // Update with your server's ip
$username = "ajesus"; // Your database username
$password = "Admin?!@#"; // Your database password
$dbname = "LRNPH_OJT"; // Your database name

try {
    // Create a PDO connection
    $dsn = "sqlsrv:Server=$servername;Database=$dbname";
    $conn = new PDO($dsn, $username, $password);

    // Set the PDO error mode to exception
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

?>