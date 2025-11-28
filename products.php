<?php
session_start();
require_once 'db.php';

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle Add to Cart (AJAX or normal)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['action']) && $_POST['action'] === 'add_cart') {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $price = floatval($_POST['price']);
    $image = $_POST['image'] ?? 'placeholder.png';
    $category = $_POST['category'] ?? '';
    $farmer = $_POST['farmer'] ?? '';
    $original_price = floatval($_POST['original_price'] ?? 0);
    $discount = intval($_POST['discount'] ?? 0);

    if ($original_price > 0 && $price < $original_price) {
        $discount = round((($original_price - $price) / $original_price) * 100);
    }

    if (!isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id] = [
            'name' => $name,
            'price' => $price,
            'qty' => 1,
            'image' => $image,
            'category' => $category,
            'farmer' => $farmer,
            'discount' => $discount,
            'original_price' => $original_price
        ];
    } else {
        $_SESSION['cart'][$id]['qty'] += 1;
    }

    if (isset($_POST['ajax'])) {
        echo json_encode(['success' => true, 'cartCount' => count($_SESSION['cart'])]);
        exit;
    }
}

// ✅ Fetch all products (include farmer column)
$stmt = $conn->prepare("SELECT id, name, category, price, original_price, discount, image, farmer, IFNULL(rating, 0) AS rating FROM products ORDER BY id DESC");
$stmt->execute();
$result = $stmt->get_result();

$all_products = [];
while ($r = $result->fetch_assoc()) {
    if (empty($r['discount']) && !empty($r['original_price']) && $r['price'] < $r['original_price']) {
        $r['discount'] = round((($r['original_price'] - $r['price']) / $r['original_price']) * 100);
    }
    $all_products[] = $r;
}
$stmt->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>FreshFarm Market</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />
<style>
:root {
  --green: #2e7d32;
  --accent: #43a047;
  --orange: #ff9800;
  --light-green: #e8f5e9;
  --white: #fff;
  --shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
}

