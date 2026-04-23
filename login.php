<?php
$pageTitle = 'Login';
require_once 'includes/config.php';

if (isLoggedIn()) redirect('index.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']     = $user['id'];
            $_SESSION['full_name']   = $user['full_name'];
            $_SESSION['email']       = $user['email'];
            $_SESSION['role']        = $user['role'];
            $_SESSION['profile_pic'] = $user['profile_pic'] ?? 'images/default-avatar.png';

            $redirect = $_GET['redirect'] ?? '';
            if ($redirect) {
                header("Location: " . SITE_URL . "/" . $redirect);
            } elseif ($user['role'] === 'farmer') {
                redirect('farmer-dashboard.php');
            } elseif ($user['role'] === 'admin') {
                redirect('admin/index.php');
            } else {
                redirect('dashboard.php');
            }
            exit();
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}

require_once 'includes/header.php';
?>

<section class="py-5 d-flex align-items-center" style="min-height:90vh;background:linear-gradient(135deg,#f0faf4,var(--cream));">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-5">
                <div class="text-center mb-4">
                    <div style="font-size:3.5rem;">🌾</div>
                    <h1 class="section-heading mt-2 mb-1">Welcome Back</h1>
                    <p class="text-muted">Sign in to continue your farming journey</p>
                </div>

                <div class="wf-form-card">
                    <?php if ($error): ?>
                    <div class="alert-wf-error mb-4 auto-dismiss">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (isset($_GET['registered'])): ?>
                    <div class="alert-wf-success mb-4 auto-dismiss">
                        <i class="fas fa-check-circle me-2"></i>Registration successful! Please sign in.
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" 
                                   placeholder="your@email.com" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                                   autofocus required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Password</label>
                            <div class="position-relative">
                                <input type="password" name="password" id="password" class="form-control" 
                                       placeholder="Your password" required>
                                <button type="button" class="btn position-absolute top-50 end-0 translate-middle-y pe-3 border-0 bg-transparent text-muted" 
                                        onclick="togglePass()"><i class="fas fa-eye" id="eyeIcon"></i></button>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="remember" name="remember">
                                <label class="form-check-label small" for="remember">Remember me</label>
                            </div>
                            <a href="#" class="text-success small">Forgot Password?</a>
                        </div>
                        <button type="submit" class="btn-wf-primary w-100 justify-content-center py-3">
                            <i class="fas fa-sign-in-alt me-2"></i>Sign In
                        </button>
                    </form>

                    <div class="text-center mt-4 pt-3 border-top">
                        <p class="text-muted mb-2">Don't have an account?</p>
                        <div class="d-flex justify-content-center gap-3">
                            <a href="register.php" class="btn btn-outline-success btn-sm px-4">👤 Join as Visitor</a>
                            <a href="register.php?role=farmer" class="btn btn-outline-success btn-sm px-4">🌾 Register Farm</a>
                        </div>
                    </div>
                </div>

                <!-- Demo credentials -->
                <div class="mt-3 p-3 rounded-3" style="background:rgba(45,143,72,0.08);border:1px solid rgba(45,143,72,0.2);">
                    <p class="small text-muted mb-2"><strong>🔑 Demo Credentials:</strong></p>
                    <div class="row g-2 small text-muted">
                        <div class="col-6"><span class="badge bg-success me-1">Farmer</span>ravi@farm.com</div>
                        <div class="col-6"><span class="badge bg-primary me-1">User</span>arjun@user.com</div>
                        <div class="col-12 text-center">Password for all: <code>password</code></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function togglePass() {
    const input = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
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
