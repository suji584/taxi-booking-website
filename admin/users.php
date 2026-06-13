<?php
/**
 * admin/users.php - Admin User Management Page
 */
$page_title = 'User Management';
$active_page = 'users';

require_once __DIR__ . '/includes/header.php';

// Safe check: alter users table to add is_blocked if it doesn't exist
try {
    $columns = $pdo->query("DESCRIBE `users`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('is_blocked', $columns)) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `is_blocked` TINYINT(1) DEFAULT 0");
    }
} catch (PDOException $e) {
    // Silent fail if already exists or blocked
}

$message = '';
$error = '';

// Handle Block/Unblock actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $action = $_POST['action'];

    if ($userId > 0) {
        try {
            if ($action === 'block') {
                $stmt = $pdo->prepare("UPDATE `users` SET `is_blocked` = 1 WHERE `id` = :id");
                $stmt->execute(['id' => $userId]);
                log_admin_action("Blocked User", "User ID: $userId");
                $message = "User has been blocked successfully.";
            } elseif ($action === 'unblock') {
                $stmt = $pdo->prepare("UPDATE `users` SET `is_blocked` = 0 WHERE `id` = :id");
                $stmt->execute(['id' => $userId]);
                log_admin_action("Unblocked User", "User ID: $userId");
                $message = "User has been unblocked successfully.";
            }
        } catch (PDOException $e) {
            $error = "Error updating user status: " . $e->getMessage();
        }
    }
}

