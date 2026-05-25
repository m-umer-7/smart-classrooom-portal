<?php include APP_ROOT . '/app/views/includes/header.php'; ?>
<?php 
$user = $data['user'];
$classes = $data['classes'];
$class_id = $data['class_id'];
$students = $data['students'];
$current_date = $data['current_date'];
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include APP_ROOT . '/app/views/includes/teacher_sidebar.php'; ?>
        
        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Attendance</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary me-2" onclick="exportAttendance()">
                        <i class="fas fa-download"></i> Export CSV
                    </button>
                </div>
            </div>

            <!-- Class Selection -->
            <div class="card mb-4">
                <div class="card-body">
                    <form id="classSelectForm" class="row g-3">
                        <div class="col-md-4">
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
                        <div class="col-md-3">
                            <label for="attendanceDate" class="form-label">Date</label>
                            <input type="date" class="form-control" id="attendanceDate" value="<?= $current_date ?>">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Load Students
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Attendance Table -->
            <?php if ($class_id && !empty($students)): ?>
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Mark Attendance - <?= date('F j, Y', strtotime($current_date)) ?></h5>
                </div>
                <div class="card-body">
                    <form id="attendanceForm">
                        <input type="hidden" name="class_id" value="<?= $class_id ?>">
                        <input type="hidden" name="date" value="<?= $current_date ?>">
                        <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                        
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Student Name</th>
                                        <th>Email</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $i = 1; foreach ($students as $student): ?>
                                    <tr data-student-id="<?= $student['id'] ?>">
                                        <td><?= $i++ ?></td>
                                        <td><strong><?= htmlspecialchars($student['name']) ?></strong></td>
                                        <td><?= htmlspecialchars($student['email']) ?></td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <input type="radio" class="btn-check" name="attendance[<?= $student['id'] ?>]" id="present_<?= $student['id'] ?>" value="present" <?= $student['status'] === 'present' ? 'checked' : '' ?> autocomplete="off">
                                                <label class="btn btn-outline-success btn-sm" for="present_<?= $student['id'] ?>">Present</label>
                                                
                                                <input type="radio" class="btn-check" name="attendance[<?= $student['id'] ?>]" id="absent_<?= $student['id'] ?>" value="absent" <?= $student['status'] === 'absent' || !$student['status'] ? 'checked' : '' ?> autocomplete="off">
                                                <label class="btn btn-outline-danger btn-sm" for="absent_<?= $student['id'] ?>">Absent</label>
                                                
                                                <input type="radio" class="btn-check" name="attendance[<?= $student['id'] ?>]" id="late_<?= $student['id'] ?>" value="late" <?= $student['status'] === 'late' ? 'checked' : '' ?> autocomplete="off">
                                                <label class="btn btn-outline-warning btn-sm" for="late_<?= $student['id'] ?>">Late</label>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge <?= $student['status'] === 'present' ? 'bg-success' : ($student['status'] === 'late' ? 'bg-warning' : 'bg-danger') ?>" id="badge_<?= $student['id'] ?>">
                                                <?= ucfirst($student['status'] ?? 'absent') ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i> Save Attendance
                            </button>
                            <button type="button" class="btn btn-secondary btn-lg ms-2" onclick="markAllPresent()">
                                <i class="fas fa-check-double"></i> Mark All Present
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php elseif ($class_id): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No students enrolled in this class yet.
            </div>
            <?php else: ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> Please select a class to mark attendance.
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
// Class selection form
document.getElementById('classSelectForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const classId = document.getElementById('classSelect').value;
    const date = document.getElementById('attendanceDate').value;
    if (classId) {
        window.location.href = `/attendance?class_id=${classId}&date=${date}`;
    }
});

// Mark all present
function markAllPresent() {
    document.querySelectorAll('input[type="radio"][value="present"]').forEach(radio => {
        radio.checked = true;
    });
    updateBadges();
}

// Update badges on radio change
document.querySelectorAll('input[name^="attendance["]').forEach(radio => {
    radio.addEventListener('change', updateBadges);
});

function updateBadges() {
    document.querySelectorAll('input[name^="attendance["]').forEach(radio => {
        if (radio.checked) {
            const studentId = radio.name.match(/\[(\d+)\]/)[1];
            const badge = document.getElementById(`badge_${studentId}`);
            badge.className = 'badge ' + (radio.value === 'present' ? 'bg-success' : (radio.value === 'late' ? 'bg-warning' : 'bg-danger'));
            badge.textContent = radio.value.charAt(0).toUpperCase() + radio.value.slice(1);
        }
    });
}

// Submit attendance form
document.getElementById('attendanceForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const attendanceData = {};
    
    for (let [key, value] of formData.entries()) {
        if (key.startsWith('attendance[')) {
            const studentId = key.match(/\[(\d+)\]/)[1];
            attendanceData[studentId] = value;
        }
    }
    
    const submitData = new FormData();
    submitData.append('class_id', formData.get('class_id'));
    submitData.append('date', formData.get('date'));
    submitData.append('csrf_token', formData.get('csrf_token'));
    
    for (const [studentId, status] of Object.entries(attendanceData)) {
        submitData.append(`attendance[${studentId}]`, status);
    }
    
    fetch('/api/attendance/mark', {
        method: 'POST',
        body: submitData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: data.message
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
            text: 'Failed to save attendance'
        });
    });
});

// Export attendance
function exportAttendance() {
    const classId = document.getElementById('classSelect').value;
    const date = document.getElementById('attendanceDate').value;
    
    if (!classId) {
        Swal.fire({
            icon: 'warning',
            title: 'Warning',
            text: 'Please select a class first'
        });
        return;
    }
    
    window.location.href = `/api/attendance/export?class_id=${classId}&start_date=${date}&end_date=${date}`;
}
</script>

<?php include APP_ROOT . '/app/views/includes/footer.php'; ?>
