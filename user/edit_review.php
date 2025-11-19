<?php
session_start();
require_once '../includes/db_connect.php';

// Check user login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$review_id = intval($_GET['id'] ?? 0);

// Fetch existing review and sitter name
$stmt = $conn->prepare("
    SELECT r.*, s.full_name 
    FROM reviews r
    JOIN sitters s ON s.id = r.sitter_id
    WHERE r.id = ? AND r.user_id = ?
");
$stmt->execute([$review_id, $user_id]);
$review = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$review) {
    die("Review not found.");
}

$success = false;
$error = "";

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Accept decimal ratings like 4.5
    $rating = floatval(str_replace(',', '.', ($_POST['rating'] ?? 0)));
    $comment = trim($_POST['comment'] ?? '');

    if ($rating <= 0 || $rating > 5 || $comment === '') {
        $error = "Please provide a rating (1 - 5) and a comment.";
    } else {
        $stmt = $conn->prepare("
            UPDATE reviews SET rating = ?, comment = ?, created_at = NOW() WHERE id = ? AND user_id = ?
        ");
        if ($stmt->execute([$rating, $comment, $review_id, $user_id])) {
            $success = true;
            // reload review
            $stmt = $conn->prepare("SELECT r.*, s.full_name FROM reviews r JOIN sitters s ON s.id = r.sitter_id WHERE r.id = ? AND r.user_id = ?");
            $stmt->execute([$review_id, $user_id]);
            $review = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = "Failed to update review. Try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Edit Review - <?= htmlspecialchars($review['full_name']) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Font Awesome 6 (solid + regular) -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
body {
    background: #f4f6f9;
    font-family: 'Segoe UI', sans-serif;
}
.review-card {
    max-width: 560px;
    margin: 48px auto;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
    padding: 28px;
}
.review-card h3 {
    text-align: center;
    font-weight: 600;
    margin-bottom: 18px;
}
.small-sub { text-align:center; color:#666; margin-bottom:18px; font-size:0.95rem; }
.rating-stars {
    display: flex;
    justify-content: center;
    gap: 10px;
    font-size: 2.1rem;
    cursor: pointer;
    margin-bottom: 14px;
    user-select: none;
}
.rating-stars i {
    color: #ffc107;
    transition: color 0.18s ease;
}
.form-control {
    border-radius: 12px;
    padding: 12px;
    font-size: 1rem;
}
textarea.form-control { min-height: 120px; }
.btn-submit {
    width: 100%;
    border-radius: 50px;
    padding: 12px;
    font-weight: 600;
    font-size: 1rem;
    background: #0d6efd;
    color: #fff;
    transition: .18s;
}
.btn-submit:hover { background: #0b5ed7; }
.btn-cancel {
    width: 100%;
    border-radius: 50px;
    padding: 12px;
    font-weight: 600;
    font-size: 1rem;
    background: #6c757d;
    color: #fff;
    margin-top: 10px;
}
.btn-cancel:hover { background: #565e64; }
.alert { text-align:center; }
.meta-top { display:flex; gap:8px; justify-content:center; align-items:center; margin-bottom:8px; }
.sitter-name { font-weight:700; font-size:1.05rem; }
@media (max-width: 576px) {
    .review-card { margin: 24px 12px; padding: 20px; }
    .rating-stars { font-size: 1.9rem; gap:8px; }
}
</style>
</head>
<body>

<div class="review-card">
    <h3>Edit Your Review</h3>
    <div class="meta-top">
        <div class="sitter-name"><?= htmlspecialchars($review['full_name']) ?></div>
        <div style="color:#777;">•</div>
        <div style="color:#777; font-size:0.95rem;">Booking #<?= htmlspecialchars($review['booking_id']) ?></div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">Review updated successfully.</div>
        <a href="my_reviews.php" class="btn btn-cancel">Back to My Reviews</a>
    <?php else: ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" id="editReviewForm" novalidate>
            <div class="rating-stars" id="ratingStars" aria-label="Star rating">
                <!-- 5 star targets -->
                <i class="fa-regular fa-star" data-value="1" role="button" aria-hidden="true"></i>
                <i class="fa-regular fa-star" data-value="2" role="button" aria-hidden="true"></i>
                <i class="fa-regular fa-star" data-value="3" role="button" aria-hidden="true"></i>
                <i class="fa-regular fa-star" data-value="4" role="button" aria-hidden="true"></i>
                <i class="fa-regular fa-star" data-value="5" role="button" aria-hidden="true"></i>
            </div>

            <input type="hidden" name="rating" id="ratingInput" value="<?= htmlspecialchars($review['rating']) ?>" required>

            <div class="mb-3">
                <label for="comment" class="form-label fw-semibold">Your Feedback</label>
                <textarea id="comment" name="comment" class="form-control" placeholder="Share your experience..." required><?= htmlspecialchars($review['comment']) ?></textarea>
            </div>

            <button type="submit" class="btn btn-submit">Update Review</button>
            <a href="my_reviews.php" class="btn btn-cancel">Cancel</a>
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

<!-- Bootstrap JS (optional) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
