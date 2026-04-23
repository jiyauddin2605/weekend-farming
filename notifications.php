<?php
$pageTitle = 'Notifications';
require_once 'includes/config.php';
if (!isLoggedIn()) redirect('login.php');

$userId = $_SESSION['user_id'];

// Mark all as read
if (isset($_GET['mark_all'])) {
    $conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$userId");
    redirect('notifications.php');
}

// Mark single read
if (isset($_GET['mark']) && is_numeric($_GET['mark'])) {
    $nId = intval($_GET['mark']);
    $conn->query("UPDATE notifications SET is_read=1 WHERE id=$nId AND user_id=$userId");
}

$notifications = $conn->query("SELECT * FROM notifications WHERE user_id=$userId ORDER BY created_at DESC");

require_once 'includes/header.php';
?>

<div class="page-hero">
    <div class="container">
        <h1>🔔 Notifications</h1>
        <p style="color:rgba(255,255,255,0.8);">Stay updated on your bookings and activities</p>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="mb-0">All Notifications</h5>
                    <a href="notifications.php?mark_all=1" class="btn btn-sm btn-outline-success">
                        <i class="fas fa-check-double me-1"></i>Mark All Read
                    </a>
                </div>

                <?php if ($notifications && $notifications->num_rows > 0):
                    while($n = $notifications->fetch_assoc()):
                        $icons = [
                            'booking_request' => ['🌾', 'type-pending'],
                            'booking_approved'=> ['✅', 'type-approved'],
                            'booking_rejected'=> ['❌', 'type-rejected'],
                            'reminder'        => ['⏰', ''],
                            'feedback'        => ['💬', ''],
                            'system'          => ['🔔', ''],
                        ];
                        [$icon, $typeClass] = $icons[$n['type']] ?? ['🔔', ''];
                ?>
                <div class="notification-item <?php echo !$n['is_read'] ? 'unread' : ''; ?> <?php echo $typeClass; ?>">
                    <div class="d-flex gap-3">
                        <div style="font-size:1.8rem;flex-shrink:0;line-height:1.2;"><?php echo $icon; ?></div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start">
                                <h6 class="mb-1 <?php echo !$n['is_read'] ? 'fw-bold' : ''; ?>">
                                    <?php echo htmlspecialchars($n['title']); ?>
                                </h6>
                                <small class="text-muted ms-2 text-nowrap">
                                    <?php echo date('M d, h:i A', strtotime($n['created_at'])); ?>
                                </small>
                            </div>
                            <p class="text-muted small mb-1"><?php echo htmlspecialchars($n['message']); ?></p>
                            <div class="d-flex gap-2 mt-2">
                                <?php if ($n['related_id']): ?>
                                    <?php if ($n['type'] === 'booking_request' && isFarmer()): ?>
                                    <a href="farmer-bookings.php?id=<?php echo $n['related_id']; ?>" class="btn btn-sm btn-outline-success">
                                        Review Booking
                                    </a>
                                    <?php elseif (in_array($n['type'], ['booking_approved', 'booking_request'])): ?>
                                    <a href="my-bookings.php" class="btn btn-sm btn-outline-success">
                                        View Booking
                                    </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if (!$n['is_read']): ?>
                                <a href="notifications.php?mark=<?php echo $n['id']; ?>" class="btn btn-sm btn-light text-muted">
                                    Mark Read
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if (!$n['is_read']): ?>
                        <div class="flex-shrink-0">
                            <span class="bg-success rounded-circle d-inline-block" style="width:10px;height:10px;"></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; else: ?>
                <div class="text-center py-5">
                    <div style="font-size:5rem;">🔕</div>
                    <h5 class="mt-3">No notifications yet</h5>
                    <p class="text-muted">You'll be notified about bookings, approvals, and more.</p>
                    <a href="discover.php" class="btn-wf-primary">Explore Farms</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
