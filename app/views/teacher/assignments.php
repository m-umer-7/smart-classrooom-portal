<?php include APP_ROOT . '/app/views/includes/header.php'; ?>
<?php 
$user = $data['user'];
$classes = $data['classes'];
$class_id = $data['class_id'];
$assignments = $data['assignments'] ?? [];
$current_class = $data['current_class'] ?? null;
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include APP_ROOT . '/app/views/includes/teacher_sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Assignments</h1>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAssignmentModal">
                    <i class="fas fa-plus"></i> New Assignment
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
                                <i class="fas fa-search"></i> Load Assignments
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Assignments List -->
            <?php if ($class_id && !empty($assignments)): ?>
            <div class="row g-4">
                <?php foreach ($assignments as $assignment): 
                    $deadline = new DateTime($assignment['deadline']);
                    $now = new DateTime();
                    $is_expired = $now > $deadline;
                    $graded = $assignment['graded_count'] ?? 0;
                    $submitted = $assignment['submission_count'] ?? 0;
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm assignment-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title text-dark mb-0"><?= htmlspecialchars($assignment['title']) ?></h5>
                                <?php if ($is_expired): ?>
                                <span class="badge bg-danger">Expired</span>
                                <?php else: ?>
                                <span class="badge bg-success">Active</span>
                                <?php endif; ?>
                            </div>
                            
                            <p class="text-muted small mb-2">
                                <i class="far fa-clock"></i> Due: <?= $deadline->format('M j, Y g:i A') ?>
                            </p>
                            
                            <p class="card-text text-secondary small mb-3">
                                <?= htmlspecialchars(substr($assignment['description'], 0, 100)) ?>...
                            </p>
                            
                            <!-- Stats -->
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <div class="bg-light rounded p-2 text-center">
                                        <small class="text-muted d-block">Submitted</small>
                                        <strong class="text-primary"><?= $submitted ?></strong>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="bg-light rounded p-2 text-center">
                                        <small class="text-muted d-block">Graded</small>
                                        <strong class="text-success"><?= $graded ?></strong>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Actions -->
                            <div class="btn-group w-100">
                                <a href="/assignments/view?id=<?= $assignment['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteAssignment(<?= $assignment['id'] ?>)">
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
                <i class="fas fa-info-circle"></i> No assignments created for this class yet.
            </div>
            <?php else: ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> Please select a class to view assignments.
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Create Assignment Modal -->
<div class="modal fade" id="createAssignmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Assignment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="createAssignmentForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                    
                    <div class="mb-3">
                        <label for="assignClassId" class="form-label">Class *</label>
                        <select class="form-select" id="assignClassId" name="class_id" required>
                            <option value="">Choose a class...</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class['id'] ?>" <?= $class_id == $class['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($class['class_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="assignTitle" class="form-label">Title *</label>
                        <input type="text" class="form-control" id="assignTitle" name="title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="assignDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="assignDescription" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="assignDeadline" class="form-label">Deadline *</label>
                            <input type="datetime-local" class="form-control" id="assignDeadline" name="deadline" required>
                        </div>
                        <div class="col-md-6">
                            <label for="assignMaxMarks" class="form-label">Max Marks</label>
                            <input type="number" class="form-control" id="assignMaxMarks" name="max_marks" value="100" min="1">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="assignInstructions" class="form-label">Instructions</label>
                        <textarea class="form-control" id="assignInstructions" name="instructions" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="assignAttachment" class="form-label">Attachment (PDF, DOC, DOCX, ZIP - Max 5MB)</label>
                        <input type="file" class="form-control" id="assignAttachment" name="attachment" accept=".pdf,.doc,.docx,.zip">
                    </div>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="allowLate" name="allow_late">
                        <label class="form-check-label" for="allowLate">
                            Allow late submissions (24 hours grace period)
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Assignment</button>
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
        window.location.href = `/assignments?class_id=${classId}`;
    }
});

// Create assignment form
document.getElementById('createAssignmentForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('/api/assignments/create', {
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
                location.reload();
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
            text: 'Failed to create assignment'
        });
    });
});

// Delete assignment
function deleteAssignment(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "This will delete the assignment permanently!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('assignment_id', id);
            formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch('/api/assignments/delete', {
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
