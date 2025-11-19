<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$booking_id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT b.*, s.id AS sitter_id, s.full_name AS sitter_name, s.profile_photo_path AS profile_photo
                        FROM bookings b
                        JOIN sitters s ON b.sitter_id = s.id
                        WHERE b.id = ? AND b.user_id = ?");
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) die("Booking not found or not yours.");

$sitter_id = $booking['sitter_id'];
$status = strtolower($booking['status']); // normalize for checking

// Disable new messages if booking is completed/cancelled
$isChatDisabled = in_array($status, ['completed', 'cancelled']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isChatDisabled && !empty($_POST['message'])) {
    $msg = trim($_POST['message']);
    if ($msg !== '') {
        // Insert message
        $stmt = $conn->prepare("INSERT INTO messages 
            (booking_id, sender_type, sender_id, message, created_at, delivered_at) 
            VALUES (?, 'user', ?, ?, NOW(), NOW())");
        $stmt->execute([$booking_id, $user_id, $msg]);

        // Insert notification for the sitter
        $userName = htmlspecialchars($booking['user_name']); 
        $notif_msg = "New message from $userName."; 
        $stmt = $conn->prepare("INSERT INTO notifications 
            (sitter_id, type, message, created_at, is_read) 
            VALUES (?, 'message', ?, NOW(), 0)");
        $stmt->execute([$sitter_id, $notif_msg]);
    }
    header("Location: chat.php?id=" . $booking_id);
    exit;
}

// Mark sitter messages as seen
$stmt = $conn->prepare("UPDATE messages 
    SET seen_at = NOW() 
    WHERE booking_id = ? AND sender_type = 'sitter' AND seen_at IS NULL");
$stmt->execute([$booking_id]);

$stmt = $conn->prepare("SELECT * FROM messages WHERE booking_id = ? ORDER BY created_at ASC");
$stmt->execute([$booking_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);


$back_url = 'booking_details.php?id=' . $booking_id; // default

if (!empty($_SERVER['HTTP_REFERER'])) {
    $referer = $_SERVER['HTTP_REFERER'];
    if (strpos($referer, 'messages.php') !== false) {
        $back_url = 'messages.php';
    } elseif (strpos($referer, 'my_bookings.php') !== false) {
        $back_url = 'my_bookings.php';
    } elseif (strpos($referer, 'booking_details.php') !== false) {
        $back_url = $referer; // same booking details page
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Chat with <?= htmlspecialchars($booking['sitter_name']) ?></title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body {
    font-family: 'Segoe UI', sans-serif;
    background:#eef2f6;
    margin:0; padding:0;
}
.chat-container {
    display:flex; flex-direction:column;
    height:94vh;
    max-width:800px;
    margin:20px auto;
    background:#fff;
    box-shadow:0 4px 15px rgba(0,0,0,0.1);
    border-radius:20px;
    overflow:hidden;
}

/* Header */
.chat-header {
    display:flex;
    align-items:center;
    gap:15px;
    padding:5px 20px;
    background:#fff;
    border-bottom:1px solid #ddd;
}
.back-btn {
    font-size:20px;
    color:#15803d;
    text-decoration:none;
    display:flex;
    align-items:center;
    gap:6px;
    font-weight:500;
}
.back-btn:hover { color:#166534; }
.chat-header img {
    width:50px; height:50px;
    border-radius:50%; object-fit:cover;
    border:2px solid #f0f0f0;
}
.header-info h3 {
    margin:0; font-size:17px;
    font-weight:600;
}
.header-info p {
    margin:2px 0; font-size:13px; color:#666;
}

/* Chat Box */
.chat-box {
    flex:1;
    padding:20px;
    background:linear-gradient(to bottom, #f9f9f9, #f3f5f7);
    overflow-y:auto;
    display:flex; flex-direction:column;
}
.msg {
    max-width:70%;
    padding:2px 13px;
    border-radius:18px;
    margin-bottom:12px;
    word-wrap:break-word;
    font-size:14px;
    line-height:1.4;
    box-shadow:0 1px 3px rgba(0,0,0,0.08);
}
.user {
    align-self:flex-end;
    background:#16a34a;
    color:#fff;
    border-bottom-right-radius:6px;
}
.sitter {
    align-self:flex-start;
    background:#e9ecef;
    color:#222;
    border-bottom-left-radius:6px;
}
.msg .time {
    display:block;
    font-size:11px;
    color:#aaa;
    margin-top:5px;
    text-align:right;
}

/* Input Bar */
.chat-input {
    display:flex;
    align-items:center;
    gap:10px;
    padding:12px 15px;
    background:#fff;
    border-top:1px solid #ddd;
}
.chat-input textarea {
    flex:1; resize:none;
    border:1px solid #ccc;
    border-radius:25px;
    padding:10px 15px;
    font-size:14px;
    outline:none;
    transition:border 0.2s;
}
.chat-input textarea:focus { border-color:#15803d; }
.chat-input button {
    width:45px; height:45px;
    border:none; border-radius:50%;
    background:#15803d; color:#fff;
    display:flex; align-items:center; justify-content:center;
    font-size:16px;
    cursor:pointer; transition:0.2s;
}
.chat-input button:hover { background:#166534; }

/* Disabled Message */
.chat-locked {
    text-align:center;
    padding:15px;
    color:#666;
    background:#f9fafb;
    border-top:1px solid #ddd;
    font-size:14px;
    font-style:italic;
}

/* Scrollbar */
.chat-box::-webkit-scrollbar { width:6px; }
.chat-box::-webkit-scrollbar-thumb { background:#bbb; border-radius:3px; }

@media(max-width:600px){
    .msg { max-width:85%; }
    .header-info h3 { font-size:15px; }
}
</style>
</head>
<body>
<div class="chat-container">

    <!-- Header -->
    <div class="chat-header">
        <a href="<?= htmlspecialchars($back_url) ?>" class="back-btn">
    <i class="fa-solid fa-arrow-left"></i>
</a>

        <img src="../uploads/sitters/<?= htmlspecialchars($booking['profile_photo']) ?>" alt="Sitter">
        <div class="header-info">
            <h3><?= htmlspecialchars($booking['sitter_name']) ?></h3>
            <p>Booking · <?= $booking['service_date'] ?> at <?= $booking['service_time'] ?></p>
            <p>Status: <?= ucfirst($booking['status']) ?></p>
        </div>
    </div>

    <!-- Chat Box -->
    <div class="chat-box" id="chatBox">
        <?php foreach ($messages as $m): ?>
            <div class="msg <?= $m['sender_type'] ?>">
                <?= nl2br(htmlspecialchars($m['message'])) ?>
                <span class="time">
                    <?= date("H:i", strtotime($m['created_at'])) ?>
                    <?php if ($m['sender_type'] === 'user'): ?>
                        <?php if ($m['seen_at']): ?>
                            <i class="fa-solid fa-check-double" style="color:blue;" title="Seen"></i>
                        <?php elseif ($m['delivered_at']): ?>
                            <i class="fa-solid fa-check-double" style="color:gray;" title="Delivered"></i>
                        <?php else: ?>
                            <i class="fa-solid fa-check" style="color:gray;" title="Sent"></i>
                        <?php endif; ?>
                    <?php endif; ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Input or Lock Message -->
    <?php if ($isChatDisabled): ?>
        <div class="chat-locked">
            <?php if ($status === 'completed'): ?>
                This chat is closed because the booking has been <b>completed</b>.
            <?php elseif ($status === 'cancelled'): ?>
                Chat is unavailable because the booking was <b>cancelled</b>.
            <?php endif; ?>
        </div>
    <?php else: ?>
        <form class="chat-input" method="post">
            <textarea name="message" rows="1" placeholder="Type your message..."></textarea>
            <button type="submit"><i class="fa-solid fa-paper-plane"></i></button>
        </form>
    <?php endif; ?>

</div>

<script>
var chatBox = document.getElementById('chatBox');
chatBox.scrollTop = chatBox.scrollHeight;

// Send on Enter key
document.querySelector('textarea')?.addEventListener('keypress', function(e){
    if(e.key === 'Enter' && !e.shiftKey){
        e.preventDefault();
        this.form.submit();
    }
});
</script>
</body>
</html>
