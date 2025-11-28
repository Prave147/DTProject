<?php
session_start();
require_once 'db.php';

// Check product ID
if (!isset($_GET['id'])) {
    die("❌ Product ID missing.");
}

$product_id = $_GET['id'];

// Fetch product details
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("❌ Product not found.");
}

$product = $result->fetch_assoc();
$stmt->close();

// Farmer details
$farmer_name = $product['farmer'];
$farmer_email = $product['farmer_email'];
$farmer_phone = $product['farmer_phone'] ?? 'N/A';       // Assuming column exists
$farmer_address = $product['farmer_address'] ?? 'N/A';   // Assuming column exists

$msg = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $customer_name = trim($_POST['customer_name']);
    $customer_email = trim($_POST['customer_email']);
    $quantity = max(1, (int)$_POST['quantity']); // minimum 1
    $total = $quantity * $product['price'];

    // Insert order into DB
    $stmt = $conn->prepare("INSERT INTO orders (product_id, customer_name, customer_email, quantity, total) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issid", $product_id, $customer_name, $customer_email, $quantity, $total);
    $stmt->execute();
    $stmt->close();

    // Insert in-app notification for farmer
    $notif_msg = "You have received a new order for '{$product['name']}' from $customer_name (Qty: $quantity, Total: ₹$total).";
    $stmt = $conn->prepare("INSERT INTO notifications (farmer_email, message) VALUES (?, ?)");
    $stmt->bind_param("ss", $farmer_email, $notif_msg);
    $stmt->execute();
    $stmt->close();

    $msg = "✅ Order placed successfully! Farmer notified in-app.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Buy Now - <?php echo htmlspecialchars($product['name']); ?></title>
<style>
body { font-family: 'Poppins', sans-serif; background: #f5fff5; margin: 0; }
.container { width: 50%; margin: 50px auto; background: white; border-radius: 10px; padding: 25px; box-shadow: 0 4px 10px rgba(0,0,0,0.2); }
h2 { color: #2e7d32; text-align: center; }
img { display: block; width: 180px; height: 150px; object-fit: cover; margin: 0 auto; border-radius: 10px; }
form { display: flex; flex-direction: column; gap: 10px; }
input, button { padding: 10px; font-size: 15px; border-radius: 6px; border: 1px solid #ccc; }
button { background: #2e7d32; color: white; cursor: pointer; border: none; }
button:hover { background: #1b5e20; }
.msg { text-align: center; color: green; font-weight: 600; margin-top: 10px; }
.farmer-info { background: #e8f5e9; padding: 10px 15px; border-radius: 8px; margin-bottom: 15px; color: #1b5e20; }
.farmer-info p { margin: 5px 0; font-weight: 500; }
</style>
</head>
<body>
<div class="container">
    <h2>🛒 Confirm Your Order</h2>
    <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="Product Image">
    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
    <p><b>Price:</b> ₹<?php echo htmlspecialchars($product['price']); ?></p>

    <!-- Farmer Info -->
    <div class="farmer-info">
        <p>👨‍🌾 <b>Farmer:</b> <?php echo htmlspecialchars($farmer_name); ?></p>
        <p>📍 <b>Address:</b> <?php echo htmlspecialchars($farmer_address); ?></p>
        <p>📞 <b>Phone:</b> <?php echo htmlspecialchars($farmer_phone); ?></p>
    </div>

    <form method="POST">
        <label>👤 Your Name:</label>
        <input type="text" name="customer_name" required>

        <label>📧 Your Email:</label>
        <input type="email" name="customer_email" required>

        <label>📦 Quantity:</label>
        <input type="number" name="quantity" value="1" min="1" required>

        <button type="submit">✅ Confirm & Buy Now</button>
    </form>

    <?php if ($msg): ?>
        <p class="msg"><?php echo $msg; ?></p>
    <?php endif; ?>
</div>
</body>
</html>
