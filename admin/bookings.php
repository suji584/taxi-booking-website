<?php
/**
 * admin/bookings.php - Booking Management Page
 */
$page_title = 'Booking Management';
$active_page = 'bookings';

require_once __DIR__ . '/includes/header.php';

$message = '';
$error = '';

// Handle driver assignment or status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $bookingId = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
    $action = $_POST['action'];

    if ($bookingId > 0) {
        try {
            if ($action === 'assign_driver') {
                $driverId = isset($_POST['driver_id']) ? (int)$_POST['driver_id'] : 0;
                if ($driverId > 0) {
                    $stmt = $pdo->prepare("UPDATE `bookings` SET `driver_id` = :driver_id, `status` = 'Confirmed' WHERE `id` = :id");
                    $stmt->execute(['driver_id' => $driverId, 'id' => $bookingId]);
                    log_admin_action("Assigned Driver", "Booking ID: $bookingId assigned to Driver ID: $driverId");
                    $message = "Driver assigned successfully. Ride status changed to Confirmed.";
                } else {
                    $error = "Please select a valid driver.";
                }
            } elseif ($action === 'complete') {
                // Calculate random distance & fare if not set
                $stmt = $pdo->prepare("SELECT distance, fare, anti_grav_level FROM bookings WHERE id = :id");
                $stmt->execute(['id' => $bookingId]);
                $booking = $stmt->fetch();
                
                $distance = $booking['distance'] ?? rand(5, 15);
                $level = $booking['anti_grav_level'] ?? 'Medium';
                
                // Fetch pricing base
                $prStmt = $pdo->prepare("SELECT base_fare, per_km FROM pricing_config WHERE vehicle_category = (
                    CASE WHEN :level = 'Low' THEN 'Mini' WHEN :level = 'High' THEN 'SUV' ELSE 'Sedan' END
                )");
                $prStmt->execute(['level' => $level]);
                $price = $prStmt->fetch();
                $base = $price['base_fare'] ?? 50.00;
                $per = $price['per_km'] ?? 15.00;
                
                $fare = $booking['fare'] ?? ($base + ($distance * $per));
                
                $stmt = $pdo->prepare("UPDATE `bookings` SET `status` = 'Completed', `distance` = :dist, `fare` = :fare, `payment_status` = 'Paid' WHERE `id` = :id");
                $stmt->execute(['dist' => $distance, 'fare' => $fare, 'id' => $bookingId]);
                
                // Add driver earnings if driver is set
                $bDrv = $pdo->query("SELECT driver_id FROM bookings WHERE id = $bookingId")->fetchColumn();
                if ($bDrv) {
                    // Driver gets 85% of fare (15% platform commission)
                    $drvEarnings = $fare * 0.85;
                    $updDrv = $pdo->prepare("UPDATE drivers SET earnings = earnings + :earnings WHERE id = :id");
                    $updDrv->execute(['earnings' => $drvEarnings, 'id' => $bDrv]);
                }

                // Add entry to payments table
                $payStmt = $pdo->prepare("INSERT INTO `payments` (booking_id, amount, payment_method, status) VALUES (:bid, :amount, 'Cash', 'Completed')");
                $payStmt->execute(['bid' => $bookingId, 'amount' => $fare]);

                log_admin_action("Completed Ride", "Booking ID: $bookingId");
                $message = "Ride marked as Completed. Payment captured.";
            } elseif ($action === 'cancel') {
                $stmt = $pdo->prepare("UPDATE `bookings` SET `status` = 'Cancelled' WHERE `id` = :id");
                $stmt->execute(['id' => $bookingId]);
                log_admin_action("Cancelled Ride", "Booking ID: $bookingId");
                $message = "Ride request cancelled.";
            }
        } catch (PDOException $e) {
            $error = "Action failed: " . $e->getMessage();
        }
    }
}

