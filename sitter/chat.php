<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/notification_helper.php';

if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit;
}

$sitter_id = (int)$_SESSION['sitter_id'];
$booking_id = (int)($_GET['id'] ?? 0);

// Fetch booking & user info (includes sitter, pet, service, date/time)
$stmt = $conn->prepare("SELECT b.*, u.id AS user_id, b.user_name AS user_name,
                               p.name AS pet_name, ss.service_name, s.full_name AS sitter_name
                        FROM bookings b
                        JOIN users u ON b.user_id = u.id
                        LEFT JOIN pets p ON b.pet_id = p.id
                        LEFT JOIN sitter_services ss ON b.service_id = ss.id
                        LEFT JOIN sitters s ON b.sitter_id = s.id
                        WHERE b.id = ? AND b.sitter_id = ? LIMIT 1");
$stmt->execute([$booking_id, $sitter_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) die("Booking not found or not yours.");

$user_id = (int)$booking['user_id'];
$booking_status = strtolower($booking['status']);

// Only allow sending messages for accepted or ongoing bookings
$can_send = in_array($booking_status, ['accepted','ongoing']);

// Handle new message
if ($can_send && $_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message'])) {
    $msg = trim($_POST['message']);
    if ($msg !== '') {
        $ins = $conn->prepare("INSERT INTO messages 
            (booking_id, sender_type, sender_id, message, created_at, delivered_at) 
            VALUES (?, 'sitter', ?, ?, NOW(), NOW())");
        $ins->execute([$booking_id, $sitter_id, $msg]);

        $sitter_name = $booking['sitter_name'] ?? 'Sitter';
        $pet_name = $booking['pet_name'] ?? 'your pet';
        $service_date = !empty($booking['service_date']) ? date("d M Y", strtotime($booking['service_date'])) : '';
        $service_time = $booking['service_time'] ?? '';

        $notif_text = "New message from {$sitter_name} regarding your booking for {$pet_name}";
        if ($service_date || $service_time) {
            $notif_text .= " scheduled";
            if ($service_date) $notif_text .= " on {$service_date}";
            if ($service_time) $notif_text .= " at {$service_time}";
        }
        $notif_text .= ".";

        $nins = $conn->prepare("INSERT INTO notifications (user_id, type, message, is_read, created_at) 
                                VALUES (?, 'message', ?, 0, NOW())");
        $nins->execute([$user_id, $notif_text]);
    }
    header("Location: chat.php?id=" . $booking_id);
    exit;
}

// Mark all user messages as "seen"
$update = $conn->prepare("UPDATE messages 
                          SET seen_at = NOW() 
                          WHERE booking_id = ? 
                          AND sender_type = 'user' 
                          AND seen_at IS NULL");
$update->execute([$booking_id]);

// Fetch chat messages
$stmt = $conn->prepare("SELECT * FROM messages WHERE booking_id = ? ORDER BY created_at ASC");
$stmt->execute([$booking_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

$back_url = 'messages.php?id=' . $booking_id; // default

if (!empty($_SERVER['HTTP_REFERER'])) {
    $referer = $_SERVER['HTTP_REFERER'];
    if (strpos($referer, 'messages.php') !== false) {
        $back_url = 'messages.php';
    } elseif (strpos($referer, 'view_bookings.php') !== false) {
        $back_url = 'view_bookings.php';
    } elseif (strpos($referer, 'booking_details.php') !== false) {
        $back_url = $referer; // same booking details page
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Chat with <?= htmlspecialchars($booking['user_name']) ?></title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body { font-family:'Segoe UI', sans-serif; background:#f4f6f9; margin:0; padding:0; }
.chat-container { display:flex; flex-direction:column; height:94vh; max-width:600px; margin:20px auto; background:#fff; box-shadow:0 4px 15px rgba(0,0,0,0.1); border-radius:10px; overflow:hidden; flex:1; }
.chat-header { display:flex; align-items:center; gap:15px; padding:15px 20px; background:#fff; border-bottom:1px solid #ddd; }
.back-btn { font-size:20px; color:#007bff; text-decoration:none; display:flex; align-items:center; gap:5px; }
.back-btn:hover { text-decoration:underline; }
.header-info { display:flex; flex-direction:column; gap:3px; }
.header-info h3 { margin:0; font-size:18px; }
.header-info p { margin:0; font-size:13px; color:#555; }
.chat-box { flex:1; padding:20px; background:#f9f9f9; overflow-y:auto; display:flex; flex-direction:column; }
.msg { max-width:70%; padding:2px 13px; border-radius:20px; margin-bottom:10px; word-wrap:break-word; box-shadow:0 1px 3px rgba(0,0,0,0.1); }
.user { align-self:flex-start; background:#e5e5ea; color:#000; border-bottom-left-radius:5px; }
.sitter { align-self:flex-end; background:#28a745; color:#fff; border-bottom-right-radius:5px; }
.msg .time { display:block; font-size:11px; color:#777; margin-top:5px; text-align:right; }
.chat-input { display:flex; align-items:center; gap:10px; padding:10px 15px; background:#fff; border-top:1px solid #ddd; }
.chat-input textarea { flex:1; resize:none; border:3px solid #ccc; border-radius:25px; padding:13px 15px; font-size:14px; }
.chat-input button { width:45px; height:45px; border:none; border-radius:50%; background:#28a745; color:#fff; display:flex; align-items:center; justify-content:center; cursor:pointer; transition:0.2s; }
.chat-input button:hover { background:#1e7e34; }
.disabled-msg { text-align:center; color:#a1a1a1; font-size:14px; margin:10px 0; }
.chat-box::-webkit-scrollbar { width:6px; }
.chat-box::-webkit-scrollbar-thumb { background:#ccc; border-radius:3px; }
@media(max-width:600px){ .msg { max-width:85%; } .header-info h3 { font-size:16px; } }
</style>
</head>
<body>
<div class="chat-container">

    <!-- Header -->
    <div class="chat-header">
        <a href="<?= htmlspecialchars($back_url) ?>" class="back-btn"><i class="fa-solid fa-arrow-left"></i> </a>
        <div class="header-info">
            <h3><?= htmlspecialchars($booking['user_name']) ?></h3>
            <p>Booking · <?= htmlspecialchars($booking['service_date']) ?> at <?= htmlspecialchars($booking['service_time']) ?></p>
            <p> Status: <?= htmlspecialchars($booking['status']) ?></p>
        </div>
    </div>

    <!-- Chat Box -->
    <div class="chat-box" id="chatBox">
        <?php foreach ($messages as $m): ?>
            <div class="msg <?= htmlspecialchars($m['sender_type']) ?>">
                <?= nl2br(htmlspecialchars($m['message'])) ?>
                <span class="time">
                    <?= date("H:i", strtotime($m['created_at'])) ?>
                    <?php if ($m['sender_type'] === 'sitter'): ?>
                        <?php if (!empty($m['seen_at'])): ?>
                            <i class="fa-solid fa-check-double" style="color:blue;" title="Seen"></i>
                        <?php elseif (!empty($m['delivered_at'])): ?>
                            <i class="fa-solid fa-check-double" style="color:gray;" title="Delivered"></i>
                        <?php else: ?>
                            <i class="fa-solid fa-check" style="color:gray;" title="Sent"></i>
                        <?php endif; ?>
                    <?php endif; ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Input -->
<?php if($can_send): ?>
    <form class="chat-input" method="post" id="chatForm">
        <textarea name="message" rows="1" placeholder="Type your message..." id="chatTextarea"></textarea>
        <button type="submit"><i class="fa-solid fa-paper-plane"></i></button>
    </form>
<?php else: ?>
    <div class="chat-input" style="justify-content:center;">
        <textarea disabled placeholder="You can no longer send messages for this booking." style="background:#eee; color:#888; cursor:not-allowed;"></textarea>
        <button type="button" disabled style="background:#ccc; cursor:not-allowed;"><i class="fa-solid fa-paper-plane"></i></button>
    </div>
<?php endif; ?>


</div>

<script>
    var chatBox = document.getElementById('chatBox');
    chatBox.scrollTop = chatBox.scrollHeight;
    <?php if($can_send): ?>
// Send message on Enter key
document.getElementById('chatTextarea').addEventListener('keypress', function(e) {
    if(e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault(); // Prevent line break
        document.getElementById('chatForm').submit();
    }
});
<?php endif; ?>

</script>
</body>
</html>
