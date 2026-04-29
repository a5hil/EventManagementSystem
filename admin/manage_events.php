<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

$success = '';
$error = '';

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $event_id = $_GET['delete'];
    
    $stmt = $conn->prepare("SELECT image_path FROM events WHERE event_id = ?");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        if (!empty($row['image_path']) && file_exists(".." . $row['image_path'])) {
            unlink(".." . $row['image_path']);
        }
    }
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM events WHERE event_id = ?");
    $stmt->bind_param("i", $event_id);
    if ($stmt->execute()) {
        $success = "Event deleted successfully.";
    } else {
        $error = "Failed to delete event.";
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_id = $_POST['event_id'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $created_by = $_SESSION['user_id'];

    if (empty($title) || empty($date) || empty($time) || empty($location) || $capacity <= 0) {
        $error = "Please fill all required fields correctly.";
    } else {
        $image_path = null;
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $file_extension;
            $target_file = $upload_dir . $filename;
            
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array(strtolower($file_extension), $allowed_types)) {
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                    $image_path = '/uploads/' . $filename;
                } else {
                    $error = "Failed to upload image.";
                }
            } else {
                $error = "Invalid file type. Only JPG, PNG, and GIF are allowed.";
            }
        }

        if (empty($error)) {
            if (!empty($event_id)) {
                if ($image_path) {
                    $stmt = $conn->prepare("UPDATE events SET title=?, description=?, date=?, time=?, location=?, capacity=?, price=?, image_path=? WHERE event_id=?");
                    $stmt->bind_param("ssssssdsi", $title, $description, $date, $time, $location, $capacity, $price, $image_path, $event_id);
                } else {
                    $stmt = $conn->prepare("UPDATE events SET title=?, description=?, date=?, time=?, location=?, capacity=?, price=? WHERE event_id=?");
                    $stmt->bind_param("ssssssdi", $title, $description, $date, $time, $location, $capacity, $price, $event_id);
                }
                
                if ($stmt->execute()) {
                    $success = "Event updated successfully.";
                } else {
                    $error = "Failed to update event.";
                }
                $stmt->close();
            } else {
                $stmt = $conn->prepare("INSERT INTO events (title, description, date, time, location, capacity, price, image_path, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssssdsi", $title, $description, $date, $time, $location, $capacity, $price, $image_path, $created_by);
                
                if ($stmt->execute()) {
                    $success = "Event created successfully.";
                } else {
                    $error = "Failed to create event.";
                }
                $stmt->close();
            }
        }
    }
}

$events = [];
$result = $conn->query("SELECT * FROM events ORDER BY date DESC, time DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}

$edit_event = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM events WHERE event_id = ?");
    $stmt->bind_param("i", $_GET['edit']);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 1) {
        $edit_event = $res->fetch_assoc();
    }
    $stmt->close();
}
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