// Fetch all users
try {
    $users = $pdo->query("SELECT *, (SELECT COUNT(*) FROM bookings WHERE user_id = users.id) as total_rides FROM `users` ORDER BY id DESC")->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<div class="page-header">
    <h1 class="page-title">User Management</h1>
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

<div class="table-card">
    <div class="card-header-custom">
        <h5 class="card-title-custom">All Registered Customers</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>OTP Verification</th>
                    <th>Total Rides</th>
                    <th>Joined Date</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">No users found in database.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>#<?php echo $u['id']; ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="admin-avatar" style="width:32px; height:32px; font-size:0.8rem;">
                                        <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                                    </div>
                                    <strong><?php echo htmlspecialchars($u['name']); ?></strong>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><?php echo htmlspecialchars($u['phone'] ?? 'N/A'); ?></td>
                            <td>
                                <?php if (!empty($u['phone'])): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="bi bi-patch-check-fill me-1"></i>Verified</span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="fw-bold"><?php echo $u['total_rides']; ?></span> rides</td>
                            <td class="text-muted small"><?php echo date('d M Y, h:i A', strtotime($u['created_at'])); ?></td>
                            <td>
                                <?php if ($u['is_blocked']): ?>
                                    <span class="badge bg-danger-subtle text-danger px-2 py-1">Blocked</span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success px-2 py-1">Active</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    <!-- View Details Button -->
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#userModal<?php echo $u['id']; ?>">
                                        <i class="bi bi-eye"></i> View
                                    </button>
                                    
                                    <!-- Block/Unblock toggle form -->
                                    <form method="POST" action="" class="m-0">
                                        <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                        <?php if ($u['is_blocked']): ?>
                                            <input type="hidden" name="action" value="unblock">
                                            <button type="submit" class="btn btn-sm btn-success">Unblock</button>
                                        <?php else: ?>
                                            <input type="hidden" name="action" value="block">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Block</button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <!-- USER PROFILE DETAILS MODAL -->
                        <div class="modal fade" id="userModal<?php echo $u['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content modal-content-custom">
                                    <div class="modal-header border-0 pb-0">
                                        <h5 class="modal-title fw-bold" style="font-family:'Outfit';">Passenger Profile Details</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-4">
                                        <div class="row mb-4">
                                            <div class="col-md-4 text-center border-end">
                                                <div class="admin-avatar mx-auto mb-3" style="width: 80px; height: 80px; font-size: 2rem;">
                                                    <?php echo strtoupper(substr($u['name'], 0, 1)); ?>
                                                </div>
                                                <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($u['name']); ?></h5>
                                                <p class="text-muted small">Registered Customer</p>
                                                
                                                <?php if ($u['is_blocked']): ?>
                                                    <span class="badge bg-danger text-white rounded-pill px-3 py-1">Blocked Account</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success text-white rounded-pill px-3 py-1">Active Account</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-8 px-md-4">
                                                <h6 class="fw-bold text-muted text-uppercase mb-3 small" style="letter-spacing:1px;">Contact details</h6>
                                                <div class="row g-3">
                                                    <div class="col-sm-6">
                                                        <span class="text-muted small d-block">Email Address</span>
                                                        <span class="fw-semibold text-dark"><?php echo htmlspecialchars($u['email']); ?></span>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <span class="text-muted small d-block">Phone Number</span>
                                                        <span class="fw-semibold text-dark"><?php echo htmlspecialchars($u['phone'] ?? 'N/A'); ?></span>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <span class="text-muted small d-block">Join Date</span>
                                                        <span class="fw-semibold text-dark"><?php echo date('d F Y', strtotime($u['created_at'])); ?></span>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <span class="text-muted small d-block">Unique User Ref</span>
                                                        <span class="fw-semibold text-dark">UID-<?php echo str_pad($u['id'], 6, '0', STR_PAD_LEFT); ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <hr class="text-muted">

                                        <!-- User Ride History inside Modal -->
                                        <h6 class="fw-bold text-dark mb-3" style="font-family:'Outfit';">Passenger Ride History</h6>
                                        <?php 
                                        // Query user's ride list
                                        $ridesStmt = $pdo->prepare("
                                            SELECT b.id, b.booking_date, b.pickup_location, b.drop_location, b.status, b.fare, d.name as driver_name
                                            FROM bookings b
                                            LEFT JOIN drivers d ON b.driver_id = d.id
                                            WHERE b.user_id = :uid
                                            ORDER BY b.booking_date DESC
                                        ");
                                        $ridesStmt->execute(['uid' => $u['id']]);
                                        $userRides = $ridesStmt->fetchAll();
                                        ?>
                                        
                                        <div class="table-responsive" style="max-height: 250px; overflow-y: auto;">
                                            <table class="table table-sm align-middle">
                                                <thead class="table-light">
                                                    <tr class="small text-muted">
                                                        <th>Ref</th>
                                                        <th>Date</th>
                                                        <th>Route</th>
                                                        <th>Driver</th>
                                                        <th>Fare</th>
                                                        <th>Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="small">
                                                    <?php if (empty($userRides)): ?>
                                                        <tr>
                                                            <td colspan="6" class="text-center text-muted py-3">No rides found for this customer.</td>
                                                        </tr>
                                                    <?php else: ?>
                                                        <?php foreach ($userRides as $r): ?>
                                                            <tr>
                                                                <td>#AGT-<?php echo str_pad($r['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                                                <td class="text-nowrap"><?php echo date('d M Y', strtotime($r['booking_date'])); ?></td>
                                                                <td>
                                                                    <div class="text-truncate" style="max-width:180px;">From: <?php echo htmlspecialchars($r['pickup_location']); ?></div>
                                                                    <div class="text-truncate text-muted" style="max-width:180px;">To: <?php echo htmlspecialchars($r['drop_location']); ?></div>
                                                                </td>
                                                                <td><?php echo htmlspecialchars($r['driver_name'] ?? 'Unassigned'); ?></td>
                                                                <td class="fw-bold">₹<?php echo number_format($r['fare'], 2); ?></td>
                                                                <td>
                                                                    <?php 
                                                                    $rs = strtolower($r['status']);
                                                                    echo "<span class='status-badge $rs' style='font-size:0.6rem; padding: 2px 6px;'>$rs</span>";
                                                                    ?>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0">
                                        <button type="button" class="btn btn-secondary btn-sm rounded" data-bs-dismiss="modal">Close Profile</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
