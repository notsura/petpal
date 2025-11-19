<?php
session_start();
require_once '../includes/db_connect.php';

// ensure logged in user
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
$user_id = (int)$_SESSION['user_id'];

/* -------------------------
   Helpers
   ------------------------- */
function timeAgo($time) {
    $t = time() - strtotime($time);
    if ($t < 60) return $t . "s ago";
    if ($t < 3600) return floor($t/60) . "m ago";
    if ($t < 86400) return floor($t/3600) . "h ago";
    return floor($t/86400) . "d ago";
}
function shortText($text, $len = 140) {
    $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)));
    if (mb_strlen($text) <= $len) return $text;
    return mb_substr($text, 0, $len-3) . '...';
}
function detectBookingSubtype($message) {
    $m = strtolower($message);
    if (strpos($m, 'accepted') !== false || strpos($m, 'approved') !== false) {
        return ['icon'=>'check-circle', 'color'=>'success', 'label'=>'Accepted'];
    }
    if (strpos($m, 'rejected') !== false) {
        return ['icon'=>'x-circle', 'color'=>'danger', 'label'=>'Rejected'];
    }
    if (strpos($m, 'cancel') !== false || strpos($m, 'cancelled') !== false) {
        return ['icon'=>'slash', 'color'=>'warning', 'label'=>'Cancelled'];
    }
    if (strpos($m, 'completed') !== false || strpos($m, 'complete') !== false) {
        return ['icon'=>'award', 'color'=>'primary', 'label'=>'Completed'];
    }
    if (strpos($m, 'pending') !== false) {
        return ['icon'=>'hourglass', 'color'=>'secondary', 'label'=>'Pending'];
    }
    return ['icon'=>'calendar', 'color'=>'secondary', 'label'=>'Booking'];
}
function detectByType($type, $message) {
    $t = strtolower($type);
    if ($t === 'message' || $t === 'chat') return ['icon'=>'message-circle', 'color'=>'info', 'label'=>'Message'];
    if ($t === 'cancelled' || $t === 'cancel') return ['icon'=>'slash', 'color'=>'warning', 'label'=>'Cancelled'];
    if ($t === 'rejected') return ['icon'=>'x-circle', 'color'=>'danger', 'label'=>'Rejected'];
    if ($t === 'review') return ['icon'=>'star', 'color'=>'primary', 'label'=>'Review'];
    if ($t === 'booking') return detectBookingSubtype($message);
    return ['icon'=>'bell', 'color'=>'secondary', 'label'=>ucfirst($type)];
}

/* -------------------------
   Fetch notifications
   ------------------------- */
// fetch (we show latest first)
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// mark them read (you previously wanted this behavior)
$mark = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
$mark->execute([$user_id]);

/* -------------------------
   Grouping helper
   ------------------------- */
function groupKey($dt) {
    $ts = strtotime($dt);
    $today_start = strtotime("today 00:00");
    $yesterday_start = strtotime("yesterday 00:00");
    $week_ago = strtotime("-7 days");
    if ($ts >= $today_start) return 'Today';
    if ($ts >= $yesterday_start && $ts < $today_start) return 'Yesterday';
    if ($ts >= $week_ago) return 'This Week';
    return 'Older';
}

