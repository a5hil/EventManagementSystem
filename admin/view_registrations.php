<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

$filter = $_GET['tab'] ?? 'all';
$filter_sql = "";
if ($filter === 'confirmed') $filter_sql = " WHERE r.status = 'confirmed'";
if ($filter === 'cancelled') $filter_sql = " WHERE r.status = 'cancelled'";

$registrations = [];
$query = "
    SELECT r.reg_id, u.name as user_name, u.email,
           e.title as event_title, e.date as event_date, e.price as event_price,
           r.registration_date, r.status,
           p.payment_id, p.invoice_number, p.amount as paid_amount, p.payment_status
    FROM registrations r
    JOIN users u ON r.user_id = u.user_id
    JOIN events e ON r.event_id = e.event_id
    LEFT JOIN payments p ON r.user_id = p.user_id AND r.event_id = p.event_id AND p.payment_status = 'completed'
    " . $filter_sql . "
    ORDER BY r.registration_date DESC
";
$result = $conn->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $registrations[] = $row;
    }
}
?>

<?php require_once '../includes/header.php'; ?>

<div class="dashboard-card p-0 overflow-hidden mt-2">
    <div class="p-4 border-bottom border-light d-flex justify-content-between align-items-center flex-wrap gap-3">
        <ul class="nav nav-pills nav-pills-custom">
            <li class="nav-item">
                <a class="nav-link <?= $filter === 'all' ? 'active' : '' ?>" href="view_registrations.php?tab=all">All</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $filter === 'confirmed' ? 'active' : '' ?>" href="view_registrations.php?tab=confirmed">Confirmed</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $filter === 'cancelled' ? 'active' : '' ?>" href="view_registrations.php?tab=cancelled">Cancelled</a>
            </li>
        </ul>

        <div class="d-flex gap-3 align-items-center flex-wrap">
            <div class="search-bar" style="width: 250px;">
                <i class="fa-solid fa-search" style="font-size: 0.85rem;"></i>
                <input type="text" id="regSearchInput" placeholder="Search name or event..." style="background: var(--app-bg); box-shadow: none;">
            </div>

            <select id="dateFilterSelect" class="form-select rounded-pill border-0 text-muted shadow-sm bg-light ps-3" style="width: auto; font-size: 0.85rem;">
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
                <input type="date" id="dateFrom"
                       class="form-control form-control-sm rounded-pill border-0 shadow-sm bg-light text-muted px-3"
                       style="font-size: 0.82rem; cursor: pointer; min-width: 135px;">
                <span class="text-muted fw-semibold" style="font-size: 0.82rem; white-space: nowrap;">To:</span>
                <input type="date" id="dateTo"
                       class="form-control form-control-sm rounded-pill border-0 shadow-sm bg-light text-muted px-3"
                       style="font-size: 0.82rem; cursor: pointer; min-width: 135px;">
                <button id="clearDateRange" class="btn btn-sm text-muted" style="background: transparent; border: none; padding: 2px 5px;" title="Clear date range">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background-color: var(--card-alt-bg);">
                <tr>
                    <th class="ps-4 fw-semibold border-0 py-3">Booking ID <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0 py-3">Registered <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0 py-3">Attendee <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0 py-3">Event <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0 py-3">Booking Status <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0 py-3">Invoice No <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0 py-3">Amount Paid <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="pe-4 text-end fw-semibold border-0 py-3">Payment</th>
                </tr>
            </thead>
            <tbody id="regsTableBody">
                <?php if (empty($registrations)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5">
                            <div class="text-muted"><i class="fa-solid fa-folder-open fa-2x mb-3"></i></div>
                            <h6 class="fw-bold">No registrations found.</h6>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($registrations as $reg): ?>
                        <tr class="reg-row" data-date="<?= date('Y-m-d', strtotime($reg['registration_date'])) ?>">
                            <td class="ps-4">
                                <span class="text-muted fw-medium" style="font-size: 0.85rem;">#BKG<?= str_pad($reg['reg_id'], 5, '0', STR_PAD_LEFT) ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold text-main" style="font-size: 0.9rem;"><?= date('M d, Y', strtotime($reg['registration_date'])) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= date('h:i A', strtotime($reg['registration_date'])) ?></div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3 fw-bold" style="width: 36px; height: 36px; background-color: var(--primary-light); color: var(--primary-color); font-size: 0.85rem; flex-shrink: 0;">
                                        <?= strtoupper(substr($reg['user_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-main"><?= htmlspecialchars($reg['user_name']) ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($reg['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="text-main fw-medium" style="font-size: 0.9rem;"><?= htmlspecialchars($reg['event_title']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= date('M d, Y', strtotime($reg['event_date'])) ?></div>
                            </td>
                            <td>
                                <?php if ($reg['status'] === 'confirmed'): ?>
                                    <span class="status-pill status-confirmed">Confirmed</span>
                                <?php else: ?>
                                    <span class="status-pill status-cancelled">Cancelled</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($reg['invoice_number']): ?>
                                    <span class="fw-medium text-main" style="font-size: 0.85rem;"><?= htmlspecialchars($reg['invoice_number']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size: 0.85rem;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($reg['paid_amount'] !== null): ?>
                                    <span class="fw-bold" style="color: var(--primary-color);">$<?= number_format($reg['paid_amount'], 2) ?></span>
                                <?php elseif ($reg['event_price'] == 0): ?>
                                    <span class="status-pill status-pending" style="font-size: 0.75rem;">Free</span>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size: 0.85rem;">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="pe-4 text-end">
                                <?php if ($reg['payment_id']): ?>
                                    <a href="../user/invoice.php?id=<?= $reg['payment_id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3" target="_blank">
                                        <i class="fa-solid fa-file-invoice me-1"></i> Invoice
                                    </a>
                                <?php elseif ($reg['event_price'] == 0): ?>
                                    <span class="text-muted" style="font-size: 0.85rem;">N/A</span>
                                <?php else: ?>
                                    <span class="status-pill status-cancelled" style="font-size: 0.75rem;">Unpaid</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="../assets/js/view_registrations.js"></script>

<?php require_once '../includes/footer.php'; ?>
