<?php
require_once 'db.php';
$result = $conn->query("SELECT * FROM products ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<style>
* { box-sizing: border-box; font-family: Arial, sans-serif; }
body { background: #f4f6f7; margin: 0; padding: 20px; }
h2 { text-align: center; color: #2c3e50; }
.container { max-width: 1000px; margin: auto; background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
table { width: 100%; border-collapse: collapse; margin-top: 20px; }
th, td { padding: 12px; border-bottom: 1px solid #ccc; text-align: left; }
th { background-color: #27ae60; color: white; }
tr:hover { background-color: #f1f1f1; }
button { padding: 6px 12px; border: none; border-radius: 5px; cursor: pointer; color: #fff; }
.edit { background-color: #2980b9; }
.edit:hover { background-color: #3498db; }
.delete { background-color: #c0392b; }
.delete:hover { background-color: #e74c3c; }
.add-product { display: inline-block; padding: 10px 20px; margin-bottom: 10px; background: #27ae60; color: white; text-decoration: none; border-radius: 5px; }
.add-product:hover { background: #2ecc71; }
img { max-width: 80px; border-radius: 5px; }
</style>
</head>
<body>
<h2>Admin Dashboard</h2>
<div class="container">
    <a class="add-product" href="add_product.php">+ Add New Product</a>
    <table>
        <tr>
            <th>ID</th>
            <th>Image</th>
            <th>Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Discount</th>
            <th>Farmer</th>
            <th>Actions</th>
        </tr>
        <?php while($row = $result->fetch_assoc()) { ?>
        <tr>
            <td><?= $row['id'] ?></td>
            <td><img src="<?= $row['image'] ?>" alt="<?= $row['name'] ?>"></td>
            <td><?= $row['name'] ?></td>
            <td><?= $row['category'] ?></td>
            <td>₹<?= $row['price'] ?></td>
            <td><?= $row['discount'] ?>%</td>
            <td><?= $row['farmer'] ?></td>
            <td>
                <a href="edit_product.php?id=<?= $row['id'] ?>"><button class="edit">Edit</button></a>
                <a href="delete_product.php?id=<?= $row['id'] ?>" onclick="return confirm('Are you sure?')"><button class="delete">Delete</button></a>
            </td>
        </tr>
        <?php } ?>
    </table>
</div>
</body>
</html>
