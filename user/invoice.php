<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: my_bookings.php");
    exit();
}

$payment_id = $_GET['id'];
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$query = "
    SELECT p.*, e.title, e.date as event_date, e.time as event_time, e.location, 
           u.name as user_name, u.email as user_email
    FROM payments p
    JOIN events e ON p.event_id = e.event_id
    JOIN users u ON p.user_id = u.user_id
    WHERE p.payment_id = ?
";

if ($role !== 'admin') {
    $query .= " AND p.user_id = ?";
}

$stmt = $conn->prepare($query);

if ($role !== 'admin') {
    $stmt->bind_param("ii", $payment_id, $user_id);
} else {
    $stmt->bind_param("i", $payment_id);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: my_bookings.php");
    exit();
}

$invoice = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - <?= htmlspecialchars($invoice['invoice_number']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        body {
            background-color: var(--app-bg);
        }
        .invoice-card {
            background: var(--card-bg);
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            max-width: 800px;
            margin: 40px auto;
            padding: 50px;
        }
        .invoice-header {
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .brand-logo {
            color: var(--primary-color);
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -1px;
        }
        .invoice-title {
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 700;
        }
        .table > :not(caption) > * > * {
            background-color: transparent;
            color: var(--text-color);
            border-bottom-color: var(--border-color);
        }
        @media print {
            body {
                background: white;
            }
            .invoice-card {
                box-shadow: none;
                margin: 0;
                padding: 20px;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success mt-4 max-w-800 mx-auto no-print text-center rounded-pill">
            <i class="fa-solid fa-circle-check me-2"></i>Payment Successful! Your invoice has been generated.
        </div>
    <?php endif; ?>

    <div class="invoice-card">
        <div class="invoice-header d-flex justify-content-between align-items-start">
            <div>
                <div class="brand-logo mb-2">EMS<span style="color: var(--text-color);">.</span></div>
                <div class="text-muted" style="font-size: 0.9rem;">
                    Event Management System<br>
                    123 Event Avenue, Tech Park<br>
                    support@ems.com
                </div>
            </div>
            <div class="text-end">
                <h2 class="invoice-title mb-3">Invoice</h2>
                <div class="mb-1"><span class="text-muted me-2">Invoice No:</span> <strong class="text-main"><?= htmlspecialchars($invoice['invoice_number']) ?></strong></div>
                <div class="mb-1"><span class="text-muted me-2">Date:</span> <strong class="text-main"><?= date('M d, Y', strtotime($invoice['created_at'])) ?></strong></div>
                <div><span class="text-muted me-2">Status:</span> <span class="badge bg-success rounded-pill px-3 py-2 text-uppercase">Paid</span></div>
            </div>
        </div>

        <div class="row mb-5">
            <div class="col-sm-6">
                <h6 class="text-muted text-uppercase fw-bold mb-3" style="font-size: 0.8rem;">Billed To</h6>
                <h5 class="fw-bold mb-1 text-main"><?= htmlspecialchars($invoice['user_name']) ?></h5>
                <div class="text-muted"><?= htmlspecialchars($invoice['user_email']) ?></div>
            </div>
            <div class="col-sm-6 text-sm-end mt-4 mt-sm-0">
                <h6 class="text-muted text-uppercase fw-bold mb-3" style="font-size: 0.8rem;">Payment Info</h6>
                <div class="text-muted"><span class="me-2">Transaction ID:</span> <span class="text-main fw-medium">TXN-<?= str_pad($invoice['payment_id'], 6, '0', STR_PAD_LEFT) ?></span></div>
                <div class="text-muted"><span class="me-2">Method:</span> <span class="text-main fw-medium">Credit Card</span></div>
            </div>
        </div>

        <div class="table-responsive mb-4">
            <table class="table">
                <thead style="background-color: var(--card-alt-bg);">
                    <tr>
                        <th class="border-0 py-3 ps-3 text-uppercase text-muted fw-bold" style="font-size: 0.8rem;">Description</th>
                        <th class="border-0 py-3 text-uppercase text-muted fw-bold" style="font-size: 0.8rem;">Event Date</th>
                        <th class="border-0 py-3 text-end pe-3 text-uppercase text-muted fw-bold" style="font-size: 0.8rem;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="py-4 ps-3">
                            <div class="fw-bold text-main mb-1">Registration: <?= htmlspecialchars($invoice['title']) ?></div>
                            <div class="text-muted" style="font-size: 0.85rem;"><i class="fa-solid fa-location-dot me-1"></i> <?= htmlspecialchars($invoice['location']) ?></div>
                        </td>
                        <td class="py-4 align-middle">
                            <div class="text-main"><?= date('M d, Y', strtotime($invoice['event_date'])) ?></div>
                            <div class="text-muted" style="font-size: 0.85rem;"><?= date('h:i A', strtotime($invoice['event_time'])) ?></div>
                        </td>
                        <td class="py-4 pe-3 text-end align-middle fw-bold">
                            $<?= number_format($invoice['amount'], 2) ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="row justify-content-end mb-5">
            <div class="col-sm-6 col-md-5 col-lg-4">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Subtotal</span>
                    <span class="fw-medium text-main">$<?= number_format($invoice['amount'], 2) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                    <span class="text-muted">Tax (0%)</span>
                    <span class="fw-medium text-main">$0.00</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-uppercase" style="letter-spacing: 1px;">Total Paid</span>
                    <h3 class="fw-bold m-0" style="color: var(--primary-color);">$<?= number_format($invoice['amount'], 2) ?></h3>
                </div>
            </div>
        </div>

        <div class="text-center text-muted" style="font-size: 0.85rem;">
            <p class="mb-1">Thank you for your business!</p>
            <p class="mb-0">If you have any questions concerning this invoice, contact support@ems.com</p>
        </div>
    </div>

    <div class="text-center pb-5 no-print">
        <button onclick="window.print()" class="btn btn-primary rounded-pill px-4 me-2">
            <i class="fa-solid fa-print me-2"></i>Print Invoice
        </button>
        <?php if ($role === 'admin'): ?>
            <a href="../admin/manage_payments.php" class="btn btn-outline-secondary rounded-pill px-4">Back to Payments</a>
        <?php else: ?>
            <a href="my_bookings.php" class="btn btn-outline-secondary rounded-pill px-4">Back to Bookings</a>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
