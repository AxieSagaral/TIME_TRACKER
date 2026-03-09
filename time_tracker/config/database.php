<?php
// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$database = "ojt_tracker";

// Create connection
$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf-8
$conn->set_charset("utf8mb4");
?>
