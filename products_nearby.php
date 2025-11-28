<?php
session_start();
require_once 'db.php';

// Fetch all products with valid coordinates
$stmt = $conn->prepare("SELECT id, name, category, price, image, farmer, latitude, longitude FROM products WHERE latitude IS NOT NULL AND longitude IS NOT NULL");
$stmt->execute();
$result = $stmt->get_result();
$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>🌾 Nearby Farmers - Easy Map</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css">
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: #f4fff4;
    margin: 0;
}
.header {
    background: #2e7d32;
    color: white;
    padding: 15px;
    text-align: center;
    font-size: 22px;
    font-weight: 600;
}
.controls {
    text-align: center;
    margin: 10px 0;
}
button {
    background: #388e3c;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 6px;
    cursor: pointer;
    margin: 5px;
    font-size: 15px;
}
button:hover {
    background: #2e7d32;
}
#map {
    height: 550px;
    width: 90%;
    margin: 10px auto;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.2);
}
</style>
</head>
<body>

<div class="header">🌾 Find Nearby Farmers (Easy Map)</div>
<div class="controls">
    <button onclick="getMyLocation()">📍 Use My Location</button>
    <button onclick="resetMap()">🔁 Reset Map</button>
</div>

<div id="map"></div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
<script>
let map = L.map('map').setView([20.5937, 78.9629], 5);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
}).addTo(map);

let geocoder = L.Control.geocoder({
    defaultMarkGeocode: false,
    placeholder: "🔍 Search your village or town..."
}).addTo(map);

let userMarker;
let nearbyLayer = L.layerGroup().addTo(map);
let products = <?php echo json_encode($products); ?>;

// 📍 When user selects a searched location
geocoder.on('markgeocode', function(e) {
    const latlng = e.geocode.center;
    setUserLocation(latlng.lat, latlng.lng);
    map.setView(latlng, 13);
});

// 🧭 Get user’s GPS location
function getMyLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(pos => {
            setUserLocation(pos.coords.latitude, pos.coords.longitude);
            map.setView([pos.coords.latitude, pos.coords.longitude], 13);
        }, () => {
            alert("⚠️ Could not find your location. Try searching manually.");
        });
    } else {
        alert("❌ GPS not supported in this browser.");
    }
}

// 📍 Set or update the user marker
function setUserLocation(lat, lng) {
    if (userMarker) map.removeLayer(userMarker);
    userMarker = L.marker([lat, lng], { title: "You are here" }).addTo(map);
    showNearbyFarmers(lat, lng);
}

// 📏 Haversine formula
function getDistance(lat1, lon1, lat2, lon2) {
    const R = 6371; // km
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat/2)**2 +
              Math.cos(lat1*Math.PI/180) * Math.cos(lat2*Math.PI/180) *
              Math.sin(dLon/2)**2;
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

// 🚜 Show nearby farmers (within 20 km)
function showNearbyFarmers(userLat, userLng) {
    nearbyLayer.clearLayers();
    let found = false;

    products.forEach(p => {
        const distance = getDistance(userLat, userLng, p.latitude, p.longitude);
        if (distance <= 20) {
            found = true;
            const popup = `
                <div style="text-align:center;">
                    <img src="${p.image}" style="width:100px;height:80px;border-radius:8px;object-fit:cover;"><br>
                    <b>${p.name}</b><br>
                    👨‍🌾 Farmer: ${p.farmer}<br>
                    💰 ₹${p.price}<br>
                    📍 ${distance.toFixed(1)} km away
                </div>`;
            L.marker([p.latitude, p.longitude]).bindPopup(popup).addTo(nearbyLayer);
        }
    });

    if (!found) {
        alert("🚫 No farmers found within 20 km. Try another location.");
    }
}

// 🔁 Reset map
function resetMap() {
    map.setView([20.5937, 78.9629], 5);
    nearbyLayer.clearLayers();
    if (userMarker) map.removeLayer(userMarker);
}
</script>

</body>
</html>
