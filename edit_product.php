<?php
session_start();

if (!isset($_SESSION['user_email']) || $_SESSION['user_role'] !== 'farmer') {
    header("Location: ../login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "farmers_market");

$id = $_GET['id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = $_POST['price'];
    $discount = $_POST['discount'];

    $sql = "UPDATE products SET name=?, category=?, price=?, discount=? WHERE id=? AND farmer_email=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdiis", $name, $category, $price, $discount, $id, $_SESSION['user_email']);

    if ($stmt->execute()) {
        header("Location: farmer_products.php");
        exit;
    } else {
        echo "Error: " . $stmt->error;
    }
}

// Fetch existing product
$sql = "SELECT * FROM products WHERE id=? AND farmer_email=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $id, $_SESSION['user_email']);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Product</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f0f9f0;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 500px;
            margin: 60px auto;
            background: #fff;
            border-radius: 12px;
            padding: 30px 40px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        }

        h2 {
            text-align: center;
            color: #2e7d32;
            margin-bottom: 25px;
        }

        form {
            display: flex;
            flex-direction: column;
        }

        label {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }

        input[type="text"],
        input[type="number"] {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 16px;
            margin-bottom: 15px;
            transition: border-color 0.3s ease;
        }

        input:focus {
            outline: none;
            border-color: #2e7d32;
        }

        button {
            background: #2e7d32;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        button:hover {
            background: #1b5e20;
        }

        .back-btn {
            display: inline-block;
            text-decoration: none;
            color: #2e7d32;
            font-weight: 600;
            margin-top: 15px;
            text-align: center;
            transition: color 0.3s;
        }

        .back-btn:hover {
            color: #1b5e20;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>✏️ Edit Product</h2>
        <form method="POST">
            <label>Product Name:</label>
            <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required>

            <label>Category:</label>
            <input type="text" name="category" value="<?= htmlspecialchars($product['category']) ?>" required>

            <label>Price (₹):</label>
            <input type="number" name="price" step="0.01" value="<?= $product['price'] ?>" required>

            <label>Discount (%):</label>
            <input type="number" name="discount" value="<?= $product['discount'] ?>" required>

            <button type="submit">💾 Update Product</button>
        </form>
        <a href="farmer_products.php" class="back-btn">← Back to My Products</a>
    </div>
</body>
</html>
