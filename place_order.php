<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'customer') {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "farmers_market");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$customer_name = $_SESSION['user_name'];
$customer_id = $_SESSION['user_id'];
$product_id = $_POST['product_id'];
$quantity = $_POST['quantity'];

// Fetch product details
$product_sql = "SELECT id, name, price, farmer_email FROM products WHERE id = ?";
$stmt = $conn->prepare($product_sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product_result = $stmt->get_result();
$product = $product_result->fetch_assoc();

if ($product) {
    $total = $product['price'] * $quantity;
    $farmer_email = $product['farmer_email'];

    // Insert order into the orders table
    $order_sql = "INSERT INTO orders (customer_id, product_id, quantity, total, status) VALUES (?, ?, ?, ?, 'Pending')";
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bind_param("iiid", $customer_id, $product_id, $quantity, $total);
    $order_stmt->execute();

    // Create notification for farmer
    $message = "Your product '" . $product['name'] . "' was ordered by " . $customer_name . ".";
    $notify_sql = "INSERT INTO notifications (farmer_email, message, is_read) VALUES (?, ?, 0)";
    $notify_stmt = $conn->prepare($notify_sql);
    $notify_stmt->bind_param("ss", $farmer_email, $message);
    $notify_stmt->execute();

    echo "<script>alert('Order placed successfully! The farmer will be notified.'); window.location.href='customer_dashboard.php';</script>";
} else {
    echo "<script>alert('Product not found.'); window.location.href='index.php';</script>";
}

$conn->close();
?>
