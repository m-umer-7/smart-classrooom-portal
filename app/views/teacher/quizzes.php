<?php include APP_ROOT . '/app/views/includes/header.php'; ?>
<?php 
$user = $data['user'];
$classes = $data['classes'];
$class_id = $data['class_id'];
$quizzes = $data['quizzes'] ?? [];
$current_class = $data['current_class'] ?? null;
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include APP_ROOT . '/app/views/includes/teacher_sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Quizzes</h1>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createQuizModal">
                    <i class="fas fa-plus"></i> New Quiz
                </button>
            </div>

            <!-- Class Selection -->
            <div class="card mb-4">
                <div class="card-body">
                    <form id="classSelectForm" class="row g-3">
                        <div class="col-md-6">
                            <label for="classSelect" class="form-label">Select Class</label>
                            <select class="form-select" id="classSelect" name="class_id" required>
                                <option value="">Choose a class...</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?= $class['id'] ?>" <?= $class_id == $class['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($class['class_name']) ?> (<?= htmlspecialchars($class['class_code']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Load Quizzes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Quizzes List -->
            <?php if ($class_id && !empty($quizzes)): ?>
            <div class="row g-4">
                <?php foreach ($quizzes as $quiz): 
                    $attemptCount = $quiz['attempt_count'] ?? 0;
                    $avgScore = $quiz['average_score'] ?? 0;
                    $totalMarks = $quiz['total_marks'] ?? 0;
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm quiz-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title text-dark mb-0"><?= htmlspecialchars($quiz['title']) ?></h5>
                                <span class="badge bg-info"><?= $quiz['duration_minutes'] ?> min</span>
                            </div>
                            
                            <p class="text-muted small mb-2">
                                <i class="far fa-calendar"></i> Created: <?= date('M j, Y', strtotime($quiz['created_at'])) ?>
                            </p>
                            
                            <!-- Stats -->
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <div class="bg-light rounded p-2 text-center">
                                        <small class="text-muted d-block">Attempts</small>
                                        <strong class="text-primary"><?= $attemptCount ?></strong>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="bg-light rounded p-2 text-center">
                                        <small class="text-muted d-block">Avg Score</small>
                                        <strong class="text-success"><?= round($avgScore, 1) ?>/<?= $totalMarks ?></strong>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Actions -->
                            <div class="btn-group w-100">
                                <a href="/quizzes/results?id=<?= $quiz['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-chart-bar"></i> Results
                                </a>
                                <a href="/quizzes/edit?id=<?= $quiz['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteQuiz(<?= $quiz['id'] ?>)">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php elseif ($class_id): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No quizzes created for this class yet.
            </div>
            <?php else: ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> Please select a class to view quizzes.
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Create Quiz Modal -->
<div class="modal fade" id="createQuizModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Quiz</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="createQuizForm">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                    
                    <div class="mb-3">
                        <label for="quizClassId" class="form-label">Class *</label>
                        <select class="form-select" id="quizClassId" name="class_id" required>
                            <option value="">Choose a class...</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class['id'] ?>" <?= $class_id == $class['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($class['class_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="quizTitle" class="form-label">Title *</label>
                        <input type="text" class="form-control" id="quizTitle" name="title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="quizDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="quizDescription" name="description" rows="2"></textarea>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="quizDuration" class="form-label">Duration (minutes)</label>
                            <input type="number" class="form-control" id="quizDuration" name="duration" value="30" min="1">
                        </div>
                        <div class="col-md-4">
                            <label for="quizTotalMarks" class="form-label">Total Marks</label>
                            <input type="number" class="form-control" id="quizTotalMarks" name="total_marks" value="10" min="1">
                        </div>
                        <div class="col-md-4">
                            <label for="quizRandomize" class="form-label">Options</label>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="quizRandomize" name="randomize">
                                <label class="form-check-label" for="quizRandomize">Randomize Questions</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="quizStartTime" class="form-label">Start Time (Optional)</label>
                            <input type="datetime-local" class="form-control" id="quizStartTime" name="start_time">
                        </div>
                        <div class="col-md-6">
                            <label for="quizEndTime" class="form-label">End Time (Optional)</label>
                            <input type="datetime-local" class="form-control" id="quizEndTime" name="end_time">
                        </div>
                    </div>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="showResults" name="show_results" checked>
                        <label class="form-check-label" for="showResults">
                            Show results to students after submission
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Quiz</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Class selection
document.getElementById('classSelectForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const classId = document.getElementById('classSelect').value;
    if (classId) {
        window.location.href = `/quizzes?class_id=${classId}`;
    }
});

// Create quiz form
document.getElementById('createQuizForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('/api/quizzes/create', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: data.message,
                timer: 2000
            }).then(() => {
                // Redirect to add questions page
                window.location.href = `/quizzes/edit?id=${data.quiz_id}`;
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message
            });
        }
    })
    .catch(error => {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Failed to create quiz'
        });
    });
});

// Delete quiz
function deleteQuiz(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "This will delete the quiz and all questions permanently!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('quiz_id', id);
            formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch('/api/quizzes/delete', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Deleted!', data.message, 'success').then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            });
        }
    });
}
</script>

<?php include APP_ROOT . '/app/views/includes/footer.php'; ?>
