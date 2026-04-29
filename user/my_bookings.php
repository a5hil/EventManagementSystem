<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $reg_id = $_GET['cancel'];
    $stmt = $conn->prepare("SELECT status FROM registrations WHERE reg_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $reg_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($res->num_rows === 1) {
        $row = $res->fetch_assoc();
        if ($row['status'] === 'confirmed') {
            $update_stmt = $conn->prepare("UPDATE registrations SET status = 'cancelled' WHERE reg_id = ?");
            $update_stmt->bind_param("i", $reg_id);
            if ($update_stmt->execute()) {
                $success = "Booking cancelled successfully.";
            } else {
                $error = "Failed to cancel booking.";
            }
            $update_stmt->close();
        }
    }
    $stmt->close();
}

$filter = $_GET['tab'] ?? 'all';
$filter_sql = "";
if ($filter === 'confirmed') $filter_sql = " AND r.status = 'confirmed'";
if ($filter === 'cancelled') $filter_sql = " AND r.status = 'cancelled'";

$bookings = [];
$query = "
    SELECT r.reg_id, r.registration_date, r.status, e.event_id, e.title, e.date, e.time, e.location, e.price, p.payment_id
    FROM registrations r
    JOIN events e ON r.event_id = e.event_id
    LEFT JOIN payments p ON r.user_id = p.user_id AND r.event_id = p.event_id AND p.payment_status = 'completed'
    WHERE r.user_id = ?" . $filter_sql . "
    ORDER BY e.date ASC, e.time ASC
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }
}
$stmt->close();
?>

<?php require_once '../includes/header.php'; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-4" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i><?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-4" role="alert">
        <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="dashboard-card p-0 overflow-hidden mt-2">
    <div class="p-4 border-bottom border-light d-flex justify-content-between align-items-center flex-wrap gap-3">
        <ul class="nav nav-pills nav-pills-custom">
            <li class="nav-item">
                <a class="nav-link <?= $filter === 'all' ? 'active' : '' ?>" href="my_bookings.php?tab=all">All</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $filter === 'confirmed' ? 'active' : '' ?>" href="my_bookings.php?tab=confirmed">Confirmed</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $filter === 'cancelled' ? 'active' : '' ?>" href="my_bookings.php?tab=cancelled">Cancelled</a>
            </li>
        </ul>
        
        <div class="d-flex gap-3 align-items-center flex-wrap">
            <div class="search-bar" style="width: 250px;">
                <i class="fa-solid fa-search" style="font-size: 0.85rem;"></i>
                <input type="text" id="regSearchInput" placeholder="Search event or location..." style="background: var(--app-bg); box-shadow: none;">
            </div>

            <select id="dateFilterSelect" class="form-select rounded-pill border-0 text-muted shadow-sm bg-light ps-3" style="width: auto; font-size: 0.85rem;">
                <option value="all">All Time</option>
                <option value="upcoming">Upcoming Events</option>
                <option value="past">Past Events</option>
                <option value="today">Today</option>
                <option value="this_week">This Week</option>
                <option value="this_month">This Month</option>
                <option value="next_month">Next Month</option>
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
                    <th class="ps-4 fw-semibold border-0">Booking ID <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0">Event Date <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0">Event Name <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0">Location <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0">Status <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="fw-semibold border-0">Payment <i class="fa-solid fa-sort ms-1"></i></th>
                    <th class="pe-4 text-end fw-semibold border-0">Action</th>
                </tr>
            </thead>
            <tbody id="regsTableBody">
                <?php if (empty($bookings)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <div class="text-muted"><i class="fa-solid fa-folder-open fa-2x mb-3"></i></div>
                            <h6 class="fw-bold">No bookings found in this category.</h6>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($bookings as $booking): ?>
                        <tr class="reg-row" data-date="<?= date('Y-m-d', strtotime($booking['date'])) ?>">
                            <td class="ps-4">
                                <span class="text-muted fw-medium" style="font-size: 0.85rem;">#BKG<?= str_pad($booking['reg_id'], 5, '0', STR_PAD_LEFT) ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold text-main"><?= date('Y/m/d', strtotime($booking['date'])) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= date('h:i A', strtotime($booking['time'])) ?></div>
                            </td>
                            <td>
                                <div class="fw-bold text-main"><?= htmlspecialchars($booking['title']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <?= $booking['price'] > 0 ? '$' . number_format($booking['price'], 2) : 'Free' ?>
                                </div>
                            </td>
                            <td>
                                <div class="text-main fw-medium"><?= htmlspecialchars($booking['location']) ?></div>
                            </td>
                            <td>
                                <?php if ($booking['status'] === 'confirmed'): ?>
                                    <span class="status-pill status-confirmed">Confirmed</span>
                                <?php else: ?>
                                    <span class="status-pill status-cancelled">Cancelled</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($booking['payment_id']): ?>
                                    <a href="invoice.php?id=<?= $booking['payment_id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3" target="_blank">
                                        <i class="fa-solid fa-file-invoice me-1"></i> Invoice
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size: 0.85rem;">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td class="pe-4 text-end">
                                <?php if ($booking['status'] === 'confirmed' && strtotime($booking['date']) >= strtotime(date('Y-m-d'))): ?>
                                    <a href="my_bookings.php?cancel=<?= $booking['reg_id'] ?>&tab=<?= $filter ?>" class="text-danger fw-semibold text-decoration-none" style="font-size: 0.85rem;" onclick="return confirm('Cancel this booking?')">Cancel</a>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size: 0.85rem;">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="../assets/js/my_bookings.js"></script>

<?php require_once '../includes/footer.php'; ?>
