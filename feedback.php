<?php
$pageTitle = 'Share Your Experience';
require_once 'includes/config.php';
if (!isLoggedIn()) redirect('login.php');

$bookingId = intval($_GET['booking'] ?? 0);
$stmt = $conn->prepare("
    SELECT b.*, a.title as activity_title, a.activity_date,
           f.id as farm_id, f.farm_name, f.location as farm_location,
           u.full_name as farmer_name
    FROM bookings b
    JOIN activities a ON b.activity_id=a.id
    JOIN farms f ON b.farm_id=f.id
    JOIN users u ON a.farmer_id=u.id
    WHERE b.id=? AND b.user_id=? AND b.status='completed'
");
$stmt->bind_param("ii", $bookingId, $_SESSION['user_id']);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) redirect('dashboard.php');

// Check already submitted
$exists = $conn->prepare("SELECT id FROM feedback WHERE booking_id=?");
$exists->bind_param("i", $bookingId);
$exists->execute();
if ($exists->get_result()->num_rows > 0) {
    redirect('dashboard.php?msg=feedback_done');
}

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating       = intval($_POST['rating'] ?? 0);
    $experience   = sanitize($_POST['experience'] ?? '');
    $challenges   = sanitize($_POST['challenges_learned'] ?? '');
    $struggles    = sanitize($_POST['farmer_struggles'] ?? '');
    $suggestions  = sanitize($_POST['suggestions'] ?? '');
    $publish      = isset($_POST['publish']) ? 1 : 0;

    if (!$rating || !$experience) {
        $error = 'Please provide a rating and describe your experience.';
    } else {
        $stmt = $conn->prepare("INSERT INTO feedback (user_id,farm_id,activity_id,booking_id,rating,experience,challenges_learned,farmer_struggles,suggestions,is_published) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("iiiissssi", 
            $_SESSION['user_id'], $booking['farm_id'], $booking['activity_id'], 
            $bookingId, $rating, $experience, $challenges, $struggles, $suggestions, $publish);
        
        if ($stmt->execute()) {
            // Notify farmer
            createNotification($conn, $booking['farmer_id'] ?? 0,
                '⭐ New Feedback Received!',
                "{$_SESSION['full_name']} has shared feedback for \"{$booking['activity_title']}\". Rating: $rating/5 stars.",
                'feedback');
            redirect('stories.php?msg=feedback_submitted');
        } else {
            $error = 'Failed to submit feedback. Please try again.';
        }
    }
}

require_once 'includes/header.php';
?>

<div class="page-hero">
    <div class="container">
        <h1>💬 Share Your Experience</h1>
        <p style="color:rgba(255,255,255,0.8);">Help others by sharing what you learned about farming</p>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                
                <!-- Activity Summary -->
                <div class="wf-card mb-4" style="border-left:4px solid var(--green-mid);">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3">
                            <div style="font-size:2.5rem;">🌾</div>
                            <div>
                                <div class="fw-bold"><?php echo htmlspecialchars($booking['activity_title']); ?></div>
                                <div class="text-muted small"><?php echo htmlspecialchars($booking['farm_name']); ?> &nbsp;·&nbsp; <?php echo date('M d, Y', strtotime($booking['activity_date'])); ?></div>
                                <div class="text-muted small">Farmer: <?php echo htmlspecialchars($booking['farmer_name']); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($error): ?>
                <div class="alert-wf-error mb-4"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="wf-form-card">
                    <form method="POST">
                        <!-- Rating -->
                        <div class="mb-4 text-center">
                            <label class="form-label d-block fw-bold fs-6 mb-3">How was your overall experience?</label>
                            <div class="star-rating d-flex justify-content-center gap-2" style="flex-direction:row-reverse;">
                                <?php for($i=5;$i>=1;$i--): ?>
                                <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" required>
                                <label for="star<?php echo $i; ?>">★</label>
                                <?php endfor; ?>
                            </div>
                            <div class="text-muted small mt-2">Click a star to rate</div>
                        </div>

                        <hr class="my-4">

                        <!-- Experience -->
                        <div class="mb-4">
                            <label class="form-label">
                                <span style="font-size:1.3rem;">🌱</span> Describe your farming experience *
                            </label>
                            <textarea name="experience" class="form-control" rows="4" required
                                placeholder="What did you do on the farm? How was the environment? What surprised you most?"></textarea>
                            <div class="form-text">This will be shared publicly to inspire others (if you choose to publish)</div>
                        </div>

                        <!-- What you learned -->
                        <div class="mb-4">
                            <label class="form-label">
                                <span style="font-size:1.3rem;">📚</span> What farming techniques or skills did you learn?
                            </label>
                            <textarea name="challenges_learned" class="form-control" rows="4"
                                placeholder="E.g., How to transplant paddy, identify soil types, operate irrigation systems, traditional vs modern methods..."></textarea>
                        </div>

                        <!-- Farmer struggles -->
                        <div class="mb-4">
                            <label class="form-label">
                                <span style="font-size:1.3rem;">💪</span> What challenges and struggles did you witness the farmer facing?
                            </label>
                            <textarea name="farmer_struggles" class="form-control" rows="4"
                                placeholder="E.g., Water scarcity, pest problems, market prices, labor shortage, climate unpredictability...&#10;&#10;This data helps raise awareness about farmer struggles."></textarea>
                            <div class="form-text text-success">
                                <i class="fas fa-info-circle me-1"></i>
                                This important data is collected to help raise awareness about the challenges farmers face daily.
                            </div>
                        </div>

                        <!-- Suggestions -->
                        <div class="mb-4">
                            <label class="form-label">
                                <span style="font-size:1.3rem;">💡</span> Suggestions for the farmer or the platform
                            </label>
                            <textarea name="suggestions" class="form-control" rows="3"
                                placeholder="How can we improve the experience? What would you suggest to the farmer?"></textarea>
                        </div>

                        <!-- Publish permission -->
                        <div class="mb-4 p-4 rounded-3" style="background:#f0faf4;border:1px solid rgba(45,143,72,0.2);">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="publish" id="publish" value="1" checked>
                                <label class="form-check-label" for="publish">
                                    <strong>📢 Publish my story on the website</strong><br>
                                    <span class="text-muted small">Allow Weekend Farming to display your experience to inspire others. Your name and rating will be shown. You can always request removal.</span>
                                </label>
                            </div>
                        </div>

                        <div class="d-flex gap-3">
                            <button type="submit" class="btn-wf-primary flex-grow-1 justify-content-center py-3">
                                <i class="fas fa-paper-plane me-2"></i>Submit Feedback & Story
                            </button>
                            <a href="dashboard.php" class="btn btn-light px-4">Skip</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
