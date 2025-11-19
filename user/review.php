<?php
session_start();
require_once '../includes/db_connect.php';

// Check user login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$booking_id = intval($_GET['id'] ?? 0);

// Fetch booking to ensure it's completed and belongs to this user
$stmt = $conn->prepare("
    SELECT b.id, b.status, b.sitter_id, s.full_name
    FROM bookings b
    JOIN sitters s ON s.id = b.sitter_id
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    die("Booking not found.");
}
if ($booking['status'] !== 'Completed') {
    die("You can only review after service is completed.");
}

// Handle review submission
$success = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = floatval($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($rating <= 0 || empty($comment)) {
        $error = "Please provide a rating and a comment.";
    } else {
        // Insert review
        $stmt = $conn->prepare("
            INSERT INTO reviews (booking_id, user_id, sitter_id, rating, comment, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        if ($stmt->execute([$booking_id, $user_id, $booking['sitter_id'], $rating, $comment])) {
            $success = true;

            // Insert notification for sitter
            $notification_text = "You received a new review about your service.";
            $stmt = $conn->prepare("
                INSERT INTO notifications (sitter_id, type, message, created_at, is_read)
                VALUES (?, 'review', ?, NOW(), 0)
            ");
            $stmt->execute([$booking['sitter_id'], $notification_text]);

        } else {
            $error = "Failed to submit review. Please try again.";
        }
    }
}



?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Leave a Review - <?= htmlspecialchars($booking['full_name']) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body {
    background: #f4f6f9;
    font-family: 'Segoe UI', sans-serif;
}
.review-card {
    max-width: 500px;
    margin: 50px auto;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.08);
    padding: 30px 25px;
}
.review-card h3 {
    text-align: center;
    font-weight: 600;
    margin-bottom: 25px;
}
.rating-stars {
    display: flex;
    justify-content: center;
    gap: 8px;
    font-size: 2rem;
    cursor: pointer;
    margin-bottom: 20px;
}
.rating-stars i {
    color: #ddd;
    transition: color 0.3s ease;
}
.rating-stars i.hover,
.rating-stars i.selected {
    color: #ffc107;
}
.form-control {
    border-radius: 12px;
    padding: 12px;
    font-size: 1rem;
}
textarea.form-control {
    min-height: 120px;
}
.btn-submit {
    width: 100%;
    border-radius: 50px;
    padding: 12px;
    font-weight: 600;
    font-size: 1.05rem;
    background: #0d6efd;
    color: #fff;
    transition: 0.3s;
}
.btn-submit:hover {
    background: #0b5ed7;
}
.btn-cancel {
    width: 100%;
    border-radius: 50px;
    padding: 12px;
    font-weight: 600;
    font-size: 1.05rem;
    background: #6c757d;
    color: #fff;
    margin-top: 10px;
}
.btn-cancel:hover {
    background: #5c636a;
}
.alert {
    text-align: center;
}
@media (max-width: 576px) {
    .review-card {
        margin: 30px 15px;
        padding: 25px 20px;
    }
    .rating-stars {
        font-size: 1.8rem;
        gap: 6px;
    }
}
</style>
</head>
<body>

<div class="review-card">
    <h3>Leave a Review for <?= htmlspecialchars($booking['full_name']) ?></h3>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">Thank you! Your review has been submitted.</div>
        <a href="booking_details.php?id=<?= $booking_id ?>" class="btn btn-cancel">Go Back</a>
    <?php else: ?>
    <form method="POST">
        <input type="hidden" name="sitter_id" value="<?= $booking['sitter_id'] ?>">

        <!-- Rating Stars -->
        <div class="rating-stars" id="ratingStars">
            <i class="fa-regular fa-star" data-value="1"></i>
            <i class="fa-regular fa-star" data-value="2"></i>
            <i class="fa-regular fa-star" data-value="3"></i>
            <i class="fa-regular fa-star" data-value="4"></i>
            <i class="fa-regular fa-star" data-value="5"></i>
        </div>
        <input type="hidden" name="rating" id="ratingInput" required>

        <!-- Comment -->
        <div class="mb-3">
            <label for="comment" class="form-label fw-semibold">Your Feedback</label>
            <textarea name="comment" id="comment" class="form-control" placeholder="Share your experience..." required></textarea>
        </div>

        <button type="submit" class="btn btn-submit">Submit Review</button>
        <a href="booking_details.php?id=<?= $booking_id ?>" class="btn btn-cancel">Cancel</a>
    </form>
    <?php endif; ?>
</div>

<script>
const stars = document.querySelectorAll('#ratingStars i');
const ratingInput = document.getElementById('ratingInput');

stars.forEach((star, index) => {
    star.addEventListener('mousemove', (e) => {
        const rect = star.getBoundingClientRect();
        const mouseX = e.clientX - rect.left;
        const value = mouseX < rect.width / 2 ? index + 0.5 : index + 1;
        highlightStars(value);
    });
    
    star.addEventListener('mouseout', () => {
        highlightStars(parseFloat(ratingInput.value) || 0);
    });

    star.addEventListener('click', (e) => {
        const rect = star.getBoundingClientRect();
        const mouseX = e.clientX - rect.left;
        const value = mouseX < rect.width / 2 ? index + 0.5 : index + 1;
        ratingInput.value = value;
        highlightStars(value);
    });
});

function highlightStars(value) {
    stars.forEach((star, index) => {
        star.classList.remove('fa-star','fa-star-half-alt','fas','far','selected');
        if(index + 1 <= value) {
            star.classList.add('fas','fa-star','selected');
        } else if(index + 0.5 <= value) {
            star.classList.add('fas','fa-star-half-alt','selected');
        } else {
            star.classList.add('far','fa-star');
        }
    });
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
