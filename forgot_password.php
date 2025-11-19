<?php
require_once 'includes/db_connect.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    // Check if email exists in any user table
    $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?
                            UNION
                            SELECT email FROM sitters WHERE email = ?
                            UNION
                            SELECT email FROM admin WHERE email = ?");
    $stmt->execute([$email, $email, $email]);
    $exists = $stmt->fetch();

    if ($exists) {
        // Remove old tokens for this email
        $conn->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);

        // Generate new token
        $token = bin2hex(random_bytes(50));
        $expiry = date("Y-m-d H:i:s", strtotime("+1 hour"));

        // Store reset request
        $conn->prepare("INSERT INTO password_resets (email, token, expiry) VALUES (?, ?, ?)")
             ->execute([$email, $token, $expiry]);

        $resetLink = "http://localhost/pawpal/reset_password.php?token=$token";

        $message = "<span style='color:green;'>Password reset link generated successfully.</span><br>
                    <small>Click this link to reset: <a href='$resetLink'>$resetLink</a></small>";
        
        // TODO: You can send $resetLink via email using mail() or PHPMailer
    } else {
        $message = "<span style='color:red;'>No account found with that email.</span>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Forgot Password - PawPal</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
/* (Use your existing CSS here) */
 body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #ff8c42, #ff5e62);
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        margin: 0;
    }

    .container {
        background: white;
        padding: 40px;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        width: 380px;
        text-align: center;
        animation: fadeIn 0.6s ease;
    }

    @keyframes fadeIn {
        from {opacity: 0; transform: translateY(-20px);}
        to {opacity: 1; transform: translateY(0);}
    }

    h2 {
        color: #ff5e42;
        margin-bottom: 20px;
    }

    .input-field {
        width: 100%;
        padding: 12px;
        margin: 10px 0;
        border-radius: 8px;
        border: 1px solid #ddd;
        transition: all 0.3s ease;
    }

    .input-field:focus {
        border-color: #ff8c42;
        outline: none;
        box-shadow: 0 0 8px rgba(255,140,66,0.4);
    }

    .btn {
        width: 100%;
        padding: 12px;
        background: linear-gradient(135deg, #ff8c42, #ff5e62);
        color: white;
        font-weight: bold;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: background 0.3s ease;
    }

    .btn:hover {
        background: linear-gradient(135deg, #ff5e62, #ff8c42);
    }

    p {
        font-size: 14px;
        margin-top: 15px;
    }

    a {
        color: #ff5e42;
        text-decoration: none;
        font-weight: 500;
    }

    a:hover {
        text-decoration: underline;
    }

    .message {
        margin-top: 15px;
        font-size: 14px;
    }
</style>
</head>
<body>
<div class="container">
    <h2>Forgot Password 🐾</h2>
    <form method="POST">
        <input type="email" name="email" placeholder="Enter your registered email" class="input-field" required>
        <button type="submit" class="btn">Send Reset Link</button>
    </form>
    <div class="message"><?= $message ?></div>
    <p><a href="login.php">Back to Login</a></p>
</div>
</body>
</html>