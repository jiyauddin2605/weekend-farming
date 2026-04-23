<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' | Weekend Farming' : 'Weekend Farming – Connect with Nature'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="<?php echo SITE_URL; ?>/css/style.css" rel="stylesheet">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg wf-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand" href="<?php echo SITE_URL; ?>/index.php">
            <span class="brand-icon">🌾</span>
            <span class="brand-text">Weekend<strong>Farming</strong></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                <li class="nav-item"><a class="nav-link" href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-home me-1"></i>Home</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo SITE_URL; ?>/discover.php"><i class="fas fa-compass me-1"></i>Discover</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo SITE_URL; ?>/activities.php"><i class="fas fa-seedling me-1"></i>Activities</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo SITE_URL; ?>/stories.php"><i class="fas fa-newspaper me-1"></i>Stories</a></li>
                <?php if (isLoggedIn()): ?>
                    <?php 
                    $unread = getUnreadCount($conn, $_SESSION['user_id']);
                    ?>
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="<?php echo SITE_URL; ?>/notifications.php">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread > 0): ?>
                            <span class="badge bg-danger position-absolute top-0 start-100 translate-middle rounded-pill"><?php echo $unread; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
                            <img src="<?php echo SITE_URL; ?>/<?php echo $_SESSION['profile_pic'] ?? 'images/default-avatar.png'; ?>" 
                                 class="rounded-circle" width="32" height="32" style="object-fit:cover">
                            <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                            <?php if (isFarmer()): ?>
                            <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/farmer-dashboard.php"><i class="fas fa-tractor me-2"></i>My Farm</a></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/my-bookings.php"><i class="fas fa-calendar-check me-2"></i>My Bookings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?php echo SITE_URL; ?>/php/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="btn btn-outline-success me-2" href="<?php echo SITE_URL; ?>/login.php">Login</a></li>
                    <li class="nav-item"><a class="btn btn-success" href="<?php echo SITE_URL; ?>/register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
