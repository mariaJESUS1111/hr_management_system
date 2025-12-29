<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "hr_system_db";

// Create the connection
$conn = mysqli_connect($servername, $username, $password, $dbname);

// Check the connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
// echo "Connected successfully"; // If you want to test the connection, remove the slashes
?>