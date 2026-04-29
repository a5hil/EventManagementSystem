<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base_url = '/EventManagementSystem/';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eventify Dashboard</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= $base_url ?>assets/style.css">
</head>
<body>

<?php if(isset($_SESSION['user_id'])): ?>
<div class="app-container">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <a href="<?= $base_url ?>index.php" class="sidebar-brand">
            <i class="fa-solid fa-bolt logo-icon"></i> Eventify
        </a>
        
        <ul class="sidebar-menu">
            <?php if($_SESSION['role'] === 'admin'): ?>
                <li><a href="<?= $base_url ?>admin/dashboard.php" class="sidebar-link <?= $current_page == 'dashboard.php' ? 'active' : '' ?>"><i class="fa-solid fa-border-all"></i> Dashboard</a></li>
                <li><a href="<?= $base_url ?>admin/manage_events.php" class="sidebar-link <?= $current_page == 'manage_events.php' ? 'active' : '' ?>"><i class="fa-solid fa-calendar-plus"></i> Events</a></li>
                <li><a href="<?= $base_url ?>admin/view_users.php" class="sidebar-link <?= $current_page == 'view_users.php' ? 'active' : '' ?>"><i class="fa-solid fa-users"></i> Users</a></li>
                <li><a href="<?= $base_url ?>admin/view_registrations.php" class="sidebar-link <?= $current_page == 'view_registrations.php' ? 'active' : '' ?>"><i class="fa-solid fa-check-double"></i> Bookings</a></li>
                <li><a href="<?= $base_url ?>admin/manage_payments.php" class="sidebar-link <?= $current_page == 'manage_payments.php' ? 'active' : '' ?>"><i class="fa-solid fa-file-invoice-dollar"></i> Payments</a></li>
            <?php else: ?>
                <li><a href="<?= $base_url ?>user/events.php" class="sidebar-link <?= $current_page == 'events.php' ? 'active' : '' ?>"><i class="fa-solid fa-compass"></i> Discover</a></li>
                <li><a href="<?= $base_url ?>user/my_bookings.php" class="sidebar-link <?= $current_page == 'my_bookings.php' ? 'active' : '' ?>"><i class="fa-solid fa-ticket"></i> My Bookings</a></li>
            <?php endif; ?>
        </ul>
        
        <div class="mt-auto">

            
            <div class="px-4 pb-4">
                <a href="<?= $base_url ?>auth/logout.php" class="btn btn-light w-100 text-start rounded-pill d-flex align-items-center fw-semibold text-main">
                    <i class="fa-solid fa-arrow-right-from-bracket me-3 text-primary"></i> Sign Out
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Topbar -->
        <header class="topbar">
            <div class="d-flex align-items-center">
                <button class="sidebar-toggle" id="sidebarToggle"><i class="fa-solid fa-bars"></i></button>
                <div>
                    <h1 class="page-title">
                        <?php 
                            if($current_page == 'dashboard.php') echo 'Dashboard';
                            elseif($current_page == 'events.php') echo 'Discover Events';
                            elseif($current_page == 'manage_events.php') echo 'Manage Events';
                            elseif($current_page == 'view_users.php') echo 'Manage Users';
                            elseif($current_page == 'view_registrations.php') echo 'Manage Bookings';
                            elseif($current_page == 'my_bookings.php') echo 'My Bookings';               
                            elseif($current_page == 'manage_payments.php') echo 'Manage Payments';
                            else echo 'Welcome';
                        ?>
                    </h1>
                    <p class="page-subtitle">Hello <?= htmlspecialchars(explode(' ', trim($_SESSION['name']))[0]) ?>, welcome back!</p>
                </div>
            </div>
            
            <div class="topbar-right">
                <div class="search-bar">
                    <i class="fa-solid fa-search"></i>
                    <input type="text" placeholder="Search anything...">
                </div>
                
                <a href="#" class="action-btn"><i class="fa-regular fa-bell"></i></a>
                <a href="#" class="action-btn"><i class="fa-solid fa-gear"></i></a>
                
                <div class="user-profile ms-2">
                    <div class="avatar">
                        <?= strtoupper(substr($_SESSION['name'], 0, 1)) ?>
                    </div>
                    <div class="info d-none d-md-flex">
                        <span class="name"><?= htmlspecialchars($_SESSION['name']) ?></span>
                        <span class="role"><?= ucfirst($_SESSION['role']) ?></span>
                    </div>
                </div>
            </div>
        </header>
        
        <div class="content-wrapper">
<?php else: ?>
<!-- For unauthenticated users (Login/Register/Index) -->
<nav class="navbar navbar-expand-lg navbar-light bg-white py-3 shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold fs-4" href="<?= $base_url ?>index.php" style="color: var(--text-main);">
            <i class="fa-solid fa-bolt" style="color: var(--primary-color);"></i> Eventify
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link fw-semibold" href="<?= $base_url ?>index.php">Home</a></li>
                <li class="nav-item ms-3"><a class="btn btn-outline-primary px-4 rounded-pill fw-semibold" href="<?= $base_url ?>auth/login.php">Login</a></li>
                <li class="nav-item ms-2"><a class="btn btn-primary px-4 rounded-pill fw-semibold" href="<?= $base_url ?>auth/register.php">Sign Up</a></li>
            </ul>
        </div>
    </div>
</nav>
<main class="min-vh-100">
<?php endif; ?>
