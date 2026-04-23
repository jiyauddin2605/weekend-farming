<?php
$pageTitle = 'My Profile';
require_once 'includes/config.php';
if (!isLoggedIn()) redirect('login.php');

$userId = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id=$userId")->fetch_assoc();

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $phone     = sanitize($_POST['phone'] ?? '');
    $location  = sanitize($_POST['location'] ?? '');
    $bio       = sanitize($_POST['bio'] ?? '');

    // Handle profile pic upload
    $profilePic = $user['profile_pic'];
    if (!empty($_FILES['profile_pic']['name'])) {
        $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','webp'])) {
            $picName = 'profile_' . $userId . '_' . uniqid() . '.' . $ext;
            $uploadDir = __DIR__ . '/images/profiles/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            move_uploaded_file($_FILES['profile_pic']['tmp_name'], $uploadDir . $picName);
            $profilePic = 'images/profiles/' . $picName;
        }
    }

    // Password change
    if (!empty($_POST['new_password'])) {
        $old = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'];
        if (!password_verify($old, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $conn->prepare("UPDATE users SET password=? WHERE id=?")->bind_param("si", $hashed, $userId);
            $conn->prepare("UPDATE users SET password=? WHERE id=?")->execute();
        }
    }

    if (!$error) {
        $stmt = $conn->prepare("UPDATE users SET full_name=?,phone=?,location=?,bio=?,profile_pic=? WHERE id=?");
        $stmt->bind_param("sssssi", $full_name, $phone, $location, $bio, $profilePic, $userId);
        if ($stmt->execute()) {
            $_SESSION['full_name']   = $full_name;
            $_SESSION['profile_pic'] = $profilePic;
            $user = $conn->query("SELECT * FROM users WHERE id=$userId")->fetch_assoc();
            $success = 'Profile updated successfully!';
        } else {
            $error = 'Update failed. Try again.';
        }
    }
}

require_once 'includes/header.php';
?>

<div class="page-hero">
    <div class="container">
        <h1>👤 My Profile</h1>
        <p style="color:rgba(255,255,255,0.8);">Update your personal information</p>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php if ($error): ?>
                <div class="alert-wf-error mb-4 auto-dismiss"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                <div class="alert-wf-success mb-4 auto-dismiss"><?php echo $success; ?></div>
                <?php endif; ?>

                <div class="wf-form-card">
                    <form method="POST" enctype="multipart/form-data">
                        <!-- Profile Picture -->
                        <div class="text-center mb-4">
                            <img id="profilePreview" 
                                 src="<?php echo SITE_URL.'/'.($user['profile_pic'] ?? 'images/default-avatar.png'); ?>" 
                                 class="rounded-circle mb-3" width="100" height="100" style="object-fit:cover;border:4px solid #e0e0e0;">
                            <div>
                                <label for="profile_pic" class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-camera me-1"></i>Change Photo
                                </label>
                                <input type="file" id="profile_pic" name="profile_pic" class="d-none" accept="image/*" 
                                       onchange="previewProfilePic(this)">
                            </div>
                            <div class="mt-2">
                                <span class="badge bg-success"><?php echo ucfirst($user['role']); ?></span>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control bg-light" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                <div class="form-text">Email cannot be changed</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Location</label>
                                <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Bio</label>
                                <textarea name="bio" class="form-control" rows="4"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                            </div>
                        </div>

                        <hr class="my-4">
                        <h6 class="fw-bold mb-3">🔒 Change Password (optional)</h6>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control" placeholder="Current password">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" placeholder="New password">
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn-wf-primary">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function previewProfilePic(input) {
    if (input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => document.getElementById('profilePreview').src = e.target.result;
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include 'includes/footer.php'; ?>
