<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'weekend_farming');
define('SITE_URL', 'http://localhost/weekend-farming');
define('GOOGLE_MAPS_API_KEY', 'YOUR_GOOGLE_MAPS_API_KEY_HERE');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("<div style='font-family:sans-serif;padding:40px;background:#fff3f3;border:2px solid #e74c3c;border-radius:8px;max-width:600px;margin:50px auto;'>
        <h2 style='color:#e74c3c;'>⚠️ Database Connection Failed</h2>
        <p>Please ensure MySQL is running and the database <strong>weekend_farming</strong> is created.</p>
        <p>Import the file: <code>sql/weekend_farming.sql</code></p>
        <p>Error: " . $conn->connect_error . "</p>
    </div>");
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isFarmer() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'farmer';
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirect($url) {
    header("Location: " . SITE_URL . "/" . $url);
    exit();
}

function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(strip_tags(trim($data))));
}

function createNotification($conn, $user_id, $title, $message, $type, $related_id = null) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type, related_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isssi", $user_id, $title, $message, $type, $related_id);
    return $stmt->execute();
}

function getUnreadCount($conn, $user_id) {
    $result = $conn->query("SELECT COUNT(*) as cnt FROM notifications WHERE user_id=$user_id AND is_read=0");
    $row = $result->fetch_assoc();
    return $row['cnt'];
}
?>