// Fetch all bookings
try {
    $bookings = $pdo->query("
        SELECT b.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone, d.name as driver_name, d.phone as driver_phone
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        LEFT JOIN drivers d ON b.driver_id = d.id
        ORDER BY b.booking_date DESC
    ")->fetchAll();

    // Fetch all online drivers for assignment
    $onlineDrivers = $pdo->query("SELECT id, name, vehicle_type FROM drivers WHERE online_status = 'Online' AND status = 'Approved'")->fetchAll();
} catch (PDOException $e) {
    die("Error loading bookings: " . $e->getMessage());
}
?>

<div class="page-header">
    <h1 class="page-title">Booking Management</h1>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert" style="border-radius:8px;">
        <i class="bi bi-check-circle-fill me-2"></i><?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert" style="border-radius:8px;">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Tabbed view -->
<ul class="nav nav-pills mb-4" id="rideTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active rounded-pill px-3 me-2" id="all-tab" data-bs-toggle="pill" data-bs-target="#all-rides" type="button" role="tab">All Rides</button>
    </li>
    <li class="nav-item">
        <button class="nav-link rounded-pill px-3 me-2" id="pending-tab" data-bs-toggle="pill" data-bs-target="#pending-rides" type="button" role="tab">Upcoming (Pending)</button>
    </li>
    <li class="nav-item">
        <button class="nav-link rounded-pill px-3 me-2" id="active-tab" data-bs-toggle="pill" data-bs-target="#active-rides" type="button" role="tab">Active (Confirmed)</button>
    </li>
    <li class="nav-item">
        <button class="nav-link rounded-pill px-3 me-2" id="completed-tab" data-bs-toggle="pill" data-bs-target="#completed-rides" type="button" role="tab">Completed</button>
    </li>
    <li class="nav-item">
        <button class="nav-link rounded-pill px-3 me-2" id="cancelled-tab" data-bs-toggle="pill" data-bs-target="#cancelled-rides" type="button" role="tab">Cancelled</button>
    </li>
</ul>

<div class="tab-content" id="rideTabsContent">
    <!-- ALL RIDES -->
    <div class="tab-pane fade show active" id="all-rides" role="tabpanel">
        <?php renderRidesTable($bookings, 'All', $onlineDrivers); ?>
    </div>
    
    <!-- PENDING RIDES -->
    <div class="tab-pane fade" id="pending-rides" role="tabpanel">
        <?php renderRidesTable($bookings, 'Pending', $onlineDrivers); ?>
    </div>

    <!-- ACTIVE RIDES -->
    <div class="tab-pane fade" id="active-rides" role="tabpanel">
        <?php renderRidesTable($bookings, 'Confirmed', $onlineDrivers); ?>
    </div>

    <!-- COMPLETED RIDES -->
    <div class="tab-pane fade" id="completed-rides" role="tabpanel">
        <?php renderRidesTable($bookings, 'Completed', $onlineDrivers); ?>
    </div>

    <!-- CANCELLED RIDES -->
    <div class="tab-pane fade" id="cancelled-rides" role="tabpanel">
        <?php renderRidesTable($bookings, 'Cancelled', $onlineDrivers); ?>
    </div>
</div>

<?php 
/**
 * Helper function to render rides table dynamically.
 */
function renderRidesTable($rides, $filterStatus, $onlineDrivers) {
    ?>
    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-custom align-middle">
                <thead>
                    <tr>
                        <th>Ref Code</th>
                        <th>Passenger</th>
                        <th>Pickup & Drop</th>
                        <th>AntiGrav Lvl</th>
                        <th>Driver Assigned</th>
                        <th>Fare</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $count = 0;
                    foreach ($rides as $r): 
                        if ($filterStatus !== 'All' && $r['status'] !== $filterStatus) continue;
                        $count++;
                        $refCode = 'AGT-' . str_pad($r['id'], 5, '0', STR_PAD_LEFT);
                    ?>
                        <tr>
                            <td class="fw-semibold text-primary">#<?php echo $refCode; ?></td>
                            <td>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($r['customer_name']); ?></div>
                                <div class="text-muted small"><?php echo htmlspecialchars($r['customer_phone'] ?? 'N/A'); ?></div>
                            </td>
                            <td>
                                <div class="text-truncate" style="max-width: 250px;">
                                    <i class="bi bi-circle-fill text-primary me-1" style="font-size: 0.45rem;"></i><?php echo htmlspecialchars($r['pickup_location']); ?>
                                </div>
                                <div class="text-truncate text-muted mt-1" style="max-width: 250px;">
                                    <i class="bi bi-geo-alt-fill text-success me-1" style="font-size: 0.55rem;"></i><?php echo htmlspecialchars($r['drop_location']); ?>
                                </div>
                            </td>
                            <td>
                                <?php 
                                $lvlClass = $r['anti_grav_level'] === 'High' ? 'bg-danger-subtle text-danger border-danger-subtle' : ($r['anti_grav_level'] === 'Medium' ? 'bg-warning-subtle text-warning border-warning-subtle' : 'bg-primary-subtle text-primary border-primary-subtle');
                                ?>
                                <span class="badge <?php echo $lvlClass; ?> border px-2 py-1"><?php echo htmlspecialchars($r['anti_grav_level']); ?></span>
                            </td>
                            <td>
                                <?php if ($r['driver_name']): ?>
                                    <div class="fw-semibold text-dark"><i class="bi bi-person-fill text-muted me-1"></i><?php echo htmlspecialchars($r['driver_name']); ?></div>
                                    <div class="text-muted small"><?php echo htmlspecialchars($r['driver_phone'] ?? ''); ?></div>
                                <?php else: ?>
                                    <span class="text-muted italic small"><i class="bi bi-person-slash me-1"></i>Unassigned</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold">
                                <?php echo $r['fare'] ? '₹' . number_format($r['fare'], 2) : '<span class="text-muted small">Calc. pending</span>'; ?>
                            </td>
                            <td>
                                <?php 
                                $s = strtolower($r['status']);
                                echo "<span class='status-badge $s'>$s</span>";
                                ?>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#rideModal<?php echo $r['id']; ?>"><i class="bi bi-eye"></i> Details</button>
                                    
                                    
                                </div>
                            </td>
                        </tr>

                        <!-- DETAIL MODAL -->
                        <div class="modal fade" id="rideModal<?php echo $r['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content modal-content-custom">
                                    <div class="modal-header border-0 pb-0">
                                        <h5 class="modal-title fw-bold" style="font-family:'Outfit';">Ride Request Details</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-4">
                                        <div class="d-flex justify-content-between align-items-center mb-4">
                                            <div>
                                                <h6 class="text-muted small mb-1">RIDE REF CODE</h6>
                                                <h4 class="fw-bold text-dark font-monospace m-0">#<?php echo $refCode; ?></h4>
                                            </div>
                                            <div>
                                                <?php echo "<span class='status-badge $s fs-6 px-3 py-2'>$s</span>"; ?>
                                            </div>
                                        </div>

                                        <div class="card bg-light border-0 p-3 mb-3" style="border-radius:12px;">
                                            <div class="mb-3">
                                                <span class="text-muted small d-block">PICKUP LOCATION</span>
                                                <strong class="text-dark"><i class="bi bi-circle-fill text-primary me-2" style="font-size:0.55rem;"></i><?php echo htmlspecialchars($r['pickup_location']); ?></strong>
                                            </div>
                                            <div>
                                                <span class="text-muted small d-block">DROP-OFF LOCATION</span>
                                                <strong class="text-dark"><i class="bi bi-geo-alt-fill text-success me-2"></i><?php echo htmlspecialchars($r['drop_location']); ?></strong>
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-4">
                                            <div class="col-6">
                                                <span class="text-muted small d-block">PASSENGER NAME</span>
                                                <span class="fw-semibold text-dark"><?php echo htmlspecialchars($r['customer_name']); ?></span>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted small d-block">PASSENGER PHONE</span>
                                                <span class="fw-semibold text-dark"><?php echo htmlspecialchars($r['customer_phone'] ?? 'N/A'); ?></span>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted small d-block">ANTI-GRAVITY LEVEL</span>
                                                <span class="fw-semibold text-dark"><?php echo htmlspecialchars($r['anti_grav_level']); ?></span>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted small d-block">BOOKING DATE</span>
                                                <span class="fw-semibold text-dark small"><?php echo date('d M Y, h:i A', strtotime($r['booking_date'])); ?></span>
                                            </div>
                                        </div>

                                        <hr class="text-muted">

                                        <div class="row g-3 align-items-center mb-2">
                                            <div class="col-6">
                                                <span class="text-muted small d-block">ESTIMATED FARE</span>
                                                <span class="fw-bold text-dark fs-5">₹<?php echo number_format($r['fare'] ?? 0, 2); ?></span>
                                            </div>
                                            <div class="col-6 text-end">
                                                <?php if ($r['status'] === 'Confirmed'): ?>
                                                    <form method="POST" action="" class="d-inline m-0">
                                                        <input type="hidden" name="booking_id" value="<?php echo $r['id']; ?>">
                                                        <input type="hidden" name="action" value="complete">
                                                        <button type="submit" class="btn btn-sm btn-success px-3">Mark Complete</button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if (in_array($r['status'], ['Pending', 'Confirmed'])): ?>
                                                    <form method="POST" action="" class="d-inline m-0">
                                                        <input type="hidden" name="booking_id" value="<?php echo $r['id']; ?>">
                                                        <input type="hidden" name="action" value="cancel">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Cancel Ride</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0">
                                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>



                    <?php endforeach; ?>
                    <?php if ($count === 0): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No rides matching this status.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}
?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
