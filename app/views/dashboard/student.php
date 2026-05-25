<!-- Student Dashboard -->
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
                        <small><i class="fas fa-chalkboard"></i> Enrolled courses</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Percentage Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card success h-100">
                <div class="stat-card-body">
                    <div class="stat-label">Attendance</div>
                    <div class="stat-value"><?= number_format($stats['attendance_percentage'] ?? 0, 1) ?>%</div>
                    <div class="mt-2 text-muted">
                        <small><i class="fas fa-clipboard-check"></i> Overall attendance</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Assignments Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card warning h-100">
                <div class="stat-card-body">
                    <div class="stat-label">Pending Assignments</div>
                    <div class="stat-value"><?= number_format($stats['pending_assignments'] ?? 0) ?></div>
                    <div class="mt-2 text-muted">
                        <small><i class="fas fa-book"></i> To submit</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- GPA Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card info h-100">
                <div class="stat-card-body">
                    <div class="stat-label">Current GPA</div>
                    <div class="stat-value"><?= number_format($stats['gpa'] ?? 0.0, 2) ?></div>
                    <div class="mt-2 text-muted">
                        <small><i class="fas fa-graduation-cap"></i> Grade Point Average</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Row -->
    <div class="row">
        <!-- Upcoming Deadlines -->
        <div class="col-lg-8">
            <div class="content-card">
                <div class="content-card-header">
                    <h5 class="content-card-title">Upcoming Deadlines</h5>
                    <a href="/assignments" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="content-card-body p-0">
                    <?php if (empty($stats['upcoming_deadlines'])): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
                        <h5>No pending assignments!</h5>
                        <p>You're all caught up with your work.</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Assignment</th>
                                    <th>Class</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats['upcoming_deadlines'] as $deadline): ?>
                                <?php
                                    $daysLeft = floor((strtotime($deadline['deadline']) - time()) / 86400);
                                    $urgent = $daysLeft <= 2;
                                ?>
                                <tr class="<?= $urgent ? 'table-warning' : '' ?>">
                                    <td>
                                        <strong><?= htmlspecialchars($deadline['title']) ?></strong>
                                    </td>
                                    <td><?= htmlspecialchars($deadline['class_name']) ?></td>
                                    <td>
                                        <?= date('M d, Y', strtotime($deadline['deadline'])) ?>
                                        <br>
                                        <small class="<?= $urgent ? 'text-danger fw-bold' : 'text-muted' ?>">
                                            <?= $daysLeft ?> day<?= $daysLeft != 1 ? 's' : '' ?> left
                                        </small>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $urgent ? 'danger' : 'warning' ?>">
                                            <?= $urgent ? 'Urgent' : 'Pending' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="/assignments/submit" class="btn btn-sm btn-primary">
                                            <i class="fas fa-upload"></i> Submit
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- My Classes Grid -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="content-card">
                        <div class="content-card-header">
                            <h5 class="content-card-title">My Classes</h5>
                            <a href="/my-classes" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="content-card-body">
                            <div class="row">
                                <?php if (empty($classes)): ?>
                                <div class="col-12 text-center text-muted py-4">
                                    <i class="fas fa-chalkboard fa-3x mb-3"></i>
                                    <p>No classes enrolled yet.</p>
                                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#joinClassModal">
                                        <i class="fas fa-plus-circle me-2"></i> Join a Class
                                    </button>
                                </div>
                                <?php else: ?>
                                    <?php foreach (array_slice($classes, 0, 6) as $class): ?>
                                    <div class="col-md-4 mb-3">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <h6 class="card-title fw-bold"><?= htmlspecialchars($class['class_name']) ?></h6>
                                                <p class="card-text small text-muted mb-2">
                                                    <?= htmlspecialchars($class['description'] ?? 'No description') ?>
                                                </p>
                                                <hr>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="text-muted">
                                                        <i class="fas fa-user-tie me-1"></i>
                                                        <?= htmlspecialchars($class['teacher_name']) ?>
                                                    </small>
                                                </div>
                                                <div class="mt-3">
                                                    <a href="/class/<?= $class['id'] ?>" class="btn btn-sm btn-primary w-100">
                                                        <i class="fas fa-arrow-right me-1"></i> Access Class
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Quick Actions -->
            <div class="content-card">
                <div class="content-card-header">
                    <h5 class="content-card-title">Quick Actions</h5>
                </div>
                <div class="content-card-body">
                    <div class="d-grid gap-2">
                        <a href="/assignments" class="btn btn-primary">
                            <i class="fas fa-book me-2"></i> View Assignments
                        </a>
                        <a href="/quizzes" class="btn btn-success">
                            <i class="fas fa-question-circle me-2"></i> Take Quiz
                        </a>
                        <a href="/attendance" class="btn btn-info text-white">
                            <i class="fas fa-clipboard-check me-2"></i> My Attendance
                        </a>
                        <a href="/grades" class="btn btn-warning">
                            <i class="fas fa-chart-line me-2"></i> View Grades
                        </a>
                    </div>
                </div>
            </div>

            <!-- Join Class Card -->
            <div class="content-card mt-4">
                <div class="content-card-header">
                    <h5 class="content-card-title">Join a Class</h5>
                </div>
                <div class="content-card-body">
                    <form id="joinClassForm">
                        <div class="mb-3">
                            <label class="form-label">Enter Class Code</label>
                            <input type="text" class="form-control" id="classCode" placeholder="e.g., ABC123" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-sign-in-alt me-2"></i> Join Class
                        </button>
                    </form>
                </div>
            </div>

            <!-- Study Tips -->
            <div class="content-card mt-4">
                <div class="content-card-header">
                    <h5 class="content-card-title">Study Tips</h5>
                </div>
                <div class="content-card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            <small>Review notes within 24 hours of class</small>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-clock text-info me-2"></i>
                            <small>Use Pomodoro technique for better focus</small>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-users text-success me-2"></i>
                            <small>Form study groups with classmates</small>
                        </li>
                        <li class="mb-0">
                            <i class="fas fa-bed text-primary me-2"></i>
                            <small>Get adequate sleep before exams</small>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Join Class Modal -->
<div class="modal fade" id="joinClassModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Join a Class</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="joinClassModalForm">
                    <div class="mb-3">
                        <label class="form-label">Class Code</label>
                        <input type="text" class="form-control" name="class_code" required>
                        <div class="form-text">Ask your teacher for the class code</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="joinClass()">Join Class</button>
            </div>
        </div>
    </div>
</div>

<script>
// Join Class Form Handler
document.getElementById('joinClassForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const classCode = document.getElementById('classCode').value;
    joinClass(classCode);
});

function joinClass(code = null) {
    const classCode = code || document.querySelector('#joinClassModalForm input[name="class_code"]').value;
    
    if (!classCode) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Please enter a class code'
        });
        return;
    }
    
    // AJAX request to join class
    fetch('/api/classes/join', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ class_code: classCode })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: 'You have successfully joined the class!'
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Failed to join class'
            });
        }
    })
    .catch(error => {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'An error occurred while joining the class'
        });
    });
}

// Attendance Gauge Visualization
const attendancePercentage = <?= $stats['attendance_percentage'] ?? 0 ?>;
const attendanceColor = attendancePercentage >= 75 ? '#1cc88a' : (attendancePercentage >= 60 ? '#f6c23e' : '#e74a3b');

console.log('Student Dashboard Loaded');
console.log('Attendance:', attendancePercentage + '%');
</script>
