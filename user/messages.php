<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
$user_id = (int)$_SESSION['user_id'];

// Fetch bookings (user's bookings) with last message and unread count; include sitter info
$stmt = $conn->prepare("
    SELECT b.id AS booking_id,
           b.status,
           b.sitter_id,
           s.full_name AS sitter_name,
           s.profile_photo_path,
           m.last_message,
           m.last_time,
           IFNULL(unread.count,0) AS unread_count
    FROM bookings b
    LEFT JOIN (
        SELECT booking_id, message AS last_message, created_at AS last_time
        FROM messages
        WHERE id IN (SELECT MAX(id) FROM messages GROUP BY booking_id)
    ) m ON m.booking_id = b.id
    LEFT JOIN (
        SELECT booking_id, COUNT(*) AS count
        FROM messages
        WHERE sender_type = 'sitter' AND seen_at IS NULL
        GROUP BY booking_id
    ) unread ON unread.booking_id = b.id
    LEFT JOIN sitters s ON s.id = b.sitter_id
    WHERE b.user_id = ? AND b.status IN ('accepted','completed','cancelled')
    ORDER BY COALESCE(m.last_time, b.created_at) DESC, b.id DESC
");
$stmt->execute([$user_id]);
$chats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// avatar color palette
function avatarColor($id) {
    $colors = ['#86efac','#a5f3fc','#c4b5fd','#f9a8d4','#fcd34d','#fca5a5','#fdba74','#99f6e4','#d8b4fe','#fbbf24','#93c5fd','#f0abfc'];
    return $colors[$id % count($colors)];
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Messages — PawPal</title>
<link rel="stylesheet" href="../assets/css/bootstrap.min.css">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
:root{
  --bg:#f4f7f5;
  --card:#ffffff;
  --muted:#6b7280;
  --primary:#15803d;
  --primary-2:#16a34a;
  --shadow:0 4px 12px rgba(0,0,0,0.05);
}
body{font-family:'Segoe UI', Tahoma, sans-serif; background:var(--bg); margin:0; color:#111827;}
.container{max-width:820px;margin:28px auto;padding:0 18px;}
.header{
  display:flex;align-items:center;justify-content:space-between;
  padding:10px 0 14px;border-bottom:2px solid #e5e7eb;
}
.header h2{
  font-size:22px;font-weight:700;margin:0;color:#0f172a;
  display:flex;align-items:center;gap:10px;
}
.header h2 i{color:var(--primary);}
.header a.btn-back{
  background:linear-gradient(135deg,var(--primary),var(--primary-2));
  padding:8px 14px;border-radius:8px;text-decoration:none;
  color:#fff;font-weight:500;font-size:14px;box-shadow:var(--shadow);
  transition:transform .2s;
}
.header a.btn-back:hover{transform:translateY(-2px);}

/* Chat list */
.list{
  background:var(--card);
  border-radius:16px;
  padding:10px;
  box-shadow:0 8px 24px rgba(2,6,23,0.06);
  overflow:hidden;
  margin-top:16px;
}
.chat-item{
  display:flex;align-items:center;gap:12px;
  padding:12px;
  border-radius:14px;
  text-decoration:none;color:inherit;
  position:relative;
  transition:all .18s ease;
}
.chat-item + .chat-item{margin-top:6px;}
.chat-item:hover{background:#f0fff4;transform:translateY(-2px);}
.disabled{opacity:0.6;}

/* Avatar */
.avatar{
  width:55px;height:55px;
  border-radius:50%;
  display:flex;align-items:center;justify-content:center;
  color:#fff;font-weight:700;font-size:18px;
  flex:0 0 55px;overflow:hidden;position:relative;
  border:2px solid #e5e7eb;box-shadow:inset 0 0 4px rgba(0,0,0,0.05);
}
.avatar img{width:100%;height:100%;object-fit:cover;}
.unread-badge-avatar{
  position:absolute;top:-4px;right:-4px;
  min-width:18px;height:18px;padding:0 5px;
  border-radius:18px;
  background:#ef4444;
  color:#fff;font-size:11px;font-weight:700;
  display:flex;align-items:center;justify-content:center;
  box-shadow:0 2px 6px rgba(0,0,0,0.2);
}

/* Chat content */
.chat-main{flex:1;min-width:0;display:flex;flex-direction:column;}
.row-top{display:flex;justify-content:space-between;align-items:center;gap:8px;}
.name{font-weight:700;font-size:15px;color:#0f172a;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.time{font-size:12px;color:var(--muted);}
.preview{font-size:13px;color:#475569;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;margin-top:6px;}

/* Empty state */
.empty{text-align:center;padding:40px 10px;color:var(--muted);}
.empty p{margin:6px 0;}
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <h2><i class="fa-solid fa-comments"></i> Messages</h2>
    <a class="btn-back" href="index.php"><i class="fa-solid fa-arrow-left"></i> Back</a>
  </div>

  <div class="list">
    <?php if($chats): ?>
      <?php foreach($chats as $c):
        $sitterId = (int)($c['sitter_id'] ?? $c['booking_id']);
        $bg = avatarColor($sitterId);
        $profilePath = $c['profile_photo_path'] ? "../uploads/sitters/".basename($c['profile_photo_path']) : null;
        $initial = strtoupper(substr($c['sitter_name'] ?: 'S',0,1));
        $time = $c['last_time'] ? date('h:i A', strtotime($c['last_time'])) : '';
        $preview = $c['last_message'] ? $c['last_message'] : 'No messages yet';
      ?>
      <a class="chat-item <?= in_array(strtolower($c['status']), ['completed','cancelled']) ? 'disabled' : '' ?>"
         href="chat.php?id=<?= $c['booking_id']; ?>">
        <div class="avatar" style="background: <?= $bg ?>;">
          <?php if(!empty($profilePath) && file_exists($profilePath)): ?>
            <img src="<?= htmlspecialchars($profilePath) ?>" alt="avatar">
          <?php else: ?><?= $initial ?><?php endif; ?>
          <?php if(!empty($c['unread_count'])): ?>
            <div class="unread-badge-avatar"><?= (int)$c['unread_count'] ?></div>
          <?php endif; ?>
        </div>
        <div class="chat-main">
          <div class="row-top">
            <div class="name"><?= htmlspecialchars($c['sitter_name'] ?: 'Sitter') ?></div>
            <div class="time"><?= $time ?></div>
          </div>
          <div class="preview"><?= htmlspecialchars($preview) ?></div>
        </div>
      </a>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="empty">
        <p>No chats yet 🐾</p>
        <p style="color:#94a3b8">When a sitter accepts your booking, the chat will appear here.</p>
      </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
