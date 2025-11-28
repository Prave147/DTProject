<?php
require_once 'db.php';
session_start();

if (!isset($_SESSION['user_email']) || $_SESSION['user_role'] !== 'farmer') {
    header("Location: ../login.php");
    exit();
}

$farmer_email = $_SESSION['user_email'];
$farmer_name = $_SESSION['user_name'];
$profile_email = isset($_GET['profile_email']) ? $_GET['profile_email'] : $farmer_email;

// Add Post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_post'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    if ($title && $description) {
        $stmt = $conn->prepare("INSERT INTO forum_posts (farmer_email, title, description, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("sss", $farmer_email, $title, $description);
        $stmt->execute();
        $stmt->close();
        header("Location: farmer_profile.php?profile_email=" . urlencode($profile_email));
        exit();
    }
}

// Add Reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_reply'])) {
    $post_id = intval($_POST['post_id']);
    $reply_text = trim($_POST['reply_text']);
    if ($reply_text) {
        $stmt = $conn->prepare("INSERT INTO forum_replies (post_id, farmer_email, reply_text, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iss", $post_id, $farmer_email, $reply_text);
        $stmt->execute();
        $stmt->close();
        header("Location: farmer_profile.php?profile_email=" . urlencode($profile_email));
        exit();
    }
}

