<?php
/**
 * admin/payments.php - Payments Management Page
 */
$page_title  = 'Payments';
$active_page = 'payments';

require_once __DIR__ . '/includes/header.php';

// ── Filters ──────────────────────────────────────────────────────────────────
$filter_status  = isset($_GET['status'])  ? trim($_GET['status'])  : '';
$filter_method  = isset($_GET['method'])  ? trim($_GET['method'])  : '';
$search         = isset($_GET['search'])  ? trim($_GET['search'])  : '';
$page           = max(1, (int)($_GET['page'] ?? 1));
$per_page       = 15;
$offset         = ($page - 1) * $per_page;

$valid_statuses = ['Pending', 'Completed', 'Refunded'];
$valid_methods  = ['Cash', 'Online'];

// ── KPI Stats ─────────────────────────────────────────────────────────────────
try {
    $totalRevenue    = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Completed'")->fetchColumn();
    $todayRevenue    = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Completed' AND DATE(payment_date)=CURDATE()")->fetchColumn();
    $pendingCount    = $pdo->query("SELECT COUNT(*) FROM payments WHERE status='Pending'")->fetchColumn();
    $completedCount  = $pdo->query("SELECT COUNT(*) FROM payments WHERE status='Completed'")->fetchColumn();
    $refundedAmount  = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Refunded'")->fetchColumn();
    $onlineCount     = $pdo->query("SELECT COUNT(*) FROM payments WHERE payment_method='Online' AND status='Completed'")->fetchColumn();
    $cashCount       = $pdo->query("SELECT COUNT(*) FROM payments WHERE payment_method='Cash'  AND status='Completed'")->fetchColumn();

    // ── Build main query ──────────────────────────────────────────────────────
    $where  = [];
    $params = [];

    if ($filter_status && in_array($filter_status, $valid_statuses)) {
        $where[]               = "p.status = :status";
        $params[':status']     = $filter_status;
    }
    if ($filter_method && in_array($filter_method, $valid_methods)) {
        $where[]               = "p.payment_method = :method";
        $params[':method']     = $filter_method;
    }
    if ($search !== '') {
        $where[]               = "(p.transaction_id LIKE :s OR u.name LIKE :s OR u.phone LIKE :s)";
        $params[':s']          = "%$search%";
    }

    $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    // Total count for pagination
    $countSQL   = "SELECT COUNT(*) FROM payments p
                   JOIN bookings b ON p.booking_id = b.id
                   JOIN users    u ON b.user_id    = u.id
                   $whereSQL";
    $countStmt  = $pdo->prepare($countSQL);
    $countStmt->execute($params);
    $totalRows  = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $per_page));

    // Main rows
    $dataSQL    = "SELECT p.id, p.booking_id, p.amount, p.payment_method, p.transaction_id,
                          p.status, p.payment_date,
                          u.name AS customer_name, u.phone AS customer_phone,
                          b.pickup_location, b.drop_location, b.anti_grav_level
                   FROM payments p
                   JOIN bookings b ON p.booking_id = b.id
                   JOIN users    u ON b.user_id    = u.id
                   $whereSQL
                   ORDER BY p.payment_date DESC
                   LIMIT $per_page OFFSET $offset";
    $dataStmt   = $pdo->prepare($dataSQL);
    $dataStmt->execute($params);
    $payments   = $dataStmt->fetchAll();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

// ── Update payment status via POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $pid    = (int)$_POST['payment_id'];
    $newSt  = in_array($_POST['new_status'], $valid_statuses) ? $_POST['new_status'] : null;
    if ($pid && $newSt) {
        $upd = $pdo->prepare("UPDATE payments SET status=:s WHERE id=:id");
        $upd->execute([':s' => $newSt, ':id' => $pid]);
    }
    $qs = http_build_query(['status'=>$filter_status,'method'=>$filter_method,'search'=>$search,'page'=>$page]);
    header("Location: payments.php?$qs&updated=1");
    exit;
}
?>

