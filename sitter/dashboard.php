<?php
session_start();
require_once '../includes/db_connect.php'; // adjust path if different

// === Auth ===
if (!isset($_SESSION['sitter_id'])) {
    header("Location: ../login.php");
    exit;
}
$sitter_id = (int) $_SESSION['sitter_id'];

// === Helpers: check table exists ===
function table_exists($conn, $table) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
    $stmt->execute([$table]);
    return (bool)$stmt->fetchColumn();
}

// === Default stats ===
$services_count = 0;
$upcoming_count = 0;
$pending_count = 0;
$earnings = 0.00;
$unread_messages = 0;

// === Fetch sitter basic info ===
$stmt = $conn->prepare("SELECT full_name, profile_photo_path, status, created_at FROM sitters WHERE id = ?");
$stmt->execute([$sitter_id]);
$sitter = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$sitter) {
    echo "Sitter account not found.";
    exit;
}
$full_name = htmlspecialchars($sitter['full_name'] ?? 'Sitter');
$profile_photo = !empty($sitter['profile_photo_path'])
    ? "../uploads/sitters/" . basename($sitter['profile_photo_path'])
    : "assets/default-avatar.png";  // fallback

$status = $sitter['status'] ?? 'pending';

// === Services count (optional table sitter_services) ===
if (table_exists($conn, 'sitter_services')) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM sitter_services WHERE sitter_id = ?");
    $stmt->execute([$sitter_id]);
    $services_count = (int)$stmt->fetchColumn();
}

// === Bookings: upcoming & pending (optional table bookings) ===
if (table_exists($conn, 'bookings')) {
    // upcoming: only accepted bookings with service_date >= today
    $stmt = $conn->prepare("SELECT COUNT(*) 
                            FROM bookings 
                            WHERE sitter_id = ? 
                              AND status = 'accepted' 
                              AND service_date >= CURDATE()");
    $stmt->execute([$sitter_id]);
    $upcoming_count = (int)$stmt->fetchColumn();

    // pending requests: status = pending
    $stmt = $conn->prepare("SELECT COUNT(*) 
                            FROM bookings 
                            WHERE sitter_id = ? 
                              AND status = 'pending'");
    $stmt->execute([$sitter_id]);
    $pending_count = (int)$stmt->fetchColumn();
}


// === Earnings (optional table payments) ===
if (table_exists($conn, 'payments')) {
    $stmt = $conn->prepare("SELECT IFNULL(SUM(amount),0) FROM payments WHERE sitter_id = ? AND status = 'completed'");
    $stmt->execute([$sitter_id]);
    $earnings = (float)$stmt->fetchColumn();
}

// === Unread messages for sitter ===
$unread_messages = 0;
if (table_exists($conn, 'messages')) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM messages m
        JOIN bookings b ON m.booking_id = b.id
        WHERE b.sitter_id = ? 
          AND m.sender_type='user' 
          AND m.seen_at IS NULL
    ");
    $stmt->execute([$sitter_id]);
    $unread_messages = (int)$stmt->fetchColumn();
}



// === Notifications (optional table notifications) ===
$unread_notifications = 0;
if (table_exists($conn, 'notifications')) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM notifications WHERE sitter_id = ? AND is_read = 0");
    $stmt->execute([$sitter_id]);
    $unread_notifications = (int)$stmt->fetchColumn();
}



// Format numbers for display
$earnings_display = number_format($earnings, 2);
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>PawPal — Sitter Dashboard</title>

