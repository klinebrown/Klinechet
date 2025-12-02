<?php
// db.php - Database connection
$servername = "localhost";
$username = "root"; // XAMPP default username
$password = "";     // XAMPP default password
$database = "klinechet"; // Your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
