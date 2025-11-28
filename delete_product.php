<?php
session_start();

if (!isset($_SESSION['user_email']) || $_SESSION['user_role'] !== 'farmer') {
    header("Location: ../login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "farmers_market");

$id = $_GET['id'];
$farmer_email = $_SESSION['user_email'];

$sql = "DELETE FROM products WHERE id=? AND farmer_email=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $id, $farmer_email);

if ($stmt->execute()) {
    header("Location: farmer_products.php");
    exit;
} else {
    echo "Error deleting product: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
