<?php
$conn = new mysqli("localhost", "root", "", "farmers_market");
if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

?>