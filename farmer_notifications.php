<?php
session_start();
require_once 'db.php';

// Make sure user is logged in
if (empty($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

$farmer_email = mysqli_real_escape_string($conn, $_SESSION['user_email']);

// Fetch unseen notifications
$sql = "SELECT * FROM notifications WHERE farmer_email = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $farmer_email);
$stmt->execute();
$result = $stmt->get_result();

echo '<div class="notification-container">';
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $seenClass = $row['seen'] ? 'seen' : '';
        echo '
        <div class="notification-card ' . $seenClass . '" data-id="' . $row['id'] . '">
            <div class="notification-icon">🔔</div>
            <div class="notification-content">
                <p class="notification-message">' . htmlspecialchars($row['message']) . '</p>
                <p class="notification-address">📍 ' . htmlspecialchars($row['address']) . '</p>
                <span class="notification-time">' . date("d M Y, H:i", strtotime($row['created_at'])) . '</span>
            </div>
        </div>';
    }
} else {
    echo '<p class="no-notifications">No notifications.</p>';
}
echo '</div>';

$stmt->close();
$conn->close();
?>


<style>
.notification-container {
    width: 95%;
    max-width: 700px;
    margin: 30px auto;
    display: flex;
    flex-direction: column;
    gap: 20px;
    font-family: 'Poppins', sans-serif;
}

.notification-card {
    display: flex;
    align-items: flex-start;
    background: #ffffff;
    border-left: 6px solid #4caf50;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    cursor: pointer;
    transition: transform 0.3s, box-shadow 0.3s, border-left-color 0.3s;
}

.notification-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    border-left-color: #388e3c;
}

.notification-card.seen {
    opacity: 0.6;
}

.notification-icon {
    font-size: 28px;
    margin-right: 18px;
    flex-shrink: 0;
    color: #4caf50;
}

.notification-content {
    flex: 1;
}

.notification-message {
    margin: 0 0 6px 0;
    font-weight: 600;
    font-size: 16px;
    color: #2e7d32;
}

.notification-address {
    margin: 0 0 6px 0;
    font-size: 14px;
    color: #555;
    display: flex;
    align-items: center;
    gap: 5px;
}

.notification-time {
    font-size: 12px;
    color: #999;
}

.no-notifications {
    text-align: center;
    color: #777;
    font-size: 16px;
    padding: 40px 0;
    background: #f9f9f9;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

</style>
