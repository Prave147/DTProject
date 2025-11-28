<?php
ob_start();
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $servername = "localhost";
    $username = "root"; 
    $password = "";     
    $dbname = "farmers_market";

    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $email = $conn->real_escape_string($_POST['email']);
    $password_input = $_POST['password'];

    $sql = "SELECT id, name, email, password, role FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        if (password_verify($password_input, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_name'] = $row['name'];
            $_SESSION['user_email'] = $row['email'];
            $_SESSION['user_role'] = $row['role'];

            if ($row['role'] === 'customer') {
    header("Location: index.php");
} elseif ($row['role'] === 'farmer') {
    header("Location: farmer_dashboard.php");
} elseif ($row['role'] === 'admin') {
    header("Location: admin_dashboard.php");
} else {
    echo "<script>alert('Undefined role'); window.location.href='login.php';</script>";
}

            exit();
        } else {
            echo "<script>alert('Invalid email or password.'); window.location.href='login.php';</script>";
        }
    } else {
        echo "<script>alert('Invalid email or password.'); window.location.href='login.php';</script>";
    }

    $stmt->close();
    $conn->close();
}
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AgriMarket</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f0f4f8; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; color: #333; }
        .login-container { background: #ffffff; padding: 40px; border-radius: 12px; box-shadow: 0 8px 30px rgba(46, 125, 50, 0.15); width: 100%; max-width: 400px; text-align: center; }
        .login-container h2 { font-size: 2.2em; color: #2e7d32; margin-bottom: 25px; }
        .login-form { display: flex; flex-direction: column; gap: 15px; }
        .login-form input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1em; transition: border-color 0.3s; }
        .login-form input:focus { outline: none; border-color: #2e7d32; }
        .login-form button { background-color: #2e7d32; color: white; padding: 14px; border: none; border-radius: 8px; font-size: 1.1em; font-weight: bold; cursor: pointer; transition: background-color 0.3s; }
        .login-form button:hover { background-color: #1b5e20; }
        .signup-link { margin-top: 20px; font-size: 0.9em; }
        .signup-link a { color: #2e7d32; text-decoration: none; font-weight: bold; }
        .signup-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Welcome Back to AgriMarket</h2>
        <form class="login-form" action="login.php" method="post">
            <input type="email" name="email" placeholder="Email Address" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Log In</button>
        </form>
        <div class="signup-link">
            Don't have an account? <a href="signup.php">Sign Up here</a>
        </div>
    </div>
</body>
</html>