<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: events.php");
    exit();
}

$event_id = $_GET['id'];
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

$stmt = $conn->prepare("SELECT * FROM events WHERE event_id = ?");
$stmt->bind_param("i", $event_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: events.php");
    exit();
}
$event = $result->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("SELECT status FROM registrations WHERE user_id = ? AND event_id = ?");
$stmt->bind_param("ii", $user_id, $event_id);
$stmt->execute();
$res = $stmt->get_result();
$existing_reg = $res->fetch_assoc();
$stmt->close();

if ($existing_reg && $existing_reg['status'] === 'confirmed') {
    $error = "You are already registered for this event.";
} else {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM registrations WHERE event_id = ? AND status = 'confirmed'");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $booked_count = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();

    if ($booked_count >= $event['capacity']) {
        $error = "Sorry, this event is already full.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    if ($event['price'] > 0) {
        $_SESSION['pending_booking_event_id'] = $event_id;
        header("Location: payment.php");
        exit();
    }

    if ($existing_reg && $existing_reg['status'] === 'cancelled') {
        $stmt = $conn->prepare("UPDATE registrations SET status = 'confirmed', registration_date = CURRENT_TIMESTAMP WHERE user_id = ? AND event_id = ?");
        $stmt->bind_param("ii", $user_id, $event_id);
    } else {
        $stmt = $conn->prepare("INSERT INTO registrations (user_id, event_id, status) VALUES (?, ?, 'confirmed')");
        $stmt->bind_param("ii", $user_id, $event_id);
    }
    
    if ($stmt->execute()) {
        $success = "Successfully registered for the event!";
    } else {
        $error = "Failed to process booking. Please try again.";
    }
    $stmt->close();
}
?>

<?php require_once '../includes/header.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="dashboard-card overflow-hidden p-0 border-0">
                <?php if ($event['image_path']): ?>
                    <img src="..<?= htmlspecialchars($event['image_path']) ?>" class="card-img-top" alt="Event Image" style="height: 300px; width: 100%; object-fit: cover;">
                <?php else: ?>
                    <div class="bg-dark text-white d-flex align-items-center justify-content-center" style="height: 200px;">
                        <i class="fa-regular fa-image fa-3x text-muted"></i>
                    </div>
                <?php endif; ?>
                
                <div class="card-body p-4 p-md-5">
                    <h2 class="fw-bold mb-4"><?= htmlspecialchars($event['title']) ?></h2>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <h4 class="alert-heading"><i class="fa-solid fa-circle-check me-2"></i>Booking Confirmed!</h4>
                            <p><?= htmlspecialchars($success) ?></p>
                            <hr>
                            <a href="my_bookings.php" class="btn btn-success mt-2">View My Bookings</a>
                            <a href="events.php" class="btn btn-outline-secondary mt-2 ms-2">Browse More Events</a>
                        </div>
                    <?php else: ?>
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2"><i class="fa-regular fa-calendar text-primary me-2"></i> <strong>Date:</strong> <?= date('F d, Y', strtotime($event['date'])) ?></li>
                                    <li class="mb-2"><i class="fa-regular fa-clock text-primary me-2"></i> <strong>Time:</strong> <?= date('h:i A', strtotime($event['time'])) ?></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2"><i class="fa-solid fa-location-dot text-primary me-2"></i> <strong>Location:</strong> <?= htmlspecialchars($event['location']) ?></li>
                                    <?php if(isset($booked_count)): ?>
                                    <li class="mb-2"><i class="fa-solid fa-users text-primary me-2"></i> <strong>Availability:</strong> <?= $event['capacity'] - $booked_count ?> seats left</li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h5 class="fw-bold">About this Event</h5>
                            <p class="text-muted"><?= nl2br(htmlspecialchars($event['description'])) ?></p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger mb-4">
                                <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
                            </div>
                            <a href="events.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back to Events</a>
                        <?php else: ?>
                            <form method="POST" action="">
                                <div class="bg-light p-4 rounded mb-4">
                                    <h5 class="mb-3">Booking Summary</h5>
                                    <p class="mb-1"><strong>Attendee:</strong> <?= htmlspecialchars($_SESSION['name']) ?></p>
                                    <p class="mb-1"><strong>Event:</strong> <?= htmlspecialchars($event['title']) ?></p>
                                    <p class="mb-0"><strong>Price:</strong> <span class="fw-bold" style="color: var(--primary-color);"><?= $event['price'] > 0 ? '$' . number_format($event['price'], 2) : 'Free' ?></span></p>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="events.php" class="btn btn-outline-secondary btn-lg px-4">Cancel</a>
                                    <button type="submit" class="btn btn-primary btn-lg px-5">
                                        <?= $event['price'] > 0 ? 'Proceed to Payment' : 'Confirm Booking' ?>
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
