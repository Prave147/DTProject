<?php
require_once 'db.php';
session_start();

// ✅ Access Control — only logged-in farmers
if (!isset($_SESSION['user_email']) || $_SESSION['user_role'] !== 'farmer') {
    header("Location: login.php");
    exit();
}

$farmer_email = $_SESSION['user_email'];
$farmer_name  = $_SESSION['user_name'];

// 🟢 Fetch farmer's products
$stmt = $conn->prepare("SELECT * FROM products WHERE farmer_email = ?");
$stmt->bind_param("s", $farmer_email);
$stmt->execute();
$products = $stmt->get_result();

// 🟢 Average Rating
$stmt_avg = $conn->prepare("SELECT AVG(rating) AS avg_rating FROM products WHERE farmer_email=?");
$stmt_avg->bind_param("s", $farmer_email);
$stmt_avg->execute();
$avg = $stmt_avg->get_result()->fetch_assoc();
$avg_rating = number_format($avg['avg_rating'] ?? 0, 1);

// 🟢 Connected Farmers
$all_farmers = $conn->query("SELECT DISTINCT farmer_email FROM forum_posts ORDER BY farmer_email ASC");

// 🟢 Notifications Count
$stmt_notif = $conn->prepare("SELECT COUNT(*) AS unread FROM notifications WHERE farmer_email=? AND is_read=0");
$stmt_notif->bind_param("s", $farmer_email);
$stmt_notif->execute();
$notif_data = $stmt_notif->get_result()->fetch_assoc();
$unread_count = $notif_data['unread'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Farmer Dashboard - AgriMarket</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
  font-family: 'Poppins', sans-serif;
  background: linear-gradient(135deg, #f1f8e9, #e8f5e9);
  color: #333;
  min-height: 100vh;
  display: flex;
}

/* === Sidebar === */
.sidebar {
  width: 260px;
  background: #2e7d32;
  color: #fff;
  padding: 30px 20px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}
.sidebar h2 {
  text-align: center;
  margin-bottom: 40px;
  font-size: 22px;
}
.sidebar ul { list-style: none; }
.sidebar ul li { margin: 20px 0; }
.sidebar ul li a {
  text-decoration: none;
  color: #fff;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 15px;
  border-radius: 8px;
  transition: background 0.3s;
}
.sidebar ul li a:hover { background: rgba(255,255,255,0.2); }
.sidebar .logout {
  background: #ffeb3b;
  color: #2e7d32;
  text-align: center;
  padding: 10px;
  border-radius: 8px;
  font-weight: 600;
  text-decoration: none;
}
.sidebar .logout:hover { background: #fbc02d; }

/* === Main Content === */
.main-content {
  flex: 1;
  padding: 40px;
  overflow-y: auto;
}
header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 30px;
}
header h1 {
  color: #2e7d32;
  font-size: 26px;
}
.profile-info {
  display: flex;
  align-items: center;
  gap: 15px;
}
.profile-info img {
  width: 55px;
  height: 55px;
  border-radius: 50%;
  border: 2px solid #ffeb3b;
}
.profile-info span {
  font-weight: 600;
  color: #1b5e20;
}

/* === Stats Cards === */
.stats-container {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 20px;
  margin-bottom: 40px;
}
.stat-card {
  background: #fff;
  border-radius: 16px;
  padding: 20px;
  text-align: center;
  box-shadow: 0 5px 20px rgba(0,0,0,0.1);
  transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.stat-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}
.stat-card i {
  font-size: 32px;
  color: #2e7d32;
  margin-bottom: 10px;
}
.stat-card h3 { color: #1b5e20; margin-bottom: 6px; }
.stat-card p {
  font-size: 20px;
  font-weight: 700;
  color: #2e7d32;
}

/* === Table Section === */
.section {
  background: #fff;
  padding: 25px;
  border-radius: 16px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.08);
  margin-bottom: 30px;
}
.section h3 {
  color: #2e7d32;
  margin-bottom: 20px;
  border-left: 4px solid #ffeb3b;
  padding-left: 10px;
  display: flex;
  align-items: center;
  gap: 8px;
}
.table-container table {
  width: 100%;
  border-collapse: collapse;
  font-size: 15px;
}
th, td {
  padding: 12px;
  text-align: center;
  border-bottom: 1px solid #ddd;
}
th { background-color: #2e7d32; color: white; }
tr:hover { background-color: #f9fbe7; }
img.product-img {
  width: 70px;
  height: 70px;
  object-fit: cover;
  border-radius: 10px;
  border: 2px solid #c8e6c9;
}

/* === Add Product Button === */
.add-product {
  display: inline-block;
  background: #2e7d32;
  color: white;
  padding: 10px 18px;
  border-radius: 8px;
  font-weight: 600;
  text-decoration: none;
  margin-bottom: 15px;
  transition: 0.3s;
}
.add-product:hover { background: #1b5e20; }

/* === Notification Icon === */
.notification-icon {
  position: relative;
  color: #2e7d32;
  font-size: 22px;
  text-decoration: none;
}
.badge {
  position: absolute;
  top: -8px;
  right: -10px;
  background: red;
  color: white;
  font-size: 12px;
  border-radius: 50%;
  padding: 2px 6px;
}

/* === Farmer List === */
.farmer-list {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 15px;
}
.farmer-card {
  background: #e8f5e9;
  border-radius: 10px;
  padding: 15px;
  text-align: center;
  box-shadow: 0 3px 10px rgba(0,0,0,0.05);
  transition: transform 0.3s;
}
.farmer-card:hover {
  transform: translateY(-4px);
  background: #dcedc8;
}
a.profile-link {
  color: #1b5e20;
  font-weight: 600;
  text-decoration: none;
}
a.profile-link:hover {
  color: #2e7d32;
  text-decoration: underline;
}

/* === Footer === */
footer {
  text-align: center;
  color: #555;
  margin-top: 30px;
  font-size: 14px;
}
</style>
</head>

<body>
<div class="sidebar">
  <div>
    <h2>🌾 Farmer Panel</h2>
    <ul>
      <li><a href="farmer_dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a></li>
      <li><a href="farmer_products.php"><i class="fa-solid fa-leaf"></i> My Products</a></li>
      <li><a href="#"><i class="fa-solid fa-tractor"></i> Farm Insights</a></li>
      <li><a href="#"><i class="fa-solid fa-handshake"></i> Buyer Requests</a></li>
      <li><a href="#"><i class="fa-solid fa-users"></i> Farmer Network</a></li>
    </ul>
  </div>
  <a href="logout.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
</div>

<div class="main-content">
  <header>
    <h1>Welcome, <?= htmlspecialchars($farmer_name) ?> 👨‍🌾</h1>
    <div class="profile-info">
      <a href="farmer_notifications.php" class="notification-icon">
        <i class="fa-solid fa-bell"></i>
        <?php if ($unread_count > 0): ?>
          <span class="badge"><?= $unread_count ?></span>
        <?php endif; ?>
      </a>
      <img src="https://cdn-icons-png.flaticon.com/512/679/679922.png" alt="Farmer">
      <span><?= htmlspecialchars($farmer_email) ?></span>
    </div>
  </header>

  <!-- Stats Section -->
  <div class="stats-container">
    <div class="stat-card">
      <i class="fa-solid fa-box"></i>
      <h3>Total Products</h3>
      <p><?= $products->num_rows ?></p>
    </div>
    <div class="stat-card">
      <i class="fa-solid fa-star"></i>
      <h3>Average Rating</h3>
      <p><?= $avg_rating ?></p>
    </div>
    <div class="stat-card">
      <i class="fa-solid fa-tags"></i>
      <h3>Discount Offers</h3>
      <p><?= rand(2,10) ?> Active</p>
    </div>
    <div class="stat-card">
      <i class="fa-solid fa-comments"></i>
      <h3>Forum Posts</h3>
      <p><?= $all_farmers->num_rows ?></p>
    </div>
  </div>

  <!-- My Products Section -->
  <div class="section table-container">
    <h3><i class="fa-solid fa-seedling"></i> My Products</h3>
    <a href="add_product.php" class="add-product"><i class="fa-solid fa-plus"></i> Add New Product</a>
    <?php if ($products->num_rows > 0): ?>
    <table>
      <tr>
        <th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Discount</th><th>Rating</th>
      </tr>
      <?php while($row = $products->fetch_assoc()): ?>
      <tr>
        <td><img class="product-img" src="<?= htmlspecialchars($row['image']) ?>" alt=""></td>
        <td><?= htmlspecialchars($row['name']) ?></td>
        <td><?= htmlspecialchars($row['category']) ?></td>
        <td>₹<?= htmlspecialchars($row['price']) ?></td>
        <td><?= htmlspecialchars($row['discount']) ?>%</td>
        <td><?= htmlspecialchars($row['rating']) ?></td>
      </tr>
      <?php endwhile; ?>
    </table>
    <?php else: ?>
      <p style="text-align:center; color:#777;">No products yet. <a href='add_product.php'>Add your first product!</a></p>
    <?php endif; ?>
  </div>

  <!-- Connected Farmers -->
  <div class="section">
    <h3><i class="fa-solid fa-users"></i> Connected Farmers</h3>
    <div class="farmer-list">
      <?php if ($all_farmers->num_rows > 0): ?>
        <?php while($farmer = $all_farmers->fetch_assoc()): ?>
        <div class="farmer-card">
          <a class="profile-link" href="farmer_profile.php?farmer_email=<?= urlencode($farmer['farmer_email']) ?>">
            <?= htmlspecialchars($farmer['farmer_email']) ?>
          </a>
        </div>
        <?php endwhile; ?>
      <?php else: ?>
        <p style="color:#555;">No other farmers found in the network.</p>
      <?php endif; ?>
    </div>
  </div>
  
  <footer>
    <p>© 2025 AgriMarket | Empowering Farmers through Digital Innovation 🌱</p>
  </footer>
</div>
</body>
</html>
