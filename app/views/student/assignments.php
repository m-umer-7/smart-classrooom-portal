<?php include APP_ROOT . '/app/views/includes/header.php'; ?>
<?php 
$user = $data['user'];
$assignments = $data['assignments'];
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include APP_ROOT . '/app/views/includes/student_sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">My Assignments</h1>
            </div>

            <!-- Assignments Grid -->
            <?php if (!empty($assignments)): ?>
            <div class="row g-4">
                <?php foreach ($assignments as $assignment): 
                    $deadline = new DateTime($assignment['deadline']);
                    $now = new DateTime();
                    $is_expired = $now > $deadline;
                    $has_submitted = !empty($assignment['submission']);
                    $is_graded = $has_submitted && isset($assignment['submission']['marks']);
                    
                    // Determine status badge
                    if ($is_expired && !$has_submitted) {
                        $statusBadge = '<span class="badge bg-danger">Expired</span>';
                    } elseif ($is_graded) {
                        $statusBadge = '<span class="badge bg-success">Graded</span>';
                    } elseif ($has_submitted) {
                        $statusBadge = '<span class="badge bg-primary">Submitted</span>';
                    } else {
                        $statusBadge = '<span class="badge bg-warning text-dark">Pending</span>';
                    }
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm assignment-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h5 class="card-title text-dark mb-1"><?= htmlspecialchars($assignment['title']) ?></h5>
                                    <small class="text-muted"><?= htmlspecialchars($assignment['class_name']) ?></small>
                                </div>
                                <?= $statusBadge ?>
                            </div>
                            
                            <p class="text-muted small mb-2">
                                <i class="far fa-clock"></i> Due: <?= $deadline->format('M j, Y g:i A') ?>
                            </p>
                            
                            <p class="card-text text-secondary small mb-3">
                                <?= htmlspecialchars(substr($assignment['description'], 0, 80)) ?>...
                            </p>
                            
                            <?php if ($is_graded): ?>
                            <div class="alert alert-success py-2 mb-3">
                                <strong>Marks: <?= $assignment['submission']['marks'] ?>/<?= $assignment['max_marks'] ?></strong>
                                <?php if (!empty($assignment['submission']['feedback'])): ?>
                                <br><small><?= htmlspecialchars($assignment['submission']['feedback']) ?></small>
                                <?php endif; ?>
                            </div>
                            <?php elseif ($has_submitted): ?>
                            <div class="alert alert-info py-2 mb-3">
                                <small><i class="fas fa-check-circle"></i> Submitted on <?= date('M j, g:i A', strtotime($assignment['submission']['submitted_at'])) ?></small>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Actions -->
                            <div class="btn-group w-100">
                                <a href="/assignments/view?id=<?= $assignment['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i> <?= $has_submitted ? 'View' : 'Submit' ?>
                                </a>
                                <?php if (!$has_submitted && !$is_expired): ?>
                                <button type="button" class="btn btn-sm btn-success" onclick="openSubmitModal(<?= $assignment['id'] ?>)">
                                    <i class="fas fa-upload"></i> Upload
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
                <i class="fas fa-info-circle"></i> No assignments available. Check back later!
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Submit Assignment Modal -->
<div class="modal fade" id="submitAssignmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Submit Assignment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="submitAssignmentForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                    <input type="hidden" id="submitAssignmentId" name="assignment_id">
                    
                    <div class="mb-3">
                        <label for="assignFile" class="form-label">Upload File *</label>
                        <input type="file" class="form-control" id="assignFile" name="file" accept=".pdf,.doc,.docx,.zip" required>
                        <div class="form-text">Allowed: PDF, DOC, DOCX, ZIP (Max 5MB)</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="assignComments" class="form-label">Comments (Optional)</label>
                        <textarea class="form-control" id="assignComments" name="comments" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Open submit modal
function openSubmitModal(assignmentId) {
    document.getElementById('submitAssignmentId').value = assignmentId;
    const modal = new bootstrap.Modal(document.getElementById('submitAssignmentModal'));
    modal.show();
}

// Submit assignment form
document.getElementById('submitAssignmentForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('/api/assignments/submit', {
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
            text: 'Failed to submit assignment'
        });
    });
});
</script>

<?php include APP_ROOT . '/app/views/includes/footer.php'; ?>
