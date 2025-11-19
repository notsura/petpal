<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/notification_helper.php'; // <-- include helper

// ✅ Check sitter login
if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit;
}

$sitter_id = $_SESSION['sitter_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {
    $booking_id = (int) $_POST['booking_id'];

    // Validate booking belongs to this sitter & status is Accepted
    $stmt = $conn->prepare("SELECT user_id, pet_id, service_date, service_time FROM bookings WHERE id = ? AND sitter_id = ? AND status = 'Accepted'");
    $stmt->execute([$booking_id, $sitter_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($booking) {

        // fetch sitter name
        $sitter_stmt = $conn->prepare("SELECT full_name FROM sitters WHERE id = ?");
        $sitter_stmt->execute([$sitter_id]);
        $sitterName = $sitter_stmt->fetchColumn();

        // fetch pet name
        $pet_stmt = $conn->prepare("SELECT name FROM pets WHERE id = ?");
        $pet_stmt->execute([$booking['pet_id']]);
        $petName = $pet_stmt->fetchColumn();

        // update status to Completed
        $update = $conn->prepare("UPDATE bookings SET status = 'Completed' WHERE id = ? AND sitter_id = ?");
        $update->execute([$booking_id, $sitter_id]);

        // ✅ send notification to user
        $msg = "Your booking with $sitterName for pet $petName scheduled on {$booking['service_date']} at {$booking['service_time']} was completed by the sitter.";

        addNotification($conn, $booking['user_id'], 'completed', $msg);

        $_SESSION['success'] = "Booking has been marked as Completed.";

    } else {
        $_SESSION['error'] = "Invalid action. Booking not found or not eligible.";
    }
} else {
    $_SESSION['error'] = "Invalid request.";
}

// Redirect back to sitter bookings page
header("Location: bookings.php");
exit;
