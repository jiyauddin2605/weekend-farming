<?php
$pageTitle = 'My Dashboard';
require_once 'includes/config.php';
if (!isLoggedIn()) redirect('login.php');

$userId = $_SESSION['user_id'];

$totalBookings   = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE user_id=$userId")->fetch_assoc()['c'];
$approvedBookings= $conn->query("SELECT COUNT(*) as c FROM bookings WHERE user_id=$userId AND status='approved'")->fetch_assoc()['c'];
$pendingBookings = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE user_id=$userId AND status='pending'")->fetch_assoc()['c'];
$completedBookings=$conn->query("SELECT COUNT(*) as c FROM bookings WHERE user_id=$userId AND status='completed'")->fetch_assoc()['c'];

$bookings = $conn->query("
    SELECT b.*, a.title as activity_title, a.activity_date, a.start_time, a.price,
           f.farm_name, f.location as farm_location, f.latitude as farm_lat, f.longitude as farm_lng,
           u.full_name as farmer_name
    FROM bookings b
    JOIN activities a ON b.activity_id=a.id
    JOIN farms f ON b.farm_id=f.id
    JOIN users u ON a.farmer_id=u.id
    WHERE b.user_id=$userId
    ORDER BY b.booking_date DESC
");

require_once 'includes/header.php';
?>

<div class="page-hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col">
                <h1>👤 My Dashboard</h1>
                <p style="color:rgba(255,255,255,0.8);">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! Track your farming experiences here.</p>
            </div>
            <div class="col-auto">
                <a href="discover.php" class="btn btn-light"><i class="fas fa-compass me-1"></i>Discover Farms</a>
            </div>
        </div>
    </div>
</div>

<section class="py-5">
    <div class="container">

        <?php if (isset($_GET['new'])): ?>
        <div class="alert-wf-success mb-4 auto-dismiss">
            <i class="fas fa-check-circle me-2"></i>Welcome to Weekend Farming! Start by <a href="discover.php" class="alert-link">discovering farms near you</a>.
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="row g-3 mb-5">
            <?php
            $dStats = [
                ['📅','Total Bookings', $totalBookings, '#2d8f48'],
                ['⏳','Pending',        $pendingBookings,'#f59e0b'],
                ['✅','Approved',       $approvedBookings,'#10b981'],
                ['🎉','Completed',      $completedBookings,'#3b82f6'],
            ];
            foreach($dStats as $s): ?>
            <div class="col-6 col-md-3">
                <div class="dash-stat-card" style="border-top-color:<?php echo $s[3]; ?>;">
                    <div class="dash-stat-num" style="color:<?php echo $s[3]; ?>;"><?php echo $s[2]; ?></div>
                    <div class="text-muted small"><?php echo $s[0]; ?> <?php echo $s[1]; ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- My Bookings -->
        <h4 class="mb-4">📋 My Bookings</h4>

        <?php if ($bookings && $bookings->num_rows > 0):
            while($b = $bookings->fetch_assoc()):
                $canNavigate = $b['status'] === 'approved';
                $canFeedback = $b['status'] === 'completed';
                $isPast = strtotime($b['activity_date']) < time();
        ?>
        <div class="wf-card mb-3">
            <div class="card-body">
                <div class="row align-items-center g-3">
                    <div class="col-md-5">
                        <div class="fw-bold fs-6"><?php echo htmlspecialchars($b['activity_title']); ?></div>
                        <div class="text-muted small mt-1">
                            <i class="fas fa-leaf text-success me-1"></i><?php echo htmlspecialchars($b['farm_name']); ?> &nbsp;|&nbsp;
                            <i class="fas fa-user text-success me-1"></i><?php echo htmlspecialchars($b['farmer_name']); ?>
                        </div>
                        <div class="text-muted small">
                            <i class="fas fa-map-marker-alt text-success me-1"></i><?php echo htmlspecialchars($b['farm_location']); ?>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="small"><i class="fas fa-calendar text-success me-1"></i><?php echo date('D, M d, Y', strtotime($b['activity_date'])); ?></div>
                        <div class="small"><i class="fas fa-clock text-success me-1"></i><?php echo date('h:i A', strtotime($b['start_time'])); ?></div>
                        <div class="small"><i class="fas fa-users text-success me-1"></i><?php echo $b['number_of_people']; ?> person(s)</div>
                    </div>
                    <div class="col-md-2 text-center">
                        <span class="status-badge status-<?php echo $b['status']; ?> d-inline-block mb-2"><?php echo ucfirst($b['status']); ?></span>
                        <?php if ($b['farmer_note']): ?>
                        <div class="text-muted small"><i class="fas fa-comment me-1"></i><?php echo htmlspecialchars($b['farmer_note']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-2 d-flex flex-column gap-2">
                        <?php if ($canNavigate && $b['farm_lat'] && $b['farm_lng']): ?>
                        <a href="navigate.php?booking=<?php echo $b['id']; ?>" class="btn btn-sm btn-success">
                            <i class="fas fa-map-marked-alt me-1"></i>Navigate
                        </a>
                        <?php endif; ?>
                        <?php if ($canFeedback): ?>
                        <a href="feedback.php?booking=<?php echo $b['id']; ?>" class="btn btn-sm btn-primary">
                            <i class="fas fa-star me-1"></i>Feedback
                        </a>
                        <?php endif; ?>
                        <?php if ($b['status'] === 'pending'): ?>
                        <a href="php/cancel-booking.php?id=<?php echo $b['id']; ?>" 
                           class="btn btn-sm btn-outline-danger"
                           onclick="return confirm('Cancel this booking?')">
                            Cancel
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; else: ?>
        <div class="text-center py-5">
            <div style="font-size:5rem;">📅</div>
            <h5 class="mt-3">No bookings yet</h5>
            <p class="text-muted">Discover farms and book your first farming experience!</p>
            <a href="discover.php" class="btn-wf-primary">Explore Farms</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
