<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

$payments = [];
$query = "
    SELECT p.*, e.title as event_title, u.name as user_name, u.email as user_email
    FROM payments p
    JOIN events e ON p.event_id = e.event_id
    JOIN users u ON p.user_id = u.user_id
    ORDER BY p.created_at DESC
";
$result = $conn->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }
}
?>

<?php require_once '../includes/header.php'; ?>

<div class="dashboard-card p-0 overflow-hidden mt-2">
    <div class="p-4 border-bottom border-light d-flex justify-content-between align-items-center flex-wrap gap-3">
        <h5 class="fw-bold m-0">Payment Management</h5>

        <div class="d-flex gap-3 align-items-center flex-wrap">
            <div class="search-bar" style="width: 250px;">
                <i class="fa-solid fa-search" style="font-size: 0.85rem;"></i>
                <input type="text" id="paymentSearchInput" placeholder="Search payments..." style="background: var(--app-bg); box-shadow: none;">
            </div>
            <select id="statusFilterSelect" class="form-select rounded-pill border-0 text-muted shadow-sm bg-light ps-3" style="width: auto; font-size: 0.85rem;">
                <option value="all">All Status</option>
                <option value="completed">Completed</option>
                <option value="pending">Pending</option>
                <option value="failed">Failed</option>
            </select>
            <select id="pmtDateFilterSelect" class="form-select rounded-pill border-0 text-muted shadow-sm bg-light ps-3" style="width: auto; font-size: 0.85rem;">
                <option value="all">All Time</option>
                <option value="today">Today</option>
                <option value="this_week">This Week</option>
                <option value="this_month">This Month</option>
                <option value="last_month">Last Month</option>
                <option value="last_3_months">Last 3 Months</option>
                <option value="this_year">This Year</option>
            </select>
            <div style="width: 1px; height: 28px; background: var(--border-color);"></div>
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fw-semibold" style="font-size: 0.82rem; white-space: nowrap;">From:</span>
                <input type="date" id="pmtDateFrom" class="form-control form-control-sm rounded-pill border-0 shadow-sm bg-light text-muted px-3" style="font-size: 0.82rem; cursor: pointer; min-width: 130px;">
                <span class="text-muted fw-semibold" style="font-size: 0.82rem; white-space: nowrap;">To:</span>
                <input type="date" id="pmtDateTo" class="form-control form-control-sm rounded-pill border-0 shadow-sm bg-light text-muted px-3" style="font-size: 0.82rem; cursor: pointer; min-width: 130px;">
                <button id="pmtClearDate" class="btn btn-sm text-muted" style="background: transparent; border: none; padding: 2px 5px;" title="Clear date range"><i class="fa-solid fa-xmark"></i></button>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background-color: var(--card-alt-bg);">
                <tr>
                    <th class="ps-4 fw-semibold border-0 py-3">Invoice No <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0 py-3">Payer <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0 py-3">Event <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0 py-3">Amount <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0 py-3">Status <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0 py-3">Date <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="pe-4 text-end fw-semibold border-0 py-3">Action</th>
                </tr>
            </thead>
            <tbody id="paymentsTableBody">
                <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <div class="text-muted"><i class="fa-solid fa-file-invoice-dollar fa-2x mb-3"></i></div>
                            <h6 class="fw-bold">No payments found.</h6>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payments as $payment): ?>
                        <tr class="payment-row" data-status="<?= strtolower($payment['payment_status']) ?>" data-date="<?= date('Y-m-d', strtotime($payment['created_at'])) ?>">
                            <td class="ps-4">
                                <span class="text-muted fw-medium" style="font-size: 0.85rem;"><?= htmlspecialchars($payment['invoice_number'] ?? 'N/A') ?></span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3 fw-bold" style="width: 36px; height: 36px; background-color: var(--primary-light); color: var(--primary-color); font-size: 0.85rem; flex-shrink: 0;">
                                        <?= strtoupper(substr($payment['user_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-main"><?= htmlspecialchars($payment['user_name']) ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($payment['user_email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="text-main fw-medium" style="font-size: 0.9rem;"><?= htmlspecialchars($payment['event_title']) ?></span>
                            </td>
                            <td>
                                <span class="fw-bold" style="color: var(--primary-color);">$<?= number_format($payment['amount'], 2) ?></span>
                            </td>
                            <td>
                                <?php if ($payment['payment_status'] === 'completed'): ?>
                                    <span class="status-pill status-confirmed">Completed</span>
                                <?php elseif ($payment['payment_status'] === 'failed'): ?>
                                    <span class="status-pill status-cancelled">Failed</span>
                                <?php else: ?>
                                    <span class="status-pill status-pending">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="text-main" style="font-size: 0.9rem;"><?= date('M d, Y', strtotime($payment['created_at'])) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= date('h:i A', strtotime($payment['created_at'])) ?></div>
                            </td>
                            <td class="pe-4 text-end">
                                <a href="../user/invoice.php?id=<?= $payment['payment_id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3" title="View Invoice" target="_blank">
                                    <i class="fa-solid fa-file-invoice me-1"></i> Invoice
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="../assets/js/manage_payments.js"></script>

<?php require_once '../includes/footer.php'; ?>
