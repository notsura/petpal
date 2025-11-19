<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sitter Registration Success</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: #f8f9fa;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }
    .success-card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0px 6px 20px rgba(0, 0, 0, 0.1);
      padding: 40px;
      text-align: center;
      max-width: 500px;
      width: 100%;
    }
    .success-icon {
      font-size: 70px;
      color: #28a745;
      margin-bottom: 20px;
    }
    .btn-home {
      margin-top: 20px;
    }
  </style>
</head>
<body>
  <div class="success-card">
    <div class="success-icon">✔️</div>
    <h2>Registration Successful!</h2>
    <p>Thank you for registering as a sitter. Our team will review your details shortly.</p>
    <a href="../index.php" class="btn btn-primary btn-home">Back to Home</a>
  </div>
</body>
</html>
