<?php
$pageTitle = 'Discover Farms';
require_once 'includes/header.php';

// Filters
$search   = sanitize($_GET['search'] ?? '');
$location = sanitize($_GET['location'] ?? '');

$where = "WHERE f.is_active=1";
if ($search)   $where .= " AND (f.farm_name LIKE '%$search%' OR f.description LIKE '%$search%' OR f.crops LIKE '%$search%')";
if ($location) $where .= " AND f.location LIKE '%$location%'";

$farms = $conn->query("
    SELECT f.*, u.full_name as farmer_name, u.profile_pic as farmer_pic,
           (SELECT COUNT(*) FROM activities a WHERE a.farm_id=f.id AND a.is_active=1 AND a.activity_date >= CURDATE()) as upcoming_activities,
           (SELECT AVG(fb.rating) FROM feedback fb WHERE fb.farm_id=f.id AND fb.is_published=1) as avg_rating
    FROM farms f 
    JOIN users u ON f.farmer_id = u.id
    $where
    ORDER BY upcoming_activities DESC
");
?>

<div class="page-hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <span class="section-tag" style="color:#7dd97b;">Explore</span>
                <h1 class="mt-1">Discover Farms Near You</h1>
                <p class="mt-2" style="color:rgba(255,255,255,0.8);">Find authentic farms, meet real farmers, and book your weekend farming experience.</p>
            </div>
        </div>
    </div>
</div>

<!-- Search/Filter Bar -->
<div class="bg-white shadow-sm sticky-top" style="top:72px;z-index:100;">
    <div class="container py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" 
                           placeholder="Search farms, crops..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="fas fa-map-marker-alt text-muted"></i></span>
                    <input type="text" name="location" class="form-control border-start-0" 
                           placeholder="Location..." value="<?php echo htmlspecialchars($location); ?>">
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn-wf-primary w-100 justify-content-center">Search</button>
            </div>
            <?php if ($search || $location): ?>
            <div class="col-md-1">
                <a href="discover.php" class="btn btn-light w-100"><i class="fas fa-times"></i></a>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <?php if ($search || $location): ?>
        <p class="text-muted mb-4">
            Showing results for 
            <?php if ($search) echo "<strong>\"$search\"</strong> "; ?>
            <?php if ($location) echo "in <strong>$location</strong>"; ?>
        </p>
        <?php endif; ?>

        <div class="row g-4">
            <?php if ($farms && $farms->num_rows > 0):
                while($farm = $farms->fetch_assoc()):
                    $stars = round($farm['avg_rating'] ?? 0);
            ?>
            <div class="col-md-6 col-lg-4 scroll-animate">
                <div class="wf-card h-100">
                    <div class="card-img-wrapper">
                        <?php if ($farm['farm_image']): ?>
                        <img src="<?php echo SITE_URL.'/images/'.$farm['farm_image']; ?>" 
                             class="card-img-top" alt="<?php echo htmlspecialchars($farm['farm_name']); ?>">
                        <?php else: ?>
                        <div class="activity-img" style="background:linear-gradient(135deg,#1a5c2a,#4caf70);">
                            <span>🌾</span>
                        </div>
                        <?php endif; ?>
                        <?php if ($farm['upcoming_activities'] > 0): ?>
                        <span class="card-badge"><?php echo $farm['upcoming_activities']; ?> Activities</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo htmlspecialchars($farm['farm_name']); ?></h5>
                        
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <div class="text-warning">
                                <?php for($i=0;$i<5;$i++): ?>
                                <i class="fas fa-star<?php echo $i < $stars ? '' : '-o'; ?>" style="font-size:0.8rem;"></i>
                                <?php endfor; ?>
                            </div>
                            <?php if ($farm['avg_rating']): ?>
                            <span class="text-muted small"><?php echo number_format($farm['avg_rating'],1); ?></span>
                            <?php else: ?>
                            <span class="text-muted small">No reviews yet</span>
                            <?php endif; ?>
                        </div>
                        
                        <p class="text-muted small flex-grow-1">
                            <?php echo substr(htmlspecialchars($farm['description']),0,120).'...'; ?>
                        </p>
                        
                        <div class="mt-auto">
                            <div class="d-flex gap-2 flex-wrap mb-3">
                                <span class="badge bg-light text-dark">
                                    <i class="fas fa-map-marker-alt text-success me-1"></i>
                                    <?php echo htmlspecialchars($farm['farm_location']); ?>
                                </span>
                                <?php if ($farm['farm_size']): ?>
                                <span class="badge bg-light text-dark">
                                    <i class="fas fa-ruler-combined text-success me-1"></i>
                                    <?php echo htmlspecialchars($farm['farm_size']); ?>
                                </span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($farm['crops']): ?>
                            <div class="mb-3">
                                <small class="text-muted fw-semibold">Grows:</small><br>
                                <?php 
                                $crops = explode(',', $farm['crops']);
                                foreach(array_slice($crops,0,4) as $crop): ?>
                                <span class="badge" style="background:#e8f5e9;color:#2d8f48;margin:2px;"><?php echo trim($crop); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <img src="<?php echo SITE_URL.'/'.($farm['farmer_pic'] ?? 'images/default-avatar.png'); ?>" 
                                     class="rounded-circle" width="28" height="28" style="object-fit:cover">
                                <span class="text-muted small">by <?php echo htmlspecialchars($farm['farmer_name']); ?></span>
                            </div>
                            
                            <a href="farm-detail.php?id=<?php echo $farm['id']; ?>" class="btn-wf-primary w-100 justify-content-center">
                                Explore Farm <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; else: ?>
            <div class="col-12 text-center py-5">
                <div style="font-size:4rem;">🔍</div>
                <h4 class="mt-3">No farms found</h4>
                <p class="text-muted">Try adjusting your search filters</p>
                <a href="discover.php" class="btn-wf-primary">Clear Filters</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Map Section -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-tag">Map View</span>
            <h2 class="section-heading">Farms on the Map</h2>
        </div>
        <div id="farmsMap" style="height:450px;border-radius:var(--radius);border:3px solid rgba(45,143,72,0.2);"></div>
        <p class="text-center text-muted small mt-2">
            <i class="fas fa-info-circle me-1"></i>
            Replace <code>YOUR_GOOGLE_MAPS_API_KEY_HERE</code> in config.php with your actual Google Maps API key.
        </p>
    </div>
</section>

<script>
function initFarmsMap() {
    const map = new google.maps.Map(document.getElementById('farmsMap'), {
        zoom: 8,
        center: { lat: 16.3, lng: 80.5 }
    });
    
    const farms = <?php 
        $conn->data_seek(0);
        $mapFarms = [];
        if ($farms) {
            $farms->data_seek(0);
            while($f = $farms->fetch_assoc()) {
                if ($f['latitude'] && $f['longitude']) {
                    $mapFarms[] = [
                        'name' => $f['farm_name'],
                        'lat'  => floatval($f['latitude']),
                        'lng'  => floatval($f['longitude']),
                        'id'   => $f['id'],
                        'activities' => intval($f['upcoming_activities'])
                    ];
                }
            }
        }
        echo json_encode($mapFarms);
    ?>;
    
    farms.forEach(farm => {
        const marker = new google.maps.Marker({
            position: { lat: farm.lat, lng: farm.lng },
            map: map,
            title: farm.name,
            icon: {
                url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 50" width="40" height="50"><circle cx="20" cy="20" r="18" fill="#2d8f48" stroke="white" stroke-width="2"/><text x="20" y="26" text-anchor="middle" font-size="18">🌾</text><path d="M20 38 L20 50" stroke="#2d8f48" stroke-width="2"/></svg>'),
                scaledSize: new google.maps.Size(40, 50)
            }
        });
        
        const info = new google.maps.InfoWindow({
            content: `<div style="padding:8px;font-family:sans-serif;max-width:200px;">
                <strong>${farm.name}</strong><br>
                <span style="color:#2d8f48;">${farm.activities} upcoming activities</span><br>
                <a href="farm-detail.php?id=${farm.id}" style="color:#1a5c2a;font-size:0.85rem;">View Farm →</a>
            </div>`
        });
        
        marker.addListener('click', () => info.open(map, marker));
    });
}
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo GOOGLE_MAPS_API_KEY; ?>&callback=initFarmsMap" async defer></script>

<?php include 'includes/footer.php'; ?>
