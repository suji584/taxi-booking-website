<?php
/**
 * admin/drivers.php - Driver Management Page
 */
$page_title = 'Driver Management';
$active_page = 'drivers';

require_once __DIR__ . '/includes/header.php';

// Fetch all drivers
try {
    $drivers = $pdo->query("SELECT * FROM `drivers` ORDER BY id DESC")->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<div class="page-header">
    <h1 class="page-title">Driver Management</h1>
</div>

<div class="table-card">
    <div class="card-header-custom">
        <h5 class="card-title-custom">All Registered Drivers</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Vehicle</th>
                    <th>Rating</th>
                    <th>Earnings</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($drivers)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">No drivers found in database.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($drivers as $d): ?>
                        <tr>
                            <td>#<?php echo $d['id']; ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="admin-avatar" style="width:32px; height:32px; font-size:0.8rem; background: var(--violet); color: white;">
                                        <?php echo strtoupper(substr($d['name'], 0, 1)); ?>
                                    </div>
                                    <strong><?php echo htmlspecialchars($d['name']); ?></strong>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($d['phone'] ?? 'N/A'); ?></td>
                            <td>
                                <span class="d-block fw-bold"><?php echo htmlspecialchars($d['vehicle_type']); ?></span>
                                <span class="small text-muted"><?php echo htmlspecialchars($d['vehicle_number']); ?></span>
                            </td>
                            <td><i class="bi bi-star-fill text-warning me-1"></i><?php echo number_format($d['rating'], 1); ?></td>
                            <td class="fw-bold text-success">₹<?php echo number_format($d['earnings'], 2); ?></td>
                            <td>
                                <?php if ($d['online_status'] === 'Online'): ?>
                                    <span class="badge bg-success-subtle text-success px-2 py-1"><i class="bi bi-circle-fill me-1" style="font-size:0.4rem;vertical-align:middle;"></i>Online</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary px-2 py-1"><i class="bi bi-circle-fill me-1" style="font-size:0.4rem;vertical-align:middle;"></i>Offline</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
