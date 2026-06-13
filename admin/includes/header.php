<?php
/**
 * admin/includes/header.php - Top Navbar & Head layouts
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

if (!isset($page_title)) { $page_title = 'Admin Panel'; }

// Determine short title for mobile topbar
$short_title = $page_title;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> | AntiGravity Taxi Admin</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Outfit:wght@400;500;600;700;800;900&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Leaflet.js Map CSS (only on tracking page) -->
    <?php if (isset($include_map) && $include_map): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <?php endif; ?>

    <!-- Custom Admin Stylesheet -->
    <link href="assets/css/admin.css" rel="stylesheet">
</head>
<body>

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebar-overlay"></div>

<div class="admin-wrapper">
    <!-- Sidebar Partial -->
    <?php include_once __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="admin-main">
        <!-- Top Navbar -->
        <header class="admin-topbar">
            <div class="topbar-left">
                <!-- Hamburger for tablet -->
                <button id="sidebar-toggle" class="sidebar-toggle-btn" aria-label="Open menu">
                    <i class="bi bi-list"></i>
                </button>
                <!-- Page title shown in mobile topbar -->
                <span class="topbar-page-title"><?php echo htmlspecialchars($short_title); ?></span>
                <!-- Date shown on desktop -->
                <div class="d-none d-md-flex align-items-center gap-2 text-muted">
                    <i class="bi bi-calendar3"></i>
                    <span class="small font-monospace"><?php echo date('l, d F Y'); ?></span>
                </div>
            </div>

            <div class="topbar-right">
                <!-- Notifications Dropdown -->
                <div class="dropdown">
                    <button class="topbar-action-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-bell"></i>
                        <span class="badge-dot"></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-3 p-2" style="width:280px;border-radius:12px;">
                        <li><h6 class="dropdown-header fw-bold text-dark px-2">Notifications</h6></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item p-2 rounded" href="bookings.php">
                                <div class="fw-bold text-dark small">New ride requested</div>
                                <div class="text-muted small">Ride reference #AGT-00104</div>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item p-2 rounded" href="drivers.php">
                                <div class="fw-bold text-dark small">Driver Ramesh uploaded license</div>
                                <div class="text-muted small">Pending KYC verification check</div>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-center text-primary small py-1" href="notifications.php">View All Notifications</a></li>
                    </ul>
                </div>

                <!-- Quick settings link -->
                <a href="settings.php" class="topbar-action-btn text-decoration-none">
                    <i class="bi bi-gear"></i>
                </a>
            </div>
        </header>

        <!-- Content Container -->
        <main class="admin-content">
