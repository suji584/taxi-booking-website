<?php
/**
 * admin/includes/sidebar.php - Admin Navigation Menu
 */

// Determine active navigation links
$active = isset($active_page) ? $active_page : '';
?>
<aside class="admin-sidebar">
    <!-- Brand Info -->
    <div class="sidebar-brand">
        <a href="dashboard.php" class="brand-title">
            <i class="bi bi-rocket-takeoff-fill"></i>
            <span>AntiGravity Taxi</span>
        </a>
        <button class="sidebar-close-btn" id="sidebar-close" aria-label="Close menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <!-- Menu Links -->
    <div class="sidebar-menu">
        <div class="menu-label">Analytics</div>
        <a href="dashboard.php" class="menu-link <?php echo $active === 'dashboard' ? 'active' : ''; ?>">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>

        <div class="menu-label">Operations</div>
        <a href="bookings.php" class="menu-link <?php echo $active === 'bookings' ? 'active' : ''; ?>">
            <i class="bi bi-journal-text"></i>
            <span>Booking Management</span>
        </a>
        <a href="payments.php" class="menu-link <?php echo $active === 'payments' ? 'active' : ''; ?>">
            <i class="bi bi-credit-card"></i>
            <span>Payments</span>
        </a>

        <div class="menu-label">Resources</div>
        <a href="users.php" class="menu-link <?php echo $active === 'users' ? 'active' : ''; ?>">
            <i class="bi bi-people"></i>
            <span>User Management</span>
        </a>

        <a href="logout.php" class="menu-link text-danger mt-3">
            <i class="bi bi-box-arrow-left text-danger"></i>
            <span>Logout</span>
        </a>
    </div>

    <!-- Sidebar Profile Footer -->
    <div class="sidebar-footer">
        <div class="admin-profile-mini">
            <div class="admin-avatar">
                <?php echo strtoupper(substr($_SESSION['admin_username'] ?? 'A', 0, 1)); ?>
            </div>
            <div class="admin-info-text">
                <p class="admin-name"><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Administrator'); ?></p>
                <p class="admin-role"><?php echo htmlspecialchars($_SESSION['admin_role'] ?? 'Superadmin'); ?></p>
            </div>
        </div>
    </div>
</aside>
