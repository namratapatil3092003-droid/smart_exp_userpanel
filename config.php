<?php
// Database connection settings
$host = "localhost";       // XAMPP default
$user = "root";            // default MySQL username
$pass = "root";                // default MySQL password is empty
$dbname = 'smart_expanse_db';  // <-- replace with your DB name

// Create connection
$conn = mysqli_connect($host, $user, $pass, $dbname);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

?>
