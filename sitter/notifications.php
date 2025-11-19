<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit();
}

$sitter_id = $_SESSION['sitter_id'];

// Filter option
$filter = $_GET['filter'] ?? 'all';
$now = new DateTime();
$today = $now->format('Y-m-d');
$yesterday = $now->sub(new DateInterval('P1D'))->format('Y-m-d');
$now = new DateTime(); // reset

$where = "";
$params = [$sitter_id];

switch($filter){
    case 'today':
        $where = " AND DATE(created_at) = ?";
        $params[] = $today;
        break;
    case 'yesterday':
        $where = " AND DATE(created_at) = ?";
        $params[] = $yesterday;
        break;
    case 'this_week':
        $where = " AND YEARWEEK(created_at,1) = YEARWEEK(NOW(),1)";
        break;
    case 'this_month':
        $where = " AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())";
        break;
    default:
        $where = "";
}

// Fetch filtered notifications
$stmt = $conn->prepare("SELECT * FROM notifications WHERE sitter_id = ? $where ORDER BY created_at DESC");
$stmt->execute($params);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mark all as read
$conn->prepare("UPDATE notifications SET is_read = 1 WHERE sitter_id = ?")->execute([$sitter_id]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sitter Notifications</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* --- Global --- */
* { box-sizing:border-box;margin:0;padding:0; }
body { font-family: 'Inter', sans-serif; background: #f0f2f7; color: #333; line-height: 1.5; }

/* --- Container --- */
.container { max-width: 650px; margin: 50px auto; padding: 20px; }

/* --- Main Card --- */
.main-card { background:#fff; border-radius:16px; padding:25px; box-shadow:0 8px 20px rgba(0,0,0,0.08); }

/* --- Header --- */
header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
header h2 { font-size:26px; display:flex; align-items:center; gap:10px; color:#1f2937; }
header a.back-btn { text-decoration:none;color:#fff;background:#3b82f6;padding:8px 14px;border-radius:8px;font-weight:500;font-size:14px;transition:0.2s; }
header a.back-btn:hover { background:#2563eb; }

/* --- Filter bar --- */
.filter-bar { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:25px; }
.filter-bar a {
    text-decoration:none;
    padding:6px 14px;
    border-radius:8px;
    background:#f3f4f6;
    color:#374151;
    font-size:14px;
    transition:0.2s;
}
.filter-bar a:hover { background:#e5e7eb; }
.filter-bar a.active { background:#3b82f6; color:#fff; }

/* --- Notification Cards --- */
.notification-list { display:flex; flex-direction:column; gap:12px; }
.card {
    display:flex; align-items:center; padding:14px 18px;
    border-radius:12px; background:#f9fafb; transition:transform 0.15s ease; position:relative;
}
.card:hover { transform:translateY(-2px); }

/* --- Icon --- */
.icon { width:48px;height:48px;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px;margin-right:16px; }
.icon.booking { background:#3b82f6; }
.icon.cancelled { background:#ef4444; }
.icon.message { background:#10b981; }
.icon.review { background:#f59e0b; }

/* --- Content --- */
.content { flex:1; }
.content p { font-size:15px;color:#1f2937;margin-bottom:6px; }
.time { font-size:13px;color:#6b7280; display:flex; align-items:center; gap:6px; }

/* --- Unread indicator --- */
.unread-dot { width:10px;height:10px;border-radius:50%;background:#3b82f6;position:absolute;top:14px;right:14px; }

/* --- Empty State --- */
.empty-state { text-align:center; color:#9ca3af; margin-top:40px; }
.empty-state i { font-size:36px; margin-bottom:12px; display:block; }
</style>
</head>
<body>

<div class="container">
    <div class="main-card">
        <header>
            <h2><i class="fas fa-bell"></i> Notifications</h2>
            <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back</a>
        </header>

        <!-- Filter -->
        <div class="filter-bar">
            <?php 
            $filters = ['all'=>'All', 'today'=>'Today', 'yesterday'=>'Yesterday', 'this_week'=>'This Week', 'this_month'=>'This Month'];
            foreach($filters as $key=>$label): ?>
                <a href="?filter=<?= $key ?>" class="<?= $filter==$key?'active':'' ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>

        <div class="notification-list">
        <?php if (!empty($notifications)): ?>
            <?php foreach ($notifications as $notif):
                $type = $notif['type'];
                $iconClass = $type;
            ?>
            <div class="card <?= $notif['is_read'] ? '' : 'unread' ?>">
                <?php if (!$notif['is_read']): ?>
                    <div class="unread-dot"></div>
                <?php endif; ?>
                <div class="icon <?= $iconClass ?>">
                    <?php if ($iconClass === 'booking'): ?><i class="fas fa-user-plus"></i>
                    <?php elseif ($iconClass === 'cancelled'): ?><i class="fas fa-ban"></i>
                    <?php elseif ($iconClass === 'message'): ?><i class="fas fa-comment-alt"></i>
                    <?php elseif ($iconClass === 'review'): ?><i class="fas fa-star-half-alt"></i>
                    <?php endif; ?>
                </div>
                <div class="content">
                    <p><?= htmlspecialchars($notif['message']) ?></p>
                    <div class="time"> <?= date("M d, Y • h:i A", strtotime($notif['created_at'])) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state"><i class="far fa-bell-slash"></i> No notifications yet.</div>
        <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
