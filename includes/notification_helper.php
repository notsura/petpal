<?php
function addNotification($conn, $user_id, $type, $message) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id,type,message) VALUES (?,?,?)");
    $stmt->execute([$user_id, $type, $message]);
}
