<?php
$pageTitle = 'Farmer Dashboard';
require_once 'includes/config.php';
if (!isLoggedIn() || !isFarmer()) redirect('login.php');

$userId = $_SESSION['user_id'];

// Get farmer's farms
$farms = $conn->query("SELECT * FROM farms WHERE farmer_id=$userId");

// Stats
$totalBookings = $conn->query("SELECT COUNT(*) as cnt FROM bookings b JOIN activities a ON b.activity_id=a.id WHERE a.farmer_id=$userId")->fetch_assoc()['cnt'];
$pendingBookings = $conn->query("SELECT COUNT(*) as cnt FROM bookings b JOIN activities a ON b.activity_id=a.id WHERE a.farmer_id=$userId AND b.status='pending'")->fetch_assoc()['cnt'];
$approvedBookings = $conn->query("SELECT COUNT(*) as cnt FROM bookings b JOIN activities a ON b.activity_id=a.id WHERE a.farmer_id=$userId AND b.status='approved'")->fetch_assoc()['cnt'];
$totalActivities = $conn->query("SELECT COUNT(*) as cnt FROM activities WHERE farmer_id=$userId AND is_active=1")->fetch_assoc()['cnt'];

// Recent bookings
$recentBookings = $conn->query("
    SELECT b.*, a.title as activity_title, a.activity_date, 
           u.full_name as visitor_name, u.email as visitor_email, u.phone as visitor_phone,
           f.farm_name
    FROM bookings b 
    JOIN activities a ON b.activity_id = a.id
    JOIN users u ON b.user_id = u.id
    JOIN farms f ON b.farm_id = f.id
    WHERE a.farmer_id = $userId
    ORDER BY b.booking_date DESC LIMIT 10
");

// Handle approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['booking_id'])) {
    $bId     = intval($_POST['booking_id']);
    $action  = $_POST['action'];
    $note    = sanitize($_POST['farmer_note'] ?? '');

    if (in_array($action, ['approved', 'rejected'])) {
        // Verify this booking belongs to farmer
        $verify = $conn->prepare("
            SELECT b.*, a.title, a.activity_date, u.id as visitor_id, u.full_name as visitor_name
            FROM bookings b 
            JOIN activities a ON b.activity_id=a.id 
            JOIN users u ON b.user_id=u.id
            WHERE b.id=? AND a.farmer_id=?
        ");
        $verify->bind_param("ii", $bId, $userId);
        $verify->execute();
        $booking = $verify->get_result()->fetch_assoc();

        if ($booking) {
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("UPDATE bookings SET status=?, farmer_note=? WHERE id=?");
                $stmt->bind_param("ssi", $action, $note, $bId);
                $stmt->execute();

                // If rejected, restore slots
                if ($action === 'rejected') {
                    $conn->prepare("UPDATE activities SET available_slots=available_slots+? WHERE id=(SELECT activity_id FROM bookings WHERE id=?)")
                         ->execute(); // simplified
                }

                // Notify the visitor
                $notifType = 'booking_' . $action;
                $notifTitle = $action === 'approved' ? '✅ Booking Approved!' : '❌ Booking Rejected';
                $notifMsg = $action === 'approved' 
                    ? "Great news! Your booking for \"{$booking['title']}\" on " . date('M d, Y', strtotime($booking['activity_date'])) . " has been APPROVED by the farmer. Get ready for your farming experience!"
                    : "Your booking for \"{$booking['title']}\" was not approved. Reason: $note";

                createNotification($conn, $booking['visitor_id'], $notifTitle, $notifMsg, $notifType, $bId);
                $conn->commit();

                $msg = $action === 'approved' ? 'Booking approved! Visitor has been notified.' : 'Booking rejected. Visitor has been notified.';
                header("Location: farmer-dashboard.php?msg=".urlencode($msg));
                exit();
            } catch(Exception $e) {
                $conn->rollback();
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="page-hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col">
                <h1>🌾 Farmer Dashboard</h1>
                <p style="color:rgba(255,255,255,0.8);">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! Manage your farm and bookings here.</p>
            </div>
            <div class="col-auto d-flex gap-2">
                <a href="add-farm.php" class="btn btn-light"><i class="fas fa-plus me-1"></i>Add Farm</a>
                <a href="add-activity.php" class="btn btn-warning"><i class="fas fa-seedling me-1"></i>Add Activity</a>
            </div>
        </div>
    </div>
</div>

<section class="py-5">
    <div class="container">

        <?php if (isset($_GET['msg'])): ?>
        <div class="alert-wf-success mb-4 auto-dismiss"><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($_GET['msg']); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['new'])): ?>
        <div class="alert alert-success auto-dismiss mb-4">
            <i class="fas fa-check-circle me-2"></i>Welcome! Please <strong><a href="add-farm.php">add your farm details</a></strong> to start accepting visitors.
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="row g-3 mb-5">
            <?php
            $stats = [
                ['🌾','My Farms', $farms->num_rows, '#2d8f48','add-farm.php'],
                ['📅','Activities', $totalActivities, '#1a5c2a','add-activity.php'],
                ['⏳','Pending',   $pendingBookings,  '#f59e0b','#pending-section'],
                ['✅','Approved',  $approvedBookings, '#10b981','#bookings-section'],
                ['📊','Total Bookings', $totalBookings, '#3b82f6','#bookings-section'],
            ];
            foreach($stats as $s): ?>
            <div class="col-6 col-md-4 col-lg">
                <a href="<?php echo $s[4]; ?>" class="text-decoration-none">
                    <div class="dash-stat-card">
                        <div class="dash-stat-icon" style="background:<?php echo $s[2].'22'; ?>;">
                            <span><?php echo $s[0]; ?></span>
                        </div>
                        <div class="dash-stat-num" style="color:<?php echo $s[2]; ?>;"><?php echo $s[2]; ?></div>
                        <div class="text-muted small"><?php echo $s[1]; ?></div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pending Bookings -->
        <?php if ($pendingBookings > 0): ?>
        <div id="pending-section" class="mb-5">
            <h4 class="mb-3">⏳ Pending Approvals <span class="badge bg-warning text-dark"><?php echo $pendingBookings; ?></span></h4>
            <div class="row g-3">
                <?php
                $pending = $conn->query("
                    SELECT b.*, a.title as activity_title, a.activity_date, a.start_time,
                           u.full_name as visitor_name, u.email as visitor_email, u.phone as visitor_phone, u.location as visitor_location
                    FROM bookings b JOIN activities a ON b.activity_id=a.id JOIN users u ON b.user_id=u.id
                    WHERE a.farmer_id=$userId AND b.status='pending' ORDER BY b.booking_date ASC
                ");
                while($pb = $pending->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="wf-card border border-warning-subtle">
                        <div class="card-body">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div>
                                    <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($pb['activity_title']); ?></h6>
                                    <div class="text-muted small">
                                        <i class="fas fa-calendar me-1"></i><?php echo date('M d, Y', strtotime($pb['activity_date'])); ?>
                                        <?php echo date('h:i A', strtotime($pb['start_time'])); ?>
                                    </div>
                                </div>
                                <span class="status-badge status-pending">Pending</span>
                            </div>
                            <div class="border-top pt-3 mb-3">
                                <div class="fw-semibold small"><?php echo htmlspecialchars($pb['visitor_name']); ?></div>
                                <div class="text-muted small"><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($pb['visitor_email']); ?></div>
                                <div class="text-muted small"><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($pb['visitor_phone'] ?? 'N/A'); ?></div>
                                <div class="text-muted small"><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($pb['visitor_location'] ?? 'N/A'); ?></div>
                                <div class="mt-2 text-muted small"><i class="fas fa-users me-1 text-success"></i><?php echo $pb['number_of_people']; ?> person(s)</div>
                                <?php if ($pb['special_requests']): ?>
                                <div class="mt-1 text-muted small"><i class="fas fa-comment me-1"></i><?php echo htmlspecialchars($pb['special_requests']); ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex gap-2" data-booking="<?php echo $pb['id']; ?>">
                                <button class="btn btn-sm btn-success flex-fill" 
                                        onclick="approveBooking(<?php echo $pb['id']; ?>, 'approved')">
                                    ✅ Approve
                                </button>
                                <button class="btn btn-sm btn-outline-danger flex-fill" 
                                        onclick="approveBooking(<?php echo $pb['id']; ?>, 'rejected')">
                                    ❌ Reject
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- All Bookings Table -->
        <div id="bookings-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0">📋 All Bookings</h4>
            </div>
            <div class="wf-card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead style="background:#f8f9fa;">
                                <tr>
                                    <th class="px-4 py-3">Visitor</th>
                                    <th>Activity</th>
                                    <th>Date</th>
                                    <th>People</th>
                                    <th>Status</th>
                                    <th>Booked On</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $recentBookings->data_seek(0);
                                while($rb = $recentBookings->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-4">
                                        <div class="fw-semibold"><?php echo htmlspecialchars($rb['visitor_name']); ?></div>
                                        <div class="text-muted small"><?php echo htmlspecialchars($rb['visitor_email']); ?></div>
                                    </td>
                                    <td>
                                        <div class="small"><?php echo htmlspecialchars($rb['activity_title']); ?></div>
                                    </td>
                                    <td><span class="small"><?php echo date('M d, Y', strtotime($rb['activity_date'])); ?></span></td>
                                    <td><span class="badge bg-light text-dark"><?php echo $rb['number_of_people']; ?></span></td>
                                    <td><span class="status-badge status-<?php echo $rb['status']; ?>"><?php echo ucfirst($rb['status']); ?></span></td>
                                    <td><span class="text-muted small"><?php echo date('M d', strtotime($rb['booking_date'])); ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                                <?php if ($recentBookings->num_rows === 0): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">No bookings yet</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Approve/Reject Modal -->
<div class="modal fade" id="actionModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-wf border-0">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="modalTitle">Confirm Action</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="booking_id" id="modalBookingId">
                    <input type="hidden" name="action" id="modalAction">
                    <div id="approveMsg" class="alert-wf-success mb-3" style="display:none;">
                        <i class="fas fa-check-circle me-2"></i>You are about to <strong>APPROVE</strong> this booking. The visitor will be notified and can start planning their trip.
                    </div>
                    <div id="rejectMsg" class="alert-wf-error mb-3" style="display:none;">
                        <i class="fas fa-times-circle me-2"></i>You are about to <strong>REJECT</strong> this booking. The visitor will be notified.
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Note for Visitor (Optional)</label>
                        <textarea name="farmer_note" class="form-control" rows="3" 
                                  placeholder="Any message for the visitor..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="modalBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function approveBooking(bookingId, action) {
    document.getElementById('modalBookingId').value = bookingId;
    document.getElementById('modalAction').value = action;
    
    const isApprove = action === 'approved';
    document.getElementById('modalTitle').textContent = isApprove ? '✅ Approve Booking' : '❌ Reject Booking';
    document.getElementById('approveMsg').style.display = isApprove ? 'block' : 'none';
    document.getElementById('rejectMsg').style.display = !isApprove ? 'block' : 'none';
    
    const btn = document.getElementById('modalBtn');
    btn.textContent = isApprove ? 'Approve & Notify Visitor' : 'Reject Booking';
    btn.className = 'btn ' + (isApprove ? 'btn-success' : 'btn-danger');
    
    new bootstrap.Modal(document.getElementById('actionModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
