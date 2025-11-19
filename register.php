<?php
require_once 'includes/db_connect.php';

$msg = "";
$msgClass = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "Please enter a valid email address (e.g., example@gmail.com)";
        $msgClass = 'error';
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->rowCount() > 0) {
            $msg = "This email is already registered. Please use another.";
            $msgClass = 'error';
        } else {
            // Password strength validation: at least 8 chars, lowercase, uppercase, and a symbol
            $pwPattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\W).{8,}$/';
            if (!preg_match($pwPattern, $password)) {
                $msg = "Password must be at least 8 characters and include uppercase, lowercase and a symbol.";
                $msgClass = 'error';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, address) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hashedPassword, $phone, $address]);
                $msg = "Account created successfully!";
                $msgClass = 'success';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>PawPal - Register</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
    * {box-sizing: border-box; margin:0; padding:0; font-family: 'Poppins', sans-serif;}

    body {
        height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        background: linear-gradient(135deg,#ff8c42,#ff5e62);
    }

    .container {
        display: flex;
        width: 900px;
        max-width: 95%;
        border-radius: 25px;
        overflow: hidden;
        box-shadow: 0 15px 40px rgba(0,0,0,0.25);
        animation: fadeIn 1s ease-in-out;
    }

    .left-side {
        flex: 1;
        background: linear-gradient(135deg,#ff5e42,#ff8c42);
        color: white;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 50px;
        text-align: center;
    }

    .left-side h1 {
        font-size: 36px;
        margin-bottom: 20px;
    }

    .left-side p {
        font-size: 16px;
        line-height: 1.6;
    }

    .right-side {
        flex: 1;
        background: white;
        padding: 50px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        position: relative;
    }

    .right-side h2 {
        color: #ff5e42;
        font-size: 28px;
        margin-bottom: 15px;
        text-align: center;
    }

    .input-field {
        width: 100%;
        padding: 12px;
        margin: 10px 0;
        border-radius: 8px;
        border: 1px solid #ddd;
        font-size: 14px;
        transition: all 0.3s ease;
    }

    .input-field:focus {
        border-color: #ff5e42;
        outline: none;
        box-shadow: 0 0 8px rgba(255,94,66,0.3);
    }

    .btn {
        width: 100%;
        padding: 12px;
        margin-top: 10px;
        border: none;
        border-radius: 8px;
        background: linear-gradient(135deg,#ff8c42,#ff5e62);
        color: white;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .btn:hover {
        background: linear-gradient(135deg,#ff5e62,#ff8c42);
    }

    .success {
        color: green;
        margin-bottom: 15px;
        text-align: center;
        font-weight: 500;
    }

    .error {
        color: red;
        margin-bottom: 15px;
        text-align: center;
        font-weight: 500;
    }

    .small-text {
        font-size: 14px;
        margin-top: 10px;
        text-align: center;
    }

    .small-text a {
        color: #ff5e42;
        text-decoration: none;
    }

    .small-text a:hover {
        text-decoration: underline;
    }

    .password-wrapper {
        position: relative;
    }

    .password-wrapper button {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        cursor: pointer;
        font-size: 16px;
        color: #ff5e42;
    }

    @keyframes fadeIn {
        from {opacity: 0; transform: translateY(20px);}
        to {opacity: 1; transform: translateY(0);}
    }

    @media(max-width:900px){
        .container {
            flex-direction: column;
        }
        .left-side, .right-side {
            padding: 30px;
        }
    }
</style>
</head>
<body>

<div class="container">
    <div class="left-side">
        <h1>🐾 Welcome to PawPal!</h1>
        <p>Join our community of pet lovers. Register now and start managing your pet care bookings, explore services, and enjoy seamless pet sitting experiences!</p>
    </div>

    <div class="right-side">
        <h2>Create Your Account</h2>

        <?php if($msg): ?>
            <p class="<?= htmlspecialchars($msgClass) ?>"><?= $msg ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="name" placeholder="Full Name" class="input-field" required>
            <input type="email" name="email" placeholder="Email Address" class="input-field" required>
            <input type="text" name="phone" placeholder="Phone Number" class="input-field" required>
            <input type="text" name="address" placeholder="Address" class="input-field" required>
            <div class="password-wrapper">
                <input type="password" name="password" id="password" placeholder="Password" class="input-field" required>
                <button type="button" id="togglePassword">👁</button>
            </div>
            <small id="pwHelp" class="error" style="display:none; text-align:left;">Password must be at least 8 characters and include uppercase, lowercase and a symbol.</small>

            <button type="submit" class="btn">Sign Up</button>
        </form>

        <p class="small-text">Already have an account? <a href="login.php">Login here</a></p>
        <p class="small-text">Want to go back? <a href="index.php">Home</a></p>
    </div>
</div>

<script>
document.getElementById('togglePassword').addEventListener('click', function() {
    const pwField = document.getElementById('password');
    pwField.type = pwField.type === 'password' ? 'text' : 'password';
});
</script>

</body>
</html>
