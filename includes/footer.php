<?php if(isset($_SESSION['user_id'])): ?>
        </div> <!-- end content-wrapper -->
    </main> <!-- end main-content -->
</div> <!-- end app-container -->
<?php else: ?>
    </main>
    <footer class="bg-white py-4 mt-5 border-top">
        <div class="container text-center">
            <p class="mb-0 fw-semibold text-main">&copy; <?= date('Y') ?> Eventify. All rights reserved.</p>
        </div>
    </footer>
<?php endif; ?>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // Sidebar toggle functionality for mobile
    const sidebarToggle = document.getElementById('sidebarToggle');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });
    }
</script>
</body>
</html>
