<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
}
$csrf = $_SESSION['csrf_token'];

$user_id = (int)$_SESSION['user_id'];

// Fetch reviews with booking -> service name
$q = "
    SELECT 
      r.id, r.rating, r.comment, r.created_at, r.sitter_reply,
      s.full_name AS sitter_name,
      r.booking_id,
      b.service_id,
      ss.service_name
    FROM reviews r
    JOIN sitters s ON r.sitter_id = s.id
    LEFT JOIN bookings b ON b.id = r.booking_id
    LEFT JOIN sitter_services ss ON ss.id = b.service_id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
";
$stmt = $conn->prepare($q);
$stmt->execute([$user_id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Toast via GET (Method A)
$msg = $_GET['msg'] ?? '';
$showToast = in_array($msg, ['deleted', 'edited']);
$toastText = '';
if ($msg === 'deleted') $toastText = 'Review deleted successfully!';
if ($msg === 'edited')  $toastText = 'Review updated successfully!';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<title>My Reviews - PawPal</title>
<meta name="viewport" content="width=device-width,initial-scale=1" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
/* Base */
body{ background:#f3f7fb; font-family:Inter,system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial; color:#213043; margin:0; padding:0; }
.container{ max-width:780px; margin:44px auto; padding:0 16px; }

/* Header */
.header{ display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
.page-title{ font-weight:700; font-size:22px; color:#10304a; }

/* Card */
.card-review{ border-radius:30px; border:1px solid #e6eef6; background:#fff; padding:12px 20px; box-shadow:0 6px 20px rgba(18,34,47,0.04); transition: transform .18s, box-shadow .18s; }
.card-review:hover{ transform:translateY(-4px); box-shadow:0 14px 36px rgba(18,34,47,0.06); }

/* Top row */
.sitter-name{ font-weight:600; font-size:16px; color:#122233; }
.meta-row{ display:flex; gap:10px; align-items:center; color:#6b7a86; font-size:.92rem; margin-top:4px; }

/* Rating */
.rating-value{ font-weight:700; color:#0f6fe6; font-size:1rem; }
.rating-label{ color:#6b7a86; font-size:12px; font-weight:600; }

/* Comment spacing tightened */
.comment{ margin: top 0.1em; color:#2f3a3f; line-height:0.05em; font-size:.90rem; }

/* Action pill */
.action-pill{ display:inline-flex; gap:8px; align-items:center; background:#eef9ef; border-radius:10px; padding:6px 8px; }
.icon-btn{ display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; border-radius:8px; background:transparent; border:0; color:#166b2e; cursor:pointer; font-size:16px; transition: background .15s, transform .12s; }
.icon-btn:hover{ background:rgba(22,107,46,0.08); transform:translateY(-2px); }

/* Reply toggle and box (smooth) */
.reply-toggle{ font-size:14px; color:#0d6efd; text-decoration:none; display:inline-flex; gap:8px; align-items:center; cursor:pointer; user-select:none; }
.reply-toggle .arrow{ transition: transform .22s ease; display:inline-block; }
.reply-box{
    max-height:0;
    overflow:hidden;
    opacity:0;
    transition: max-height .32s ease, opacity .28s ease;
    margin-top:10px;
    background:#f6fbf7;
    padding:12px;
    border-radius:12px;
    color:#125d2f;
}
/* when open we add .open class via JS */
.reply-box.open{ opacity:1; }

/* Empty */
.empty-note{ text-align:center; padding:38px 18px; color:#5b6b75; background:#fbfdff; border:1px solid #eef6ff; border-radius:12px; }

/* Toast */
.toast-fixed{ position:fixed; top:22px; right:22px; z-index:1080; min-width:320px; }
.toast-box{ display:flex; gap:12px; align-items:center; background:#2f9c46; color:#fff; padding:12px 18px; border-radius:10px; box-shadow:0 8px 30px rgba(47,156,70,0.18); font-weight:600; }

/* responsive spacing */
.row-cards{ display:flex; flex-direction:column; gap:14px; }
@media (max-width:640px){
    .card-review{ padding:14px; }
    .meta-row{ gap:8px; }
}
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <div class="page-title"><i class="fa-solid fa-comments"></i> My Reviews</div>
        <div><a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a></div>
    </div>

    <?php if (empty($reviews)): ?>
        <div class="empty-note">You haven't submitted any reviews yet.</div>
    <?php else: ?>
        <div class="row-cards">
            <?php foreach ($reviews as $r):
                $id = (int)$r['id'];
                $sitter = htmlspecialchars($r['sitter_name']);
                $rating = number_format(floatval($r['rating']), 1);
                $comment = nl2br(htmlspecialchars($r['comment']));
                $created = date('M d, Y h:i A', strtotime($r['created_at']));
                $reply = $r['sitter_reply'] ?? '';
                $service_name = !empty($r['service_name']) ? htmlspecialchars($r['service_name']) : null;
            ?>
            <div class="card-review">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="sitter-name"><?= $sitter ?></div>
                        <div class="meta-row">
                            <div class="small-muted"><?= $created ?></div>
                            <?php if ($service_name): ?>
                                <div style="background:#f1f8ff;color:#1a66b8;padding:4px 8px;border-radius:999px;font-weight:600;font-size:0.86rem;">
                                    <?= $service_name ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="text-end">
                        <div class="rating-value"><?= $rating ?></div>
                        <div class="rating-label">Rating</div>

                        <div style="margin-top:8px;">
                            <div class="action-pill" role="group" aria-label="Review actions">
                                <a href="edit_review.php?id=<?= $id ?>" class="icon-btn" title="Edit review"><i class="fa-solid fa-pen-to-square"></i></a>

                                <form method="POST" action="delete_review.php" style="display:inline-block;margin:0;">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                    <button type="submit" class="icon-btn" title="Delete review" onclick="return confirm('Delete this review? This cannot be undone.')">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="comment"><?= $comment ?: '<em class="small-muted">No comment</em>' ?></div>

                <?php if (!empty($reply)): ?>
                    <div style="margin-top:12px;">
                        <div class="reply-toggle" onclick="toggleReply(<?= $id ?>)">
                            <span class="arrow" id="arrow<?= $id ?>"><i class="fa-solid fa-angle-down"></i></span>
                            <span>View Sitter Reply</span>
                        </div>

                        <div id="reply_box<?= $id ?>" class="reply-box" aria-hidden="true">
                            <strong style="display:flex;align-items:center;gap:8px;">
                                <i class="fa-solid fa-user-pen" style="color:#1a6b38"></i> Sitter Reply:
                            </strong>
                            <div style="margin-top:8px;"><?= nl2br(htmlspecialchars($reply)) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($showToast && $toastText): ?>
<div class="toast-fixed" id="successToast">
    <div class="toast-box">
        <i class="fa-solid fa-circle-check"></i>
        <div><?= htmlspecialchars($toastText) ?></div>
    </div>
</div>
<?php endif; ?>

<script>
/* smooth open/close (height + opacity) and arrow rotate */
function toggleReply(id){
    const box = document.getElementById('reply_box'+id);
    const arrow = document.getElementById('arrow'+id);
    if(!box) return;

    const isOpen = box.classList.contains('open');

    if(isOpen){
        // close
        box.style.maxHeight = box.scrollHeight + 'px'; // set current for smooth collapse
        // allow next tick to animate to 0
        requestAnimationFrame(()=> {
            box.style.maxHeight = '0';
            box.style.opacity = '0';
        });
        box.classList.remove('open');
        if(arrow) arrow.style.transform = 'rotate(0deg)';
    } else {
        // open
        box.classList.add('open');
        box.style.maxHeight = box.scrollHeight + 'px';
        box.style.opacity = '1';
        if(arrow) arrow.style.transform = 'rotate(180deg)';
        // remove max-height after transition so it can grow naturally if content changes
        setTimeout(()=> { box.style.maxHeight = 'none'; }, 400);
    }
}

/* toast auto-hide and remove msg from URL */
(function(){
    const toast = document.getElementById('successToast');
    if(!toast) return;
    setTimeout(()=>{
        toast.style.transition = 'opacity 300ms, transform 300ms';
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-8px)';
        setTimeout(()=>{
            toast.remove();
            if(history.replaceState){
                const url = new URL(window.location);
                url.searchParams.delete('msg');
                history.replaceState({}, document.title, url.toString());
            }
        }, 350);
    }, 3500);
})();
</script>

</body>
</html>
