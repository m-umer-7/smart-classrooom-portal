<!-- Teacher Dashboard -->
<div class="container-fluid">
    <!-- Stats Row -->
    <div class="row">
        <!-- My Classes Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card primary h-100">
                <div class="stat-card-body">
                    <div class="stat-label">My Classes</div>
                    <div class="stat-value"><?= number_format($stats['my_classes'] ?? 0) ?></div>
                    <div class="mt-2 text-muted">
                        <small><i class="fas fa-chalkboard"></i> Active courses</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Students Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card success h-100">
                <div class="stat-card-body">
                    <div class="stat-label">Total Students</div>
                    <div class="stat-value"><?= number_format($stats['total_students'] ?? 0) ?></div>
                    <div class="mt-2 text-muted">
                        <small><i class="fas fa-user-graduate"></i> Enrolled students</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Grading Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card warning h-100">
                <div class="stat-card-body">
                    <div class="stat-label">Pending Grading</div>
                    <div class="stat-value"><?= number_format($stats['pending_grading'] ?? 0) ?></div>
                    <div class="mt-2 text-muted">
                        <small><i class="fas fa-pencil-alt"></i> Assignments to grade</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Quizzes Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card info h-100">
                <div class="stat-card-body">
                    <div class="stat-label">Recent Quizzes</div>
                    <div class="stat-value"><?= number_format($stats['recent_quizzes'] ?? 0) ?></div>
                    <div class="mt-2 text-muted">
                        <small><i class="fas fa-question-circle"></i> Last 7 days</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts & Classes Row -->
    <div class="row">
        <!-- Attendance Overview Chart -->
        <div class="col-lg-8">
            <div class="content-card">
                <div class="content-card-header">
                    <h5 class="content-card-title">Class Performance Overview</h5>
                </div>
                <div class="content-card-body">
                    <canvas id="performanceChart" height="100"></canvas>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-lg-4">
            <div class="content-card">
                <div class="content-card-header">
                    <h5 class="content-card-title">Quick Actions</h5>
                </div>
                <div class="content-card-body">
                    <div class="d-grid gap-2">
                        <a href="/attendance" class="btn btn-primary">
                            <i class="fas fa-clipboard-check me-2"></i> Mark Attendance
                        </a>
                        <a href="/assignments?action=create" class="btn btn-success">
                            <i class="fas fa-plus-circle me-2"></i> Create Assignment
                        </a>
                        <a href="/quizzes?action=create" class="btn btn-info text-white">
                            <i class="fas fa-plus-circle me-2"></i> Create Quiz
                        </a>
                        <a href="/exams" class="btn btn-warning">
                            <i class="fas fa-file-alt me-2"></i> Upload Marks
                        </a>
                    </div>
                </div>
            </div>

            <!-- Upcoming Tasks -->
            <div class="content-card mt-4">
                <div class="content-card-header">
                    <h5 class="content-card-title">Upcoming Tasks</h5>
                </div>
                <div class="content-card-body">
                    <?php if ($stats['pending_grading'] > 0): ?>
                    <div class="alert alert-warning mb-2">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong><?= $stats['pending_grading'] ?></strong> assignments pending grading
                    </div>
                    <?php endif; ?>
                    <div class="text-muted small">
                        <p class="mb-2"><i class="fas fa-calendar me-2"></i> Review weekly attendance reports</p>
                        <p class="mb-2"><i class="fas fa-calendar me-2"></i> Prepare next week's lecture materials</p>
                        <p class="mb-0"><i class="fas fa-calendar me-2"></i> Schedule office hours</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- My Classes -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="content-card">
                <div class="content-card-header">
                    <h5 class="content-card-title">My Classes</h5>
                    <a href="/my-classes" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="content-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Class Name</th>
                                    <th>Department</th>
                                    <th>Students</th>
                                    <th>Class Code</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($classes)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        No classes found. <a href="/classes?action=create">Create your first class</a>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach (array_slice($classes, 0, 5) as $class): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($class['class_name']) ?></strong>
                                            <br>
                                            <small class="text-muted"><?= htmlspecialchars($class['description'] ?? '') ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($class['department_name'] ?? 'N/A') ?></td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?= $this->getClassStudentCount($class['id']) ?> students
                                            </span>
                                        </td>
                                        <td><code><?= htmlspecialchars($class['class_code']) ?></code></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="/class/<?= $class['id'] ?>" class="btn btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="/attendance?class=<?= $class['id'] ?>" class="btn btn-outline-success">
                                                    <i class="fas fa-clipboard-check"></i>
                                                </a>
                                                <a href="/assignments?class=<?= $class['id'] ?>" class="btn btn-outline-info">
                                                    <i class="fas fa-book"></i>
                                                </a>
                                            </div>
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
    </div>
</div>

<script>
// Performance Chart
const perfCtx = document.getElementById('performanceChart').getContext('2d');
new Chart(perfCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column(array_slice($classes, 0, 5), 'class_name')) ?: ['Class A', 'Class B', 'Class C'] ?>,
        datasets: [{
            label: 'Average Attendance %',
            data: [85, 92, 78, 88, 95],
            backgroundColor: '#4e73df'
        }, {
            label: 'Assignment Submission %',
            data: [75, 88, 82, 90, 85],
            backgroundColor: '#1cc88a'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                max: 100
            }
        }
    }
});
</script>

<?php
// Helper function to get student count for a class
function getClassStudentCount($classId) {
    static $classModel = null;
    if ($classModel === null) {
        require_once __DIR__ . '/../../models/ClassModel.php';
        $classModel = new ClassModel();
    }
    return $classModel->getEnrollmentCount($classId);
}
?>
