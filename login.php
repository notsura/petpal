<?php
session_start();
require_once 'includes/db_connect.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $error = "";

    // Admin
    $stmt = $conn->prepare("SELECT * FROM admin WHERE email = ?");
    $stmt->execute([$email]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($admin && md5($password) === $admin['password']) {
        $_SESSION['admin'] = $admin['id'];
        header("Location: admin/dashboard.php");
        exit;
    }

    // Sitter
    $stmt = $conn->prepare("SELECT * FROM sitters WHERE email = ?");
    $stmt->execute([$email]);
    $sitter = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($sitter && password_verify($password, $sitter['password'])) {
        if ($sitter['status'] === 'pending') {
            $error = "Your account is still pending approval by admin.";
        } elseif ($sitter['status'] === 'blocked') {
            $error = "Your account has been blocked. Please contact admin.";
        } elseif ($sitter['status'] === 'rejected') {
            $error = "Your account was rejected by admin.";
        } else {
            $_SESSION['sitter_id'] = $sitter['id'];
            header("Location: sitter/dashboard.php");
            exit();
        }
    }

    // User
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] === 'blocked') {
            $error = "Your account has been blocked. Please contact admin.";
        } else {
            $_SESSION['user_id'] = $user['id'];
            header("Location: user/index.php");
            exit;
        }
    }

    if (!$error) {
        $error = "Invalid credentials.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>PawPal Login</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;}

body {
    font-family: 'Poppins', sans-serif;
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    overflow:hidden;
}

body::before {
    content:'';
    position:absolute;
    top:0; left:0; right:0; bottom:0;
    background: linear-gradient(270deg, #ff8c42, #ff5e62, #ffbb4d, #ff8c42);
    background-size: 800% 800%;
    animation: gradientMove 15s ease infinite;
    z-index:-1;
}

@keyframes gradientMove {
    0%{background-position:0% 50%;}
    50%{background-position:100% 50%;}
    100%{background-position:0% 50%;}
}

.login-card {
    display:flex;
    width:850px;
    max-width:95%;
    border-radius:25px;
    overflow:hidden;
    box-shadow:0 25px 60px rgba(0,0,0,0.25);
    background:white;
    transform: translateY(-30px);
    animation: cardDrop 0.8s ease forwards;
}

@keyframes cardDrop{
    from{opacity:0; transform:translateY(-50px);}
    to{opacity:1; transform:translateY(0);}
}

.login-left {
    background:linear-gradient(135deg,#ff8c42,#ff5e62);
    color:white;
    flex:1;
    display:flex;
    flex-direction:column;
    justify-content:center;
    align-items:center;
    padding:50px;
    text-align:center;
    position:relative;
}

.login-left h1{
    font-size:38px;
    margin-bottom:15px;
    animation: fadeSlide 1s ease forwards;
}

.login-left p{
    font-size:16px;
    line-height:1.5;
    animation: fadeSlide 1.2s ease forwards;
}

.login-left img{
    margin-top:30px;
    width:150px;
    animation: floatRotate 4s ease-in-out infinite;
}

@keyframes fadeSlide{
    from{opacity:0; transform:translateY(20px);}
    to{opacity:1; transform:translateY(0);}
}

@keyframes floatRotate{
    0%,100%{transform:translateY(0) rotate(0deg);}
    50%{transform:translateY(-10px) rotate(5deg);}
}

.login-right{
    flex:1;
    padding:50px;
    display:flex;
    flex-direction:column;
    justify-content:center;
    animation: fadeSlide 1.4s ease forwards;
}

.login-right h2{
    color:#ff5e42;
    font-size:28px;
    margin-bottom:10px;
}

.login-right p.welcome{
    color:#555;
    margin-bottom:25px;
}

.input-field{
    width:100%;
    padding:12px;
    margin:10px 0;
    border-radius:10px;
    border:1px solid #ddd;
    transition: all 0.4s ease, transform 0.2s ease;
}

.input-field:focus{
    border-color:#ff8c42;
    outline:none;
    box-shadow:0 0 15px rgba(255,140,66,0.4);
    transform: scale(1.03);
}

.password-wrapper{
    position:relative;
}

.password-wrapper button{
    position:absolute;
    right:10px;
    top:50%;
    transform:translateY(-50%);
    background:none;
    border:none;
    cursor:pointer;
    font-size:18px;
    color:#ff5e42;
    transition: transform 0.3s ease, color 0.3s ease;
}

.password-wrapper button:hover{
    transform:translateY(-50%) scale(1.3);
    color:#ffbb4d;
}

.btn{
    width:100%;
    padding:14px;
    background:linear-gradient(135deg,#ff8c42,#ff5e62);
    color:white;
    font-weight:bold;
    border:none;
    border-radius:12px;
    margin-top:15px;
    cursor:pointer;
    transition: all 0.3s ease, transform 0.2s ease;
}

.btn:hover{
    background:linear-gradient(135deg,#ff5e62,#ff8c42);
    transform:translateY(-3px);
    box-shadow:0 10px 25px rgba(0,0,0,0.25);
}

.error{
    color:red;
    font-size:14px;
    margin-bottom:15px;
    animation: shake 0.3s ease;
}

@keyframes shake{
    0%{transform:translateX(0);}
    25%{transform:translateX(-5px);}
    50%{transform:translateX(5px);}
    75%{transform:translateX(-5px);}
    100%{transform:translateX(0);}
}

.forgot{
    text-align:right;
    font-size:13px;
    margin:5px 0 15px;
}

.forgot a{
    color:#ff5e42;
    text-decoration:none;
    transition: color 0.3s ease;
}

.forgot a:hover{
    color:#ffbb4d;
}

.small-text{
    font-size:14px;
    margin-top:10px;
}

.small-text a{
    color:#ff5e42;
    text-decoration:none;
    transition: color 0.3s ease;
}

.small-text a:hover{
    color:#ffbb4d;
}

@media(max-width:768px){
    .login-card{flex-direction:column;}
    .login-left,.login-right{padding:30px;}
    .login-left img{width:120px;}
}
</style>
</head>
<body>

<div class="login-card">

    <div class="login-left">
        <h1>Welcome Back! 🐾</h1>
        <p>Manage your bookings, pet care services, and enjoy a seamless pet sitting experience.</p>
        
    </div>

    <div class="login-right">
        <h2>Login</h2>
        <p class="welcome">Enter your credentials to access your account.</p>

        <?php if ($error): ?>
            <p class="error"><?= $error ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="email" name="email" placeholder="Email" class="input-field" required>
            
            <div class="password-wrapper">
                <input type="password" id="password" name="password" placeholder="Password" class="input-field" required>
                <button type="button" id="togglePassword">👁</button>
            </div>

            <div class="forgot"><a href="forgot_password.php">Forgot Password?</a></div>

            <button type="submit" class="btn">Login</button>
        </form>

        <p class="small-text">Don't have an account? <a href="register.php">Register now</a></p>
        <p class="small-text">Go back? <a href="index.php">Home</a></p>
    </div>

</div>

<script>
const toggleBtn = document.getElementById('togglePassword');
const pwField = document.getElementById('password');

toggleBtn.addEventListener('click', function(){
    pwField.type = pwField.type === 'password' ? 'text' : 'password';
    toggleBtn.textContent = pwField.type === 'password' ? '👁' : '👁';
});
</script>

</body>
</html>
