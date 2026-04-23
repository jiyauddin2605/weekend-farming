<?php
$pageTitle = 'Add Activity';
require_once 'includes/config.php';
if (!isLoggedIn() || !isFarmer()) redirect('login.php');

$userId = $_SESSION['user_id'];
$farms = $conn->query("SELECT id, farm_name FROM farms WHERE farmer_id=$userId AND is_active=1");
if ($farms->num_rows === 0) redirect('add-farm.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $farm_id      = intval($_POST['farm_id'] ?? 0);
    $title        = sanitize($_POST['title'] ?? '');
    $description  = sanitize($_POST['description'] ?? '');
    $act_date     = sanitize($_POST['activity_date'] ?? '');
    $start_time   = sanitize($_POST['start_time'] ?? '');
    $end_time     = sanitize($_POST['end_time'] ?? '');
    $max_slots    = intval($_POST['max_slots'] ?? 10);
    $price        = floatval($_POST['price'] ?? 0);
    $act_type     = sanitize($_POST['activity_type'] ?? 'general');

    if (!$farm_id || !$title || !$description || !$act_date || !$start_time || !$end_time) {
        $error = 'Please fill all required fields.';
    } else {
        // Verify farm belongs to farmer
        $chk = $conn->prepare("SELECT id FROM farms WHERE id=? AND farmer_id=?");
        $chk->bind_param("ii", $farm_id, $userId);
        $chk->execute();
        if ($chk->get_result()->num_rows === 0) {
            $error = 'Invalid farm selection.';
        } else {
            // Handle image
            $imageName = null;
            if (!empty($_FILES['image']['name'])) {
                $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg','jpeg','png','webp'])) {
                    $imageName = 'act_' . uniqid() . '.' . $ext;
                    $uploadDir = __DIR__ . '/images/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName);
                }
            }

            $stmt = $conn->prepare("INSERT INTO activities (farm_id,farmer_id,title,description,activity_date,start_time,end_time,max_slots,available_slots,price,activity_type,image) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("iisssssiidss", $farm_id, $userId, $title, $description, $act_date, $start_time, $end_time, $max_slots, $max_slots, $price, $act_type, $imageName);
            if ($stmt->execute()) {
                redirect('farmer-dashboard.php?msg=Activity+added+successfully!');
            } else {
                $error = 'Failed to add activity.';
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="page-hero">
    <div class="container">
        <h1>🌱 Add New Activity</h1>
        <p style="color:rgba(255,255,255,0.8);">Create a farming activity for visitors to book</p>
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
                                <label class="form-label">Select Farm *</label>
                                <select name="farm_id" class="form-select" required>
                                    <option value="">-- Choose Farm --</option>
                                    <?php while($f = $farms->fetch_assoc()): ?>
                                    <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['farm_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Activity Title *</label>
                                <input type="text" name="title" class="form-control" placeholder="e.g. Rice Planting Experience" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Activity Type *</label>
                                <select name="activity_type" class="form-select" required>
                                    <?php foreach(['planting','harvesting','irrigation','livestock','general'] as $t): ?>
                                    <option value="<?php echo $t; ?>"><?php echo ucfirst($t); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Activity Date *</label>
                                <input type="date" name="activity_date" class="form-control" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Start Time *</label>
                                <input type="time" name="start_time" class="form-control" value="06:00" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">End Time *</label>
                                <input type="time" name="end_time" class="form-control" value="12:00" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description *</label>
                                <textarea name="description" class="form-control" rows="5" required
                                    placeholder="Describe what visitors will do, learn, and experience. Mention tools used, knowledge they'll gain..."></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Maximum Participants</label>
                                <input type="number" name="max_slots" class="form-control" value="10" min="1" max="50">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Price per Person (₹)</label>
                                <div class="input-group">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" name="price" class="form-control" value="0" min="0" step="50">
                                </div>
                                <div class="form-text">Enter 0 for free activities</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Activity Photo (Optional)</label>
                                <input type="file" name="image" class="form-control img-preview-input" accept="image/*" data-preview="actImgPreview">
                                <img id="actImgPreview" src="" alt="" class="mt-2 rounded-3 d-none" style="max-height:200px;">
                            </div>
                        </div>
                        <div class="mt-4 d-flex gap-3">
                            <button type="submit" class="btn-wf-primary">
                                <i class="fas fa-plus me-2"></i>Publish Activity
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
document.querySelector('.img-preview-input')?.addEventListener('change', function() {
    const preview = document.getElementById('actImgPreview');
    if (this.files[0]) {
        const reader = new FileReader();
        reader.onload = e => { preview.src = e.target.result; preview.classList.remove('d-none'); };
        reader.readAsDataURL(this.files[0]);
    }
});
</script>

<?php include 'includes/footer.php'; ?>
