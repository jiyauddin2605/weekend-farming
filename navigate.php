<?php
$pageTitle = 'Navigate to Farm';
require_once 'includes/config.php';
if (!isLoggedIn()) redirect('login.php');

$bookingId = intval($_GET['booking'] ?? 0);
$stmt = $conn->prepare("
    SELECT b.*, a.title as activity_title, a.activity_date, a.start_time,
           f.farm_name, f.location as farm_location, f.latitude, f.longitude,
           u.full_name as farmer_name, u.phone as farmer_phone
    FROM bookings b
    JOIN activities a ON b.activity_id=a.id
    JOIN farms f ON b.farm_id=f.id
    JOIN users u ON a.farmer_id=u.id
    WHERE b.id=? AND b.user_id=? AND b.status='approved'
");
$stmt->bind_param("ii", $bookingId, $_SESSION['user_id']);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) redirect('dashboard.php');

require_once 'includes/header.php';
?>

<div class="page-hero">
    <div class="container">
        <h1>🗺️ Navigate to Farm</h1>
        <p style="color:rgba(255,255,255,0.8);"><?php echo htmlspecialchars($booking['farm_name']); ?> &nbsp;·&nbsp; <?php echo date('D, M d, Y', strtotime($booking['activity_date'])); ?></p>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="wf-card mb-4">
                    <div class="card-body">
                        <h5 class="mb-3">📋 Trip Details</h5>
                        <div class="d-flex flex-column gap-3">
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase">Activity</div>
                                <div class="fw-bold"><?php echo htmlspecialchars($booking['activity_title']); ?></div>
                            </div>
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase">Farm</div>
                                <div class="fw-bold"><?php echo htmlspecialchars($booking['farm_name']); ?></div>
                            </div>
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase">Address</div>
                                <div><?php echo htmlspecialchars($booking['farm_location']); ?></div>
                            </div>
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase">Date & Time</div>
                                <div><?php echo date('D, M d, Y', strtotime($booking['activity_date'])); ?> at <?php echo date('h:i A', strtotime($booking['start_time'])); ?></div>
                            </div>
                            <div>
                                <div class="text-muted small fw-semibold text-uppercase">Farmer Contact</div>
                                <div><?php echo htmlspecialchars($booking['farmer_name']); ?></div>
                                <?php if ($booking['farmer_phone']): ?>
                                <a href="tel:<?php echo $booking['farmer_phone']; ?>" class="text-success">
                                    <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($booking['farmer_phone']); ?>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="wf-card mb-4">
                    <div class="card-body">
                        <h5 class="mb-3">🚗 Travel Info</h5>
                        <div class="row g-2 mb-3">
                            <div class="col-6 text-center p-3 rounded-3" style="background:#f0faf4;">
                                <div class="fw-bold text-success" id="travel-distance">Calculating...</div>
                                <div class="text-muted small">Distance</div>
                            </div>
                            <div class="col-6 text-center p-3 rounded-3" style="background:#f0faf4;">
                                <div class="fw-bold text-success" id="travel-duration">Calculating...</div>
                                <div class="text-muted small">Drive Time</div>
                            </div>
                        </div>
                        <button onclick="startNavigation()" class="btn-wf-primary w-100 justify-content-center mb-2">
                            <i class="fas fa-location-arrow me-2"></i>Start Navigation
                        </button>
                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo $booking['latitude']; ?>,<?php echo $booking['longitude']; ?>" 
                           target="_blank" class="btn btn-outline-success w-100">
                            <i class="fab fa-google me-1"></i>Open in Google Maps
                        </a>
                    </div>
                </div>

                <div class="wf-card">
                    <div class="card-body">
                        <h6 class="mb-3">💡 Tips for Your Visit</h6>
                        <ul class="text-muted small" style="padding-left:1.2rem;">
                            <li class="mb-1">Wear comfortable, mud-friendly clothing</li>
                            <li class="mb-1">Bring sunscreen and a hat</li>
                            <li class="mb-1">Carry a water bottle</li>
                            <li class="mb-1">Arrive 10 minutes early</li>
                            <li>Respect the farm and its crops</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="wf-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">Route from Your Location</h5>
                            <div class="btn-group btn-group-sm">
                                <button onclick="setTravelMode('DRIVING')" class="btn btn-outline-success active" id="btn-driving">
                                    <i class="fas fa-car me-1"></i>Drive
                                </button>
                                <button onclick="setTravelMode('TRANSIT')" class="btn btn-outline-success" id="btn-transit">
                                    <i class="fas fa-bus me-1"></i>Transit
                                </button>
                                <button onclick="setTravelMode('WALKING')" class="btn btn-outline-success" id="btn-walking">
                                    <i class="fas fa-walking me-1"></i>Walk
                                </button>
                            </div>
                        </div>
                        <div id="map" style="height:500px;border-radius:12px;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
const farmLat = <?php echo floatval($booking['latitude']); ?>;
const farmLng = <?php echo floatval($booking['longitude']); ?>;
let map, directionsService, directionsRenderer;
let currentMode = 'DRIVING';
let userLat = null, userLng = null;

function initMap() {
    map = new google.maps.Map(document.getElementById('map'), {
        zoom: 10,
        center: { lat: farmLat, lng: farmLng }
    });
    
    directionsService = new google.maps.DirectionsService();
    directionsRenderer = new google.maps.DirectionsRenderer({
        polylineOptions: { strokeColor: '#2d8f48', strokeWeight: 5 }
    });
    directionsRenderer.setMap(map);
    
    // Farm marker
    new google.maps.Marker({
        position: { lat: farmLat, lng: farmLng },
        map: map,
        title: '<?php echo addslashes($booking["farm_name"]); ?>',
        animation: google.maps.Animation.DROP
    });
    
    // Auto get location
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(pos => {
            userLat = pos.coords.latitude;
            userLng = pos.coords.longitude;
            calcRoute();
        });
    }
}

function calcRoute() {
    if (!userLat || !userLng) {
        navigator.geolocation.getCurrentPosition(pos => {
            userLat = pos.coords.latitude;
            userLng = pos.coords.longitude;
            calcRoute();
        });
        return;
    }
    
    directionsService.route({
        origin: { lat: userLat, lng: userLng },
        destination: { lat: farmLat, lng: farmLng },
        travelMode: google.maps.TravelMode[currentMode]
    }, (result, status) => {
        if (status === 'OK') {
            directionsRenderer.setDirections(result);
            const leg = result.routes[0].legs[0];
            document.getElementById('travel-distance').textContent = leg.distance.text;
            document.getElementById('travel-duration').textContent = leg.duration.text;
        }
    });
}

function startNavigation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(pos => {
            userLat = pos.coords.latitude;
            userLng = pos.coords.longitude;
            calcRoute();
        });
    }
}

function setTravelMode(mode) {
    currentMode = mode;
    ['driving','transit','walking'].forEach(m => {
        document.getElementById('btn-'+m).classList.remove('active','btn-success');
        document.getElementById('btn-'+m).classList.add('btn-outline-success');
    });
    document.getElementById('btn-'+mode.toLowerCase()).classList.remove('btn-outline-success');
    document.getElementById('btn-'+mode.toLowerCase()).classList.add('btn-success','active');
    if (userLat) calcRoute();
}
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo GOOGLE_MAPS_API_KEY; ?>&callback=initMap" async defer></script>

<?php include 'includes/footer.php'; ?>
