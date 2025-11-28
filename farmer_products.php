<?php
session_start();
require_once 'db.php';

// ✅ Check farmer login
if (!isset($_SESSION['user_email']) || $_SESSION['user_role'] !== 'farmer') {
    header("Location: ../login.php");
    exit;
}

$farmer_email = $_SESSION['user_email'];

// ✅ Fetch this farmer’s products
$stmt = $conn->prepare("SELECT * FROM products WHERE farmer_email = ?");
$stmt->bind_param("s", $farmer_email);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Products - Farmer Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: #f4fff4;
    margin: 0;
    padding: 30px;
}
h1 {
    text-align: center;
    color: #2e7d32;
    margin-bottom: 30px;
}
.add-btn {
    display: inline-block;
    padding: 10px 15px;
    background: #2e7d32;
    color: #fff;
    border-radius: 8px;
    text-decoration: none;
    margin-bottom: 20px;
}
.add-btn:hover {
    background: #1b5e20;
}
table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
}
th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}
th {
    background: #2e7d32;
    color: #fff;
}
tr:hover {
    background: #f1f8e9;
}
a.btn {
    padding: 6px 12px;
    border-radius: 6px;
    text-decoration: none;
    color: #fff;
    font-weight: 500;
    margin-right: 5px;
}
.edit {
    background: #43a047;
}
.delete {
    background: #e53935;
}
.edit:hover { background: #2e7d32; }
.delete:hover { background: #c62828; }
img {
    border-radius: 8px;
    object-fit: cover;
}
</style>
</head>
<body>

<h1>👨‍🌾 My Products</h1>
<div style="text-align:center;">
    <a href="add_product.php" class="add-btn">+ Add Product</a>
</div>

<table>
  <tr>
    <th>ID</th>
    <th>Image</th>
    <th>Name</th>
    <th>Category</th>
    <th>Price</th>
    <th>Original Price</th>
    <th>Discount</th>
    <th>Rating</th>
    <th>Actions</th>
  </tr>

  <?php while ($row = $result->fetch_assoc()): ?>
  <tr>
    <td><?= $row['id'] ?></td>
    <td><img src="<?= htmlspecialchars($row['image']) ?>" width="70" height="70"></td>
    <td><?= htmlspecialchars($row['name']) ?></td>
    <td><?= htmlspecialchars($row['category']) ?></td>
    <td>₹<?= number_format($row['price'], 2) ?></td>
    <td>₹<?= number_format($row['original_price'], 2) ?></td>
    <td><?= $row['discount'] ?>%</td>
    <td>⭐ <?= number_format($row['rating'] ?? 0, 1) ?></td>
    <td>
      <a href="edit_product.php?id=<?= $row['id'] ?>" class="btn edit">Edit</a>
      <a href="delete_product.php?id=<?= $row['id'] ?>" class="btn delete" onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
    </td>
  </tr>
  <?php endwhile; ?>

</table>

</body>
</html>
