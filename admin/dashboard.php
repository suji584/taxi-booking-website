<?php
/**
 * admin/dashboard.php - Admin Dashboard Main Landing View
 */
$page_title = 'Dashboard';
$active_page = 'dashboard';

require_once __DIR__ . '/includes/header.php';

// 1. Fetch KPI Statistics
try {
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM `users`")->fetchColumn();
    $totalDrivers = $pdo->query("SELECT COUNT(*) FROM `drivers`")->fetchColumn();
    $totalRides = $pdo->query("SELECT COUNT(*) FROM `bookings`")->fetchColumn();
    
    $todayBookings = $pdo->query("SELECT COUNT(*) FROM `bookings` WHERE DATE(`booking_date`) = CURDATE()")->fetchColumn();
    $completedRides = $pdo->query("SELECT COUNT(*) FROM `bookings` WHERE `status` = 'Completed'")->fetchColumn();
    $cancelledRides = $pdo->query("SELECT COUNT(*) FROM `bookings` WHERE `status` = 'Cancelled'")->fetchColumn();
    
    $totalRevenue = $pdo->query("SELECT SUM(`fare`) FROM `bookings` WHERE `status` = 'Completed'")->fetchColumn();
    $totalRevenue = $totalRevenue ? (float)$totalRevenue : 0.00;
    
    $activeDrivers = $pdo->query("SELECT COUNT(*) FROM `drivers` WHERE `online_status` = 'Online'")->fetchColumn();

    // 2. Fetch Status Breakdown for doughnut chart
    $statusCounts = $pdo->query("SELECT `status`, COUNT(*) as cnt FROM `bookings` GROUP BY `status`")->fetchAll(PDO::FETCH_KEY_PAIR);
    $statusData = [
        'Pending' => $statusCounts['Pending'] ?? 0,
        'Confirmed' => $statusCounts['Confirmed'] ?? 0,
        'Completed' => $statusCounts['Completed'] ?? 0,
        'Cancelled' => $statusCounts['Cancelled'] ?? 0
    ];

    // 3. Fetch Last 7 Days Revenue & Booking Trends
    $trendLabels = [];
    $revenueTrend = [];
    $bookingTrend = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $label = date('D, d M', strtotime("-$i days"));
        $trendLabels[] = $label;

        // Revenue query
        $stmt = $pdo->prepare("SELECT SUM(`fare`) FROM `bookings` WHERE DATE(`booking_date`) = :dt AND `status` = 'Completed'");
        $stmt->execute(['dt' => $date]);
        $val = $stmt->fetchColumn();
        $revenueTrend[] = $val ? (float)$val : 0.00;

        // Bookings query
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `bookings` WHERE DATE(`booking_date`) = :dt");
        $stmt->execute(['dt' => $date]);
        $bookingTrend[] = (int)$stmt->fetchColumn();
    }

    // 4. Latest Bookings
    $latestBookings = $pdo->query("
        SELECT b.id, b.booking_date, b.pickup_location, b.drop_location, b.status, b.fare, u.name as customer_name, d.name as driver_name
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        LEFT JOIN drivers d ON b.driver_id = d.id
        ORDER BY b.booking_date DESC
        LIMIT 5
    ")->fetchAll();

    // 5. Latest Users
    $latestUsers = $pdo->query("
        SELECT id, name, email, phone, created_at
        FROM users
        ORDER BY created_at DESC
        LIMIT 5
    ")->fetchAll();

} catch (PDOException $e) {
    die("Error fetching dashboard statistics: " . $e->getMessage());
}
?>

<!-- KPI Row -->
<div class="row g-4 mb-4">
    <!-- Total Revenue -->
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-card-icon" style="background-color: rgba(16, 185, 129, 0.1); color: #10b981;">
                <i class="bi bi-currency-rupee"></i>
            </div>
            <p class="stat-card-title">Total Revenue</p>
            <h3 class="stat-card-value">₹<?php echo number_format($totalRevenue, 2); ?></h3>
            <div class="stat-card-trend trend-up">
                <i class="bi bi-arrow-up-right"></i><span>+12.4% this week</span>
            </div>
        </div>
    </div>
    
    <!-- Total Rides -->
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-card-icon" style="background-color: rgba(79, 70, 229, 0.1); color: #4f46e5;">
                <i class="bi bi-car-front-fill"></i>
            </div>
            <p class="stat-card-title">Total Rides</p>
            <h3 class="stat-card-value"><?php echo $totalRides; ?></h3>
            <div class="stat-card-trend trend-up">
                <i class="bi bi-arrow-up-right"></i><span>+8.2% vs last week</span>
            </div>
        </div>
    </div>



    <!-- Today Bookings -->
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-card-icon" style="background-color: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                <i class="bi bi-calendar-check-fill"></i>
            </div>
            <p class="stat-card-title">Today's Bookings</p>
            <h3 class="stat-card-value"><?php echo $todayBookings; ?></h3>
            <div class="stat-card-trend trend-up">
                <i class="bi bi-arrow-up-right"></i><span>New bookings today</span>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <!-- Revenue Trend Chart -->
    <div class="col-lg-8">
        <div class="card shadow-sm border-0" style="border-radius:12px;">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="card-title fw-bold text-dark m-0" style="font-family:'Outfit';">Revenue Trend (₹)</h5>
                    <span class="badge bg-light text-dark py-2 px-3 border border-1">Weekly</span>
                </div>
                <div style="height: 300px;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Status Breakdown Chart -->
    <div class="col-lg-4">
        <div class="card shadow-sm border-0" style="border-radius:12px; height: 100%;">
            <div class="card-body p-4">
                <h5 class="card-title fw-bold text-dark mb-4" style="font-family:'Outfit';">Ride Status Distribution</h5>
                <div style="height: 250px; position: relative;">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Booking Trend Bar Chart -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0" style="border-radius:12px;">
            <div class="card-body p-4">
                <h5 class="card-title fw-bold text-dark mb-4" style="font-family:'Outfit';">Daily Ride Booking Volume</h5>
                <div style="height: 200px;">
                    <canvas id="bookingsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Lists Row -->
<div class="row g-4">
    <!-- Latest Bookings Table -->
    <div class="col-lg-8">
        <div class="table-card">
            <div class="card-header-custom">
                <h5 class="card-title-custom" style="font-family:'Outfit';">Recent Ride Requests</h5>
                <a href="bookings.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-custom align-middle">
                    <thead>
                        <tr>
                            <th>Passenger</th>
                            <th>Driver</th>
                            <th>Pickup & Drop</th>
                            <th>Fare</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($latestBookings)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No rides booked yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($latestBookings as $b): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($b['customer_name']); ?></strong></td>
                                    <td>
                                        <?php if ($b['driver_name']): ?>
                                            <span class="text-dark"><i class="bi bi-person-fill text-muted me-1"></i><?php echo htmlspecialchars($b['driver_name']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted italic">Unassigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="text-truncate" style="max-width: 250px;">
                                            <i class="bi bi-circle-fill text-primary me-1" style="font-size: 0.5rem;"></i><?php echo htmlspecialchars($b['pickup_location']); ?>
                                        </div>
                                        <div class="text-truncate text-muted mt-1" style="max-width: 250px;">
                                            <i class="bi bi-geo-alt-fill text-success me-1" style="font-size: 0.6rem;"></i><?php echo htmlspecialchars($b['drop_location']); ?>
                                        </div>
                                    </td>
                                    <td><strong>₹<?php echo number_format($b['fare'], 2); ?></strong></td>
                                    <td>
                                        <?php 
                                        $s = strtolower($b['status']);
                                        echo "<span class='status-badge $s'>$s</span>";
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Latest Registered Users -->
    <div class="col-lg-4">
        <div class="table-card">
            <div class="card-header-custom">
                <h5 class="card-title-custom" style="font-family:'Outfit';">New Customers</h5>
                <a href="users.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">View All</a>
            </div>
            <div class="p-3">
                <?php if (empty($latestUsers)): ?>
                    <p class="text-center py-4 text-muted mb-0">No users registered yet.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($latestUsers as $u): ?>
                            <li class="list-group-item px-0 py-3 border-bottom d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="admin-avatar">
                                        <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark small"><?php echo htmlspecialchars($u['name']); ?></div>
                                        <div class="text-muted" style="font-size:0.75rem;"><?php echo htmlspecialchars($u['email']); ?></div>
                                    </div>
                                </div>
                                <span class="text-muted" style="font-size:0.7rem;"><?php echo date('d M', strtotime($u['created_at'])); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript initialization variables -->
<script>
window.addEventListener('DOMContentLoaded', () => {
    const revenueData = {
        labels: <?php echo json_encode($trendLabels); ?>,
        values: <?php echo json_encode($revenueTrend); ?>
    };
    const bookingData = {
        labels: <?php echo json_encode($trendLabels); ?>,
        values: <?php echo json_encode($bookingTrend); ?>
    };
    const statusData = {
        labels: <?php echo json_encode(array_keys($statusData)); ?>,
        values: <?php echo json_encode(array_values($statusData)); ?>
    };

    initDashboardCharts(revenueData, bookingData, statusData);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