* { box-sizing: border-box; font-family: 'Poppins', sans-serif; }
body { background: linear-gradient(135deg, #f1fff4, #e8f5e9); margin: 0; padding: 18px; }

.topbar {
  display: flex; justify-content: space-between; align-items: center;
  background: var(--green); color: #fff; padding: 14px 20px;
  border-radius: 12px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.topbar h1 { margin: 0; font-size: 22px; letter-spacing: 0.5px; }
.cart-count-badge { background: #e53935; color: #fff; border-radius: 50%; padding: 4px 8px; margin-left: 8px; font-weight: 600; }

.container { max-width: 1200px; margin: 0 auto; }
.section-title { color: var(--green); text-align: center; margin: 20px 0; font-weight: 700; font-size: 24px; }

/* Product Grid */
.products-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 24px;
  padding: 15px;
  justify-items: center;
}

/* Product Card */
.card {
  background: var(--white); border-radius: 18px;
  overflow: hidden; box-shadow: var(--shadow);
  transition: all 0.3s ease; display: flex; flex-direction: column;
  width: 100%; max-width: 280px; cursor: pointer;
}

.card img { width: 100%; height: 200px; object-fit: cover; }

.card-body { padding: 16px; display: flex; flex-direction: column; flex: 1; }

/* Mobile */
@media (max-width: 600px) {
  .products-grid { grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 18px; }
  .card img { height: 160px; }
}

.card-body h4 { margin: 0 0 6px 0; color: var(--green); font-weight: 700; }
.card-body p { margin: 0; color: #555; font-size: 14px; }

.price-row { margin-top: auto; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.price { font-weight: 700; color: var(--orange); font-size: 18px; }
.small { font-size: 13px; color: #777; }

/* Buttons */
button { cursor: pointer; transition: all 0.3s ease; border: none; font-weight: 600; }
.btn-primary {
  background: var(--green); color: #fff; border-radius: 10px; padding: 10px 14px;
  font-size: 15px; box-shadow: 0 4px 8px rgba(46, 125, 50, 0.25);
}
.btn-primary:hover { background: #1b5e20; transform: translateY(-2px); }

.btn-ghost {
  background: var(--light-green); color: var(--green);
  border-radius: 10px; padding: 10px 14px; font-size: 15px;
  border: 2px solid var(--green);
}
.btn-ghost:hover { background: var(--green); color: #fff; }

.controls { display: flex; gap: 12px; justify-content: center; margin: 18px 0; }
.controls button { background: var(--accent); color: #fff; padding: 12px 18px; border-radius: 10px; font-weight: 600; font-size: 15px; box-shadow: var(--shadow); }
.controls button.secondary { background: #1b5e20; }
.controls button:hover { transform: translateY(-3px); }

.empty-note { text-align: center; color: #666; padding: 18px; font-size: 16px; }

/* Map Modal */
#mapModal {
  position: fixed; inset: 0; background: rgba(0, 0, 0, 0.6);
  display: none; align-items: center; justify-content: center; z-index: 9999;
}
.modal-content {
  width: 95%; max-width: 900px; background: #fff;
  border-radius: 16px; overflow: hidden; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
}
.modal-header {
  display: flex; justify-content: space-between; align-items: center;
  padding: 14px 18px; background: var(--green); color: #fff;
}
.modal-body { padding: 0; display: flex; flex-direction: column; gap: 8px; }
#map { height: 480px; width: 100%; border-bottom: 1px solid #ddd; }
.place-actions { display: flex; gap: 10px; padding: 12px; justify-content: flex-end; background: #f7f7f7; }
</style>
</head>

<body>
<div class="topbar">
  <h1>🌾 FreshFarm Market</h1>
  <div><a href="cart.php" style="color:#fff;text-decoration:none">🛒 Cart <span class="cart-count-badge"><?= count($_SESSION['cart']) ?></span></a></div>
</div>

<div class="container">
  <div class="controls">
    <button id="openMapBtn">📍 Set Location (Find Nearby Products)</button>
    <button class="secondary" id="clearNearbyBtn">🔁 Clear Nearby</button>
  </div>

  <div id="nearbySection" style="display:none">
    <h3 class="section-title">Products Near You</h3>
    <div id="nearbyProducts" class="products-grid"></div>
  </div>

  <h3 class="section-title">All Products</h3>
  <div class="products-grid" id="allProducts">
    <?php foreach($all_products as $p): ?>
  <div class="card">
    <img src="<?= htmlspecialchars($p['image']) ?>" alt="">
    <div class="card-body">
      <h4><?= htmlspecialchars($p['name']) ?></h4>
      <p class="small">👨‍🌾 <?= htmlspecialchars($p['farmer']) ?> • <?= htmlspecialchars($p['category']) ?></p>
      <div class="price-row">
        <div class="price">₹<?= htmlspecialchars($p['price']) ?></div>
        <div>
          <?php if(!empty($p['discount'])): ?>
            <span class="small" style="color:#e53935"><?= $p['discount'] ?>% OFF</span>
          <?php endif; ?>
        </div>
      </div>
      <div style="margin-top:10px;display:flex;gap:8px">
        <button class="btn-primary" onclick="location.href='buy_now.php?id=<?= $p['id'] ?>'">Buy Now</button>
        <button class="btn-ghost" style="flex:1" onclick='addToCartAjax(
          <?= $p['id'] ?>,
          <?= json_encode($p['name']) ?>,
          <?= $p['price'] ?>,
          <?= json_encode($p['image']) ?>,
          <?= json_encode($p['category']) ?>,
          <?= json_encode($p['farmer']) ?>,
          <?= $p['discount'] ?? 0 ?>,
          <?= $p['original_price'] ?? 0 ?>
        )'>Add</button>
      </div>
    </div>
  </div>
<?php endforeach; ?>

  </div>
</div>

<!-- Map Modal -->
<div id="mapModal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Set Your Location</h3>
      <button id="closeMap" style="background:none;border:none;font-size:20px;cursor:pointer">✕</button>
    </div>
    <div class="modal-body">
      <div id="map"></div>
      <div class="place-actions">
        <button id="useGps" class="btn-ghost">📡 Use My Location</button>
        <button id="useLocation" class="btn-primary">✅ Use this location</button>
      </div>
    </div>
  </div>
</div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
<script>
const openMapBtn = document.getElementById('openMapBtn');
const mapModal = document.getElementById('mapModal');
const closeMap = document.getElementById('closeMap');
const useLocationBtn = document.getElementById('useLocation');
const useGpsBtn = document.getElementById('useGps');
const nearbySection = document.getElementById('nearbySection');
const nearbyProductsDiv = document.getElementById('nearbyProducts');
const clearNearbyBtn = document.getElementById('clearNearbyBtn');

let map, marker, geocoderControl;
let chosenLat = null, chosenLng = null;

openMapBtn.addEventListener('click', () => {
  mapModal.style.display = 'flex';
  setTimeout(initMap, 50);
});
closeMap.addEventListener('click', () => mapModal.style.display = 'none');
clearNearbyBtn.addEventListener('click', () => {
  nearbySection.style.display = 'none';
  nearbyProductsDiv.innerHTML = '';
});

function initMap(){
  if (map) { map.invalidateSize(); return; }
  map = L.map('map').setView([20.5937,78.9629],5);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19}).addTo(map);
  geocoderControl = L.Control.geocoder({ defaultMarkGeocode: false, placeholder: "Search village or town..." }).addTo(map);
  geocoderControl.on('markgeocode', e => { const latlng = e.geocode.center; placeMarker(latlng.lat, latlng.lng); map.setView(latlng, 13); });
  map.on('click', e => placeMarker(e.latlng.lat, e.latlng.lng));
}

function placeMarker(lat, lng){
  chosenLat = lat; chosenLng = lng;
  if (marker) map.removeLayer(marker);
  marker = L.marker([lat,lng]).addTo(map);
}

useGpsBtn.addEventListener('click', () => {
  if (!navigator.geolocation) return alert('GPS not supported.');
  navigator.geolocation.getCurrentPosition(pos => {
    placeMarker(pos.coords.latitude, pos.coords.longitude);
    map.setView([pos.coords.latitude, pos.coords.longitude], 13);
  }, () => alert('Unable to access location.'));
});

useLocationBtn.addEventListener('click', () => {
  if (!chosenLat || !chosenLng) return alert('Please choose a location.');
  fetch('nearby_products.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({lat: chosenLat, lng: chosenLng})
  })
  .then(r => r.json())
  .then(data => {
    if (!data.success) return alert(data.message || 'Error loading nearby products.');
    renderNearby(data.products);
    mapModal.style.display = 'none';
  })
  .catch(err => alert('Server error fetching nearby products.'));
});

function renderNearby(list){
  nearbyProductsDiv.innerHTML = '';
  if (!list || list.length === 0) {
    nearbyProductsDiv.innerHTML = '<div class="empty-note">🚫 No nearby products found within 50 km.</div>';
    nearbySection.style.display = 'block';
    return;
  }
  list.forEach(p => {
    const card = document.createElement('div');
    card.className = 'card';
    card.innerHTML = `
      <img src="${escapeHtml(p.image)}" alt="">
      <div class="card-body">
        <h4>${escapeHtml(p.name)}</h4>
        <p class="small">👨‍🌾 ${escapeHtml(p.farmer)} • ${escapeHtml(p.category)}</p>
        <div class="price-row">
          <div class="price">₹${p.price}</div>
          <div><span class="small">${p.distance.toFixed(1)} km away</span></div>
        </div>
        <div style="margin-top:10px;display:flex;gap:8px">
          <button class="btn-primary" style="flex:1" onclick="buyNow(${p.id})">Buy Now</button>
          <button class="btn-ghost" style="flex:1"
            onclick='addToCartAjax(${p.id}, ${JSON.stringify(p.name)}, ${p.price}, ${JSON.stringify(p.image)}, ${JSON.stringify(p.category)}, ${JSON.stringify(p.farmer)}, ${p.discount || 0}, ${p.original_price || 0})'>Add</button>
        </div>
      </div>`;
    nearbyProductsDiv.appendChild(card);
  });
  nearbySection.style.display = 'block';
}

function addToCartAjax(id,name,price,image,category,farmer,discount,original_price){
  const form = new FormData();
  form.append('action','add_cart');
  form.append('id', id);
  form.append('name', name);
  form.append('price', price);
  form.append('image', image);
  form.append('category', category);
  form.append('farmer', farmer);
  form.append('discount', discount);
  form.append('original_price', original_price);
  form.append('ajax', 1);
  fetch(location.href, {method:'POST', body: form})
    .then(r=>r.json())
    .then(res=>{
      if (res.success) {
        document.querySelector('.cart-count-badge').innerText = res.cartCount;
        alert('✅ Added to cart');
      } else alert('Could not add to cart');
    }).catch(()=>alert('Server error'));
}

function buyNow(id){ location.href = 'buy_now.php?id='+id; }
function escapeHtml(s){ return (s||'').replace(/[&<>"']/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
</script>
</body>
</html>
