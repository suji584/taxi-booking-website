        </main>
    </div><!-- /.admin-main -->
</div><!-- /.admin-wrapper -->

<!-- ===== MOBILE BOTTOM NAVIGATION ===== -->
<nav class="mobile-bottom-nav" aria-label="Mobile navigation">
    <div class="mobile-bottom-nav-inner">
        <!-- Dashboard -->
        <a href="dashboard.php" class="mobile-nav-item <?php echo (isset($active_page) && $active_page === 'dashboard') ? 'active' : ''; ?>">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>
        <!-- Rides -->
        <a href="bookings.php" class="mobile-nav-item <?php echo (isset($active_page) && $active_page === 'bookings') ? 'active' : ''; ?>">
            <i class="bi bi-car-front"></i>
            <span>Rides</span>
        </a>
        <!-- Drivers -->
        <a href="drivers.php" class="mobile-nav-item <?php echo (isset($active_page) && $active_page === 'drivers') ? 'active' : ''; ?>">
            <i class="bi bi-person-badge"></i>
            <span>Drivers</span>
        </a>
        <!-- Payments -->
        <a href="payments.php" class="mobile-nav-item <?php echo (isset($active_page) && $active_page === 'payments') ? 'active' : ''; ?>">
            <i class="bi bi-wallet2"></i>
            <span>Payments</span>
        </a>
        <!-- All Menu (opens sidebar) -->
        <button class="mobile-nav-menu-btn" id="mobile-menu-btn" aria-label="Open full menu">
            <i class="bi bi-grid-3x3-gap"></i>
            <span>More</span>
        </button>
    </div>
</nav>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Chart.js (dashboard and reports) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Leaflet.js (tracking page only) -->
<?php if (isset($include_map) && $include_map): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>

<!-- Custom Admin JS -->
<script src="assets/js/admin.js"></script>

</body>
</html>
