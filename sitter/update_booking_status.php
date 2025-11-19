<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/notification_helper.php';

if (!isset($_SESSION['sitter_id'])) {
    header("Location: sitter_login.php");
    exit;
}

$sitter_id  = (int)$_SESSION['sitter_id'];
$booking_id = (int)($_POST['booking_id'] ?? 0);
$action     = $_POST['action'] ?? '';
$reason     = $_POST['cancel_reason'] ?? null;

if (!$booking_id) {
    header("Location: bookings.php?msg=Invalid request");
    exit;
}

// fetch booking details
$stmt = $conn->prepare("
    SELECT b.user_id, b.status, b.pet_id, b.service_id, b.service_date, b.service_time, s.full_name
    FROM bookings b
    JOIN sitters s ON b.sitter_id=s.id
    WHERE b.id=? AND b.sitter_id=? LIMIT 1
");
$stmt->execute([$booking_id, $sitter_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    header("Location: bookings.php?msg=Booking not found");
    exit;
}

$user_id  = $booking['user_id'];
$currentStatus = $booking['status'];

// pet name
$petQ = $conn->prepare("SELECT name FROM pets WHERE id=? LIMIT 1");
$petQ->execute([$booking['pet_id']]);
$pet_name = $petQ->fetchColumn() ?: "Pet";

// service name
$serviceQ = $conn->prepare("SELECT service_name FROM sitter_services WHERE id=? LIMIT 1");
$serviceQ->execute([$booking['service_id']]);
$service_name = $serviceQ->fetchColumn() ?: "Service";

$sitter_name = $booking['full_name'];

$prettyDate = date("d M Y", strtotime($booking['service_date'])); // 10 Nov 2025
$service_time = $booking['service_time']; // already formatted because B

// Notification text base
$bookingPhrase = "with $sitter_name for $pet_name scheduled on $prettyDate at $service_time";

try {

    // CANCEL AFTER ACCEPTED
    if ($currentStatus === 'Accepted' && $action === 'Cancelled') {

        if (!isset($_POST['agreeWarning'])) {
            header("Location: bookings.php?msg=Must confirm warning");
            exit;
        }

        if (empty($reason)) {
            header("Location: bookings.php?msg=Cancellation reason required");
            exit;
        }

        $up = $conn->prepare("UPDATE bookings SET status='Cancelled', cancel_reason=? WHERE id=? AND sitter_id=?");
        $up->execute([$reason, $booking_id, $sitter_id]);

        addNotification($conn, $user_id, 'cancelled',
        "Your booking $bookingPhrase was cancelled by the sitter.\nReason: $reason");

        header("Location: bookings.php?msg=Status updated -> Cancelled");
        exit;
    }

    // REJECT (Pending → Rejected)
    if ($currentStatus === 'Pending' && $action === "Rejected") {

        $up = $conn->prepare("UPDATE bookings SET status='Rejected' WHERE id=? AND sitter_id=?");
        $up->execute([$booking_id, $sitter_id]);

        addNotification($conn, $user_id, 'rejected',
        "Your booking $bookingPhrase was rejected by the sitter.");

        header("Location: bookings.php?msg=Status updated -> Rejected");
        exit;
    }

    // NORMAL UPDATE (Accepted, Completed)
    $up = $conn->prepare("UPDATE bookings SET status=? WHERE id=? AND sitter_id=?");
    $up->execute([$action, $booking_id, $sitter_id]);

    if ($action === "Accepted") {
        addNotification($conn, $user_id, 'accepted',
        "Your booking $bookingPhrase was accepted by the sitter.");
    }

    if ($action === "Completed") {
        addNotification($conn, $user_id, 'completed',
        "Your booking $bookingPhrase has been marked completed.");
    }

    header("Location: bookings.php?msg=Status updated -> $action");
    exit;

} catch (Exception $e) {
    header("Location: bookings.php?msg=Error: " . urlencode($e->getMessage()));
    exit;
}
