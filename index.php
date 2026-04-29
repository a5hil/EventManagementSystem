<?php
session_start();
require_once 'config/db.php';
require_once 'includes/header.php';

$stmt = $conn->prepare("SELECT * FROM events WHERE date >= CURDATE() ORDER BY date ASC LIMIT 4");
$stmt->execute();
$result = $stmt->get_result();
$upcoming_events = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<section class="hero-section text-center position-relative overflow-hidden" style="
    background: radial-gradient(circle at 10% 20%, rgba(255, 124, 52, 0.1) 0%, transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(108, 93, 211, 0.1) 0%, transparent 40%),
                linear-gradient(135deg, rgba(26, 27, 31, 1) 0%, rgba(45, 27, 36, 1) 50%, rgba(26, 27, 31, 1) 100%);
    color: white; 
    padding: 160px 0; 
    border-radius: 0 0 60px 60px;
">
    <div class="position-absolute top-0 start-0 w-100 h-100" style="
        background-image: url('https://images.unsplash.com/photo-1492684223066-81342ee5ff30?ixlib=rb-4.0.3&auto=format&fit=crop&w=1600&q=80');
        background-size: cover;
        background-position: center;
        opacity: 0.15;
        mix-blend-mode: luminosity;
        z-index: 1;
    "></div>

    <div class="container position-relative" style="z-index: 2;">
        <h1 class="display-3 fw-bold mb-4 animate__animated animate__fadeInDown" style="letter-spacing: -1px;">Discover & Book <span style="color: var(--primary-color);">Amazing Events</span></h1>
        <p class="lead mb-5 animate__animated animate__fadeInUp" style="color: rgba(255,255,255,0.7); max-width: 650px; margin: 0 auto; font-size: 1.25rem;">Join thousands of people who use Eventify to find the best experiences. From high-energy music festivals to world-class tech conferences.</p>
        <div class="d-flex justify-content-center gap-3 animate__animated animate__fadeInUp" style="animation-delay: 0.2s;">
            <?php if(!isset($_SESSION['user_id'])): ?>
                <a href="auth/register.php" class="btn btn-primary btn-lg px-5 py-3 rounded-pill shadow-lg" style="font-weight: 600;">Get Started</a>
                <a href="auth/login.php" class="btn btn-outline-light btn-lg px-5 py-3 rounded-pill" style="backdrop-filter: blur(5px); background: rgba(255,255,255,0.05); font-weight: 600;">Login</a>
            <?php else: ?>
                <a href="<?= $_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'user/events.php' ?>" class="btn btn-primary btn-lg px-5 py-3 rounded-pill shadow-lg" style="font-weight: 600;">Go to Dashboard</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="container py-5 mt-4">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <h2 class="fw-bold m-0 text-main">Trending Events</h2>
        <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] === 'user'): ?>
            <a href="user/events.php" class="text-decoration-none fw-semibold" style="color: var(--primary-color);">View All <i class="fa-solid fa-arrow-right ms-1"></i></a>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <?php if(empty($upcoming_events)): ?>
            <div class="col-12 text-center py-5">
                <h4 class="text-muted fw-bold">No upcoming events found.</h4>
            </div>
        <?php else: ?>
            <?php foreach($upcoming_events as $event): ?>
                <div class="col-md-6 col-lg-3">
                    <div class="event-item-card h-100">
                        <div class="event-img-wrapper">
                            <?php if($event['image_path']): ?>
                                <img src="<?= htmlspecialchars(ltrim($event['image_path'], '/')) ?>" class="card-img-top" alt="Event">
                            <?php else: ?>
                                <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?ixlib=rb-4.0.3&w=400&q=80" class="card-img-top" alt="Event">
                            <?php endif; ?>
                            <span class="category-badge">Trending</span>
                        </div>
                        
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($event['title']) ?></h5>
                            <p class="event-location"><i class="fa-solid fa-location-dot me-2"></i><?= htmlspecialchars($event['location']) ?></p>
                            
                            <div class="event-footer mt-auto pt-3 border-top">
                                <div class="event-date-pill">
                                    <i class="fa-regular fa-calendar-days text-primary"></i> <?= date('M d', strtotime($event['date'])) ?>
                                </div>
                                
                                <?php if(isset($_SESSION['user_id']) && $_SESSION['role'] === 'user'): ?>
                                    <a href="user/book_event.php?id=<?= $event['event_id'] ?>" class="btn btn-primary btn-sm rounded-pill px-4">Book</a>
                                <?php elseif(!isset($_SESSION['user_id'])): ?>
                                    <a href="auth/login.php" class="btn btn-primary btn-sm rounded-pill px-4">Login</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
