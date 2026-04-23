<?php
require_once '../includes/config.php';
if (!isLoggedIn()) redirect('login.php');

$bookingId = intval($_GET['id'] ?? 0);
$userId = $_SESSION['user_id'];

// Only cancel pending bookings belonging to this user
$stmt = $conn->prepare("SELECT b.*, a.title, a.available_slots, a.id as act_id, a.farmer_id 
                         FROM bookings b JOIN activities a ON b.activity_id=a.id 
                         WHERE b.id=? AND b.user_id=? AND b.status='pending'");
$stmt->bind_param("ii", $bookingId, $userId);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if ($booking) {
    $conn->begin_transaction();
    try {
        // Update booking status
        $conn->prepare("UPDATE bookings SET status='cancelled' WHERE id=?")->execute();
        $upd = $conn->prepare("UPDATE bookings SET status='cancelled' WHERE id=?");
        $upd->bind_param("i", $bookingId);
        $upd->execute();

        // Restore slots
        $restoreSlots = $conn->prepare("UPDATE activities SET available_slots=available_slots+? WHERE id=?");
        $restoreSlots->bind_param("ii", $booking['number_of_people'], $booking['act_id']);
        $restoreSlots->execute();

        // Notify farmer
        createNotification($conn, $booking['farmer_id'],
            '❌ Booking Cancelled',
            "{$_SESSION['full_name']} has cancelled their booking for \"{$booking['title']}\".",
            'system');

        $conn->commit();
    } catch(Exception $e) {
        $conn->rollback();
    }
}

header("Location: " . SITE_URL . "/dashboard.php");
exit();
?>
