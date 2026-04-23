<?php
$pageTitle = 'Activities';
require_once 'includes/header.php';

$type     = sanitize($_GET['type'] ?? '');
$search   = sanitize($_GET['search'] ?? '');
$date     = sanitize($_GET['date'] ?? '');

$where = "WHERE a.is_active=1 AND a.activity_date >= CURDATE()";
if ($type)   $where .= " AND a.activity_type='$type'";
if ($search) $where .= " AND (a.title LIKE '%$search%' OR a.description LIKE '%$search%' OR f.farm_name LIKE '%$search%')";
if ($date)   $where .= " AND a.activity_date='$date'";

$activities = $conn->query("
    SELECT a.*, f.farm_name, f.location as farm_location, f.id as farm_id,
           u.full_name as farmer_name
    FROM activities a 
    JOIN farms f ON a.farm_id = f.id 
    JOIN users u ON a.farmer_id = u.id
    $where
    ORDER BY a.activity_date ASC
");

$activityEmoji = ['planting'=>'🌱','harvesting'=>'🌾','irrigation'=>'💧','livestock'=>'🐄','general'=>'🚜'];
$types = ['planting','harvesting','irrigation','livestock','general'];
?>

<div class="page-hero">
    <div class="container">
        <h1>🌾 All Farm Activities</h1>
        <p style="color:rgba(255,255,255,0.8);">Browse and book hands-on farming experiences near you</p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white shadow-sm sticky-top" style="top:72px;z-index:100;">
    <div class="container py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search activities..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="type" class="form-select">
                    <option value="">All Activity Types</option>
                    <?php foreach($types as $t): ?>
                    <option value="<?php echo $t; ?>" <?php echo $type===$t?'selected':''; ?>><?php echo ucfirst($t); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <input type="date" name="date" class="form-control" value="<?php echo htmlspecialchars($date); ?>" min="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn-wf-primary w-100 justify-content-center">Filter</button>
            </div>
        </form>
        <!-- Type pills -->
        <div class="d-flex gap-2 mt-2 flex-wrap">
            <a href="activities.php" class="badge rounded-pill <?php echo !$type?'bg-success':'bg-light text-dark'; ?> text-decoration-none py-2 px-3">All</a>
            <?php foreach($types as $t): ?>
            <a href="activities.php?type=<?php echo $t; ?>" class="badge rounded-pill <?php echo $type===$t?'bg-success':'bg-light text-dark'; ?> text-decoration-none py-2 px-3">
                <?php echo $activityEmoji[$t]; ?> <?php echo ucfirst($t); ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <?php if ($activities && $activities->num_rows > 0):
                while($act = $activities->fetch_assoc()):
                    $emoji = $activityEmoji[$act['activity_type']] ?? '🌾';
                    $daysLeft = ceil((strtotime($act['activity_date']) - time()) / 86400);
            ?>
            <div class="col-md-6 col-lg-4 scroll-animate">
                <div class="wf-card h-100">
                    <div class="card-img-wrapper">
                        <div class="activity-img" style="<?php echo $act['image'] ? '' : 'background:linear-gradient(135deg,#1a5c2a,#4caf70)'; ?>">
                            <?php if($act['image']): ?>
                            <img src="<?php echo SITE_URL.'/images/'.$act['image']; ?>" alt="Activity">
                            <?php else: ?>
                            <span style="font-size:5rem;"><?php echo $emoji; ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="card-badge"><?php echo ucfirst($act['activity_type']); ?></span>
                        <?php if ($daysLeft <= 3): ?>
                        <span class="position-absolute top-0 end-0 m-2 badge bg-danger">⚡ <?php echo $daysLeft; ?> day<?php echo $daysLeft!=1?'s':''; ?> left!</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo htmlspecialchars($act['title']); ?></h5>
                        <p class="text-muted small flex-grow-1"><?php echo substr(htmlspecialchars($act['description']),0,100).'...'; ?></p>
                        
                        <div class="d-flex flex-column gap-1 mb-3 text-muted small">
                            <div><i class="fas fa-leaf text-success me-2"></i><?php echo htmlspecialchars($act['farm_name']); ?></div>
                            <div><i class="fas fa-map-marker-alt text-success me-2"></i><?php echo htmlspecialchars($act['farm_location']); ?></div>
                            <div><i class="fas fa-calendar text-success me-2"></i><?php echo date('D, M d Y', strtotime($act['activity_date'])); ?></div>
                            <div><i class="fas fa-clock text-success me-2"></i><?php echo date('h:i A',strtotime($act['start_time'])); ?> – <?php echo date('h:i A',strtotime($act['end_time'])); ?></div>
                        </div>
                        
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <span class="fw-bold text-success fs-5">₹<?php echo number_format($act['price'],0); ?></span>
                                <span class="text-muted small"> /person</span>
                            </div>
                            <span class="badge <?php echo $act['available_slots']>0?'bg-success':'bg-danger'; ?>">
                                <?php echo $act['available_slots']>0 ? $act['available_slots'].' slots left' : 'Full'; ?>
                            </span>
                        </div>
                        
                        <a href="activity-detail.php?id=<?php echo $act['id']; ?>" class="btn-wf-primary w-100 justify-content-center">
                            <?php echo $act['available_slots']>0 ? 'Book Now' : 'View Details'; ?>
                            <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endwhile; else: ?>
            <div class="col-12 text-center py-5">
                <div style="font-size:5rem;">🔍</div>
                <h4 class="mt-3">No activities found</h4>
                <p class="text-muted">Try different filters or check back later.</p>
                <a href="activities.php" class="btn-wf-primary">Clear Filters</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
