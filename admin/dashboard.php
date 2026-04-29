<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

$stats = ['users' => 0, 'events' => 0, 'bookings' => 0];

$stats['users'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count'];
$stats['events'] = $conn->query("SELECT COUNT(*) as count FROM events")->fetch_assoc()['count'];
$stats['bookings'] = $conn->query("SELECT COUNT(*) as count FROM registrations WHERE status = 'confirmed'")->fetch_assoc()['count'];

$ticket_stats = [];
$cap_res = $conn->query("SELECT SUM(capacity) as total FROM events");
$total_capacity = $cap_res->fetch_assoc()['total'] ?? 0;

$ticket_stats['booked'] = $stats['bookings'];
$ticket_stats['cancelled'] = $conn->query("SELECT COUNT(*) as count FROM registrations WHERE status = 'cancelled'")->fetch_assoc()['count'];
$ticket_stats['available'] = max(0, $total_capacity - $ticket_stats['booked'] - $ticket_stats['cancelled']);
$ticket_stats['total'] = $total_capacity;

$donut_total = $ticket_stats['booked'] + $ticket_stats['cancelled'] + $ticket_stats['available'];
$donut_total = $donut_total > 0 ? $donut_total : 1;

$percent_booked = round(($ticket_stats['booked'] / $donut_total) * 100);
$percent_cancelled = round(($ticket_stats['cancelled'] / $donut_total) * 100);
$percent_available = round(($ticket_stats['available'] / $donut_total) * 100);

$popular_events = [];
$pop_query = "
    SELECT e.title, COUNT(r.reg_id) as booked, e.capacity
    FROM events e
    LEFT JOIN registrations r ON e.event_id = r.event_id AND r.status = 'confirmed'
    GROUP BY e.event_id
    ORDER BY booked DESC
    LIMIT 3
";
$pop_res = $conn->query($pop_query);
if ($pop_res) {
    while ($row = $pop_res->fetch_assoc()) {
        $popular_events[] = $row;
    }
}

$calendar_events = [];
$up_query = "SELECT * FROM events ORDER BY date ASC, time ASC";
$up_res = $conn->query($up_query);
if ($up_res) {
    while ($row = $up_res->fetch_assoc()) {
        $calendar_events[] = $row;
    }
}
$calendar_events_json = json_encode($calendar_events);

$upcoming_highlight = null;
foreach ($calendar_events as $ev) {
    if ($ev['date'] >= date('Y-m-d')) {
        $upcoming_highlight = $ev;
        break;
    }
}

$all_events = [];
$all_res = $conn->query("SELECT * FROM events ORDER BY date DESC LIMIT 3");
if ($all_res) {
    while ($row = $all_res->fetch_assoc()) {
        $all_events[] = $row;
    }
}

$activity_labels = [];
$activity_data = [];
$activity_query = "
    SELECT MONTH(registration_date) as month, COUNT(*) as count 
    FROM registrations 
    WHERE status = 'confirmed' AND YEAR(registration_date) = YEAR(CURDATE())
    GROUP BY MONTH(registration_date)
    ORDER BY MONTH(registration_date)
";
$activity_res = $conn->query($activity_query);
$months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'];
$activity_map = array_fill_keys(range(1, 12), 0);

if ($activity_res) {
    while ($row = $activity_res->fetch_assoc()) {
        $activity_map[(int)$row['month']] = (int)$row['count'];
    }
}

foreach ($activity_map as $month_num => $count) {
    $activity_labels[] = $months[$month_num];
    $activity_data[] = $count;
}
$activity_labels_json = json_encode($activity_labels);
$activity_data_json = json_encode($activity_data);
?>

<?php require_once '../includes/header.php'; ?>

<div class="row g-4 mb-4">
    <div class="col-lg-9">

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-widget">
                    <div class="stat-icon" style="background-color: var(--primary-color);"><i class="fa-solid fa-calendar-day"></i></div>
                    <div class="stat-info">
                        <p>Upcoming Events</p>
                        <h3><?= htmlspecialchars($stats['events']) ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-widget">
                    <div class="stat-icon" style="background-color: var(--primary-color);"><i class="fa-solid fa-clipboard-check"></i></div>
                    <div class="stat-info">
                        <p>Total Bookings</p>
                        <h3><?= htmlspecialchars($stats['bookings']) ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-widget">
                    <div class="stat-icon" style="background-color: var(--primary-color);"><i class="fa-solid fa-ticket"></i></div>
                    <div class="stat-info">
                        <p>Tickets Sold</p>
                        <h3><?= number_format($ticket_stats['booked']) ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-5">
                <div class="dashboard-card d-flex flex-column h-100 p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold m-0">Ticket Sales</h5>
                        <select class="form-select border-0 bg-light text-muted fw-semibold rounded-pill py-1 ps-3 shadow-none" style="width: auto; font-size: 0.8rem;">
                            <option>This Week</option>
                        </select>
                    </div>

                    <div class="chart-container d-flex justify-content-center align-items-center position-relative mb-4" style="height: 220px;">
                        <canvas id="ticketSalesChart"></canvas>
                        <div class="position-absolute text-center" style="top: 50%; left: 50%; transform: translate(-50%, -45%); pointer-events: none;">
                            <p class="text-muted mb-0" style="font-size: 0.8rem;">Total Ticket</p>
                            <h3 class="fw-bold text-main m-0" style="font-size: 1.8rem;"><?= number_format($ticket_stats['total']) ?></h3>
                        </div>
                    </div>

                    <div class="mt-auto">
                        <div class="d-flex align-items-center mb-3">
                            <div style="width: 6px; height: 35px; background-color: var(--primary-color); border-radius: 4px; margin-right: 12px;"></div>
                            <div class="flex-grow-1">
                                <p class="text-muted m-0" style="font-size: 0.8rem;">Booked</p>
                                <h5 class="fw-bold m-0 text-main"><?= number_format($ticket_stats['booked']) ?></h5>
                            </div>
                            <div class="fw-bold px-3 py-2 rounded-3" style="background: var(--app-bg); font-size: 0.85rem; color: var(--text-main);"><?= $percent_booked ?>%</div>
                        </div>

                        <div class="d-flex align-items-center mb-3">
                            <div style="width: 6px; height: 35px; background-color: var(--chart-dark); border-radius: 4px; margin-right: 12px;"></div>
                            <div class="flex-grow-1">
                                <p class="text-muted m-0" style="font-size: 0.8rem;">Cancelled</p>
                                <h5 class="fw-bold m-0 text-main"><?= number_format($ticket_stats['cancelled']) ?></h5>
                            </div>
                            <div class="fw-bold px-3 py-2 rounded-3" style="background: var(--app-bg); font-size: 0.85rem; color: var(--text-main);"><?= $percent_cancelled ?>%</div>
                        </div>

                        <div class="d-flex align-items-center">
                            <div style="width: 6px; height: 35px; background-color: var(--chart-light); border-radius: 4px; margin-right: 12px;"></div>
                            <div class="flex-grow-1">
                                <p class="text-muted m-0" style="font-size: 0.8rem;">Available</p>
                                <h5 class="fw-bold m-0   text-main"><?= number_format($ticket_stats['available']) ?></h5>
                            </div>
                            <div class="fw-bold px-3 py-2 rounded-3" style="background: var(--app-bg); font-size: 0.85rem; color: var(--text-main);"><?= $percent_available ?>%</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-7 d-flex flex-column gap-4">
                <div class="dashboard-card p-4">
                    <h5 class="fw-bold mb-4">Sales Revenue</h5>
                    <div class="chart-container" style="height: 180px;">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <div class="dashboard-card p-4 flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold m-0 text-main">Popular Events</h5>
                    </div>

                    <?php $index = 0;
                    foreach ($popular_events as $pe): ?>
                        <?php
                        $percent = $pe['capacity'] > 0 ? round(($pe['booked'] / $pe['capacity']) * 100) : 0;

                        $bg_style = '';
                        $text_color = '';
                        if ($index % 3 == 0) {
                            $bg_style = 'background-color: var(--card-bg) !important;';
                            $text_color = 'text-main';
                        } elseif ($index % 3 == 1) {
                            $bg_style = 'background-color: var(--primary-color) !important;';
                            $text_color = 'text-white';
                        } else {
                            $bg_style = 'background-color: var(--chart-dark) !important;';
                            $text_color = 'text-white';
                        }
                        ?>
                        <div class="d-flex align-items-center mb-3">
                            <div class="text-muted fw-semibold text-truncate pe-3" style="width: 140px; font-size: 0.95rem;">
                                <?= htmlspecialchars($pe['title']) ?>
                            </div>
                            <div class="flex-grow-1 d-flex align-items-center rounded-3" style="height: 40px; background-color: var(--status-pending-bg); padding-right: 16px;">
                                <div class="d-flex align-items-center px-3 h-100 rounded-3 shadow-sm <?= $text_color ?>" style="width: <?= $percent ?>%; min-width: 48px; <?= $bg_style ?> transition: width 0.5s ease;">
                                    <span class="fw-bold" style="font-size: 0.85rem;"><?= $percent ?>%</span>
                                </div>
                                <div class="ps-3 fw-bold text-main flex-shrink-0" style="font-size: 0.85rem;">
                                    <?= number_format($pe['booked']) ?> <span class="text-muted fw-normal" style="font-size: 0.8rem;">Seat Booked</span>
                                </div>
                            </div>
                        </div>
                    <?php $index++;
                    endforeach; ?>
                </div>
            </div>
        </div>

        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold m-0">All Events</h5>
                <a href="manage_events.php" class="text-decoration-none fw-semibold" style="color: var(--primary-color);">View All Event</a>
            </div>
            <div class="row g-3">
                <?php foreach ($all_events as $event): ?>
                    <div class="col-md-4">
                        <div class="bg-white border overflow-hidden d-flex flex-column h-100 shadow-sm" style="border-radius: 16px;">
                            <div class="position-relative">
                                <?php if ($event['image_path']): ?>
                                    <img src="..<?= htmlspecialchars($event['image_path']) ?>" class="w-100" style="height: 150px; object-fit: cover;" alt="Event">
                                <?php else: ?>
                                    <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?ixlib=rb-4.0.3&w=400&q=80" class="w-100" style="height: 150px; object-fit: cover;" alt="Event">
                                <?php endif; ?>
                                <span class="position-absolute bg-white text-main fw-bold px-3 py-1 rounded-pill shadow-sm" style="top: 12px; left: 12px; font-size: 0.7rem;">Event</span>
                            </div>
                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <h6 class="fw-bold text-main mb-1" style="font-size: 0.95rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.4;">
                                    <?= htmlspecialchars($event['title']) ?>
                                </h6>
                                <p class="text-muted mb-4" style="font-size: 0.8rem;"><?= htmlspecialchars($event['location']) ?></p>

                                <div class="d-flex justify-content-between align-items-center mt-auto pt-2">
                                    <div class="text-muted" style="font-size: 0.8rem;">
                                        <i class="fa-regular fa-calendar me-2"></i><?= date('M d, Y', strtotime($event['date'])) ?>
                                    </div>
                                    <span class="fw-bold" style="color: var(--primary-color);">Free</span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div>

    <div class="col-lg-3">
        <div class="dashboard-card mb-4 p-4" id="upcomingHighlightCard">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold m-0 text-main">Upcoming Event</h5>
            </div>

            <div id="upcomingEventContent">
                <?php if ($upcoming_highlight): ?>
                    <div class="rounded-4 overflow-hidden" style="border: 1px solid var(--primary-color);">
                        <div class="position-relative">
                            <?php if ($upcoming_highlight['image_path']): ?>
                                <img src="..<?= htmlspecialchars($upcoming_highlight['image_path']) ?>" class="w-100" style="height: 180px; object-fit: cover;" alt="Event">
                            <?php else: ?>
                                <img src="https://images.unsplash.com/photo-1514525253161-7a46d19cd819?ixlib=rb-4.0.3&w=800&q=80" class="w-100" style="height: 180px; object-fit: cover;" alt="Event">
                            <?php endif; ?>
                            <span class="position-absolute bg-white text-main fw-bold px-3 py-1 rounded-pill shadow-sm" style="top: 16px; left: 16px; font-size: 0.75rem;">Featured</span>
                        </div>

                        <div class="p-4" style="background-color: var(--widget-bg);">
                            <h5 class="fw-bold text-main mb-1" style="font-size: 1.15rem;"><?= htmlspecialchars($upcoming_highlight['title']) ?></h5>
                            <p class="text-muted mb-3" style="font-size: 0.85rem;"><?= htmlspecialchars($upcoming_highlight['location']) ?></p>

                            <p class="text-muted mb-4" style="font-size: 0.85rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.5;">
                                <?= htmlspecialchars(strip_tags($upcoming_highlight['description'])) ?>
                            </p>

                            <div class="d-flex justify-content-between align-items-end pt-2">
                                <div class="d-flex align-items-start">
                                    <i class="fa-regular fa-calendar text-main mt-1 me-3" style="font-size: 1.1rem;"></i>
                                    <div>
                                        <div class="fw-bold text-main" style="font-size: 0.9rem;"><?= date('M d, Y', strtotime($upcoming_highlight['date'])) ?></div>
                                        <div class="text-muted" style="font-size: 0.8rem;"><?= date('h:i A', strtotime($upcoming_highlight['time'])) ?></div>
                                    </div>
                                </div>
                                <a href="manage_events.php?edit=<?= $upcoming_highlight['event_id'] ?>" class="btn btn-primary btn-sm rounded-pill px-4 py-2 fw-semibold">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="p-4 text-center border rounded-4 bg-light mt-3">
                        <i class="fa-regular fa-calendar-xmark fa-3x text-muted mb-3"></i>
                        <h6 class="fw-bold text-main">No upcoming events</h6>
                        <p class="text-muted m-0" style="font-size: 0.85rem;">Check back later or schedule a new event.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mt-4 pt-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold m-0 text-main" id="calendarMonthYear">Month Year</h5>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-light rounded-circle shadow-sm d-flex align-items-center justify-content-center" id="prevMonthBtn" style="width: 32px; height: 32px;"><i class="fa-solid fa-chevron-left" style="font-size: 0.8rem;"></i></button>
                        <button class="btn btn-sm btn-light rounded-circle shadow-sm d-flex align-items-center justify-content-center" id="nextMonthBtn" style="width: 32px; height: 32px;"><i class="fa-solid fa-chevron-right" style="font-size: 0.8rem;"></i></button>
                    </div>
                </div>

                <div class="calendar-wrapper">
                    <div class="calendar-days-header mb-2 text-muted">
                        <span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span>
                    </div>
                    <div class="calendar-grid" id="calendarGrid">
                    </div>
                </div>

                <div id="calendarEventList" class="mt-4 d-flex flex-column gap-3">
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.dashboardData = {
        ticketStats: {
            booked: <?= (int)$ticket_stats['booked'] ?>,
            cancelled: <?= (int)$ticket_stats['cancelled'] ?>,
            available: <?= (int)$ticket_stats['available'] ?>,
            total: <?= (int)$ticket_stats['total'] ?>
        },
        activityLabels: <?= $activity_labels_json ?>,
        activityData: <?= $activity_data_json ?>,
        allEvents: <?= $calendar_events_json ?>
    };
</script>
<script src="../assets/js/admin_dashboard.js"></script>

<?php require_once '../includes/footer.php'; ?>