<!-- Page Header -->
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-bold mb-0" style="font-family:'Outfit'; color:#1a1a2e;">💳 Payment Management</h4>
        <p class="text-muted small mb-0">Track all transactions, revenue & payment statuses</p>
    </div>
    <?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success py-2 px-3 mb-0 small fw-semibold">
        ✅ Payment status updated!
    </div>
    <?php endif; ?>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4 col-sm-6">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(16,185,129,0.1);color:#10b981;">
                <i class="bi bi-currency-rupee"></i>
            </div>
            <p class="stat-card-title">Total Revenue</p>
            <h3 class="stat-card-value">₹<?php echo number_format($totalRevenue, 2); ?></h3>
            <div class="stat-card-trend trend-up"><i class="bi bi-arrow-up-right"></i><span>All time</span></div>
        </div>
    </div>
    <div class="col-md-4 col-sm-6">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(79,70,229,0.1);color:#4f46e5;">
                <i class="bi bi-calendar-check"></i>
            </div>
            <p class="stat-card-title">Today's Revenue</p>
            <h3 class="stat-card-value">₹<?php echo number_format($todayRevenue, 2); ?></h3>
            <div class="stat-card-trend trend-up"><i class="bi bi-arrow-up-right"></i><span>Today</span></div>
        </div>
    </div>
    <div class="col-md-4 col-sm-6">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(245,158,11,0.1);color:#f59e0b;">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <p class="stat-card-title">Pending Payments</p>
            <h3 class="stat-card-value"><?php echo $pendingCount; ?></h3>
            <div class="stat-card-trend" style="color:#f59e0b;"><i class="bi bi-clock"></i><span>Awaiting</span></div>
        </div>
    </div>
    <div class="col-md-4 col-sm-6">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(16,185,129,0.1);color:#10b981;">
                <i class="bi bi-check-circle"></i>
            </div>
            <p class="stat-card-title">Completed</p>
            <h3 class="stat-card-value"><?php echo $completedCount; ?></h3>
            <div class="stat-card-trend trend-up"><i class="bi bi-graph-up"></i><span>Successful</span></div>
        </div>
    </div>
    <div class="col-md-4 col-sm-6">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(99,102,241,0.1);color:#6366f1;">
                <i class="bi bi-phone"></i>
            </div>
            <p class="stat-card-title">Online Payments</p>
            <h3 class="stat-card-value"><?php echo $onlineCount; ?></h3>
            <div class="stat-card-trend trend-up"><i class="bi bi-wifi"></i><span>Digital</span></div>
        </div>
    </div>
    <div class="col-md-4 col-sm-6">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(244,63,94,0.08);color:#f43f5e;">
                <i class="bi bi-arrow-counterclockwise"></i>
            </div>
            <p class="stat-card-title">Refunded</p>
            <h3 class="stat-card-value">₹<?php echo number_format($refundedAmount, 2); ?></h3>
            <div class="stat-card-trend" style="color:#f43f5e;"><i class="bi bi-arrow-down-right"></i><span>Refunds</span></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="table-card mb-4">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted">🔍 Search</label>
            <input type="text" name="search" class="form-control form-control-sm rounded-3"
                   placeholder="Transaction ID / Customer name / Phone..."
                   value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted">Status</label>
            <select name="status" class="form-select form-select-sm rounded-3">
                <option value="">All Statuses</option>
                <?php foreach ($valid_statuses as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo $filter_status===$s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted">Method</label>
            <select name="method" class="form-select form-select-sm rounded-3">
                <option value="">All Methods</option>
                <?php foreach ($valid_methods as $m): ?>
                <option value="<?php echo $m; ?>" <?php echo $filter_method===$m ? 'selected' : ''; ?>><?php echo $m; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-dark rounded-3 w-100">Filter</button>
            <a href="payments.php" class="btn btn-sm btn-outline-secondary rounded-3 w-100">Clear</a>
        </div>
    </form>
</div>

<!-- Payments Table -->
<div class="table-card">
    <div class="card-header-custom">
        <h5 class="card-title-custom" style="font-family:'Outfit';">
            Transactions
            <span class="badge bg-secondary ms-2 fw-normal" style="font-size:0.75rem;"><?php echo $totalRows; ?> total</span>
        </h5>
        <span class="text-muted small">Page <?php echo $page; ?> of <?php echo $totalPages; ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
                <tr>
                    <th>#ID</th>
                    <th>Customer</th>
                    <th>Route</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Transaction ID</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payments)): ?>
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="bi bi-credit-card" style="font-size:2rem;opacity:0.3;"></i><br>
                        No payments found.
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($payments as $p): ?>
                <tr>
                    <td>
                        <span style="font-family:monospace;font-size:0.8rem;color:#6366f1;font-weight:700;">#<?php echo $p['id']; ?></span><br>
                        <span class="text-muted" style="font-size:0.7rem;">Booking #<?php echo $p['booking_id']; ?></span>
                    </td>
                    <td>
                        <strong class="d-block"><?php echo htmlspecialchars($p['customer_name']); ?></strong>
                        <span class="text-muted" style="font-size:0.75rem;"><?php echo htmlspecialchars($p['customer_phone']); ?></span>
                    </td>
                    <td>
                        <div class="text-truncate" style="max-width:160px;font-size:0.8rem;">
                            <i class="bi bi-circle-fill text-primary me-1" style="font-size:0.4rem;vertical-align:middle;"></i>
                            <?php echo htmlspecialchars($p['pickup_location']); ?>
                        </div>
                        <div class="text-truncate text-muted mt-1" style="max-width:160px;font-size:0.8rem;">
                            <i class="bi bi-geo-alt-fill text-success me-1" style="font-size:0.5rem;vertical-align:middle;"></i>
                            <?php echo htmlspecialchars($p['drop_location']); ?>
                        </div>
                    </td>
                    <td>
                        <strong style="color:#10b981;font-size:1rem;">₹<?php echo number_format($p['amount'], 2); ?></strong>
                    </td>
                    <td>
                        <?php if ($p['payment_method'] === 'Online'): ?>
                        <span class="badge" style="background:rgba(99,102,241,0.1);color:#6366f1;border:1px solid rgba(99,102,241,0.3);font-weight:600;font-size:0.72rem;">
                            <i class="bi bi-phone me-1"></i>Online
                        </span>
                        <?php else: ?>
                        <span class="badge" style="background:rgba(245,158,11,0.1);color:#d97706;border:1px solid rgba(245,158,11,0.3);font-weight:600;font-size:0.72rem;">
                            <i class="bi bi-cash me-1"></i>Cash
                        </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <code style="font-size:0.75rem;background:#f1f3f7;padding:3px 7px;border-radius:6px;color:#374151;">
                            <?php echo $p['transaction_id'] ? htmlspecialchars($p['transaction_id']) : '—'; ?>
                        </code>
                    </td>
                    <td>
                        <span style="font-size:0.8rem;"><?php echo date('d M Y', strtotime($p['payment_date'])); ?></span><br>
                        <span class="text-muted" style="font-size:0.72rem;"><?php echo date('h:i A', strtotime($p['payment_date'])); ?></span>
                    </td>
                    <td>
                        <?php
                        $st = strtolower($p['status']);
                        $stColors = [
                            'completed' => 'background:rgba(16,185,129,0.08);color:#10b981;border:1px solid rgba(16,185,129,0.25);',
                            'pending'   => 'background:rgba(245,158,11,0.08);color:#d97706;border:1px solid rgba(245,158,11,0.25);',
                            'refunded'  => 'background:rgba(244,63,94,0.08);color:#f43f5e;border:1px solid rgba(244,63,94,0.25);',
                        ];
                        $stStyle = $stColors[$st] ?? '';
                        echo "<span class='badge' style='$stStyle font-weight:600;font-size:0.72rem;'>" . htmlspecialchars($p['status']) . "</span>";
                        ?>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-outline-secondary rounded-3" style="font-size:0.75rem;"
                                data-bs-toggle="modal" data-bs-target="#updateModal"
                                data-id="<?php echo $p['id']; ?>"
                                data-status="<?php echo $p['status']; ?>"
                                data-amount="<?php echo number_format($p['amount'],2); ?>"
                                data-customer="<?php echo htmlspecialchars($p['customer_name']); ?>">
                            <i class="bi bi-pencil me-1"></i>Update
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="d-flex justify-content-center py-3">
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php
                $qs = http_build_query(['status'=>$filter_status,'method'=>$filter_method,'search'=>$search]);
                for ($i = 1; $i <= $totalPages; $i++):
                ?>
                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                    <a class="page-link rounded-3 mx-1" href="payments.php?<?php echo $qs; ?>&page=<?php echo $i; ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="updateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="font-family:'Outfit';">Update Payment Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body pt-3">
                    <input type="hidden" name="update_status" value="1">
                    <input type="hidden" name="payment_id" id="modal_payment_id">

                    <div class="mb-3 p-3 rounded-3" style="background:#f8f9fb;">
                        <div class="small text-muted mb-1">Customer</div>
                        <div class="fw-bold" id="modal_customer"></div>
                        <div class="small text-muted mt-1">Amount: <strong id="modal_amount"></strong></div>
                    </div>

                    <label class="form-label fw-semibold small">New Status</label>
                    <select name="new_status" id="modal_new_status" class="form-select rounded-3">
                        <option value="Pending">⏳ Pending</option>
                        <option value="Completed">✅ Completed</option>
                        <option value="Refunded">↩️ Refunded</option>
                    </select>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark rounded-3 px-4">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Populate modal with row data
document.querySelectorAll('[data-bs-target="#updateModal"]').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('modal_payment_id').value  = btn.dataset.id;
        document.getElementById('modal_customer').textContent = btn.dataset.customer;
        document.getElementById('modal_amount').textContent = '₹' + btn.dataset.amount;
        document.getElementById('modal_new_status').value  = btn.dataset.status;
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