<div class="row g-4">
    <div class="col-lg-4 order-lg-2">
        <div class="dashboard-card sticky-lg-top" style="top: 100px;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold m-0"><?= $edit_event ? 'Edit Event' : 'Create New Event' ?></h5>
                <?php if ($edit_event): ?>
                    <a href="manage_events.php" class="btn btn-sm btn-light rounded-pill">Cancel Edit</a>
                <?php endif; ?>
            </div>
            
            <form method="POST" action="manage_events.php" enctype="multipart/form-data">
                <?php if ($edit_event): ?>
                    <input type="hidden" name="event_id" value="<?= $edit_event['event_id'] ?>">
                <?php endif; ?>
                
                <div class="mb-3">
                    <label class="form-label text-muted fw-semibold" style="font-size: 0.85rem;">Event Title *</label>
                    <input type="text" name="title" class="form-control rounded-3" required value="<?= htmlspecialchars($edit_event['title'] ?? '') ?>">
                </div>
                
                <div class="mb-3">
                    <label class="form-label text-muted fw-semibold" style="font-size: 0.85rem;">Description</label>
                    <textarea name="description" class="form-control rounded-3" rows="3"><?= htmlspecialchars($edit_event['description'] ?? '') ?></textarea>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted fw-semibold" style="font-size: 0.85rem;">Date *</label>
                        <input type="date" name="date" class="form-control rounded-3" required value="<?= htmlspecialchars($edit_event['date'] ?? '') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted fw-semibold" style="font-size: 0.85rem;">Time *</label>
                        <input type="time" name="time" class="form-control rounded-3" required value="<?= htmlspecialchars($edit_event['time'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label text-muted fw-semibold" style="font-size: 0.85rem;">Location *</label>
                    <input type="text" name="location" class="form-control rounded-3" required value="<?= htmlspecialchars($edit_event['location'] ?? '') ?>">
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted fw-semibold" style="font-size: 0.85rem;">Capacity (Max Attendees) *</label>
                        <input type="number" name="capacity" class="form-control rounded-3" required min="1" value="<?= htmlspecialchars($edit_event['capacity'] ?? '') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted fw-semibold" style="font-size: 0.85rem;">Price ($) *</label>
                        <input type="number" name="price" class="form-control rounded-3" required min="0" step="0.01" value="<?= htmlspecialchars($edit_event['price'] ?? '0.00') ?>">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="form-label text-muted fw-semibold" style="font-size: 0.85rem;">Event Image</label>
                    <input type="file" name="image" class="form-control rounded-3" accept="image/*">
                    <?php if ($edit_event && $edit_event['image_path']): ?>
                        <small class="text-muted d-block mt-2">Current image uploaded.</small>
                    <?php endif; ?>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 rounded-pill"><?= $edit_event ? 'Update Event' : 'Create Event' ?></button>
            </form>
        </div>
    </div>

    <div class="col-lg-8 order-lg-1">
        <div class="dashboard-card p-0 overflow-hidden">
            <div class="p-4 border-bottom border-light d-flex justify-content-between align-items-center flex-wrap gap-3">
                <h5 class="fw-bold m-0">All Events</h5>
                <div class="d-flex gap-3 align-items-center flex-wrap">
                    <div class="search-bar" style="width: 220px;">
                        <i class="fa-solid fa-search" style="font-size: 0.85rem;"></i>
                        <input type="text" id="eventSearchInput" placeholder="Search event..." style="background: var(--app-bg); box-shadow: none;">
                    </div>
                    <select id="evtDateFilterSelect" class="form-select rounded-pill border-0 text-muted shadow-sm bg-light ps-3" style="width: auto; font-size: 0.85rem;">
                        <option value="all">All Events</option>
                        <option value="upcoming" selected>Upcoming</option>
                        <option value="today">Today</option>
                        <option value="this_week">This Week</option>
                        <option value="this_month">This Month</option>
                        <option value="next_month">Next Month</option>
                        <option value="next_3_months">Next 3 Months</option>
                        <option value="past">Past Events</option>
                    </select>
                    <div style="width: 1px; height: 28px; background: var(--border-color);"></div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted fw-semibold" style="font-size: 0.82rem; white-space: nowrap;">From:</span>
                        <input type="date" id="evtDateFrom" class="form-control form-control-sm rounded-pill border-0 shadow-sm bg-light text-muted px-3" style="font-size: 0.82rem; cursor: pointer; min-width: 130px;">
                        <span class="text-muted fw-semibold" style="font-size: 0.82rem; white-space: nowrap;">To:</span>
                        <input type="date" id="evtDateTo" class="form-control form-control-sm rounded-pill border-0 shadow-sm bg-light text-muted px-3" style="font-size: 0.82rem; cursor: pointer; min-width: 130px;">
                        <button id="evtClearDate" class="btn btn-sm text-muted" style="background: transparent; border: none; padding: 2px 5px;" title="Clear date range"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--card-alt-bg);">
                        <tr>
                            <th class="ps-4 fw-semibold border-0">Event <i class="fa-solid fa-sort ms-1"></i></th>
                            <th class="fw-semibold border-0">Date <i class="fa-solid fa-sort ms-1"></i></th>
                            <th class="fw-semibold border-0">Capacity <i class="fa-solid fa-sort ms-1"></i></th>
                            <th class="fw-semibold border-0">Price <i class="fa-solid fa-sort ms-1"></i></th>
                            <th class="pe-4 text-end fw-semibold border-0">Action</th>
                        </tr>
                    </thead>
                    <tbody id="eventsTableBody">
                        <?php if (empty($events)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-5">
                                    <div class="text-muted"><i class="fa-solid fa-calendar-xmark fa-2x mb-3"></i></div>
                                    <h6 class="fw-bold">No events found.</h6>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($events as $event): ?>
                                <tr class="event-row" data-date="<?= date('Y-m-d', strtotime($event['date'])) ?>">
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <?php if ($event['image_path']): ?>
                                                <img src="..<?= htmlspecialchars($event['image_path']) ?>" class="rounded-3 me-3" style="width: 48px; height: 48px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="rounded-3 me-3 bg-light d-flex align-items-center justify-content-center text-muted" style="width: 48px; height: 48px;">
                                                    <i class="fa-solid fa-image"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-bold text-main"><?= htmlspecialchars($event['title']) ?></div>
                                                <div class="text-muted" style="font-size: 0.75rem;"><i class="fa-solid fa-location-dot me-1"></i><?= htmlspecialchars($event['location']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-main"><?= date('M d, Y', strtotime($event['date'])) ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;"><?= date('h:i A', strtotime($event['time'])) ?></div>
                                    </td>
                                    <td>
                                        <span class="status-pill status-pending"><?= htmlspecialchars($event['capacity']) ?> Seats</span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-main"><?= $event['price'] > 0 ? '$' . number_format($event['price'], 2) : 'Free' ?></div>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="manage_events.php?edit=<?= $event['event_id'] ?>" class="text-primary me-3 text-decoration-none" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                        <a href="manage_events.php?delete=<?= $event['event_id'] ?>" class="text-danger text-decoration-none" title="Delete" onclick="return confirm('Delete this event? All registrations will be lost.')"><i class="fa-solid fa-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/manage_events.js"></script>

<?php require_once '../includes/footer.php'; ?>
