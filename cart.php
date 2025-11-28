<?php
session_start();

// Initialize cart array
if(!isset($_SESSION['cart'])){
    $_SESSION['cart'] = [];
}

// Add product to cart if POST received
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])){
    $id = $_POST['id'];
    $name = $_POST['name'];
    $price = $_POST['price'];

    if(isset($_SESSION['cart'][$id])){
        $_SESSION['cart'][$id]['qty'] += 1;
    } else {
        $_SESSION['cart'][$id] = ['name'=>$name,'price'=>$price,'qty'=>1];
    }
    // Redirect to cart page to avoid form resubmission
    header("Location: cart.php");
    exit;
}

// Calculate total
$total = 0;
foreach($_SESSION['cart'] as $item){
    $total += $item['price'] * $item['qty'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Your Cart</title>
<style>
body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#f4f6f8; padding:40px 20px; color:#333; }
h2 { text-align:center; color:#27ae60; margin-bottom:30px; font-size:36px; }
.cart-container { max-width:900px; margin:auto; background:#fff; padding:20px; border-radius:12px; box-shadow:0 8px 20px rgba(0,0,0,0.1); }
.cart-item { display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #eee; padding:15px 0; }
.cart-item:last-child { border-bottom:none; }
.cart-item p { margin:0; font-size:16px; flex:1; }
.qty-input { width:50px; padding:5px; text-align:center; border-radius:5px; border:1px solid #ccc; }
.remove-btn, .update-btn, .checkout-btn, .return-btn { border:none; border-radius:6px; padding:8px 12px; font-weight:bold; cursor:pointer; margin-left:10px; }
.remove-btn { background:#e74c3c; color:#fff; }
.remove-btn:hover { background:#c0392b; }
.update-btn { background:#2980b9; color:#fff; margin-top:20px; }
.update-btn:hover { background:#3498db; }
.checkout-btn { background:#27ae60; color:#fff; margin-top:20px; float:right; }
.checkout-btn:hover { background:#2ecc71; }
.return-btn { background:#f39c12; color:#fff; margin-top:20px; float:left; text-decoration:none; padding:10px 15px; }
.return-btn:hover { background:#e67e22; }
.total { font-size:22px; font-weight:bold; margin-top:20px; text-align:right; }
.empty-cart { text-align:center; font-size:20px; color:#888; margin:50px 0; }
@media(max-width:600px){ .cart-item{flex-direction:column; align-items:flex-start;} .total{text-align:left;} }
</style>
</head>
<body>

<h2>Your Cart</h2>

<div class="cart-container">
<?php if(!empty($_SESSION['cart'])){ ?>
<form method="POST" action="cart.php">
    <?php foreach($_SESSION['cart'] as $id=>$item){ ?>
    <div class="cart-item">
        <p><strong><?= htmlspecialchars($item['name']) ?></strong></p>
        <p>₹<?= number_format($item['price'],2) ?></p>
        <p>Qty: <input type="number" class="qty-input" name="qty[<?= $id ?>]" value="<?= $item['qty'] ?>" min="0"></p>
        <button type="submit" name="remove" value="<?= $id ?>" class="remove-btn">Remove</button>
    </div>
    <?php } ?>
    <div class="total">Total: ₹<?= number_format($total,2) ?></div>
    <button type="submit" name="update" class="update-btn">Update Cart</button>
    <button type="button" class="checkout-btn" onclick="alert('Proceed to checkout')">Checkout</button>
    <a href="products.php" class="return-btn">← Return to Products</a>
</form>
<?php }else{ ?>
<p class="empty-cart">Your cart is empty.</p>
<a href="products.php" class="return-btn">← Return to Products</a>
<?php } ?>
</div>

</body>
</html>
