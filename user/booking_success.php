<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// If booking_id is passed from confirm_booking.php
$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Booking Successful - PawPal</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f0fff4, #dfffea);
            margin: 0; padding: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        main.success-container {
            max-width: 600px; width: 90%;
            margin: 40px auto; padding: 40px;
            background: #fff; border-radius: 16px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            text-align: center; animation: fadeIn 0.6s ease-in-out;
        }
        .success-icon {
            width: 80px; height: 80px;
            border-radius: 50%; background: #4CAF50;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px; animation: pop 0.5s ease;
        }
        .success-icon svg {
            width: 40px; height: 40px; fill: #fff;
        }
        h2 {
            font-size: 28px; margin-bottom: 10px; color: #333;
        }
        p {
            color: #555; font-size: 16px; line-height: 1.6;
        }
        .booking-info {
            margin: 20px 0; padding: 15px;
            background: #f9f9f9; border: 1px solid #eee;
            border-radius: 10px; font-size: 16px; color: #444;
            word-break: break-word;
        }
        .btn {
            display: inline-block; padding: 12px 22px;
            border-radius: 8px; text-decoration: none;
            color: #fff; font-weight: 500; margin: 10px 8px;
            transition: all 0.3s ease;
            min-width: 140px;
        }
        .btn-primary { background: #4CAF50; }
        .btn-primary:hover, .btn-primary:focus { background: #43a047; outline: none; }
        .btn-secondary { background: #2196F3; }
        .btn-secondary:hover, .btn-secondary:focus { background: #1976d2; outline: none; }

        @keyframes pop {
            0% { transform: scale(0.5); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .redirect-message {
            margin-top: 15px;
            font-size: 14px;
            color: #666;
        }
        @media (max-width: 480px) {
            h2 { font-size: 24px; }
            .btn { min-width: 120px; padding: 10px 18px; }
        }
    </style>
    <script>
        // Redirect after 15 seconds with countdown
        let countdown = 15;
        function updateCountdown() {
            const msg = document.getElementById('redirect-msg');
            if (countdown > 0) {
                msg.textContent = `You will be redirected to your home page in ${countdown} second${countdown > 1 ? 's' : ''}...`;
                countdown--;
                setTimeout(updateCountdown, 1000);
            } else {
                window.location.href = 'index.php';
            }
        }
        window.onload = updateCountdown;
    </script>
</head>
<body>

<main class="success-container" role="main" aria-labelledby="success-title">
    <div class="success-icon" aria-label="Success checkmark icon" role="img">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path d="M20.285 6.709a1 1 0 00-1.414-1.418l-9.192 9.192-4.242-4.242a1 1 0 00-1.414 1.414l5 5a1 1 0 001.414 0l10-10z"/>
        </svg>
    </div>

    <h2 id="success-title">Booking Confirmed!</h2>
    <p>Thank you for choosing <strong>PawPal</strong> 🐾<br>
       Your booking has been successfully placed.</p>

    <?php if ($booking_id): ?>
        <div class="booking-info" aria-live="polite">
            <strong>Booking ID:</strong> #<?php echo htmlspecialchars($booking_id, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <a href="my_bookings.php" class="btn btn-primary" role="button">View My Bookings</a>
    <a href="index.php" class="btn btn-secondary" role="button">Go to Home</a>

    <p class="redirect-message" id="redirect-msg" aria-live="polite"></p>
</main>

</body>
</html>
