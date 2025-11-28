<?php
session_start();
$conn = new mysqli("localhost", "root", "", "farmers_market");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_id = $_POST['product_id'];
    $rating = $_POST['rating'];
    $review = $_POST['review'];
    $customer_email = $_SESSION['user_email'];

    $sql = "INSERT INTO product_ratings (product_id, customer_email, rating, review)
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isds", $product_id, $customer_email, $rating, $review);
    $stmt->execute();

    // Update average rating in products table
    $avg_query = "UPDATE products 
                  SET rating = (SELECT AVG(rating) FROM product_ratings WHERE product_id = ?)
                  WHERE id = ?";
    $avg_stmt = $conn->prepare($avg_query);
    $avg_stmt->bind_param("ii", $product_id, $product_id);
    $avg_stmt->execute();

    echo "<script>alert('Thanks for rating this product!'); window.location.href='view_products.php';</script>";
}
?>
