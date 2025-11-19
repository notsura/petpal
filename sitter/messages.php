<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit();
}

$sitter_id = $_SESSION['sitter_id'];

// Fetch bookings with last message and unread count
$stmt = $conn->prepare("
    SELECT b.id AS booking_id, b.status, b.user_name, b.user_email AS email,
           m.message AS last_message, m.created_at AS last_time,
           IFNULL(unread.count,0) AS unread_count
    FROM bookings b
    LEFT JOIN (
        SELECT booking_id, message, created_at
        FROM messages
        WHERE id IN (
            SELECT MAX(id) FROM messages GROUP BY booking_id
        )
    ) m ON m.booking_id = b.id
    LEFT JOIN (
        SELECT booking_id, COUNT(*) AS count
        FROM messages
        WHERE sender_type='user' AND seen_at IS NULL
        GROUP BY booking_id
    ) unread ON unread.booking_id = b.id
    WHERE b.sitter_id = ? AND b.status IN ('accepted','completed','cancelled')
    ORDER BY 
        CASE WHEN b.status IN ('accepted','ongoing') THEN 1 ELSE 2 END,
        m.created_at DESC
");
$stmt->execute([$sitter_id]);
$chats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to generate a consistent color for a user
function getUserColor($user_id) {
    $colors = [
        '#15803d','#16a34a','#3b82f6','#2563eb','#f59e0b','#d97706',
        '#ef4444','#b91c1c','#8b5cf6','#9333ea','#14b8a6','#0f766e'
    ];
    return $colors[$user_id % count($colors)];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Chats Overview</title>
<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; margin:0; padding:0; }
.container-chat { max-width: 700px; margin: 20px auto; }
.chat-item { display:flex; align-items:center; justify-content:space-between; background:#fff; padding:15px 20px; border-radius:15px; margin-bottom:15px; box-shadow:0 2px 8px rgba(0,0,0,0.08); transition: transform 0.2s, box-shadow 0.2s; text-decoration:none; color:#000; position:relative;}
.chat-item:hover { transform: translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,0.15); }
.avatar {
    width:55px; 
    height:55px; 
    border-radius:50%; 
    color:#fff; 
    display:flex; 
    align-items:center; 
    justify-content:center; 
    font-weight:bold; 
    font-size:20px; 
    margin-right:15px; 
    text-transform:uppercase;
    position: relative; /* add this to allow badge positioning */
}

.unread-badge {
    background:#16a34a;
    color:#fff;
    font-size:12px;
    font-weight:600;
    padding:2px 6px;
    border-radius:12px;
    position:absolute;
    top:-5px;      /* move above avatar */
    right:-5px;    /* slightly outside avatar */
}
.chat-details { flex:1; display:flex; flex-direction:column; justify-content:center; }
.chat-details .name { font-weight:600; font-size:16px; }
.chat-details .message { color:#555; font-size:14px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; margin-top:3px; }
.chat-meta { display:flex; flex-direction:column; align-items:flex-end; min-width:70px; }
.chat-time { font-size:12px; color:#888; }
.status { font-size:11px; padding:2px 8px; border-radius:12px; text-transform:capitalize; margin-top:5px; font-weight:600; text-align:center;}
.status.accepted { background:#d4edda; color:#155724; }
.status.ongoing { background:#fff3cd; color:#856404; }
.status.completed { background:#f8d7da; color:#721c24; }

header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
header h2 { font-size:26px; display:flex; align-items:center; gap:10px; color:#1f2937; }
header a.back-btn { text-decoration:none;color:#fff;background:#3b82f6;padding:8px 14px;border-radius:8px;font-weight:500;font-size:14px;transition:0.2s; }
header a.back-btn:hover { background:#2563eb; }
@media (max-width: 576px) {
    .chat-item { flex-direction: column; align-items: flex-start; }
    .chat-meta { flex-direction: row; justify-content: space-between; width:100%; margin-top:5px; }
    .chat-time { font-size:12px; }
}
</style>
</head>
<body>

<div class="container-chat">
    <header>
        <h2>Your Chats</h2>
        <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back</a>
    </header>

    <?php if($chats): ?>
        <?php foreach($chats as $c): 
            $avatarBg = getUserColor($c['booking_id']);
        ?>
            <a href="chat.php?id=<?= $c['booking_id']; ?>" class="chat-item">
                <div class="avatar" style="background:<?= $avatarBg; ?>;">
                    <?= strtoupper(substr($c['user_name'],0,1)); ?>
                </div>
                <div class="chat-details">
                    <div class="name"><?= htmlspecialchars($c['user_name']); ?></div>
                    <div class="message"><?= htmlspecialchars($c['last_message'] ?? 'No messages yet'); ?></div>
                </div>
                <div class="chat-meta">
                    <div class="chat-time"><?= $c['last_time'] ? date('h:i A', strtotime($c['last_time'])) : ''; ?></div>
                    <div class="status <?= $c['status']; ?>"><?= $c['status']; ?></div>
                </div>
                <?php if($c['unread_count'] > 0): ?>
                    <span class="unread-badge"><?= $c['unread_count']; ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="text-center p-3">No chats available.</p>
    <?php endif; ?>
</div>

</body>
</html>
