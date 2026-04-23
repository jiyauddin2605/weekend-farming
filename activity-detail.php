<?php
$pageTitle = 'Activity Detail';
require_once 'includes/config.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: activities.php"); exit(); }

$stmt = $conn->prepare("
    SELECT a.*, f.farm_name, f.location as farm_location, f.description as farm_desc,
           f.latitude as farm_lat, f.longitude as farm_lng, f.id as farm_id,
           u.id as farmer_user_id,
           u.full_name as farmer_name, u.bio as farmer_bio, u.profile_pic as farmer_pic,
           u.phone as farmer_phone, u.email as farmer_email
    FROM activities a
    JOIN farms f ON a.farm_id = f.id
    JOIN users u ON a.farmer_id = u.id
    WHERE a.id=? AND a.is_active=1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$act = $stmt->get_result()->fetch_assoc();

if (!$act) { header("Location: activities.php"); exit(); }
$pageTitle = htmlspecialchars($act['title']);

$error = $success = '';

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    if ($_SESSION['role'] === 'farmer' && $_SESSION['user_id'] == $act['farmer_user_id']) {
        $error = 'You cannot book your own activity.';
    } else {
        $people   = max(1, intval($_POST['number_of_people'] ?? 1));
        $requests = sanitize($_POST['special_requests'] ?? '');
        $userId   = $_SESSION['user_id'];

        $chk = $conn->prepare("SELECT id FROM bookings WHERE user_id=? AND activity_id=? AND status NOT IN ('rejected','cancelled')");
        $chk->bind_param("ii", $userId, $id);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $error = 'You have already submitted a booking for this activity.';
        } elseif ($people > $act['available_slots']) {
            $error = "Only {$act['available_slots']} slot(s) remaining.";
        } else {
            $conn->begin_transaction();
            try {
                $bStmt = $conn->prepare("INSERT INTO bookings (user_id,activity_id,farm_id,number_of_people,special_requests) VALUES (?,?,?,?,?)");
                $bStmt->bind_param("iiiis", $userId, $id, $act['farm_id'], $people, $requests);
                $bStmt->execute();
                $bookingId = $conn->insert_id;

                $conn->query("UPDATE activities SET available_slots=available_slots-{$people} WHERE id={$id}");

                // Notify farmer
                createNotification($conn, $act['farmer_user_id'],
                    '🌾 New Booking Request!',
                    "{$_SESSION['full_name']} has requested {$people} slot(s) for \"{$act['title']}\" on " . date('M d, Y', strtotime($act['activity_date'])) . ". Please review and approve or reject.",
                    'booking_request', $bookingId);

                // Notify visitor
                createNotification($conn, $userId,
                    '✅ Booking Request Sent!',
                    "Your booking for \"{$act['title']}\" at {$act['farm_name']} has been sent to the farmer. You will be notified once the farmer approves or rejects it.",
                    'booking_request', $bookingId);

                $conn->commit();
                $success = "Booking request sent successfully for \"{$act['title']}\"! The farmer will review and notify you shortly.";
                // Refresh activity data to get updated slots
                $stmt->execute();
                $act = $stmt->get_result()->fetch_assoc();
            } catch(Exception $e) {
                $conn->rollback();
                $error = 'Booking failed. Please try again.';
            }
        }
    }
}

require_once 'includes/header.php';

$actEmoji  = ['planting'=>'🌱','harvesting'=>'🌾','irrigation'=>'💧','livestock'=>'🐄','general'=>'🚜'];
$actBg     = ['planting'=>'#1a5c2a,#4caf70','harvesting'=>'#5c4a1a,#c49a2d','irrigation'=>'#1a3a5c,#2d6a9f','livestock'=>'#4a1a1a,#8f3a2d','general'=>'#2d1a5c,#5a3a9f'];
$emoji     = $actEmoji[$act['activity_type']] ?? '🌾';
$bg        = $actBg[$act['activity_type']] ?? '#1a5c2a,#4caf70';

// Check existing booking
$existingBooking = null;
$alreadyBooked   = false;
if (isLoggedIn()) {
    $chk2 = $conn->prepare("SELECT id, status FROM bookings WHERE user_id=? AND activity_id=? AND status NOT IN ('rejected','cancelled') LIMIT 1");
    $chk2->bind_param("ii", $_SESSION['user_id'], $id);
    $chk2->execute();
    $existingBooking = $chk2->get_result()->fetch_assoc();
    $alreadyBooked   = !empty($existingBooking);
}

