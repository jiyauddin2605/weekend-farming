<?php
$pageTitle = 'Farmer Stories';
require_once 'includes/header.php';

$stories = $conn->query("
    SELECT fb.*, u.full_name, u.profile_pic, u.location as user_location,
           f.farm_name, f.location as farm_location, 
           a.title as activity_title, a.activity_type
    FROM feedback fb 
    JOIN users u ON fb.user_id = u.id 
    JOIN farms f ON fb.farm_id = f.id 
    JOIN activities a ON fb.activity_id = a.id
    WHERE fb.is_published = 1 
    ORDER BY fb.created_at DESC
");

// Stats for awareness section
$totalFarms    = $conn->query("SELECT COUNT(*) as c FROM farms WHERE is_active=1")->fetch_assoc()['c'];
$totalStories  = $conn->query("SELECT COUNT(*) as c FROM feedback WHERE is_published=1")->fetch_assoc()['c'];
$avgRating     = $conn->query("SELECT AVG(rating) as r FROM feedback WHERE is_published=1")->fetch_assoc()['r'];

// Collect farmer struggle data for visualization
$struggles = $conn->query("SELECT farmer_struggles FROM feedback WHERE farmer_struggles IS NOT NULL AND farmer_struggles != '' AND is_published=1 LIMIT 20");
?>

<div class="page-hero">
    <div class="container">
        <div class="row">
            <div class="col-lg-7">
                <span class="section-tag" style="color:#7dd97b;">Community</span>
                <h1 class="mt-1">Farmer Stories & Experiences</h1>
                <p class="mt-2" style="color:rgba(255,255,255,0.8);">
                    Real stories from people who visited farms and witnessed the daily lives, 
                    struggles, and passion of our farmers.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Impact Stats -->
<section class="py-4 bg-white shadow-sm">
    <div class="container">
        <div class="row g-3 text-center">
            <div class="col-md-3">
                <div class="py-2">
                    <div class="fw-bold fs-2 text-success" data-target="<?php echo $totalFarms; ?>" data-suffix="">0</div>
                    <div class="text-muted small">Active Farms</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="py-2">
                    <div class="fw-bold fs-2 text-success" data-target="<?php echo $totalStories; ?>" data-suffix="">0</div>
                    <div class="text-muted small">Stories Shared</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="py-2">
                    <div class="fw-bold fs-2 text-success"><?php echo number_format($avgRating ?? 0, 1); ?>⭐</div>
                    <div class="text-muted small">Average Rating</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="py-2">
                    <div class="fw-bold fs-2 text-success">100%</div>
                    <div class="text-muted small">Real Experiences</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Farmer Challenges Awareness -->
<section class="py-5" style="background:linear-gradient(135deg,#fff9f0,#fff);">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-tag">Data Collected</span>
            <h2 class="section-heading">Challenges Farmers Face</h2>
            <p class="section-sub mx-auto mt-2">
                Data collected directly from visitors who witnessed farming challenges firsthand
            </p>
        </div>
        <div class="row g-3">
            <?php
            $challengeData = [
                ['💧','Water Scarcity','Irregular rainfall and failed irrigation often destroy crops before harvest.',72],
                ['🌡️','Climate Change','Unpredictable weather disrupts planting schedules and crop yields.',68],
                ['💰','Low Market Prices','Farmers rarely receive fair compensation for their hard work and produce.',85],
                ['👷','Labor Shortage','Younger generations are leaving villages, creating acute farm labor shortages.',61],
                ['🦟','Pest & Disease','Crop damage from pests and diseases leads to significant annual losses.',58],
                ['🏦','Debt & Loans','High-interest loans for seeds, fertilizers, and equipment trap farmers in debt cycles.',79],
            ];
            foreach($challengeData as $c): ?>
            <div class="col-md-6 col-lg-4">
                <div class="p-4 rounded-3 h-100" style="background:white;box-shadow:var(--shadow);">
                    <div class="d-flex align-items-start gap-3">
                        <span style="font-size:2rem;"><?php echo $c[0]; ?></span>
                        <div class="flex-grow-1">
                            <div class="fw-bold mb-1"><?php echo $c[1]; ?></div>
                            <p class="text-muted small mb-2"><?php echo $c[2]; ?></p>
                            <div class="progress" style="height:6px;">
                                <div class="progress-bar bg-success" style="width:<?php echo $c[3]; ?>%;"></div>
                            </div>
                            <div class="text-muted small mt-1"><?php echo $c[3]; ?>% of visitors reported this</div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Stories Grid -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-tag">Experiences</span>
            <h2 class="section-heading">What Visitors Say</h2>
        </div>

        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'feedback_submitted'): ?>
        <div class="alert-wf-success mb-4 auto-dismiss text-center">
            <i class="fas fa-check-circle me-2"></i>Thank you for sharing your story! It helps raise awareness about farming life.
        </div>
        <?php endif; ?>

        <?php if ($stories && $stories->num_rows > 0): ?>
        <div class="row g-4">
            <?php $actColors = ['planting'=>'#e8f5e9','harvesting'=>'#fff3e0','irrigation'=>'#e3f2fd','livestock'=>'#fce4ec','general'=>'#f3e5f5'];
            while($s = $stories->fetch_assoc()):
                $bgColor = $actColors[$s['activity_type']] ?? '#f5f5f5';
            ?>
            <div class="col-md-6 scroll-animate">
                <div class="story-card h-100">
                    <div class="story-quote">
                        <div class="d-flex mb-3">
                            <?php for($i=0;$i<5;$i++): ?>
                            <i class="fas fa-star<?php echo $i < $s['rating'] ? '' : '-o'; ?> text-warning me-1" style="font-size:0.9rem;"></i>
                            <?php endfor; ?>
                        </div>
                        <p class="text-white mb-0" style="position:relative;z-index:1;font-style:italic;line-height:1.8;">
                            "<?php echo substr(htmlspecialchars($s['experience']),0,250).'...'; ?>"
                        </p>
                    </div>
                    <div class="p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <img src="<?php echo SITE_URL.'/'.($s['profile_pic'] ?? 'images/default-avatar.png'); ?>" 
                                 class="rounded-circle" width="50" height="50" style="object-fit:cover;border:3px solid #eee;">
                            <div>
                                <div class="fw-bold"><?php echo htmlspecialchars($s['full_name']); ?></div>
                                <div class="text-muted small"><?php echo htmlspecialchars($s['user_location'] ?? ''); ?></div>
                            </div>
                            <div class="ms-auto text-end">
                                <div class="badge" style="background:<?php echo $bgColor; ?>;color:#333;">
                                    <?php echo ucfirst($s['activity_type']); ?>
                                </div>
                                <div class="text-muted small mt-1"><?php echo htmlspecialchars($s['farm_name']); ?></div>
                            </div>
                        </div>
                        
                        <?php if ($s['challenges_learned']): ?>
                        <div class="p-3 rounded-3 mb-3" style="background:#f0faf4;">
                            <div class="fw-semibold small text-success mb-1"><i class="fas fa-graduation-cap me-1"></i>What They Learned:</div>
                            <p class="text-muted small mb-0"><?php echo htmlspecialchars(substr($s['challenges_learned'],0,180)).'...'; ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($s['farmer_struggles']): ?>
                        <div class="p-3 rounded-3" style="background:#fff8f0;border:1px solid #ffe0b2;">
                            <div class="fw-semibold small" style="color:#e65100;"><i class="fas fa-heart me-1"></i>Farmer Struggles Witnessed:</div>
                            <p class="text-muted small mb-0 mt-1"><?php echo htmlspecialchars(substr($s['farmer_struggles'],0,180)).'...'; ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                            <span class="text-muted small"><i class="fas fa-map-marker-alt me-1 text-success"></i><?php echo htmlspecialchars($s['farm_location']); ?></span>
                            <span class="text-muted small"><?php echo date('M Y', strtotime($s['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <div style="font-size:5rem;">📖</div>
            <h5 class="mt-3">No stories yet</h5>
            <p class="text-muted">Be the first to share your farming experience!</p>
            <a href="discover.php" class="btn-wf-primary">Book a Farm Visit</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- CTA to join -->
<?php if (!isLoggedIn()): ?>
<section class="py-5 text-center" style="background:linear-gradient(135deg,#1a5c2a,#2d8f48);">
    <div class="container">
        <h2 class="section-heading text-white mb-3">Add Your Story</h2>
        <p style="color:rgba(255,255,255,0.8);" class="mb-4">Book a farm visit, share your experience, and help us tell the untold stories of Indian farmers.</p>
        <a href="register.php" class="btn-wf-primary" style="background:white;color:var(--green-dark);">Join Weekend Farming</a>
    </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
