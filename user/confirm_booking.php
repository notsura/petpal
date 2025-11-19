<?php
session_start();
require_once '../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $conn->beginTransaction();

        // Insert into bookings table (now includes pet_note)
        $stmt = $conn->prepare("INSERT INTO bookings 
            (user_id, sitter_id, service_date, service_time, user_name, user_email, user_phone, user_address, 
             emergency_name, emergency_phone, emergency_relation, pet_id, pet_note, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', NOW())");

        $stmt->execute([
            $_SESSION['user_id'],
            $_POST['sitter_id'],
            $_POST['service_date'],
            $_POST['service_time'],
            $_POST['user_name'],
            $_POST['user_email'],
            $_POST['user_phone'],
            $_POST['user_address'],
            $_POST['emergency_name'],
            $_POST['emergency_phone'],
            $_POST['emergency_relation'],
            $_POST['pet_id'],          // ✅ pet selected
            $_POST['pet_note']         // ✅ new pet note
        ]);

        $booking_id = $conn->lastInsertId();

        // Insert selected services into booking_services
        if (!empty($_POST['services']) && is_array($_POST['services'])) {
            $stmtService = $conn->prepare("INSERT INTO booking_services (booking_id, service_id) VALUES (?, ?)");
            foreach ($_POST['services'] as $service_id) {
                $stmtService->execute([$booking_id, $service_id]);
            }
        }

        // ✅ Insert notification for sitter
        $stmtNotif = $conn->prepare("INSERT INTO notifications 
            (sitter_id, type, message, is_read, created_at) 
            VALUES (?, 'booking', ?, 0, NOW())");

        $message = "You have a new booking request from " . htmlspecialchars($_POST['user_name']);
        $stmtNotif->execute([$_POST['sitter_id'], $message]);

        $conn->commit();

        header("Location: booking_success.php?booking_id=" . $booking_id);
        exit;

    } catch (Exception $e) {
        $conn->rollBack();
        die("Booking failed: " . $e->getMessage());
    }
} else {
    die("Invalid request.");
}