<!-- Fonts + icons -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
:root{
  --bg:#f4f7fb; --card:#ffffff; --accent:#2ecc71; --muted:#6b7280; --glass: rgba(255,255,255,0.65);
}
*{box-sizing:border-box}
body{font-family:'Inter',system-ui,-apple-system,Segoe UI,Roboto,"Helvetica Neue",Arial; background:var(--bg); margin:0; color:#0f172a;}
.topbar{height:72px;background:linear-gradient(90deg,var(--accent),#16a34a);display:flex;align-items:center;justify-content:space-between;padding:0 20px;color:#fff;box-shadow:0 6px 18px rgba(16,24,40,0.06)}
.brand{display:flex;align-items:center;gap:12px}
.logo{width:44px;height:44px;border-radius:10px;background:rgba(255,255,255,0.12);display:flex;align-items:center;justify-content:center;font-weight:700}
.container{max-width:1100px;margin:22px auto;padding:0 18px}
.header-row{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:18px}
.sitter-card{display:flex;align-items:center;gap:14px;background:var(--card);padding:14px;border-radius:12px;box-shadow:0 6px 18px rgba(16,24,40,0.04)}
.avatar{width:72px;height:72px;border-radius:12px;object-fit:cover;border:3px solid #fff;box-shadow:0 6px 18px rgba(16,24,40,0.06)}
.sitter-meta{min-width:0}
.sitter-meta h2{margin:0;font-size:18px}
.sitter-meta p{margin:6px 0 0 0;color:var(--muted);font-size:13px}
.badge{display:inline-block;padding:6px 10px;border-radius:999px;font-weight:600;font-size:12px}
.badge.approved{background:#ecfdf5;color:#065f46}
.badge.pending{background:#fff7ed;color:#92400e}
.badge.rejected{background:#fff1f2;color:#7f1d1d}

/* grid cards */
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;margin-top:18px}
.card{background:var(--card);border-radius:14px;padding:18px;box-shadow:0 10px 30px rgba(15,23,42,0.04);transition:transform .25s ease,box-shadow .25s ease;display:flex;flex-direction:column;gap:10px}
.card:hover{transform:translateY(-6px);box-shadow:0 18px 40px rgba(15,23,42,0.08)}
.card .title{display:flex;align-items:center;gap:12px}
.card .icon{width:48px;height:48px;border-radius:10px;background:linear-gradient(180deg,rgba(0,0,0,0.03),transparent);display:flex;align-items:center;justify-content:center;color:var(--accent);font-size:18px}
.stat{font-size:28px;font-weight:700;color:#0f172a}
.stat-sub{color:var(--muted);font-size:13px}

/* action row */
.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:8px}
.btn{background:var(--accent);color:#fff;padding:9px 14px;border-radius:10px;text-decoration:none;font-weight:600;display:inline-flex;gap:8px;align-items:center}
.btn.secondary{background:#334155;color:#fff}

/* small helpers */
.kicker{font-size:13px;color:var(--muted);margin-bottom:8px}
.small{font-size:13px;color:var(--muted)}

.position-relative { position: relative; }

.badge-unread {
    position: absolute;
    top: -5px;
    right: -5px;
    width: 10px;
    height: 10px;
    background: red;
    border-radius: 50%;
}


/* counter animation */
.counter{display:inline-block}
@media (max-width:880px){.header-row{flex-direction:column;align-items:stretch}.sitter-card{width:100%}}
</style>
</head>
<body>

<!-- Topbar -->
<div class="topbar">
  <div class="brand">
    <div class="logo">PP</div>
    <div>
      <div style="font-weight:700">PawPal</div>
      <div style="font-size:12px;opacity:.9">Sitter Dashboard</div>
    </div>
  </div>

  
</div>

<div class="container">
  <!-- header row -->
  <div class="header-row">
    <div class="sitter-card">
      <img src="<?php echo htmlspecialchars($profile_photo); ?>" alt="avatar" class="avatar">

      <div class="sitter-meta">
        <h2><?php echo $full_name; ?></h2>
        <p class="small">Member since <?php echo date('M j, Y', strtotime($sitter['created_at'] ?? date('Y-m-d'))); ?></p>
        <div style="margin-top:8px">
          <?php if ($status === 'approved'): ?>
            <span class="badge approved">Approved</span>
          <?php elseif ($status === 'pending'): ?>
            <span class="badge pending">Pending</span>
          <?php else: ?>
            <span class="badge rejected">Rejected</span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px">
      <div class="kicker">Quick Actions</div>
      <div class="actions">
        <a class="btn" href="view_bookings.php"><i class="fa-solid fa-calendar-check"></i> Bookings</a>
        <a class="btn position-relative" href="messages.php">
    <i class="fa-solid fa-envelope"></i> Messages
    <?php if($unread_messages > 0): ?>
        <span class="badge-unread"></span>
    <?php endif; ?>
</a>

        <a class="btn" href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
      </div>
    </div>
  </div>

  <!-- stats grid -->
  <div class="grid">
    <div class="card">
      <div class="title"><div class="icon"><i class="fa-solid fa-list"></i></div><div><div class="small">Services</div><div class="stat"><span class="counter" data-target="<?php echo $services_count; ?>">0</span></div></div></div>
      <div class="stat-sub">Services you've listed</div>
      <div style="margin-top:auto;"><a href="manage_services.php" class="small">Manage services →</a></div>
    </div>

    <div class="card">
      <div class="title"><div class="icon"><i class="fa-solid fa-calendar-days"></i></div><div><div class="small">Upcoming</div><div class="stat"><span class="counter" data-target="<?php echo $upcoming_count; ?>">0</span></div></div></div>
      <div class="stat-sub">Bookings starting today or later</div>
      <div style="margin-top:auto;"><a href="view_bookings.php" class="small">View bookings →</a></div>
    </div>

    <div class="card">
      <div class="title"><div class="icon"><i class="fa-solid fa-hourglass-half"></i></div><div><div class="small">Requests</div><div class="stat"><span class="counter" data-target="<?php echo $pending_count; ?>">0</span></div></div></div>
      <div class="stat-sub">Pending booking requests</div>
      <div style="margin-top:auto;"><a href="bookings.php?filter=pending" class="small">Review requests →</a></div>
    </div>



<div class="card">
  <div class="title">
    <div class="icon"><i class="fa-solid fa-chart-line"></i></div>
    <div>
      <div class="small">Performance</div>
      <div class="stat">Overview</div>
    </div>
  </div>
  <div class="stat-sub">Quick performance snapshot</div>

  <div style="margin-top:auto;"><a href="performance.php" class="small">View performance →</a></div>
</div>

  </div>



  <!-- optional extra row -->
  <div class="grid" style="margin-top:20px">



    <div class="card">
      <div class="title"><div class="icon"><i class="fa-solid fa-user-check"></i></div><div><div class="small">Profile status</div><div class="stat"><?php echo ucfirst($status); ?></div></div></div>
      <div class="stat-sub">Application status</div>
      <div style="margin-top:auto;"><a href="edit_profile.php" class="small">Edit profile →</a></div>
    </div>

    <div class="card">
  <?php
  // Count not replied reviews (assuming table 'reviews' with 'sitter_id' and 'sitter_reply' column)
  $not_replied_reviews = 0;

  if (function_exists('table_exists') && table_exists($conn, 'reviews')) {
      $stmt = $conn->prepare("SELECT COUNT(*) FROM reviews WHERE sitter_id = ? AND (sitter_reply IS NULL OR sitter_reply = '')");
      $stmt->execute([$sitter_id]);
      $not_replied_reviews = (int)$stmt->fetchColumn();
  }
  ?>
  <div class="title">
    <div class="icon"><i class="fa-solid fa-star"></i></div>
    <div>
      <div class="small">Reviews</div>
      <div class="stat"><span class="counter" data-target="<?php echo $not_replied_reviews; ?>">0</span></div>
    </div>
  </div>
  <div class="stat-sub">Customer ratings</div>
  <div style="margin-top:auto;"><a href="Customer_ratings.php" class="small">View all →</a></div>
</div>

    

<div class="card">
  <div class="title">
    <div class="icon"><i class="fa-solid fa-comments"></i></div>
    <div>
      <div class="small">Feedback Center</div>
      <div class="stat">Feedback</div>
    </div>
  </div>
  <div class="stat-sub">Reach out to Admin</div>
  <div style="margin-top:auto;">
    <a href="feedback_submit.php" class="small">Go to Feedback →</a>
  </div>
</div>



<div class="card">
  <div class="title">
    <div class="icon"><i class="fa-solid fa-bell"></i></div>
    <div>
      <div class="small">Notifications</div>
      <div class="stat">
        <span class="counter" data-target="<?php echo (int)$unread_notifications; ?>">
          <?php echo (int)$unread_notifications; ?>
        </span>
      </div>
    </div>
  </div>
  <div class="stat-sub">Unread notifications</div>
  <div style="margin-top:auto;">
    <a href="notifications.php" class="small">View notifications →</a>
  </div>
</div>

  </div>

  
</div>

<!-- small JS counter animation -->
<script>
document.addEventListener('DOMContentLoaded', function(){
  const counters = document.querySelectorAll('.counter');
  counters.forEach(el => {
    const target = parseFloat(el.getAttribute('data-target')) || 0;
    const isMoney = el.parentElement && el.parentElement.previousElementSibling && el.parentElement.previousElementSibling.textContent.trim().toLowerCase().includes('earnings');
    let current = 0;
    const duration = 900;
    const stepTime = Math.max(10, Math.floor(duration / (target === 0 ? 1 : Math.abs(target))));
    const increment = target / (duration / stepTime);

    if (target === 0) {
      el.textContent = '0';
      return;
    }

    const timer = setInterval(() => {
      current += increment;
      if (current >= target) {
        el.textContent = (isMoney ? Number(target).toFixed(2) : Math.round(target));
        clearInterval(timer);
      } else {
        el.textContent = (isMoney ? Number(current).toFixed(2) : Math.round(current));
      }
    }, stepTime);
  });
});
</script>

</body>
</html>