// build grouped array
$groups = ['Today'=>[], 'Yesterday'=>[], 'This Week'=>[], 'Older'=>[]];
foreach ($notifications as $n) {
    $key = groupKey($n['created_at']);
    $groups[$key][] = $n;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Notifications — PawPal</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
<script src="https://unpkg.com/lucide@latest"></script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
:root{
  --bg:#f4f6fb;
  --card:#ffffff;
  --muted:#6c757d;

  --success:#16a34a;    --success-rgb:22,163,74;
  --danger:#dc2626;     --danger-rgb:220,38,38;
  --warning:#d97706;    --warning-rgb:217,119,6;
  --primary:#2563eb;    --primary-rgb:37,99,235;
  --info:#0ea5e9;       --info-rgb:14,165,233;
  --secondary:#6b7280;  --secondary-rgb:107,114,128;
}

body { background: var(--bg); font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial; }
.wrap{ max-width:950px; margin:36px auto; padding:0 16px; }
.panel { background: linear-gradient(180deg, rgba(255,255,255,0.90), rgba(255,255,255,0.98)); border-radius:14px; padding:20px; box-shadow: 0 10px 30px rgba(22, 28, 45, 0.06); }
.head { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px; }
h1 { font-size:22px; margin:0; font-weight:700; }
.sub { color:var(--muted); font-size:14px; }

.section-title { margin:18px 0 8px 0; font-weight:700; color:#111; font-size:0.95rem; }
.notif-list { display:flex; flex-direction:column; gap:10px; }

.notif-row { display:flex; gap:12px; align-items:flex-start; padding:14px; border-radius:12px; background:transparent; transition:all .14s ease; border:1px solid rgba(15,23,42,0.03); }
.notif-row.unread { background: linear-gradient(90deg, rgba(99,102,241,0.06), rgba(56,189,248,0.02)); border-left:4px solid rgba(99,102,241,0.18); }
.notif-row:hover { transform:translateY(-4px); box-shadow: 0 10px 22px rgba(15,23,42,0.06); background: #fff; }

.icon-wrap { width:52px; height:52px; border-radius:12px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.notif-body { flex:1; min-width:0; }
.notif-title { display:flex; justify-content:space-between; gap:12px; align-items:flex-start; }
.msg { font-weight:600; font-size:15px; color:#0f172a; }
.meta { display:flex; gap:10px; align-items:center; margin-top:6px; color:var(--muted); font-size:13px; flex-wrap:wrap; }

/* colored icon backgrounds using rgb vars */
.icon-success { background: rgba(var(--success-rgb),0.12); color:var(--success); }
.icon-danger { background: rgba(var(--danger-rgb),0.12); color:var(--danger); }
.icon-warning { background: rgba(var(--warning-rgb),0.12); color:var(--warning); }
.icon-primary { background: rgba(var(--primary-rgb),0.12); color:var(--primary); }
.icon-info { background: rgba(var(--info-rgb),0.12); color:var(--info); }
.icon-secondary { background: rgba(var(--secondary-rgb),0.12); color:var(--secondary); }

.badge-type { font-size:12px; padding:5px 9px; border-radius:999px; font-weight:600; text-transform:uppercase; letter-spacing:.6px; }
.time { color:var(--muted); font-size:13px; white-space:nowrap; margin-left:8px; }

/* empty state */
.empty-state { text-align:center; padding:36px 12px; color:var(--muted); }
.small-muted { color:var(--muted); font-size:13px; }

/* mobile compact adjustments */
@media (max-width:540px){
  .icon-wrap { width:44px; height:44px; }
  .msg { font-size:14px; }
}
</style>
</head>
<body>
<div class="wrap">
  <div class="panel">
    <div class="head">
      <div>
        <h1>Notifications</h1>
        <div class="sub">Recent activity about your bookings, messages and reviews.</div>
      </div>
      <div class="text-end">
        <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
      </div>
    </div>

    <?php
    $any = false;
    foreach ($groups as $label => $items) {
        if (empty($items)) continue;
        $any = true;
        echo '<div class="section-title">'.htmlspecialchars($label).'</div>';
        echo '<div class="notif-list">';
        foreach ($items as $n) {
            $was_unread = !$n['is_read'];
            $meta = detectByType($n['type'], $n['message']);
            if (strtolower($n['type']) === 'booking') $meta = detectBookingSubtype($n['message']);
            $icon = $meta['icon'] ?? 'bell';
            $color = $meta['color'] ?? 'secondary';
            $labelType = $meta['label'] ?? ucfirst($n['type']);
            $preview = shortText($n['message'], 160);
            $timeago = timeAgo($n['created_at']);
            $fulltime = date('d M Y, h:i A', strtotime($n['created_at']));
            // choose icon class for background
            $iconClass = "icon-{$color}";
            ?>
            <div class="notif-row <?= $was_unread ? 'unread' : '' ?>">
              <div class="icon-wrap <?= htmlspecialchars($iconClass) ?>">
                <i data-lucide="<?= htmlspecialchars($icon) ?>"></i>
              </div>

              <div class="notif-body">
                <div class="notif-title">
                  <div style="min-width:0">
                    <div class="msg"><?= htmlspecialchars($preview) ?></div>
                    
                  </div>

                  <div class="text-end">
                    <div>
                      <span class="badge-type badge bg-<?= htmlspecialchars($color) ?>"><?= htmlspecialchars($labelType) ?></span>
                    </div>
                    <div class="time"><?= htmlspecialchars($fulltime) ?></div>
                  </div>
                </div>
              </div>
            </div>
        <?php
        } // end foreach items
        echo '</div>'; // notif-list
    } // end foreach groups

    if (!$any) {
        ?>
        <div class="empty-state">
          <svg width="96" height="96" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 15v4a2 2 0 0 1-2 2H7l-4 0"></path>
            <path d="M7 8V4a2 2 0 0 1 2-2h8l4 0"></path>
          </svg>
          <p class="mt-3 mb-0">You don't have any notifications yet.</p>
          <p class="small-muted">We'll notify you when sitters accept, cancel, or message you.</p>
        </div>
    <?php } ?>
  </div>
</div>

<script>lucide.createIcons();</script>
</body>
</html>