// Fetch posts
$stmt = $conn->prepare("SELECT * FROM forum_posts WHERE farmer_email=? ORDER BY created_at DESC");
$stmt->bind_param("s", $profile_email);
$stmt->execute();
$profile_posts = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Farmer Forum - Profile</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{
  font-family:'Poppins',sans-serif;
  background:linear-gradient(135deg,#edf7ee,#e8f5e9);
  color:#333;
  overflow-x:hidden;
}
header{
  background:linear-gradient(135deg,#388e3c,#66bb6a);
  color:white;
  text-align:center;
  padding:60px 20px;
  box-shadow:0 4px 15px rgba(0,0,0,0.15);
  animation:slideDown 1s ease;
}
header h1{
  font-size:36px;
  font-weight:700;
  letter-spacing:1px;
}
header p{margin-top:10px;font-size:16px;}
.container{
  max-width:950px;
  margin:40px auto;
  background:rgba(255,255,255,0.95);
  border-radius:20px;
  padding:35px;
  box-shadow:0 8px 30px rgba(0,0,0,0.1);
  animation:fadeIn 1.2s ease;
}
h2{
  color:#2e7d32;
  text-align:center;
  margin-bottom:20px;
  font-size:28px;
}
.section{
  background:#ffffff;
  padding:20px;
  border-radius:16px;
  margin-top:25px;
  box-shadow:0 5px 20px rgba(0,0,0,0.08);
  transition:transform 0.3s ease, box-shadow 0.3s ease;
  animation:fadeUp 0.8s ease;
}
.section:hover{
  transform:translateY(-5px);
  box-shadow:0 8px 25px rgba(0,0,0,0.15);
}
form input,form textarea{
  width:100%;
  padding:12px;
  margin-top:8px;
  border-radius:10px;
  border:1px solid #a5d6a7;
  font-size:15px;
  resize:none;
  background:#f9fff9;
}
form button{
  background:#43a047;
  color:white;
  padding:12px 22px;
  border:none;
  border-radius:10px;
  cursor:pointer;
  font-weight:600;
  transition:0.3s;
  margin-top:10px;
}
form button:hover{background:#2e7d32;transform:scale(1.05);}
.forum-post{
  border:1px solid #c8e6c9;
  border-radius:16px;
  padding:20px;
  background:#f8fff8;
  margin-top:20px;
  animation:fadeUp 1s ease;
}
.forum-post h3{color:#1b5e20;margin-bottom:10px;font-size:20px;}
.forum-post small{color:#777;}
.reply-box{
  margin-top:15px;
  background:#f1f8e9;
  padding:15px;
  border-radius:10px;
}
.reply{
  background:#ffffff;
  margin-top:8px;
  padding:10px;
  border-radius:8px;
  box-shadow:0 2px 6px rgba(0,0,0,0.05);
  animation:fadeIn 0.8s ease;
}
.reply strong{color:#1b5e20;}
.show-btn, .action-btn{
  border:none;
  border-radius:6px;
  padding:6px 12px;
  cursor:pointer;
  font-size:14px;
  font-weight:600;
  transition:0.3s;
  margin-top:8px;
}
.show-btn{background:#a5d6a7;color:#1b5e20;}
.show-btn:hover{background:#81c784;transform:scale(1.05);}
.action-btn{background:#ef5350;color:white;}
.action-btn:hover{background:#d32f2f;transform:scale(1.05);}
a.back-btn{
  display:inline-block;
  margin-top:30px;
  background:#2e7d32;
  color:white;
  padding:12px 22px;
  border-radius:10px;
  text-decoration:none;
  font-weight:600;
  transition:0.3s;
}
a.back-btn:hover{background:#1b5e20;transform:scale(1.05);}
footer{
  text-align:center;
  margin-top:50px;
  color:#555;
  font-size:15px;
  padding:20px;
}

/* 🌟 Animations */
@keyframes fadeIn{
  from{opacity:0;transform:translateY(15px);}
  to{opacity:1;transform:translateY(0);}
}
@keyframes fadeUp{
  from{opacity:0;transform:translateY(30px);}
  to{opacity:1;transform:translateY(0);}
}
@keyframes slideDown{
  from{opacity:0;transform:translateY(-40px);}
  to{opacity:1;transform:translateY(0);}
}
</style>

<script>
function toggleReplyForm(id){
  const form=document.getElementById('reply-form-'+id);
  form.style.display=(form.style.display==='block')?'none':'block';
}
</script>
</head>
<body>

<header>
  <h1>🌾 Farmer Discussion Hub</h1>
  <p>Welcome, <?= htmlspecialchars($farmer_name) ?> (<?= htmlspecialchars($farmer_email) ?>)</p>
</header>

<div class="container">
<h2><i class="fa-solid fa-user"></i> Profile: <?= htmlspecialchars($profile_email) ?></h2>

<?php if(trim($profile_email) === trim($farmer_email)): ?>
<div class="section">
<h3>🪴 Share a New Farming Problem</h3>
<form method="POST">
<input type="hidden" name="new_post" value="1">
<input type="text" name="title" placeholder="Enter your problem title..." required>
<textarea name="description" rows="4" placeholder="Describe your issue clearly..." required></textarea>
<button type="submit"><i class="fa-solid fa-paper-plane"></i> Post Problem</button>
</form>
</div>
<?php endif; ?>

<?php while($post=$profile_posts->fetch_assoc()): ?>
<div class="section forum-post">
<h3><i class="fa-solid fa-seedling"></i> <?= htmlspecialchars($post['title']) ?></h3>
<p><?= nl2br(htmlspecialchars($post['description'])) ?></p>
<small><i class="fa-regular fa-clock"></i> <?= htmlspecialchars($post['created_at']) ?></small>

<div class="reply-box">
<h4>💬 Replies</h4>
<?php
$stmt=$conn->prepare("SELECT * FROM forum_replies WHERE post_id=? ORDER BY created_at ASC");
$stmt->bind_param("i",$post['id']);
$stmt->execute();
$replies=$stmt->get_result();
while($reply=$replies->fetch_assoc()):
?>
<div class="reply">
<strong><?= htmlspecialchars($reply['farmer_email']) ?>:</strong> <?= nl2br(htmlspecialchars($reply['reply_text'])) ?><br>
<small>🕒 <?= htmlspecialchars($reply['created_at']) ?></small>
</div>
<?php endwhile; ?>
<button class="show-btn" onclick="toggleReplyForm(<?= $post['id'] ?>)">💬 Add Reply</button>
<form id="reply-form-<?= $post['id'] ?>" class="reply-form" method="POST" style="display:none;">
<input type="hidden" name="new_reply" value="1">
<input type="hidden" name="post_id" value="<?= $post['id'] ?>">
<textarea name="reply_text" rows="2" placeholder="Write your reply..." required></textarea>
<button type="submit"><i class="fa-solid fa-reply"></i> Submit</button>
</form>
</div>
</div>
<?php endwhile; ?>

<a href="farmer_dashboard.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
</div>

<footer>
<p>© 2025 AgriMarket | Growing Together 🌱</p>
</footer>
</body>
</html>
