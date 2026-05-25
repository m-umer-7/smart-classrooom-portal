<?php include APP_ROOT . '/app/views/includes/header.php'; ?>
<?php 
$user = $data['user'];
$classes = $data['classes'];
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include APP_ROOT . '/app/views/includes/student_sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">My Attendance</h1>
            </div>

            <!-- Attendance Overview Cards -->
            <div class="row g-4 mb-4">
                <?php foreach ($classes as $class): 
                    $percentage = $class['attendance_percentage'];
                    $colorClass = $class['attendance_color'];
                    
                    // Determine color and icon based on percentage
                    $colorMap = [
                        'success' => ['bg' => 'success', 'text' => 'text-success', 'icon' => 'fa-check-circle'],
                        'primary' => ['bg' => 'primary', 'text' => 'text-primary', 'icon' => 'fa-chart-line'],
                        'warning' => ['bg' => 'warning', 'text' => 'text-warning', 'icon' => 'fa-exclamation-triangle'],
                        'danger' => ['bg' => 'danger', 'text' => 'text-danger', 'icon' => 'fa-times-circle']
                    ];
                    
                    $colors = $colorMap[$colorClass] ?? $colorMap['danger'];
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h5 class="card-title text-dark mb-1"><?= htmlspecialchars($class['class_name']) ?></h5>
                                    <p class="text-muted small mb-0">Code: <?= htmlspecialchars($class['class_code']) ?></p>
                                </div>
                                <span class="badge bg-<?= $colors['bg'] ?> rounded-pill">
                                    <?= $percentage ?>%
                                </span>
                            </div>
                            
                            <!-- Progress Bar -->
                            <div class="progress mb-3" style="height: 10px;">
                                <div class="progress-bar bg-<?= $colors['bg'] ?>" role="progressbar" 
                                     style="width: <?= $percentage ?>%" 
                                     aria-valuenow="<?= $percentage ?>" aria-valuemin="0" aria-valuemax="100">
                                </div>
                            </div>
                            
                            <!-- Status Alert -->
                            <?php if ($percentage < 75): ?>
                            <div class="alert alert-danger d-flex align-items-center mb-0" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <small>Low attendance! Required: 75%</small>
                            </div>
                            <?php elseif ($percentage < 90): ?>
                            <div class="alert alert-<?= $colorClass === 'primary' ? 'primary' : 'warning' ?> d-flex align-items-center mb-0" role="alert">
                                <i class="fas fa-info-circle me-2"></i>
                                <small><?= $percentage >= 90 ? 'Excellent!' : 'Good, keep it up!' ?></small>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-success d-flex align-items-center mb-0" role="alert">
                                <i class="fas fa-trophy me-2"></i>
                                <small>Excellent attendance!</small>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($classes)): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> You are not enrolled in any classes yet. Use the class code to join a class.
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Detailed Attendance Table for Selected Class -->
            <?php if (!empty($classes)): ?>
            <div class="card mt-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-history"></i> Recent Attendance History</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Class</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Marked By</th>
                                </tr>
                            </thead>
                            <tbody id="attendanceHistory">
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Select a class to view history</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
// Load attendance history when clicking on a class card
document.querySelectorAll('.card-title').forEach(card => {
    card.addEventListener('click', function() {
        const classCard = this.closest('.card');
        const className = this.textContent.trim();
        // In a real implementation, you would fetch the class ID and load history
        console.log('Loading history for:', className);
    });
});

// Add hover effect to cards
document.querySelectorAll('.card').forEach(card => {
    card.style.cursor = 'pointer';
    card.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-5px)';
        this.style.transition = 'transform 0.3s ease';
    });
    card.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0)';
    });
});
</script>

<?php include APP_ROOT . '/app/views/includes/footer.php'; ?>
