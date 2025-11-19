<?php
require_once 'includes/db_connect.php';

$message = '';
$showForm = false;

// Check if token is present
$token = $_GET['token'] ?? '';

if ($token) {
    // Get token info
    $stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ?");
    $stmt->execute([$token]);
    $reset = $stmt->fetch();

    if ($reset) {
        // Check expiry
        if (strtotime($reset['expiry']) > time()) {
            $showForm = true;

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $password = trim($_POST['password']);
                $confirm = trim($_POST['confirm']);

                if ($password === $confirm && strlen($password) >= 6) {
                    // Hash the password
                    $hashed = password_hash($password, PASSWORD_DEFAULT);

                    // Update in the correct table
                    $email = $reset['email'];
                    $conn->prepare("UPDATE users SET password = ? WHERE email = ?")->execute([$hashed, $email]);
                    $conn->prepare("UPDATE sitters SET password = ? WHERE email = ?")->execute([$hashed, $email]);
                    $conn->prepare("UPDATE admin SET password = ? WHERE email = ?")->execute([$hashed, $email]);

                    // Delete token
                    $conn->prepare("DELETE FROM password_resets WHERE token = ?")->execute([$token]);

                    $message = "<span style='color:green;'>Password updated successfully. <a href='login.php'>Login here</a></span>";
                    $showForm = false;
                } else {
                    $message = "<span style='color:red;'>Passwords do not match or are too short (min 6 chars).</span>";
                }
            }
        } else {
            $message = "<span style='color:red;'>Token expired. Please request a new reset link.</span>";
        }
    } else {
        $message = "<span style='color:red;'>Invalid token.</span>";
    }
} else {
    $message = "<span style='color:red;'>No token provided.</span>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reset Password - PawPal</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
/* You can reuse CSS from forgot_password.php */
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

    .message {
        margin-top: 15px;
        font-size: 14px;
    }

    a {
        color: #ff5e42;
        text-decoration: none;
        font-weight: 500;
    }

    a:hover {
        text-decoration: underline;
    }
</style>
</head>
<body>
<div class="container">
    <h2>Reset Password 🐾</h2>
    <div class="message"><?= $message ?></div>

    <?php if($showForm): ?>
    <form method="POST">
        <div style="position:relative;">
            <input type="password" id="password" name="password" placeholder="Enter new password" class="input-field" required>
            <button type="button" id="togglePassword" 
                    style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; font-size:14px; color:#ff5e42;">
                👁️
            </button>
        </div>
        <div style="position:relative; margin-top:10px;">
            <input type="password" id="confirm" name="confirm" placeholder="Confirm new password" class="input-field" required>
            <button type="button" id="toggleConfirm" 
                    style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; font-size:14px; color:#ff5e42;">
                👁️
            </button>
        </div>
        <script>
document.getElementById('togglePassword').addEventListener('click', function() {
    const pwField = document.getElementById('password');
    if (pwField.type === 'password') {
        pwField.type = 'text';
        this.textContent = '👁️';
    } else {
        pwField.type = 'password';
        this.textContent = '👁️';
    }
});
</script>
<script>
document.getElementById('toggleConfirm').addEventListener('click', function() {
    const pwField = document.getElementById('confirm');
    if (pwField.type === 'password') {
        pwField.type = 'text';
        this.textContent = '👁️';
    } else {
        pwField.type = 'password';
        this.textContent = '👁️';
    }
});
</script>
        




        <button type="submit" class="btn">Reset Password</button>
    </form>
    <?php endif; ?>

    <p><br><a href="login.php">Back to Login</a></p>
</div>
</body>
</html>


