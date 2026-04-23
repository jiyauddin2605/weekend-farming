<?php
$pageTitle = 'Add Your Farm';
require_once 'includes/config.php';
if (!isLoggedIn() || !isFarmer()) redirect('login.php');

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $farm_name   = sanitize($_POST['farm_name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $location    = sanitize($_POST['location'] ?? '');
    $latitude    = floatval($_POST['latitude'] ?? 0);
    $longitude   = floatval($_POST['longitude'] ?? 0);
    $farm_size   = sanitize($_POST['farm_size'] ?? '');
    $crops       = sanitize($_POST['crops'] ?? '');

    if (!$farm_name || !$description || !$location) {
        $error = 'Please fill all required fields.';
    } else {
        // Handle image upload
        $imageName = null;
        if (!empty($_FILES['farm_image']['name'])) {
            $ext = strtolower(pathinfo($_FILES['farm_image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp'];
            if (in_array($ext, $allowed)) {
                $imageName = 'farm_' . uniqid() . '.' . $ext;
                $uploadDir = __DIR__ . '/images/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                move_uploaded_file($_FILES['farm_image']['tmp_name'], $uploadDir . $imageName);
            }
        }

        $userId = $_SESSION['user_id'];
        $stmt = $conn->prepare("INSERT INTO farms (farmer_id,farm_name,description,location,latitude,longitude,farm_size,crops,farm_image) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("isssddss​s", $userId, $farm_name, $description, $location, $latitude, $longitude, $farm_size, $crops, $imageName);
        if ($stmt->execute()) {
            redirect('farmer-dashboard.php?msg=Farm+added+successfully!');
        } else {
            $error = 'Failed to add farm. Try again.';
        }
    }
}

require_once 'includes/header.php';
?>

<div class="page-hero">
    <div class="container">
        <h1>🌾 Add Your Farm</h1>
        <p style="color:rgba(255,255,255,0.8);">List your farm and start welcoming visitors</p>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php if ($error): ?>
                <div class="alert-wf-error mb-4"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="wf-form-card">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Farm Name *</label>
                                <input type="text" name="farm_name" class="form-control" placeholder="e.g. Green Valley Organic Farm" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description *</label>
                                <textarea name="description" class="form-control" rows="5" required
                                    placeholder="Tell visitors about your farm, your farming practices, what they'll experience..."></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Location / Address *</label>
                                <input type="text" name="location" id="locationInput" class="form-control" placeholder="Village, District, State" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Latitude</label>
                                <input type="number" name="latitude" id="lat" class="form-control" step="any" placeholder="e.g. 16.3067">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Longitude</label>
                                <input type="number" name="longitude" id="lng" class="form-control" step="any" placeholder="e.g. 80.4365">
                            </div>
                            <div class="col-12">
                                <button type="button" onclick="getCoords()" class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-location-arrow me-1"></i>Auto-detect My Location
                                </button>
                                <small class="text-muted ms-2">or enter coordinates manually using Google Maps</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Farm Size</label>
                                <input type="text" name="farm_size" class="form-control" placeholder="e.g. 5 acres">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Crops Grown (comma separated)</label>
                                <input type="text" name="crops" class="form-control" placeholder="e.g. Rice, Tomatoes, Sugarcane, Brinjal">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Farm Photo</label>
                                <input type="file" name="farm_image" class="form-control img-preview-input" accept="image/*" data-preview="farmImgPreview">
                                <img id="farmImgPreview" src="" alt="" class="mt-2 rounded-3 d-none" style="max-height:200px;">
                            </div>
                        </div>
                        <div class="mt-4 d-flex gap-3">
                            <button type="submit" class="btn-wf-primary">
                                <i class="fas fa-plus me-2"></i>Add Farm
                            </button>
                            <a href="farmer-dashboard.php" class="btn btn-light">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function getCoords() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(pos => {
            document.getElementById('lat').value = pos.coords.latitude.toFixed(6);
            document.getElementById('lng').value = pos.coords.longitude.toFixed(6);
        });
    }
}

// Preview image
document.querySelector('.img-preview-input')?.addEventListener('change', function() {
    const preview = document.getElementById('farmImgPreview');
    if (this.files[0]) {
        const reader = new FileReader();
        reader.onload = e => { preview.src = e.target.result; preview.classList.remove('d-none'); };
        reader.readAsDataURL(this.files[0]);
    }
});
</script>

<?php include 'includes/footer.php'; ?>
