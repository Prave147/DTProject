<?php
// PHP code to handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Database connection details
    $servername = "localhost";
    $username = "root"; // Replace with your database username
    $password = "";     // Replace with your database password
    $dbname = "farmers_market";

    // 🔒 Secret Codes: These are hardcoded into the PHP script. 
    // The developer must provide these codes to farmers and admins.
    $farmer_secret_code = "f@rm3r_Pa$$2025";
    $admin_secret_code = "4dM1n_K3y#2025";

    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Get form data and sanitize it
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $password_input = $_POST['password'];
    $role = $conn->real_escape_string($_POST['role']);
    $user_entered_code = isset($_POST['secret_code']) ? $_POST['secret_code'] : '';

    $is_code_correct = false;
    
    // Check the secret code based on the selected role
    if ($role === 'farmer') {
        if ($user_entered_code === $farmer_secret_code) {
            $is_code_correct = true;
        }
    } elseif ($role === 'admin') {
        if ($user_entered_code === $admin_secret_code) {
            $is_code_correct = true;
        }
    } elseif ($role === 'customer') {
        // No secret code required for customers
        $is_code_correct = true;
    }

    // Process the registration only if the code is correct (or not required)
    if ($is_code_correct) {
        $hashed_password = password_hash($password_input, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (name, email, password, role) VALUES ('$name', '$email', '$hashed_password', '$role')";

        if ($conn->query($sql) === TRUE) {
            echo "<script>alert('Account created successfully! Welcome to AgriMarket.'); window.location.href='login.php';</script>";
        } else {
            echo "<script>alert('Error: " . $sql . "\\n" . $conn->error . "');</script>";
        }
    } else {
        echo "<script>alert('Invalid secret code. Please try again.');</script>";
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - AgriMarket</title>
    <style>
        /* (CSS from previous responses, kept for completeness) */
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f0f4f8;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            color: #333;
        }
        .signup-container {
            background: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(46, 125, 50, 0.15);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .signup-container h2 {
            font-size: 2.2em;
            color: #2e7d32;
            margin-bottom: 25px;
        }
        .signup-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .butt{
            background-color: #2e7d32;
            color: white;
            padding: 5px;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
            text-decoration: none;
        }
.signup-form input,
.signup-form select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 1em;
    transition: border-color 0.3s;
    box-sizing: border-box;
}

.signup-form select {
    appearance: none;
    background-color: white;
    background-image: url('data:image/svg+xml;charset=UTF-8,%3csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="%232e7d32"%3e%3cpath d="M7 10l5 5 5-5z"/%3e%3c/svg%3e');
    background-repeat: no-repeat;
    background-position: right 10px center;
    background-size: 1em;
    padding-right: 36px;
    height: 48px; 
}


        .signup-form input:focus,
        .signup-form select:focus {
            outline: none;
            border-color: #2e7d32;
        }
        .signup-form button {
            background-color: #2e7d32;
            color: white;
            padding: 14px;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .signup-form button:hover {
            background-color: #1b5e20;
        }
        .login-link {
            margin-top: 20px;
            font-size: 0.9em;
        }
        .login-link a {
            color: #2e7d32;
            text-decoration: none;
            font-weight: bold;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const roleSelect = document.querySelector('select[name="role"]');
            const secretCodeField = document.getElementById('secret-code-field');
            const secretCodeInput = document.querySelector('input[name="secret_code"]');

            roleSelect.addEventListener('change', function() {
                if (this.value === 'customer') {
                    secretCodeField.style.display = 'none';
                    secretCodeInput.removeAttribute('required');
                } else {
                    secretCodeField.style.display = 'block';
                    secretCodeInput.setAttribute('required', 'required');
                }
            });
        });
    </script>
</head>
<body>

<div class="signup-container">
    <h2>Join the AgriMarket Community</h2>
    <form class="signup-form" action="signup.php" method="post">
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <select name="role" required>
            <option value="" disabled selected>Select Your Role</option>
            <option value="customer">Customer</option>
            <option value="farmer">Farmer</option>
            <option value="admin">Admin</option>
        </select>
        <div id="secret-code-field" style="display:none;">
            <input type="password" name="secret_code" placeholder="Secret Code" required>
        </div>
        <button type="submit">Sign Up</button>
    </form>
    <div class="login-link">
        Already have an account? <a href="login.php">Login here</a>
    </div>
    <br>
    <a class="butt" href="index.php">Back</a>
</div>
</body>
</html>