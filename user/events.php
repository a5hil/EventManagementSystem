<?php
session_start();
require_once '../config/db.php';

$events = [];
$query = "
    SELECT e.*, 
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.event_id AND r.status = 'confirmed') as booked_count
    FROM events e 
    WHERE e.date >= CURDATE() 
    ORDER BY e.date ASC, e.time ASC
";
$result = $conn->query($query);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}

$user_bookings = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT event_id FROM registrations WHERE user_id = ? AND status = 'confirmed'");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $user_bookings[] = $row['event_id'];
    }
    $stmt->close();
}
?>

<?php require_once '../includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div class="search-bar" style="width: 400px; max-width: 100%;">
        <i class="fa-solid fa-search"></i>
        <input type="text" id="eventSearch" placeholder="Search events...">
    </div>
    <div class="d-flex gap-3">
        <select id="priceFilter" class="form-select rounded-pill border-0 shadow-sm ps-3" style="width: auto; font-size: 0.85rem;">
            <option value="all">All Prices</option>
            <option value="free">Free</option>
            <option value="paid">Paid</option>
        </select>
        <select id="dateFilter" class="form-select rounded-pill border-0 shadow-sm ps-3" style="width: auto; font-size: 0.85rem;">
            <option value="all">Any Date</option>
            <option value="today">Today</option>
            <option value="this_week">This Week</option>
            <option value="this_month">This Month</option>
            <option value="next_month">Next Month</option>
        </select>
    </div>
</div>

<div class="row g-4" id="eventsContainer">
    <?php if (empty($events)): ?>
        <div class="col-12 text-center py-5">
            <div class="text-muted"><i class="fa-regular fa-folder-open fa-4x mb-3"></i></div>
            <h4 class="fw-bold text-main">No upcoming events found</h4>
            <p class="text-muted">Check back later for new experiences.</p>
        </div>
    <?php else: ?>
        <?php foreach ($events as $event): ?>
            <?php 
                $available_seats = $event['capacity'] - $event['booked_count'];
                $is_full = $available_seats <= 0;
                $is_booked = in_array($event['event_id'], $user_bookings);
            ?>
            <div class="col-md-6 col-lg-4 col-xl-3 event-item"
                 data-price="<?= $event['price'] > 0 ? 'paid' : 'free' ?>"
                 data-date="<?= date('Y-m-d', strtotime($event['date'])) ?>">
                <div class="event-item-card h-100">
                    <div class="event-img-wrapper">
                        <?php if($event['image_path']): ?>
                            <img src="..<?= htmlspecialchars($event['image_path']) ?>" class="card-img-top" alt="Event">
                        <?php else: ?>
                            <img src="https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?ixlib=rb-4.0.3&w=600&q=80" class="card-img-top" alt="Event">
                        <?php endif; ?>
                        
                        <span class="category-badge">Featured</span>
                        
                        <?php if ($is_booked): ?>
                            <span class="badge bg-success position-absolute" style="top: 28px; right: 28px; padding: 6px 12px; border-radius: 20px;">Booked</span>
                        <?php elseif ($is_full): ?>
                            <span class="badge bg-danger position-absolute" style="top: 28px; right: 28px; padding: 6px 12px; border-radius: 20px;">Sold Out</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($event['title']) ?></h5>
                        <p class="event-location"><i class="fa-solid fa-location-dot me-2"></i><?= htmlspecialchars($event['location']) ?></p>
                        
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <i class="fa-solid fa-users text-muted me-1"></i>
                                <span class="text-muted text-sm fw-medium"><?= $available_seats ?> seats left</span>
                            </div>
                            <div class="fw-bold" style="color: var(--primary-color);">
                                <?= $event['price'] > 0 ? '$' . number_format($event['price'], 2) : 'Free' ?>
                            </div>
                        </div>
                        
                        <div class="event-footer mt-auto pt-3 border-top">
                            <div class="event-date-pill">
                                <i class="fa-regular fa-calendar-days text-primary"></i> <?= date('M d', strtotime($event['date'])) ?>
                            </div>
                            
                            <?php if (!isset($_SESSION['user_id'])): ?>
                                <a href="../auth/login.php" class="btn btn-primary btn-sm rounded-pill px-4">Book</a>
                            <?php elseif ($_SESSION['role'] === 'admin'): ?>
                                <a href="../admin/manage_events.php?edit=<?= $event['event_id'] ?>" class="btn btn-outline-primary btn-sm rounded-pill px-4">Edit</a>
                            <?php elseif ($is_booked): ?>
                                <button class="btn btn-success btn-sm rounded-pill px-4" disabled>✓</button>
                            <?php elseif ($is_full): ?>
                                <button class="btn btn-secondary btn-sm rounded-pill px-4" disabled>Full</button>
                            <?php else: ?>
                                <a href="book_event.php?id=<?= $event['event_id'] ?>" class="btn btn-primary btn-sm rounded-pill px-4">Book</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script src="../assets/js/user_events.js"></script>

<?php require_once '../includes/footer.php'; ?>
