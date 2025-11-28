<?php
require_once 'db.php';
session_start();

// Check login
if (!isset($_SESSION['user_email']) || $_SESSION['user_role'] !== 'farmer') {
    header("Location: login.php");
    exit();
}

$farmer_email = $_SESSION['user_email'];

// --- Handle new post ---
if (isset($_POST['new_post'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];

    $stmt = $conn->prepare("INSERT INTO farmer_posts (farmer_email, title, description) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $farmer_email, $title, $description);
    $stmt->execute();
    $stmt->close();
}

// --- Handle new comment ---
if (isset($_POST['new_comment'])) {
    $post_id = $_POST['post_id'];
    $comment = $_POST['comment'];

    $stmt = $conn->prepare("INSERT INTO farmer_comments (post_id, commenter_email, comment) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $post_id, $farmer_email, $comment);
    $stmt->execute();
    $stmt->close();
}

// --- Fetch all posts ---
$posts = $conn->query("SELECT * FROM farmer_posts ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Farmer Community Platform</title>
<style>
body { font-family: Arial; background: #f0f4f7; padding: 20px; }
.container { max-width: 900px; margin: auto; background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
h2 { color: #2c3e50; text-align: center; }
.post-form textarea, .post-form input { width: 100%; padding: 10px; margin: 8px 0; border-radius: 5px; border: 1px solid #ccc; }
button { background: #27ae60; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; }
button:hover { background: #219150; }
.post { border: 1px solid #ddd; border-radius: 8px; padding: 15px; margin-top: 20px; }
.post h3 { color: #2e7d32; }
.comment { background: #f9f9f9; margin: 10px 0; padding: 10px; border-radius: 5px; }
.comment-form textarea { width: 100%; margin-top: 10px; }
</style>
</head>
<body>

<div class="container">
    <h2>🌾 Farmer Discussion Forum</h2>
    <p>Welcome, <b><?= htmlspecialchars($farmer_email) ?></b>!</p>

    <!-- Post Form -->
    <div class="post-form">
        <form method="POST">
            <input type="text" name="title" placeholder="Enter problem title" required>
            <textarea name="description" rows="3" placeholder="Describe your problem..." required></textarea>
            <button type="submit" name="new_post">Post</button>
        </form>
    </div>

    <hr>

    <!-- Posts -->
    <?php while ($post = $posts->fetch_assoc()): ?>
    <div class="post">
        <h3><?= htmlspecialchars($post['title']) ?></h3>
        <p><?= nl2br(htmlspecialchars($post['description'])) ?></p>
        <small>Posted by: <?= htmlspecialchars($post['farmer_email']) ?> on <?= $post['created_at'] ?></small>

        <!-- Fetch comments for this post -->
        <?php
        $post_id = $post['id'];
        $comments = $conn->prepare("SELECT * FROM farmer_comments WHERE post_id = ? ORDER BY created_at ASC");
        $comments->bind_param("i", $post_id);
        $comments->execute();
        $comment_result = $comments->get_result();
        ?>
        
        <div class="comments">
            <h4>Comments:</h4>
            <?php if ($comment_result->num_rows > 0): ?>
                <?php while ($c = $comment_result->fetch_assoc()): ?>
                    <div class="comment">
                        <strong><?= htmlspecialchars($c['commenter_email']) ?>:</strong> 
                        <?= nl2br(htmlspecialchars($c['comment'])) ?>
                        <br><small><?= $c['created_at'] ?></small>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p><em>No comments yet.</em></p>
            <?php endif; ?>
        </div>

        <!-- Add comment form -->
        <div class="comment-form">
            <form method="POST">
                <input type="hidden" name="post_id" value="<?= $post_id ?>">
                <textarea name="comment" rows="2" placeholder="Add your suggestion..." required></textarea>
                <button type="submit" name="new_comment">Reply</button>
            </form>
        </div>
    </div>
    <?php endwhile; ?>
</div>

</body>
</html>
