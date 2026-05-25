<?php include APP_ROOT . '/app/views/includes/header.php'; ?>
<?php 
$user = $data['user'];
$quizzes = $data['quizzes'];
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include APP_ROOT . '/app/views/includes/student_sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">My Quizzes</h1>
            </div>

            <!-- Quizzes Grid -->
            <?php if (!empty($quizzes)): ?>
            <div class="row g-4">
                <?php foreach ($quizzes as $quiz): 
                    $isActive = $quiz['is_active'];
                    $hasAttempted = $quiz['has_attempted'];
                    $score = $quiz['score'] ?? null;
                    $totalMarks = $quiz['total_marks'] ?? 0;
                    
                    // Determine status badge
                    if ($hasAttempted) {
                        $percentage = ($totalMarks > 0) ? round(($score / $totalMarks) * 100) : 0;
                        if ($percentage >= 80) {
                            $statusBadge = '<span class="badge bg-success"><i class="fas fa-check"></i> Completed</span>';
                        } elseif ($percentage >= 60) {
                            $statusBadge = '<span class="badge bg-primary"><i class="fas fa-check"></i> Completed</span>';
                        } else {
                            $statusBadge = '<span class="badge bg-warning text-dark"><i class="fas fa-check"></i> Completed</span>';
                        }
                    } elseif ($isActive) {
                        $statusBadge = '<span class="badge bg-success">Active</span>';
                    } else {
                        $statusBadge = '<span class="badge bg-secondary">Not Started</span>';
                    }
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm quiz-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h5 class="card-title text-dark mb-1"><?= htmlspecialchars($quiz['title']) ?></h5>
                                    <small class="text-muted"><?= htmlspecialchars($quiz['class_name']) ?></small>
                                </div>
                                <?= $statusBadge ?>
                            </div>
                            
                            <div class="mb-3">
                                <p class="text-muted small mb-1">
                                    <i class="far fa-clock"></i> Duration: <?= $quiz['duration_minutes'] ?> minutes
                                </p>
                                <p class="text-muted small mb-1">
                                    <i class="fas fa-award"></i> Total Marks: <?= $totalMarks ?>
                                </p>
                                <?php if ($hasAttempted): ?>
                                <p class="text-muted small">
                                    <i class="fas fa-chart-line"></i> Your Score: <strong class="<?= $percentage >= 60 ? 'text-success' : 'text-danger' ?>"><?= $score ?>/<?= $totalMarks ?> (<?= $percentage ?>%)</strong>
                                </p>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($hasAttempted && $quiz['show_results']): ?>
                            <div class="alert alert-info py-2 mb-3">
                                <small><i class="fas fa-info-circle"></i> Results are visible</small>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Actions -->
                            <div class="btn-group w-100">
                                <?php if ($hasAttempted): ?>
                                <a href="/quizzes/result?id=<?= $quiz['id'] ?>" class="btn btn-sm btn-outline-primary w-100">
                                    <i class="fas fa-eye"></i> View Results
                                </a>
                                <?php elseif ($isActive): ?>
                                <a href="/quizzes/attempt?id=<?= $quiz['id'] ?>" class="btn btn-sm btn-success w-100">
                                    <i class="fas fa-play"></i> Start Quiz
                                </a>
                                <?php else: ?>
                                <button class="btn btn-sm btn-secondary w-100" disabled>
                                    <i class="fas fa-lock"></i> Not Available
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No quizzes available. Check back later!
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
// Add hover effect to quiz cards
document.querySelectorAll('.quiz-card').forEach(card => {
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
