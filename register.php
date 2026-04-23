<?php
$pageTitle = 'Register';
require_once 'includes/config.php';

if (isLoggedIn()) redirect('index.php');

$error = '';
$success = '';
$role = isset($_GET['role']) && $_GET['role'] === 'farmer' ? 'farmer' : 'user';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email     = sanitize($_POST['email'] ?? '');
    $phone     = sanitize($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $role_post = in_array($_POST['role'],['user','farmer']) ? $_POST['role'] : 'user';
    $location  = sanitize($_POST['location'] ?? '');
    $bio       = sanitize($_POST['bio'] ?? '');

    if (!$full_name || !$email || !$password) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check if email exists
        $check = $conn->prepare("SELECT id FROM users WHERE email=?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'This email is already registered. <a href="login.php">Login instead</a>.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name,email,phone,password,role,location,bio) VALUES (?,?,?,?,?,?,?)");
            $stmt->bind_param("sssssss", $full_name, $email, $phone, $hashed, $role_post, $location, $bio);
            if ($stmt->execute()) {
                $newUserId = $conn->insert_id;
                // Create welcome notification
                createNotification($conn, $newUserId, 'Welcome to Weekend Farming! 🌾', 
                    "Hi $full_name! Welcome to Weekend Farming. Start exploring farms and activities near you.", 'system');
                
                // Auto-login
                $_SESSION['user_id']     = $newUserId;
                $_SESSION['full_name']   = $full_name;
                $_SESSION['email']       = $email;
                $_SESSION['role']        = $role_post;
                $_SESSION['profile_pic'] = 'images/default-avatar.png';
                
                if ($role_post === 'farmer') {
                    redirect('farmer-dashboard.php?new=1');
                } else {
                    redirect('dashboard.php?new=1');
                }
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

require_once 'includes/header.php';
?>

<section class="py-5" style="background:linear-gradient(135deg,#f0faf4,var(--cream));min-height:90vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <!-- Toggle Tabs -->
                <div class="text-center mb-4">
                    <h1 class="section-heading mb-2">Join Weekend Farming</h1>
                    <p class="text-muted">Create your account and start your farming journey</p>
                    <div class="d-inline-flex gap-2 mt-3 p-1 rounded-pill" style="background:#e9ecef;">
                        <a href="register.php?role=user" class="btn btn-sm rounded-pill px-4 <?php echo $role==='user'?'btn-success':'btn-light'; ?>">
                            👤 I'm a Visitor
                        </a>
                        <a href="register.php?role=farmer" class="btn btn-sm rounded-pill px-4 <?php echo $role==='farmer'?'btn-success':'btn-light'; ?>">
                            🌾 I'm a Farmer
                        </a>
                    </div>
                </div>

                <div class="wf-form-card">
                    <?php if ($error): ?>
                    <div class="alert-wf-error mb-4 auto-dismiss"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if ($role === 'farmer'): ?>
                    <div class="alert alert-success mb-4">
                        <i class="fas fa-tractor me-2"></i><strong>Farmer Registration</strong> – You'll be able to list your farm and create activities after registration.
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <input type="hidden" name="role" value="<?php echo $role; ?>">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" placeholder="Your full name" 
                                       value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address *</label>
                                <input type="email" name="email" class="form-control" placeholder="your@email.com" 
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" placeholder="+91 98765 43210"
                                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Location</label>
                                <input type="text" name="location" class="form-control" placeholder="City, State"
                                       value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Password *</label>
                                <div class="position-relative">
                                    <input type="password" name="password" id="password" class="form-control" 
                                           placeholder="Min. 6 characters" required>
                                    <button type="button" class="btn position-absolute top-50 end-0 translate-middle-y pe-3 border-0 bg-transparent text-muted" 
                                            onclick="togglePass('password',this)"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm Password *</label>
                                <div class="position-relative">
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" 
                                           placeholder="Repeat password" required>
                                    <button type="button" class="btn position-absolute top-50 end-0 translate-middle-y pe-3 border-0 bg-transparent text-muted" 
                                            onclick="togglePass('confirm_password',this)"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label"><?php echo $role==='farmer'?'About Your Farm':'About Yourself'; ?> (Optional)</label>
                                <textarea name="bio" class="form-control" rows="3" 
                                          placeholder="<?php echo $role==='farmer'?'Tell visitors about your farm and farming practices...':'Tell farmers a bit about yourself and why you want to experience farming...'; ?>"><?php echo htmlspecialchars($_POST['bio'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="terms" required>
                                    <label class="form-check-label" for="terms">
                                        I agree to the <a href="#" class="text-success">Terms of Service</a> and 
                                        <a href="#" class="text-success">Privacy Policy</a>
                                    </label>
                                </div>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn-wf-primary w-100 justify-content-center py-3">
                                    <i class="fas fa-user-plus me-2"></i>
                                    Create <?php echo $role==='farmer'?'Farmer':'Visitor'; ?> Account
                                </button>
                            </div>
                        </div>
                    </form>

                    <div class="text-center mt-4 pt-3 border-top">
                        <p class="text-muted">Already have an account? <a href="login.php" class="text-success fw-bold">Sign In</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function togglePass(id, btn) {
    const input = document.getElementById(id);
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fas fa-eye';
    }
}
</script>

<?php include 'includes/footer.php'; ?>
