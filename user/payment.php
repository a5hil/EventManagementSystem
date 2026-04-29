<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

if (!isset($_SESSION['pending_booking_event_id'])) {
    header("Location: events.php");
    exit();
}

$event_id = $_SESSION['pending_booking_event_id'];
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $card_name = $_POST['card_name'] ?? '';
    $card_number = $_POST['card_number'] ?? '';
    $expiry = $_POST['expiry'] ?? '';
    $cvv = $_POST['cvv'] ?? '';
    
    if (empty($card_name) || empty($card_number) || empty($expiry) || empty($cvv)) {
        $error = 'Please fill out all payment details.';
    } else {
        $invoice_number = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
        
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("SELECT status FROM registrations WHERE user_id = ? AND event_id = ?");
            $stmt->bind_param("ii", $user_id, $event_id);
            $stmt->execute();
            $res = $stmt->get_result();
            $existing_reg = $res->fetch_assoc();
            $stmt->close();

            if ($existing_reg && $existing_reg['status'] === 'cancelled') {
                $stmt = $conn->prepare("UPDATE registrations SET status = 'confirmed', registration_date = CURRENT_TIMESTAMP WHERE user_id = ? AND event_id = ?");
                $stmt->bind_param("ii", $user_id, $event_id);
                $stmt->execute();
                $stmt->close();
            } elseif (!$existing_reg) {
                $stmt = $conn->prepare("INSERT INTO registrations (user_id, event_id, status) VALUES (?, ?, 'confirmed')");
                $stmt->bind_param("ii", $user_id, $event_id);
                $stmt->execute();
                $stmt->close();
            }
            
            $stmt = $conn->prepare("INSERT INTO payments (user_id, event_id, amount, payment_status, invoice_number) VALUES (?, ?, ?, 'completed', ?)");
            $stmt->bind_param("iids", $user_id, $event_id, $event['price'], $invoice_number);
            $stmt->execute();
            $payment_id = $stmt->insert_id;
            $stmt->close();
            
            $conn->commit();
            unset($_SESSION['pending_booking_event_id']);
            header("Location: invoice.php?id=" . $payment_id . "&success=1");
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Payment processing failed. Please try again.';
        }
    }
}
?>

<?php require_once '../includes/header.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="dashboard-card border-0 shadow-sm p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center bg-light rounded-circle text-primary mb-3" style="width: 60px; height: 60px;">
                        <i class="fa-solid fa-credit-card fa-2x"></i>
                    </div>
                    <h3 class="fw-bold">Secure Checkout</h3>
                    <p class="text-muted">Complete your payment for <strong><?= htmlspecialchars($event['title']) ?></strong></p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger mb-4">
                        <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <div class="bg-light p-4 rounded-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted fw-semibold">Total Amount Due</span>
                        <h4 class="fw-bold m-0" style="color: var(--primary-color);">$<?= number_format($event['price'], 2) ?></h4>
                    </div>
                </div>

                <form method="POST" action="">
                    <h5 class="fw-bold mb-3" style="font-size: 1.1rem;">Payment Details</h5>
                    
                    <div class="mb-3">
                        <label class="form-label text-muted fw-semibold" style="font-size: 0.85rem;">Name on Card</label>
                        <input type="text" name="card_name" class="form-control rounded-3" placeholder="John Doe" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-muted fw-semibold" style="font-size: 0.85rem;">Card Number</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white text-muted border-end-0"><i class="fa-regular fa-credit-card"></i></span>
                            <input type="text" name="card_number" class="form-control border-start-0 rounded-end-3" placeholder="0000 0000 0000 0000" required maxlength="19">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-6 mb-4">
                            <label class="form-label text-muted fw-semibold" style="font-size: 0.85rem;">Expiry Date</label>
                            <input type="text" name="expiry" class="form-control rounded-3" placeholder="MM/YY" required maxlength="5">
                        </div>
                        <div class="col-6 mb-4">
                            <label class="form-label text-muted fw-semibold" style="font-size: 0.85rem;">CVV</label>
                            <input type="password" name="cvv" class="form-control rounded-3" placeholder="123" required maxlength="4">
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg rounded-pill fw-semibold shadow-sm">
                            Pay $<?= number_format($event['price'], 2) ?>
                        </button>
                        <a href="book_event.php?id=<?= $event['event_id'] ?>" class="btn btn-light rounded-pill fw-semibold mt-2">Cancel</a>
                    </div>
                </form>
            </div>
            
            <div class="text-center mt-4">
                <p class="text-muted" style="font-size: 0.85rem;"><i class="fa-solid fa-lock me-1"></i> Mock Payment System. No real transactions are processed.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
