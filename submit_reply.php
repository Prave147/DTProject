<?php
require_once 'db.php';
session_start();

if (!isset($_SESSION['user_email'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_id = $_POST['post_id'];
    $reply_text = trim($_POST['reply_text']);
    $farmer_email = $_SESSION['user_email'];

    if ($reply_text) {
        $stmt = $conn->prepare("INSERT INTO forum_replies (post_id, farmer_email, reply_text) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $post_id, $farmer_email, $reply_text);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit();
}
?>
