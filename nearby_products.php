<?php
// Returns JSON list of products near given lat/lng (within 50 km)
header('Content-Type: application/json');
require_once 'db.php';

// Read JSON POST
$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !isset($input['lat']) || !isset($input['lng'])) {
    echo json_encode(['success'=>false,'message'=>'Missing coordinates']);
    exit;
}

$lat = floatval($input['lat']);
$lng = floatval($input['lng']);
$max_km = 50; // change radius here

// Prepare Haversine distance using MySQL (safe prepared statement)
$sql = "
SELECT id, name, category, price, original_price, discount, image, farmer, latitude, longitude,
(6371 * ACOS(
  COS(RADIANS(?)) * COS(RADIANS(latitude)) * COS(RADIANS(longitude) - RADIANS(?))
  + SIN(RADIANS(?)) * SIN(RADIANS(latitude))
)) AS distance
FROM products
WHERE latitude IS NOT NULL AND longitude IS NOT NULL
HAVING distance <= ?
ORDER BY distance ASC
LIMIT 50;
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['success'=>false,'message'=>'DB prepare error']);
    exit;
}
$stmt->bind_param('dddi', $lat, $lng, $lat, $max_km);
$stmt->execute();
$res = $stmt->get_result();
$products = [];
while ($row = $res->fetch_assoc()) {
    // ensure discount calculation
    if (empty($row['discount']) && !empty($row['original_price']) && $row['price'] < $row['original_price']) {
        $row['discount'] = round((($row['original_price'] - $row['price']) / $row['original_price']) * 100);
    }
    // normalize values
    $products[] = [
        'id' => (int)$row['id'],
        'name' => $row['name'],
        'category' => $row['category'],
        'price' => (float)$row['price'],
        'original_price' => (float)$row['original_price'],
        'discount' => (int)$row['discount'],
        'image' => $row['image'],
        'farmer' => $row['farmer'],
        'latitude' => (float)$row['latitude'],
        'longitude' => (float)$row['longitude'],
        'distance' => (float)$row['distance']
    ];
}
$stmt->close();

echo json_encode(['success'=>true, 'products'=>$products]);
