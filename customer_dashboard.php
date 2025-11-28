<?php
session_start();
require_once 'db.php';

// 🔒 Check login
if (!isset($_SESSION['user_email']) || $_SESSION['user_role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

$customer_email = $_SESSION['user_email'];

// 🧾 Fetch user details
$user_stmt = $conn->prepare("SELECT name, email, phone, address FROM users WHERE email = ?");
$user_stmt->bind_param("s", $customer_email);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();

// 🛒 Fetch cart items (from session)
$cart_items = $_SESSION['cart'] ?? [];

// 📦 Fetch orders
$order_stmt = $conn->prepare("SELECT o.id, o.order_date, o.total_amount, o.status, p.name, p.image 
                              FROM orders o 
                              JOIN products p ON o.product_id = p.id 
                              WHERE o.customer_email = ? 
                              ORDER BY o.order_date DESC");
$order_stmt->bind_param("s", $customer_email);
$order_stmt->execute();
$orders = $order_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Customer Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
    body { background:#f9fff9; padding:30px; color:#333; }
    .container { max-width:1200px; margin:auto; }
    h1 { text-align:center; color:#2e7d32; margin-bottom:30px; }
    .section { background:white; padding:25px; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.1); margin-bottom:30px; }
    .section h2 { color:#2e7d32; margin-bottom:20px; }
    table { width:100%; border-collapse:collapse; }
    th, td { padding:12px; border-bottom:1px solid #ddd; text-align:left; }
    th { background:#2e7d32; color:white; }
    tr:hover { background:#f1f8e9; }
    img { border-radius:8px; }
    .logout-btn { background:#e53935; color:white; padding:10px 18px; border:none; border-radius:8px; cursor:pointer; float:right; }
    .logout-btn:hover { background:#c62828; }
    .profile-info p { margin:8px 0; font-size:15px; }
    .profile-info span { font-weight:600; color:#1b5e20; }
    .empty { text-align:center; color:#888; padding:20px; }
  </style>
</head>
<body>

<div class="container">
  <h1>👤 Customer Dashboard</h1>
  <form method="POST" action="logout.php">
    <button class="logout-btn" type="submit">Logout</button>
  </form>

  <!-- 👤 Customer Details -->
  <div class="section">
    <h2>Customer Details</h2>
    <div class="profile-info">
      <p><span>Name:</span> <?= htmlspecialchars($user['name']) ?></p>
      <p><span>Email:</span> <?= htmlspecialchars($user['email']) ?></p>
      <p><span>Phone:</span> <?= htmlspecialchars($user['phone'] ?? 'Not Provided') ?></p>
      <p><span>Address:</span> <?= htmlspecialchars($user['address'] ?? 'Not Provided') ?></p>
    </div>
  </div>

  <!-- 🛒 Cart Items -->
  <div class="section">
    <h2>🛒 My Cart</h2>
    <?php if (!empty($cart_items)): ?>
    <table>
      <tr>
        <th>Image</th>
        <th>Product Name</th>
        <th>Price</th>
        <th>Quantity</th>
        <th>Total</th>
      </tr>
      <?php foreach ($cart_items as $id => $item): ?>
      <tr>
        <td><img src="<?= htmlspecialchars($item['image']) ?>" width="60"></td>
        <td><?= htmlspecialchars($item['name']) ?></td>
        <td>₹<?= htmlspecialchars($item['price']) ?></td>
        <td><?= htmlspecialchars($item['qty']) ?></td>
        <td>₹<?= $item['price'] * $item['qty'] ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <?php else: ?>
      <p class="empty">No items in your cart.</p>
    <?php endif; ?>
  </div>

  <!-- 📦 Orders -->
  <div class="section">
    <h2>📦 My Orders</h2>
    <?php if ($orders->num_rows > 0): ?>
    <table>
      <tr>
        <th>Image</th>
        <th>Product</th>
        <th>Order Date</th>
        <th>Status</th>
        <th>Total</th>
      </tr>
      <?php while ($order = $orders->fetch_assoc()): ?>
      <tr>
        <td><img src="<?= htmlspecialchars($order['image']) ?>" width="60"></td>
        <td><?= htmlspecialchars($order['name']) ?></td>
        <td><?= htmlspecialchars($order['order_date']) ?></td>
        <td><?= htmlspecialchars(ucfirst($order['status'])) ?></td>
        <td>₹<?= htmlspecialchars($order['total_amount']) ?></td>
      </tr>
      <?php endwhile; ?>
    </table>
    <?php else: ?>
      <p class="empty">No orders placed yet.</p>
    <?php endif; ?>
  </div>

</div>
</body>
</html>