// Fetch reviews for this farm
$reviews = $conn->query("
    SELECT fb.*, u.full_name, u.profile_pic
    FROM feedback fb JOIN users u ON fb.user_id=u.id
    WHERE fb.farm_id={$act['farm_id']} AND fb.is_published=1
    ORDER BY fb.created_at DESC LIMIT 3
");

// Build Google Maps embed URL (no API key needed for embed)
$farmLat = floatval($act['farm_lat'] ?? 16.3067);
$farmLng = floatval($act['farm_lng'] ?? 80.4365);
$farmName = urlencode($act['farm_name'] . ', ' . $act['farm_location']);
$embedUrl = "https://maps.google.com/maps?q={$farmLat},{$farmLng}&z=14&output=embed";
$directionsUrl = "https://www.google.com/maps/dir/?api=1&destination={$farmLat},{$farmLng}&destination_place_id=" . urlencode($act['farm_name']);
$mapsSearchUrl = "https://www.google.com/maps/search/?api=1&query={$farmLat},{$farmLng}";
?>

<style>
/* ── Activity Detail Page ── */
.ad-hero {
    background: linear-gradient(135deg, #0d3b1e 0%, #1a5c2a 50%, #2d8f48 100%);
    padding: 56px 0 44px;
    position: relative;
    overflow: hidden;
}
.ad-hero::after {
    content: '';
    position: absolute;
    bottom: -1px; left: 0; right: 0;
    height: 40px;
    background: #faf7f0;
    clip-path: ellipse(55% 100% at 50% 100%);
}

.ad-breadcrumb a { color: rgba(255,255,255,.6); text-decoration: none; font-size: .85rem; }
.ad-breadcrumb a:hover { color: #fff; }
.ad-breadcrumb span { color: rgba(255,255,255,.4); margin: 0 8px; }
.ad-breadcrumb .cur { color: #fff; font-size: .85rem; }

.ad-tag {
    display: inline-block;
    background: rgba(255,255,255,.18);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,.3);
    color: #fff;
    padding: 5px 16px;
    border-radius: 50px;
    font-size: .78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 14px;
}
.ad-title {
    font-family: 'Playfair Display', serif;
    font-size: clamp(1.8rem, 4vw, 3rem);
    font-weight: 900;
    color: #fff;
    margin-bottom: 16px;
}
.ad-meta-row { display: flex; flex-wrap: wrap; gap: 18px; }
.ad-meta-row span { color: rgba(255,255,255,.82); font-size: .9rem; display: flex; align-items: center; gap: 7px; }

/* ── Main image ── */
.act-main-img {
    width: 100%;
    height: 360px;
    border-radius: 20px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    margin-bottom: 24px;
    box-shadow: 0 8px 40px rgba(0,0,0,.15);
}
.act-main-img .big-emoji {
    font-size: 10rem;
    animation: floatEmoji 3s ease-in-out infinite;
    filter: drop-shadow(0 10px 30px rgba(0,0,0,.3));
}
@keyframes floatEmoji {
    0%,100% { transform: translateY(0); }
    50%      { transform: translateY(-14px); }
}

/* ── Info cards grid ── */
.info-grid-4 {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin: 20px 0;
}
.info-box {
    background: #f0faf4;
    border-radius: 14px;
    padding: 16px 12px;
    text-align: center;
    border: 1px solid rgba(45,143,72,.1);
    transition: all .3s;
}
.info-box:hover { background: #e0f5e9; transform: translateY(-2px); }
.info-box .ib-icon { font-size: 1.6rem; margin-bottom: 6px; }
.info-box .ib-val  { font-weight: 700; font-size: .95rem; color: #1a5c2a; }
.info-box .ib-lbl  { font-size: .73rem; color: #888; margin-top: 2px; }

/* ── Section card ── */
.det-card {
    background: #fff;
    border-radius: 18px;
    padding: 28px;
    box-shadow: 0 3px 20px rgba(0,0,0,.06);
    margin-bottom: 22px;
    border: 1px solid rgba(0,0,0,.04);
}
.det-card h4 {
    font-family: 'Playfair Display', serif;
    font-size: 1.25rem;
    font-weight: 700;
    color: #0d3b1e;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* ── MAP ── */
.map-frame-wrap {
    border-radius: 16px;
    overflow: hidden;
    border: 2px solid rgba(45,143,72,.2);
    margin-bottom: 14px;
    height: 340px;
    position: relative;
}
.map-frame-wrap iframe {
    width: 100%;
    height: 100%;
    border: none;
    display: block;
}
.map-overlay-btn {
    position: absolute;
    bottom: 14px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(255,255,255,.97);
    backdrop-filter: blur(10px);
    border: none;
    padding: 10px 22px;
    border-radius: 50px;
    font-weight: 700;
    font-size: .88rem;
    color: #1a5c2a;
    box-shadow: 0 4px 20px rgba(0,0,0,.2);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
    text-decoration: none;
    transition: all .3s;
}
.map-overlay-btn:hover { background: #2d8f48; color: #fff; transform: translateX(-50%) translateY(-2px); box-shadow: 0 8px 28px rgba(45,143,72,.4); }

.map-action-row { display: flex; gap: 10px; flex-wrap: wrap; }
.btn-map-dir {
    background: linear-gradient(135deg, #2d8f48, #1a5c2a);
    color: #fff !important;
    border: none;
    padding: 11px 22px;
    border-radius: 50px;
    font-weight: 700;
    font-size: .88rem;
    text-decoration: none !important;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all .3s;
    cursor: pointer;
}
.btn-map-dir:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(45,143,72,.4); color: #fff !important; }
.btn-map-sec {
    background: #fff;
    color: #2d8f48 !important;
    border: 2px solid #2d8f48;
    padding: 9px 20px;
    border-radius: 50px;
    font-weight: 600;
    font-size: .88rem;
    text-decoration: none !important;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all .3s;
}
.btn-map-sec:hover { background: #2d8f48; color: #fff !important; transform: translateY(-2px); }

.travel-info-row { display: flex; gap: 12px; margin-bottom: 14px; }
.tir-box {
    background: #e8f5e9;
    border-radius: 12px;
    padding: 12px 18px;
    text-align: center;
    min-width: 110px;
}
.tir-val { font-weight: 700; color: #1a5c2a; font-size: .95rem; }
.tir-lbl { font-size: .73rem; color: #888; margin-top: 2px; }

/* ── BOOKING SIDEBAR ── */
.booking-sidebar { position: sticky; top: 90px; }

.farmer-card {
    background: #fff;
    border-radius: 18px;
    padding: 24px;
    box-shadow: 0 3px 20px rgba(0,0,0,.06);
    margin-bottom: 18px;
    text-align: center;
    border: 1px solid rgba(0,0,0,.04);
}
.farmer-avatar {
    width: 80px; height: 80px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #e0e0e0;
    margin-bottom: 12px;
}
.farmer-name  { font-family: 'Playfair Display', serif; font-size: 1.15rem; font-weight: 700; color: #0d3b1e; }
.farmer-badge { display: inline-flex; align-items: center; gap: 5px; background: #e8f5e9; color: #1a5c2a; font-size: .77rem; font-weight: 700; padding: 4px 12px; border-radius: 50px; margin: 6px 0 10px; }
.farmer-bio   { font-size: .85rem; color: #777; line-height: 1.6; }

.booking-card {
    background: #fff;
    border-radius: 18px;
    padding: 26px;
    box-shadow: 0 3px 20px rgba(0,0,0,.06);
    border: 1px solid rgba(0,0,0,.04);
}
.bc-free-badge {
    text-align: center;
    margin-bottom: 20px;
    padding: 14px;
    background: linear-gradient(135deg, #e8f5e9, #d0f0da);
    border-radius: 14px;
    border: 2px solid rgba(45,143,72,.25);
}
.bc-free-badge .free-text {
    font-family: 'Playfair Display', serif;
    font-size: 1.8rem;
    font-weight: 900;
    color: #1a5c2a;
}
.bc-free-badge .free-sub { font-size: .78rem; color: #2d8f48; font-weight: 600; }

.bc-slots-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    background: #faf7f0;
    border-radius: 10px;
    margin-bottom: 16px;
    font-size: .88rem;
}
.bc-slots-row .lbl { color: #666; }
.bc-slots-row .val { font-weight: 700; color: #1a5c2a; }

.form-lbl { font-weight: 600; font-size: .85rem; color: #333; margin-bottom: 6px; display: block; }
.form-ctrl {
    width: 100%;
    padding: 11px 14px;
    border: 1.5px solid #e0e0e0;
    border-radius: 11px;
    font-size: .9rem;
    background: #fafafa;
    transition: all .3s;
    outline: none;
    font-family: inherit;
}
.form-ctrl:focus { border-color: #2d8f48; background: #fff; box-shadow: 0 0 0 3px rgba(45,143,72,.1); }

.btn-book-now {
    width: 100%;
    background: linear-gradient(135deg, #2d8f48, #1a5c2a);
    color: #fff;
    border: none;
    padding: 15px;
    border-radius: 14px;
    font-weight: 700;
    font-size: 1rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all .3s;
    margin-top: 4px;
    letter-spacing: .3px;
}
.btn-book-now:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(45,143,72,.4); }

.bc-note {
    display: flex;
    gap: 10px;
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid #f0f0f0;
    font-size: .8rem;
    color: #999;
    line-height: 1.55;
}

/* ── STATUS BADGES ── */
.status-pill {
    display: inline-block;
    padding: 6px 16px;
    border-radius: 50px;
    font-weight: 700;
    font-size: .82rem;
    text-transform: capitalize;
}
.sp-pending  { background: #fef3c7; color: #92400e; }
.sp-approved { background: #d1fae5; color: #065f46; }
.sp-rejected { background: #fee2e2; color: #991b1b; }

/* ── SUCCESS / ERROR ── */
.msg-success {
    background: #ecfdf5;
    border: 1.5px solid #6ee7b7;
    color: #065f46;
    padding: 14px 18px;
    border-radius: 14px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 20px;
    font-size: .9rem;
    animation: slideDown .4s ease;
}
.msg-error {
    background: #fef2f2;
    border: 1.5px solid #fca5a5;
    color: #991b1b;
    padding: 14px 18px;
    border-radius: 14px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 20px;
    font-size: .9rem;
}
@keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

/* ── REVIEWS ── */
.review-item {
    padding: 16px 0;
    border-bottom: 1px solid #f5f5f5;
}
.review-item:last-child { border-bottom: none; padding-bottom: 0; }
.rev-stars { color: #fbbf24; font-size: .82rem; }

@media(max-width:768px) {
    .info-grid-4 { grid-template-columns: repeat(2, 1fr); }
    .map-frame-wrap { height: 260px; }
    .act-main-img { height: 260px; }
    .ad-hero { padding: 40px 0 32px; }
}
</style>


<!-- ── PAGE HERO ── -->
<div class="ad-hero">
    <div class="container">
        <div class="ad-breadcrumb mb-3">
            <a href="index.php">Home</a>
            <span>›</span>
            <a href="activities.php">Activities</a>
            <span>›</span>
            <span class="cur"><?php echo htmlspecialchars($act['title']); ?></span>
        </div>
        <div class="ad-tag"><?php echo ucfirst($act['activity_type']); ?></div>
        <h1 class="ad-title"><?php echo htmlspecialchars($act['title']); ?></h1>
        <div class="ad-meta-row">
            <span><i class="fas fa-map-marker-alt"></i><?php echo htmlspecialchars($act['farm_location']); ?></span>
            <span><i class="fas fa-calendar"></i><?php echo date('l, F d, Y', strtotime($act['activity_date'])); ?></span>
            <span><i class="fas fa-clock"></i><?php echo date('h:i A', strtotime($act['start_time'])); ?> – <?php echo date('h:i A', strtotime($act['end_time'])); ?></span>
        </div>
    </div>
</div>


<section style="padding:40px 0 60px;background:#faf7f0;">
    <div class="container">

        <?php if ($error): ?>
        <div class="msg-error"><i class="fas fa-exclamation-circle mt-1"></i><div><?php echo $error; ?></div></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="msg-success"><i class="fas fa-check-circle mt-1" style="font-size:1.1rem;"></i><div><strong>Success!</strong><br><?php echo $success; ?></div></div>
        <?php endif; ?>

        <div class="row g-4">

            <!-- ═══ LEFT COLUMN ═══ -->
            <div class="col-lg-8">

                <!-- Main image / emoji -->
                <div class="act-main-img" style="background:linear-gradient(135deg,<?php echo $bg; ?>);">
                    <?php if ($act['image']): ?>
                    <img src="<?php echo SITE_URL.'/images/'.$act['image']; ?>" alt="Activity" style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                    <span class="big-emoji"><?php echo $emoji; ?></span>
                    <?php endif; ?>
                </div>

                <!-- 4-col info grid -->
                <div class="info-grid-4 mb-4">
                    <div class="info-box">
                        <div class="ib-icon">⏰</div>
                        <div class="ib-val"><?php echo date('h:i A', strtotime($act['start_time'])); ?></div>
                        <div class="ib-lbl">Start Time</div>
                    </div>
                    <div class="info-box">
                        <div class="ib-icon">🏁</div>
                        <div class="ib-val"><?php echo date('h:i A', strtotime($act['end_time'])); ?></div>
                        <div class="ib-lbl">End Time</div>
                    </div>
                    <div class="info-box">
                        <div class="ib-icon">👥</div>
                        <div class="ib-val"><?php echo $act['available_slots']; ?> / <?php echo $act['max_slots']; ?></div>
                        <div class="ib-lbl">Slots Left</div>
                    </div>
                    <div class="info-box">
                        <div class="ib-icon">🆓</div>
                        <div class="ib-val" style="color:#e65100;">FREE</div>
                        <div class="ib-lbl">Entry Fee</div>
                    </div>
                </div>

                <!-- About Activity -->
                <div class="det-card">
                    <h4><span>📋</span> About This Activity</h4>
                    <p style="color:#555;line-height:1.9;font-size:.97rem;"><?php echo nl2br(htmlspecialchars($act['description'])); ?></p>
                </div>

                <!-- About Farm -->
                <div class="det-card">
                    <h4><span>🏡</span> About <?php echo htmlspecialchars($act['farm_name']); ?></h4>
                    <p style="color:#666;line-height:1.85;font-size:.94rem;"><?php echo nl2br(htmlspecialchars($act['farm_desc'] ?? 'A verified farm offering authentic farming experiences.')); ?></p>
                    <a href="farm-detail.php?id=<?php echo $act['farm_id']; ?>" style="display:inline-flex;align-items:center;gap:6px;color:#2d8f48;font-weight:600;text-decoration:none;font-size:.9rem;margin-top:8px;">
                        View Full Farm Profile <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <!-- What You Will Do -->
                <div class="det-card">
                    <h4><span>🌿</span> What You Will Experience</h4>
                    <div class="row g-2">
                        <?php
                        $experiences = [
                            ['🌱','Get hands dirty in real soil','Feel the earth, work the fields as real farmers do'],
                            ['👨‍🌾','Work alongside the farmer','Learn direct from experienced agricultural hands'],
                            ['📚','Learn farming techniques','Discover traditional and modern methods first-hand'],
                            ['🤝','Hear farmer stories','Understand daily challenges, struggles and triumphs'],
                            ['📸','Document your experience','Capture moments, share your story with the community'],
                            ['🚜','See real farm equipment','Understand how tools are used in actual cultivation'],
                        ];
                        foreach($experiences as $exp): ?>
                        <div class="col-md-6">
                            <div style="display:flex;gap:11px;padding:12px;background:#f9fef9;border-radius:12px;border:1px solid rgba(45,143,72,.1);">
                                <span style="font-size:1.3rem;flex-shrink:0;"><?php echo $exp[0]; ?></span>
                                <div>
                                    <div style="font-weight:600;font-size:.87rem;color:#1a5c2a;"><?php echo $exp[1]; ?></div>
                                    <div style="font-size:.78rem;color:#888;margin-top:2px;"><?php echo $exp[2]; ?></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- What to Bring -->
                <div class="det-card">
                    <h4><span>🎒</span> What to Bring</h4>
                    <div class="row g-2">
                        <?php
                        $bring = ['👕 Comfortable old clothes you don\'t mind getting dirty','👟 Closed-toe shoes or rubber boots','🧢 Hat or cap for sun protection','🧴 Sunscreen and mosquito repellent','💧 Water bottle (1+ litre)','📱 Phone for photos and navigation'];
                        foreach($bring as $item): ?>
                        <div class="col-md-6">
                            <div style="padding:9px 14px;background:#fffbf0;border-radius:10px;font-size:.87rem;color:#555;border:1px solid rgba(212,160,23,.15);"><?php echo $item; ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Google Maps Location -->
                <div class="det-card">
                    <h4><span>🗺️</span> Farm Location & Directions</h4>

                    <div class="travel-info-row" id="travelRow">
                        <div class="tir-box">
                            <div class="tir-val" id="travelDist">📍 Tap below</div>
                            <div class="tir-lbl">Distance</div>
                        </div>
                        <div class="tir-box">
                            <div class="tir-val" id="travelTime">⏱ to calculate</div>
                            <div class="tir-lbl">Drive Time</div>
                        </div>
                        <div class="tir-box" style="flex:1;text-align:left;">
                            <div class="tir-val" style="font-size:.82rem;"><?php echo htmlspecialchars($act['farm_name']); ?></div>
                            <div class="tir-lbl"><?php echo htmlspecialchars($act['farm_location']); ?></div>
                        </div>
                    </div>

                    <!-- Embedded Google Map (no API key needed) -->
                    <div class="map-frame-wrap">
                        <iframe
                            src="<?php echo $embedUrl; ?>"
                            allowfullscreen=""
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            title="Farm Location Map">
                        </iframe>
                        <a href="<?php echo $directionsUrl; ?>" target="_blank" class="map-overlay-btn">
                            <i class="fas fa-directions"></i> Open in Google Maps
                        </a>
                    </div>

                    <div class="map-action-row">
                        <a href="<?php echo $directionsUrl; ?>" target="_blank" class="btn-map-dir" id="btnGetDir">
                            <i class="fas fa-location-arrow"></i> Get Directions from My Location
                        </a>
                        <a href="<?php echo $mapsSearchUrl; ?>" target="_blank" class="btn-map-sec">
                            <i class="fab fa-google"></i> View on Google Maps
                        </a>
                        <?php if (isLoggedIn() && $alreadyBooked && $existingBooking['status'] === 'approved'): ?>
                        <a href="navigate.php?booking=<?php echo $existingBooking['id']; ?>" class="btn-map-sec" style="background:#e8f5e9;border-color:#2d8f48;">
                            <i class="fas fa-route"></i> Full Navigation
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Reviews -->
                <?php if ($reviews && $reviews->num_rows > 0): ?>
                <div class="det-card">
                    <h4><span>⭐</span> Visitor Reviews</h4>
                    <?php while($rev = $reviews->fetch_assoc()): ?>
                    <div class="review-item">
                        <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
                            <img src="<?php echo SITE_URL.'/'.($rev['profile_pic'] ?? 'images/default-avatar.png'); ?>"
                                 style="width:40px;height:40px;border-radius:50%;object-fit:cover;border:2px solid #f0f0f0;" alt="">
                            <div>
                                <div style="font-weight:700;font-size:.9rem;"><?php echo htmlspecialchars($rev['full_name']); ?></div>
                                <div class="rev-stars"><?php for($i=0;$i<5;$i++) echo $i<$rev['rating']?'★':'☆'; ?></div>
                            </div>
                            <div style="margin-left:auto;font-size:.78rem;color:#bbb;"><?php echo date('M Y',strtotime($rev['created_at'])); ?></div>
                        </div>
                        <p style="font-size:.88rem;color:#666;line-height:1.65;margin:0;"><?php echo htmlspecialchars(substr($rev['experience'],0,220)).'...'; ?></p>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php endif; ?>

            </div>


            <!-- ═══ RIGHT SIDEBAR ═══ -->
            <div class="col-lg-4">
                <div class="booking-sidebar">

                    <!-- Farmer Card -->
                    <div class="farmer-card">
                        <img src="<?php echo SITE_URL.'/'.($act['farmer_pic'] ?? 'images/default-avatar.png'); ?>"
                             class="farmer-avatar" alt="Farmer">
                        <div class="farmer-name"><?php echo htmlspecialchars($act['farmer_name']); ?></div>
                        <div class="farmer-badge">🌾 Verified Farmer</div>
                        <p class="farmer-bio"><?php echo htmlspecialchars(substr($act['farmer_bio'] ?? 'Experienced farmer passionate about sharing agricultural knowledge with city visitors.', 0, 140)); ?></p>
                        <?php if ($act['farmer_phone']): ?>
                        <a href="tel:<?php echo $act['farmer_phone']; ?>" style="display:inline-flex;align-items:center;gap:6px;color:#2d8f48;font-size:.82rem;font-weight:600;text-decoration:none;">
                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($act['farmer_phone']); ?>
                        </a>
                        <?php endif; ?>
                    </div>

                    <!-- Booking Card -->
                    <div class="booking-card">

                        <!-- FREE badge -->
                        <div class="bc-free-badge">
                            <div class="free-text">🆓 FREE Entry</div>
                            <div class="free-sub">No booking fee — completely free to visit</div>
                        </div>

                        <!-- Slots remaining -->
                        <div class="bc-slots-row">
                            <span class="lbl">📅 Date</span>
                            <span class="val"><?php echo date('D, M d Y', strtotime($act['activity_date'])); ?></span>
                        </div>
                        <div class="bc-slots-row">
                            <span class="lbl">⏰ Time</span>
                            <span class="val"><?php echo date('h:i A', strtotime($act['start_time'])); ?></span>
                        </div>
                        <div class="bc-slots-row">
                            <span class="lbl">👥 Slots Remaining</span>
                            <span class="val" style="color:<?php echo $act['available_slots'] > 3 ? '#1a5c2a' : '#e65100'; ?>;">
                                <?php echo $act['available_slots']; ?> / <?php echo $act['max_slots']; ?>
                            </span>
                        </div>

                        <div style="height:1px;background:#f0f0f0;margin:16px 0;"></div>

                        <?php if ($act['available_slots'] <= 0): ?>
                        <!-- FULLY BOOKED -->
                        <div style="text-align:center;padding:16px;background:#fff3cd;border-radius:12px;margin-bottom:12px;">
                            <div style="font-size:2rem;margin-bottom:6px;">😔</div>
                            <div style="font-weight:700;color:#856404;">Fully Booked</div>
                            <div style="font-size:.8rem;color:#a07800;margin-top:4px;">All slots are taken for this activity</div>
                        </div>
                        <a href="activities.php" style="display:flex;align-items:center;justify-content:center;gap:8px;background:#f0f0f0;color:#555;border:none;padding:13px;border-radius:12px;font-weight:600;font-size:.92rem;text-decoration:none;">
                            Browse Other Activities
                        </a>

                        <?php elseif (!isLoggedIn()): ?>
                        <!-- NOT LOGGED IN -->
                        <div style="text-align:center;padding:14px;background:#f0faf4;border-radius:12px;margin-bottom:14px;">
                            <div style="font-size:1.6rem;margin-bottom:6px;">🔐</div>
                            <div style="font-weight:600;color:#1a5c2a;font-size:.9rem;">Login required to book</div>
                            <div style="font-size:.78rem;color:#888;margin-top:4px;">Create a free account to continue</div>
                        </div>
                        <a href="login.php?redirect=activity-detail.php%3Fid%3D<?php echo $id; ?>"
                           class="btn-book-now" style="text-decoration:none;display:flex;">
                            <i class="fas fa-sign-in-alt"></i> Login to Book
                        </a>
                        <a href="register.php" style="display:flex;align-items:center;justify-content:center;gap:8px;background:transparent;color:#2d8f48;border:2px solid #2d8f48;padding:11px;border-radius:12px;font-weight:600;font-size:.88rem;text-decoration:none;margin-top:10px;">
                            <i class="fas fa-user-plus"></i> Register Free
                        </a>

                        <?php elseif ($alreadyBooked): ?>
                        <!-- ALREADY BOOKED -->
                        <div style="text-align:center;padding:16px;background:#f0faf4;border-radius:12px;margin-bottom:14px;border:2px solid rgba(45,143,72,.25);">
                            <div style="font-size:1.8rem;margin-bottom:8px;">
                                <?php echo $existingBooking['status']==='approved'?'✅':($existingBooking['status']==='pending'?'⏳':'ℹ️'); ?>
                            </div>
                            <div style="font-weight:700;color:#1a5c2a;font-size:.95rem;">Booking Status</div>
                            <div style="margin-top:8px;">
                                <span class="status-pill sp-<?php echo $existingBooking['status']; ?>"><?php echo ucfirst($existingBooking['status']); ?></span>
                            </div>
                            <?php if ($existingBooking['status']==='pending'): ?>
                            <div style="font-size:.78rem;color:#888;margin-top:8px;">Waiting for farmer approval. You'll be notified.</div>
                            <?php elseif ($existingBooking['status']==='approved'): ?>
                            <div style="font-size:.78rem;color:#065f46;margin-top:8px;font-weight:600;">🎉 Your slot is confirmed! Check directions above.</div>
                            <?php endif; ?>
                        </div>
                        <a href="dashboard.php" style="display:flex;align-items:center;justify-content:center;gap:8px;background:#e8f5e9;color:#1a5c2a;border:none;padding:12px;border-radius:12px;font-weight:600;font-size:.88rem;text-decoration:none;margin-bottom:8px;">
                            <i class="fas fa-calendar-check"></i> View My Bookings
                        </a>
                        <a href="notifications.php" style="display:flex;align-items:center;justify-content:center;gap:8px;background:#f8f9fa;color:#555;border:none;padding:11px;border-radius:12px;font-weight:600;font-size:.85rem;text-decoration:none;">
                            <i class="fas fa-bell"></i> View Notifications
                        </a>

                        <?php elseif ($_SESSION['role'] === 'farmer' && $_SESSION['user_id'] == $act['farmer_user_id']): ?>
                        <!-- OWN ACTIVITY (farmer) -->
                        <div style="text-align:center;padding:14px;background:#f8f9fa;border-radius:12px;margin-bottom:12px;">
                            <div style="font-size:1.5rem;margin-bottom:6px;">🏠</div>
                            <div style="font-weight:600;color:#555;font-size:.9rem;">This is your own activity</div>
                        </div>
                        <a href="farmer-dashboard.php" style="display:flex;align-items:center;justify-content:center;gap:8px;background:#e8f5e9;color:#1a5c2a;border:none;padding:12px;border-radius:12px;font-weight:600;font-size:.9rem;text-decoration:none;">
                            <i class="fas fa-tachometer-alt"></i> View Dashboard
                        </a>

                        <?php else: ?>
                        <!-- ✅ BOOKING FORM — ALWAYS VISIBLE FOR LOGGED-IN USERS -->
                        <form method="POST" action="" id="bookingForm">
                            <div style="margin-bottom:14px;">
                                <label class="form-lbl">👥 Number of Participants</label>
                                <input type="number" name="number_of_people" id="numPeople"
                                       class="form-ctrl" min="1" max="<?php echo $act['available_slots']; ?>"
                                       value="1" required>
                                <div style="font-size:.75rem;color:#aaa;margin-top:5px;">Max <?php echo $act['available_slots']; ?> per booking</div>
                            </div>
                            <div style="margin-bottom:16px;">
                                <label class="form-lbl">💬 Special Requests <span style="font-weight:400;color:#aaa;">(optional)</span></label>
                                <textarea name="special_requests" class="form-ctrl" rows="3"
                                          placeholder="Any dietary requirements, accessibility needs, or questions for the farmer..."></textarea>
                            </div>
                            <div style="background:#f0faf4;border-radius:12px;padding:12px 16px;margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-weight:600;font-size:.88rem;color:#555;">Total Cost:</span>
                                <span style="font-family:'Playfair Display',serif;font-size:1.2rem;font-weight:900;color:#1a5c2a;">FREE 🎉</span>
                            </div>
                            <button type="submit" class="btn-book-now">
                                <i class="fas fa-calendar-check"></i> Request Booking Slot
                            </button>
                        </form>
                        <?php endif; ?>

                        <div class="bc-note">
                            <i class="fas fa-shield-alt" style="color:#2d8f48;margin-top:2px;flex-shrink:0;"></i>
                            <span>Your booking request goes to the farmer for approval. You will receive an instant notification when approved or rejected.</span>
                        </div>
                    </div>

                    <!-- Activity checklist -->
                    <div style="background:#fff;border-radius:16px;padding:20px 22px;margin-top:16px;box-shadow:0 2px 14px rgba(0,0,0,.05);">
                        <div style="font-weight:700;font-size:.92rem;color:#1a5c2a;margin-bottom:12px;">✅ Activity Checklist</div>
                        <?php
                        $checklist = ['Register & login first','Book your preferred slot','Wait for farmer approval','Get navigation directions','Arrive 10 min early','Wear comfortable clothes','Bring water & sunscreen'];
                        foreach($checklist as $i => $item): ?>
                        <div style="display:flex;align-items:center;gap:10px;padding:7px 0;border-bottom:1px solid #f5f5f5;font-size:.83rem;color:#555;">
                            <span style="width:20px;height:20px;background:linear-gradient(135deg,#2d8f48,#1a5c2a);border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.65rem;color:#fff;font-weight:700;"><?php echo $i+1; ?></span>
                            <?php echo $item; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Try to get user location to calculate driving distance using Google Maps Directions API fallback
document.getElementById('btnGetDir')?.addEventListener('click', function(e){
    // The href already points to Google Maps directions
    // Optionally enhance with live location
    if(navigator.geolocation){
        navigator.geolocation.getCurrentPosition(function(pos){
            var lat = pos.coords.latitude;
            var lng = pos.coords.longitude;
            var url = 'https://www.google.com/maps/dir/?api=1&origin='+lat+','+lng+'&destination=<?php echo $farmLat; ?>,<?php echo $farmLng; ?>&travelmode=driving';
            document.getElementById('btnGetDir').href = url;
            // Estimate distance (straight-line fallback)
            var R=6371, dLat=(<?php echo $farmLat;?>-lat)*Math.PI/180, dLon=(<?php echo $farmLng;?>-lng)*Math.PI/180;
            var a=Math.sin(dLat/2)*Math.sin(dLat/2)+Math.cos(lat*Math.PI/180)*Math.cos(<?php echo $farmLat;?>*Math.PI/180)*Math.sin(dLon/2)*Math.sin(dLon/2);
            var dist=(R*2*Math.atan2(Math.sqrt(a),Math.sqrt(1-a))*1.25).toFixed(1);
            document.getElementById('travelDist').textContent = dist + ' km';
            document.getElementById('travelTime').textContent = Math.round(dist*1.8) + ' min';
        }, function(){
            // If denied, just follow the link
        });
    }
});

// Auto-dismiss messages after 6 seconds
document.querySelectorAll('.msg-success,.msg-error').forEach(function(el){
    setTimeout(function(){
        el.style.opacity='0';
        el.style.transform='translateY(-10px)';
        el.style.transition='all .5s';
        setTimeout(function(){el.remove();},500);
    },6000);
});
</script>

<?php include 'includes/footer.php'; ?>
