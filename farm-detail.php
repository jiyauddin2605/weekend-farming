<?php
$pageTitle = 'Farm Detail';
require_once 'includes/config.php';

$farmId = intval($_GET['id'] ?? 0);
if (!$farmId) redirect('discover.php');

$farm = $conn->query("
    SELECT f.*, u.full_name as farmer_name, u.profile_pic as farmer_pic,
           u.bio as farmer_bio, u.phone as farmer_phone, u.email as farmer_email,
           u.location as farmer_location
    FROM farms f JOIN users u ON f.farmer_id=u.id
    WHERE f.id=$farmId AND f.is_active=1
")->fetch_assoc();

if (!$farm) redirect('discover.php');

$pageTitle = htmlspecialchars($farm['farm_name']);

$activities = $conn->query("
    SELECT * FROM activities 
    WHERE farm_id=$farmId AND is_active=1 AND activity_date >= CURDATE() 
    ORDER BY activity_date ASC
");

$feedback = $conn->query("
    SELECT fb.*, u.full_name, u.profile_pic
    FROM feedback fb JOIN users u ON fb.user_id=u.id
    WHERE fb.farm_id=$farmId AND fb.is_published=1 
    ORDER BY fb.created_at DESC LIMIT 5
");

$avgRating = $conn->query("SELECT AVG(rating) as r, COUNT(*) as c FROM feedback WHERE farm_id=$farmId AND is_published=1")->fetch_assoc();

require_once 'includes/header.php';
$activityEmoji = ['planting'=>'🌱','harvesting'=>'🌾','irrigation'=>'💧','livestock'=>'🐄','general'=>'🚜'];
?>

<div class="page-hero">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="discover.php" class="text-white-50">Discover</a></li>
                <li class="breadcrumb-item active text-white"><?php echo htmlspecialchars($farm['farm_name']); ?></li>
            </ol>
        </nav>
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h1><?php echo htmlspecialchars($farm['farm_name']); ?></h1>
                <div class="d-flex gap-3 mt-2 flex-wrap">
                    <span style="color:rgba(255,255,255,0.8);"><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($farm['location']); ?></span>
                    <?php if ($farm['farm_size']): ?>
                    <span style="color:rgba(255,255,255,0.8);"><i class="fas fa-ruler-combined me-1"></i><?php echo htmlspecialchars($farm['farm_size']); ?></span>
                    <?php endif; ?>
                    <?php if ($avgRating['c'] > 0): ?>
                    <span style="color:rgba(255,255,255,0.8);">
                        <i class="fas fa-star text-warning me-1"></i>
                        <?php echo number_format($avgRating['r'],1); ?> (<?php echo $avgRating['c']; ?> reviews)
                    </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <!-- Main Content -->
            <div class="col-lg-8">
                <!-- Farm Image -->
                <div class="mb-4 rounded-wf overflow-hidden" style="height:380px;background:linear-gradient(135deg,#1a5c2a,#4caf70);display:flex;align-items:center;justify-content:center;">
                    <?php if ($farm['farm_image']): ?>
                    <img src="<?php echo SITE_URL.'/images/'.$farm['farm_image']; ?>" alt="Farm" style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                    <span style="font-size:10rem;">🌾</span>
                    <?php endif; ?>
                </div>

                <!-- About Farm -->
                <div class="wf-card mb-4">
                    <div class="card-body">
                        <h4 class="mb-3">About This Farm</h4>
                        <p style="line-height:1.9;"><?php echo nl2br(htmlspecialchars($farm['description'])); ?></p>
                        <?php if ($farm['crops']): ?>
                        <div class="mt-3">
                            <h6 class="fw-bold">🌿 What We Grow:</h6>
                            <?php foreach(explode(',',$farm['crops']) as $crop): ?>
                            <span class="badge me-1 mb-1" style="background:#e8f5e9;color:#2d8f48;font-size:0.85rem;"><?php echo trim($crop); ?></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Upcoming Activities -->
                <div class="wf-card mb-4">
                    <div class="card-body">
                        <h4 class="mb-4">📅 Upcoming Activities</h4>
                        <?php if ($activities && $activities->num_rows > 0):
                            while($act = $activities->fetch_assoc()):
                                $emoji = $activityEmoji[$act['activity_type']] ?? '🌾';
                        ?>
                        <div class="d-flex align-items-start gap-3 p-3 rounded-3 mb-3" style="background:#f8f9fa;">
                            <div style="font-size:2.5rem;flex-shrink:0;"><?php echo $emoji; ?></div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                    <div>
                                        <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($act['title']); ?></h6>
                                        <div class="text-muted small">
                                            <i class="fas fa-calendar me-1"></i><?php echo date('D, M d, Y', strtotime($act['activity_date'])); ?> &nbsp;
                                            <i class="fas fa-clock me-1"></i><?php echo date('h:i A',strtotime($act['start_time'])); ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold text-success">₹<?php echo number_format($act['price'],0); ?></div>
                                        <div class="text-muted small"><?php echo $act['available_slots']; ?> slots left</div>
                                    </div>
                                </div>
                                <a href="activity-detail.php?id=<?php echo $act['id']; ?>" class="btn btn-sm btn-outline-success mt-2">Book This Activity</a>
                            </div>
                        </div>
                        <?php endwhile; else: ?>
                        <p class="text-muted">No upcoming activities. Check back soon!</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Reviews -->
                <div class="wf-card mb-4">
                    <div class="card-body">
                        <h4 class="mb-4">⭐ Visitor Reviews</h4>
                        <?php if ($feedback && $feedback->num_rows > 0):
                            while($fb = $feedback->fetch_assoc()): ?>
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <img src="<?php echo SITE_URL.'/'.($fb['profile_pic'] ?? 'images/default-avatar.png'); ?>" 
                                     class="rounded-circle" width="40" height="40" style="object-fit:cover;">
                                <div>
                                    <div class="fw-bold small"><?php echo htmlspecialchars($fb['full_name']); ?></div>
                                    <div class="text-warning" style="font-size:0.75rem;">
                                        <?php for($i=0;$i<5;$i++) echo $i<$fb['rating']?'★':'☆'; ?>
                                    </div>
                                </div>
                                <div class="ms-auto text-muted small"><?php echo date('M Y',strtotime($fb['created_at'])); ?></div>
                            </div>
                            <p class="text-muted small mb-0"><?php echo htmlspecialchars(substr($fb['experience'],0,200)).'...'; ?></p>
                        </div>
                        <?php endwhile; else: ?>
                        <p class="text-muted">No reviews yet. Be the first to visit and share your experience!</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Map -->
                <?php if ($farm['latitude'] && $farm['longitude']): ?>
                <div class="wf-card">
                    <div class="card-body">
                        <h4 class="mb-3">📍 Farm Location</h4>
                        <div id="map" style="height:350px;border-radius:12px;"></div>
                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo $farm['latitude']; ?>,<?php echo $farm['longitude']; ?>" 
                           target="_blank" class="btn btn-outline-success mt-3">
                            <i class="fas fa-directions me-1"></i>Get Directions in Google Maps
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Farmer Card -->
                <div class="wf-card sticky-top mb-4" style="top:90px;">
                    <div class="card-body text-center">
                        <img src="<?php echo SITE_URL.'/'.($farm['farmer_pic'] ?? 'images/default-avatar.png'); ?>" 
                             class="rounded-circle mb-3" width="90" height="90" style="object-fit:cover;border:4px solid #e0e0e0;">
                        <h5><?php echo htmlspecialchars($farm['farmer_name']); ?></h5>
                        <span class="badge bg-success mb-2">🌾 Verified Farmer</span>
                        <p class="text-muted small"><?php echo htmlspecialchars(substr($farm['farmer_bio'] ?? '',0,150)); ?></p>
                        
                        <?php if ($avgRating['c'] > 0): ?>
                        <div class="p-3 rounded-3 mb-3" style="background:#f0faf4;">
                            <div class="fw-bold text-success fs-4"><?php echo number_format($avgRating['r'],1); ?> ⭐</div>
                            <div class="text-muted small">Based on <?php echo $avgRating['c']; ?> review<?php echo $avgRating['c']!=1?'s':''; ?></div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="d-grid gap-2">
                            <?php if ($activities && $activities->num_rows > 0): ?>
                            <a href="#" onclick="document.querySelector('.activity-list').scrollIntoView({behavior:'smooth'})" 
                               class="btn-wf-primary justify-content-center">
                                <i class="fas fa-calendar-check me-1"></i>View Activities
                            </a>
                            <?php else: ?>
                            <button class="btn btn-secondary disabled">No Activities Available</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Quick Info -->
                <div class="wf-card">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3">Farm Quick Info</h6>
                        <div class="d-flex flex-column gap-2 text-muted small">
                            <?php if ($farm['farm_size']): ?>
                            <div><i class="fas fa-ruler-combined text-success me-2"></i>Farm Size: <?php echo htmlspecialchars($farm['farm_size']); ?></div>
                            <?php endif; ?>
                            <div><i class="fas fa-map-marker-alt text-success me-2"></i><?php echo htmlspecialchars($farm['location']); ?></div>
                            <div><i class="fas fa-calendar text-success me-2"></i><?php echo $activities ? $activities->num_rows : 0; ?> upcoming activities</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($farm['latitude'] && $farm['longitude']): ?>
<script>
function initMap() {
    const pos = { lat: <?php echo floatval($farm['latitude']); ?>, lng: <?php echo floatval($farm['longitude']); ?> };
    const map = new google.maps.Map(document.getElementById('map'), { zoom: 13, center: pos });
    new google.maps.Marker({ position: pos, map: map, animation: google.maps.Animation.DROP, title: '<?php echo addslashes($farm['farm_name']); ?>' });
}
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo GOOGLE_MAPS_API_KEY; ?>&callback=initMap" async defer></script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
