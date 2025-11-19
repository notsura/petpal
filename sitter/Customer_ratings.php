<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/notification_helper.php'; // assumes addNotification($conn, $user_id, $type, $message)

if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit();
}

$sitter_id = (int)$_SESSION['sitter_id'];

/* === Helpers === */
function short_preview($text, $len = 120) {
    $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)));
    if (mb_strlen($text) <= $len) return $text;
    return mb_substr($text, 0, $len - 3) . '...';
}

/* === Fetch sitter info === */
$stmt = $conn->prepare("SELECT full_name FROM sitters WHERE id = ? LIMIT 1");
$stmt->execute([$sitter_id]);
$sitter = $stmt->fetch(PDO::FETCH_ASSOC);
$sitter_name = $sitter['full_name'] ?? 'Sitter';

/* === Handle reply add/edit/delete === */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add/Edit reply
    if (isset($_POST['reply_review_id'])) {
        $reply_id = intval($_POST['reply_review_id']);
        $reply_text = trim($_POST['reply_text']);

        // fetch current row to detect change and get user_id
        $get = $conn->prepare("SELECT sitter_reply, user_id FROM reviews WHERE id = ? AND sitter_id = ? LIMIT 1");
        $get->execute([$reply_id, $sitter_id]);
        $row = $get->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            // update reply (allow empty -> will be saved as empty string; prefer NULL if you want)
            $up = $conn->prepare("UPDATE reviews SET sitter_reply = ? WHERE id = ? AND sitter_id = ?");
            $up->execute([$reply_text, $reply_id, $sitter_id]);
            $_SESSION['toast'] = "Reply saved successfully!";

            // Send notification to review owner when a reply is added OR edited
            // We send for both add and edit (you chose A).
            $user_id = (int)$row['user_id'];

            // Build notification text (short preview)
            $preview = short_preview($reply_text, 140);
            if ($preview === '') $preview = 'Sitter replied to your review.';

            $notif_msg = "{$sitter_name} replied to your review. Reply: \"{$preview}\"";

            // Use helper if available
            if (function_exists('addNotification')) {
                addNotification($conn, $user_id, 'reply', $notif_msg);
            } else {
                // fallback direct insert if helper missing
                $ins = $conn->prepare("INSERT INTO notifications (user_id, type, message, is_read, created_at) VALUES (?, 'reply', ?, 0, NOW())");
                $ins->execute([$user_id, $notif_msg]);
            }
        } else {
            $_SESSION['toast'] = "Reply failed: review not found or not yours.";
        }

    // Delete reply
    } elseif (isset($_POST['delete_reply_id'])) {
        $delete_id = intval($_POST['delete_reply_id']);

        // ensure the review belongs to this sitter and then clear sitter_reply
        $del = $conn->prepare("UPDATE reviews SET sitter_reply = NULL WHERE id = ? AND sitter_id = ?");
        $del->execute([$delete_id, $sitter_id]);
        $_SESSION['toast'] = "Reply deleted!";
        // (no notification on delete)
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

/* === Fetch sitter reviews ===
   Table columns confirmed:
   id, booking_id, user_id, sitter_id, rating, comment, sitter_reply, created_at
*/
$stmt = $conn->prepare("SELECT r.*, u.name AS reviewer 
                        FROM reviews r 
                        LEFT JOIN users u ON r.user_id = u.id 
                        WHERE r.sitter_id = ? 
                        ORDER BY r.created_at DESC");
$stmt->execute([$sitter_id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* === Fetch averages === */
$avg_stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM reviews WHERE sitter_id = ?");
$avg_stmt->execute([$sitter_id]);
$avg_data = $avg_stmt->fetch(PDO::FETCH_ASSOC);
$avg_rating = floatval($avg_data['avg_rating'] ?? 0);
$total_reviews = intval($avg_data['total_reviews'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Your Reviews - <?= htmlspecialchars($sitter_name) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body {
    background: linear-gradient(135deg,#f1f8ff,#fff3f3);
    font-family: "Poppins",sans-serif;
}
.section-card {
    max-width: 880px;
    margin: 40px auto;
    padding: 35px;
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
}
.section-card h3 {
    font-weight: 600;
    color: #333;
    margin-bottom: 20px;
}
.avg-rating {
    font-size: 1.1rem;
    margin-bottom: 25px;
}
.avg-rating .stars i { color: #ffc107; }
.review-card {
    background: #f9fbff;
    border-radius: 14px;
    padding: 20px 24px;
    margin-bottom: 20px;
    border: 1px solid #e6ebf5;
    transition: all .2s;
}
.review-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.06);
}
.review-header {
    display: flex;
    align-items: center;
    gap: 10px;
}
.review-header img {
    width: 45px; height: 45px;
    border-radius: 50%;
}
.review-header strong { color:#222; }
.review-header .stars { color:#ffb400; margin-left:5px; }
.review-header .date {
    margin-left:auto;
    color:#777;
    font-size:0.85rem;
}
.review-comment {
    margin-top: 10px;
    font-size: 0.95rem;
    color: #444;
}
.sitter-reply {
    margin-top: 15px;
    background: #e7f9ef;
    border-left: 4px solid #34a853;
    border-radius: 10px;
    padding: 12px 15px;
    color: #1b5e20;
    position: relative;
}
.reply-actions {
    position: absolute;
    top: 5px;
    right: 10px;
}
.reply-actions button {
    border: none;
    background: transparent;
    color: #1b5e20;
    cursor: pointer;
    margin-left: 5px;
    transition: color .2s;
}
.reply-actions button:hover { color: #2e7d32; }
.reply-btn {
    margin-top: 10px;
    background: #e3f2fd;
    color: #1565c0;
    border: none;
    border-radius: 8px;
    padding: 7px 14px;
    font-size: 0.9rem;
    transition: all .3s;
}
.reply-btn:hover {
    background: #bbdefb;
    transform: scale(1.05);
}
.reply-form {
    margin-top: 10px;
    display: none;
    animation: fadeIn .3s ease;
}
.reply-form textarea { resize: none; }
.modal-content { border-radius: 14px; }
.modal-header {
    background: linear-gradient(135deg,#4caf50,#66bb6a);
    color: #fff;
    border-top-left-radius: 14px;
    border-top-right-radius: 14px;
}
.toast-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 1080;
}
.toast {
    background: #43a047;
    color: #fff;
    border-radius: 10px;
    padding: 10px 15px;
    box-shadow: 0 3px 6px rgba(0,0,0,0.15);
    animation: slideIn .4s ease;
}
@keyframes fadeIn {
    from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}
}
@keyframes slideIn {
    from{opacity:0;transform:translateX(50px);}to{opacity:1;transform:translateX(0);}
}
</style>
</head>
<body>

<div class="section-card">
    <a href="dashboard.php" class="btn btn-outline-secondary mb-3"><i class="fas fa-arrow-left"></i> Back</a>
    <h3><i class="fas fa-star text-warning"></i> Reviews for Your Services</h3>

    <div class="avg-rating">
        <strong>Average Rating:</strong> <?= number_format($avg_rating,1) ?>
        <span class="stars">
        <?php
        for ($i = 1; $i <= 5; $i++) {
            if ($i <= floor($avg_rating)) echo '<i class="fas fa-star"></i>';
            elseif ($i - 0.5 == $avg_rating) echo '<i class="fas fa-star-half-alt"></i>';
            else echo '<i class="far fa-star"></i>';
        }
        ?>
        </span>
        (<?= $total_reviews ?> reviews)
    </div>

    <?php if (!empty($reviews)): ?>
        <?php foreach ($reviews as $review): ?>
        <div class="review-card">
            <div class="review-header">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($review['reviewer'] ?? 'User') ?>&background=random" alt="User">
                <strong><?= htmlspecialchars($review['reviewer'] ?? 'Anonymous') ?></strong>
                <span class="stars">
                    <?php
                    for ($i = 1; $i <= 5; $i++) {
                        echo $i <= $review['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                    }
                    ?>
                </span>
                <span class="date"><?= date('M d, Y', strtotime($review['created_at'])) ?></span>
            </div>

            <div class="review-comment"><?= nl2br(htmlspecialchars($review['comment'])) ?></div>

            <?php if (!empty($review['sitter_reply'])): ?>
                <div class="sitter-reply">
                    <div class="reply-actions">
                        <button onclick="editReply(<?= $review['id'] ?>, '<?= htmlspecialchars($review['sitter_reply'], ENT_QUOTES) ?>')"><i class="fas fa-edit"></i></button>
                        <button onclick="deleteReply(<?= $review['id'] ?>)"><i class="fas fa-trash"></i></button>
                    </div>
                    <strong>Your Reply:</strong> <?= nl2br(htmlspecialchars($review['sitter_reply'])) ?>
                </div>
            <?php else: ?>
                <button class="reply-btn" onclick="toggleReply(this)"><i class="fa-solid fa-reply"></i> Reply</button>
                <form method="post" class="reply-form">
                    <input type="hidden" name="reply_review_id" value="<?= $review['id'] ?>">
                    <textarea name="reply_text" class="form-control mb-2 mt-2" rows="2" placeholder="Write your reply..."></textarea>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-paper-plane"></i> Submit</button>
                </form>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="text-center text-muted">No reviews yet for your services.</p>
    <?php endif; ?>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-3">
      <form method="post">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fa-solid fa-pen-to-square me-1"></i> Edit Your Reply</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="reply_review_id" id="editReplyId">
          <textarea name="reply_text" id="editReplyText" class="form-control" rows="3"></textarea>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success"><i class="fa-solid fa-check"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Delete Confirmation -->
<form id="deleteForm" method="post" style="display:none;">
  <input type="hidden" name="delete_reply_id" id="deleteReplyId">
</form>

<!-- Toast Notification -->
<?php if (isset($_SESSION['toast'])): ?>
<div class="toast-container">
  <div class="toast show">
    <i class="fa-solid fa-circle-check me-2"></i> <?= htmlspecialchars($_SESSION['toast']) ?>
  </div>
</div>
<?php unset($_SESSION['toast']); endif; ?>

<script>
function toggleReply(btn) {
    const form = btn.nextElementSibling;
    form.style.display = (form.style.display === 'block') ? 'none' : 'block';
}
function editReply(id, text) {
    document.getElementById('editReplyId').value = id;
    document.getElementById('editReplyText').value = text;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
function deleteReply(id) {
    if (confirm('Are you sure you want to delete this reply?')) {
        document.getElementById('deleteReplyId').value = id;
        document.getElementById('deleteForm').submit();
    }
}
setTimeout(() => {
  const toast = document.querySelector('.toast');
  if (toast) toast.remove();
}, 3000);
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
