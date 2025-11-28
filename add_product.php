<?php
session_start();

// ✅ Restrict Access to Farmers Only
if (!isset($_SESSION['user_email']) || $_SESSION['user_role'] !== 'farmer') {
    header("Location: ../login.php");
    exit();
}

// ✅ Database Connection
$conn = new mysqli("localhost", "root", "", "farmers_market");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ✅ Handle Product Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = floatval($_POST['price']);
    $original_price = floatval($_POST['original_price']);
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];

    // 🧮 Auto-calculate Discount
    $discount = 0;
    if ($original_price > 0 && $price < $original_price) {
        $discount = round((($original_price - $price) / $original_price) * 100);
    }

    // ✅ Get Farmer Info from Session
    $farmer = $_SESSION['user_name'];
    $farmer_email = $_SESSION['user_email'];

    // ✅ Handle Image Upload
    $target_dir = "uploads/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
    $target_file = $target_dir . basename($_FILES["image"]["name"]);
    move_uploaded_file($_FILES["image"]["tmp_name"], $target_file);

    // ✅ Insert Product into Database
    $sql = "INSERT INTO products 
    (name, category, price, original_price, discount, farmer, farmer_email, image, latitude, longitude)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssddiissdd", $name, $category, $price, $original_price, $discount, $farmer, $farmer_email, $target_file, $latitude, $longitude);

    if ($stmt->execute()) {
        echo "<script>alert('✅ Product added successfully!'); window.location.href='products.php';</script>";
    } else {
        echo "<script>alert('❌ Error: " . $stmt->error . "');</script>";
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Product - Farmer Dashboard</title>

<!-- ✅ Leaflet and Geocoder CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />

<style>
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(to right, #a8e063, #56ab2f);
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin: 0;
}
.container {
    background: white;
    padding: 35px;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
    width: 450px;
    animation: fadeIn 0.5s ease-in;
}
@keyframes fadeIn {
    from {opacity: 0; transform: translateY(20px);}
    to {opacity: 1; transform: translateY(0);}
}
h2 {
    text-align: center;
    color: #2e7d32;
    margin-bottom: 25px;
}
label {
    font-weight: bold;
}
form {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
input, select, button {
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 15px;
}
input[readonly] {
    background-color: #f3f4f6;
    cursor: not-allowed;
}
button {
    background-color: #2e7d32;
    color: white;
    border: none;
    font-weight: bold;
    cursor: pointer;
}
button:hover {
    background-color: #1b5e20;
}
#map {
    height: 300px;
    border-radius: 10px;
    border: 1px solid #ccc;
}
.location-btn {
    background-color: #388e3c;
    color: white;
    padding: 10px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}
.location-btn:hover {
    background-color: #2e7d32;
}
.info-box {
    font-size: 14px;
    color: #333;
    background-color: #f4f6f8;
    padding: 8px;
    border-radius: 6px;
    text-align: center;
}
</style>
</head>
<body>
<div class="container">
    <h2>🌾 Add New Product</h2>
    <form action="add_product.php" method="POST" enctype="multipart/form-data">
        <input type="text" name="name" placeholder="Product Name" required>
        <input type="text" name="category" placeholder="Category" required>
        <input type="number" step="0.01" name="original_price" placeholder="Original Price" required>
        <input type="number" step="0.01" name="price" placeholder="Selling Price" required>

        <!-- 👨‍🌾 Auto-Filled Farmer Info -->
        <input type="text" name="farmer" value="<?php echo $_SESSION['user_name']; ?>" readonly>
        <input type="email" name="farmer_email" value="<?php echo $_SESSION['user_email']; ?>" readonly>

        <input type="file" name="image" required>

        <!-- 🌍 Map and Location Section -->
        <label>📍 Find Your Farm Location</label>
        <div class="info-box">
            👉 Type your <b>village name</b> or <b>town name</b> below and press Enter.<br>
            You can also use “📍 Use My Location”.
        </div>
        <div id="map"></div>

        <input type="text" name="latitude" id="latitude" placeholder="Latitude" readonly required>
        <input type="text" name="longitude" id="longitude" placeholder="Longitude" readonly required>

        <button type="button" class="location-btn" onclick="getCurrentLocation()">📍 Use My Current Location</button>

        <button type="submit">✅ Add Product</button>
    </form>
</div>

<!-- ✅ Leaflet JS & Geocoder Plugin -->
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>

<script>
// 🌍 Initialize Map
let map = L.map('map').setView([20.5937, 78.9629], 5); // Center on India

// 🗺️ Add OpenStreetMap tiles
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
}).addTo(map);

let marker;

// 🔍 Add Simple Search Box (Farmers can type place name)
let geocoder = L.Control.geocoder({
    defaultMarkGeocode: false,
    placeholder: "🔎 Search your village or town..."
})
.on('markgeocode', function(e) {
    let latlng = e.geocode.center;
    map.setView(latlng, 13);
    if (marker) map.removeLayer(marker);
    marker = L.marker(latlng).addTo(map);
    document.getElementById('latitude').value = latlng.lat.toFixed(6);
    document.getElementById('longitude').value = latlng.lng.toFixed(6);
})
.addTo(map);

// 📌 Allow clicking the map to choose manually
map.on('click', function(e) {
    const { lat, lng } = e.latlng;
    if (marker) map.removeLayer(marker);
    marker = L.marker([lat, lng]).addTo(map);
    document.getElementById('latitude').value = lat.toFixed(6);
    document.getElementById('longitude').value = lng.toFixed(6);
});

// 📍 Get GPS Location
function getCurrentLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(pos => {
            const { latitude, longitude } = pos.coords;
            map.setView([latitude, longitude], 13);
            if (marker) map.removeLayer(marker);
            marker = L.marker([latitude, longitude]).addTo(map);
            document.getElementById('latitude').value = latitude.toFixed(6);
            document.getElementById('longitude').value = longitude.toFixed(6);
        }, () => {
            alert("⚠️ Unable to access your location. Please type your village name instead.");
        });
    } else {
        alert("❌ Your device does not support GPS.");
    }
}
</script>
</body>
</html>
