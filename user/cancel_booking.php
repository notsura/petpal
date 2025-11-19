<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    die("Invalid request.");
}

$booking_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Verify booking belongs to user and not already cancelled/completed
$stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    die("Booking not found or unauthorized.");
}

if ($booking['status'] == 'Cancelled' || $booking['status'] == 'Completed') {
    die("This booking cannot be cancelled.");
}

// OPTIONAL: Ask for confirmation before cancelling
if (!isset($_POST['confirm'])) {
    echo '<form method="post" style="text-align:center;margin-top:50px;">
            <h3>Are you sure you want to cancel this booking?</h3>
            <button type="submit" name="confirm" value="yes" style="padding:10px 20px;background:#c62828;color:#fff;border:none;border-radius:5px;cursor:pointer;">Yes, Cancel</button>
            <a href="my_bookings.php" style="margin-left:15px;padding:10px 20px;background:#1976d2;color:#fff;text-decoration:none;border-radius:5px;">No, Go Back</a>
          </form>';
    exit;
}

// Update booking status
$update = $conn->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ?");
$update->execute([$booking_id]);

// Fetch user name (if not in booking)
if (empty($booking['user_name'])) {
    $stmtUser = $conn->prepare("SELECT name FROM users WHERE id = ?");
    $stmtUser->execute([$user_id]);
    $user_name = $stmtUser->fetchColumn() ?: 'A user';
} else {
    $user_name = $booking['user_name'];
}

// Add sitter notification with correct type
$message = "A booking from " . htmlspecialchars($user_name) . " has been cancelled.";

$stmtNotif = $conn->prepare("INSERT INTO notifications 
    (sitter_id, type, message, is_read, created_at) 
    VALUES (?, 'cancelled', ?, 0, NOW())");

$stmtNotif->execute([$booking['sitter_id'], $message]);

// Redirect back with success message
header("Location: my_bookings.php?msg=Booking+cancelled+successfully");
exit();
?>
