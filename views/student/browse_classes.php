<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Classes - Smart Classroom</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="/assets/css/style.css" rel="stylesheet">
    
    <style>
        .class-card {
            transition: transform 0.2s, box-shadow 0.2s;
            border: none;
            border-radius: 12px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .class-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .class-banner {
            height: 140px;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            position: relative;
            overflow: hidden;
        }
        
        .class-banner img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            position: absolute;
            top: 0;
            left: 0;
        }
        
        .class-banner-placeholder {
            z-index: 1;
        }
        
        .class-code-badge {
            background: rgba(255,255,255,0.95);
            color: #f5576c;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 1.1rem;
            display: inline-block;
            margin-top: -25px;
            position: relative;
            z-index: 2;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        
        .class-body {
            padding: 20px;
        }
        
        .class-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }
        
        .teacher-name {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 10px;
        }
        
        .class-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .class-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #666;
            font-size: 0.85rem;
        }
        
        .stat-item i {
            color: #f5576c;
        }
        
        .class-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-class {
            flex: 1;
            padding: 8px 12px;
            font-size: 0.9rem;
            border-radius: 8px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        
        .empty-state i {
            font-size: 5rem;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .join-class-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border: none;
            font-size: 1.8rem;
            box-shadow: 0 4px 15px rgba(245, 87, 108, 0.4);
            transition: transform 0.2s, box-shadow 0.2s;
            z-index: 1000;
        }
        
        .join-class-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(245, 87, 108, 0.6);
        }
        
        .modal-header {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border-radius: 12px 12px 0 0;
        }
        
        .modal-body {
            padding: 30px;
        }
        
        .code-input-wrapper {
            position: relative;
            margin-bottom: 20px;
        }
        
        .code-input {
            font-size: 2rem;
            letter-spacing: 10px;
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            padding: 20px 10px;
        }
        
        .code-input:focus {
            border-color: #f5576c;
            box-shadow: 0 0 0 0.2rem rgba(245, 87, 108, 0.25);
        }
        
        .info-box {
            background: #f8f9ff;
            border-left: 4px solid #f5576c;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .info-box i {
            color: #f5576c;
            margin-right: 10px;
        }
    </style>
</head>
<body class="bg-light">
    <!-- Sidebar Navigation -->
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <?php include __DIR__ . '/includes/navbar.php'; ?>
        
        <!-- Page Header -->
        <div class="container-fluid py-4">
            <div class="row mb-4">
                <div class="col-12">
                    <h2 class="fw-bold mb-2">
                        <i class="fas fa-graduation-cap me-2"></i>My Classes
                    </h2>
                    <p class="text-muted">Access your enrolled classrooms and learning materials</p>
                </div>
            </div>
            
            <!-- Classes Grid -->
            <div class="row g-4" id="classesGrid">
                <?php if (empty($classes)): ?>
                    <div class="col-12">
                        <div class="empty-state">
                            <i class="fas fa-book-open"></i>
                            <h4>No Classes Yet</h4>
                            <p>Join your first class using the class code provided by your teacher</p>
                            <button class="btn btn-primary mt-3" data-bs-toggle="modal" data-bs-target="#joinClassModal">
                                <i class="fas fa-plus me-2"></i>Join Class
                            </button>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($classes as $class): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="class-card h-100">
                                <div class="class-banner">
                                    <?php if (!empty($class['banner_image']) && file_exists(__DIR__ . '/../../public/' . $class['banner_image'])): ?>
                                        <img src="/<?= htmlspecialchars($class['banner_image']) ?>" alt="Class Banner">
                                    <?php endif; ?>
                                    <div class="class-banner-placeholder">
                                        <i class="fas fa-book"></i>
                                    </div>
                                </div>
                                
                                <div class="text-center">
                                    <div class="class-code-badge">
                                        <i class="fas fa-key me-2"></i><?= htmlspecialchars($class['class_code']) ?>
                                    </div>
                                </div>
                                
                                <div class="class-body">
                                    <h5 class="class-title"><?= htmlspecialchars($class['class_name']) ?></h5>
                                    
                                    <p class="teacher-name">
                                        <i class="fas fa-chalkboard-teacher me-1"></i>
                                        <?= htmlspecialchars($class['teacher_name']) ?>
                                    </p>
                                    
                                    <?php if (!empty($class['description'])): ?>
                                        <p class="class-description">
                                            <?= htmlspecialchars(substr($class['description'], 0, 80)) ?>
                                            <?= strlen($class['description']) > 80 ? '...' : '' ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <div class="class-stats">
                                        <div class="stat-item">
                                            <i class="fas fa-calendar-alt"></i>
                                            <span>Joined <?= date('M d, Y', strtotime($class['joined_at'])) ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="class-actions">
                                        <a href="/classroom/view?id=<?= $class['id'] ?>" class="btn btn-outline-primary btn-class">
                                            <i class="fas fa-enter me-1"></i>Enter Class
                                        </a>
                                        <button class="btn btn-outline-secondary btn-class" onclick="copyClassCode('<?= htmlspecialchars($class['class_code']) ?>')">
                                            <i class="fas fa-copy me-1"></i>Copy Code
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Floating Join Button -->
    <button class="join-class-btn" data-bs-toggle="modal" data-bs-target="#joinClassModal">
        <i class="fas fa-plus"></i>
    </button>
    
    <!-- Join Class Modal -->
    <div class="modal fade" id="joinClassModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-door-open me-2"></i>Join a Class
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="joinClassForm">
                        <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                        
                        <div class="mb-3">
                            <label for="classCode" class="form-label">Enter Class Code</label>
                            <div class="code-input-wrapper">
                                <input type="text" class="form-control code-input" id="classCode" name="class_code" 
                                       placeholder="XXXXXX" required maxlength="6" 
                                       style="letter-spacing: 8px; text-transform: uppercase;">
                            </div>
                            <small class="text-muted">Ask your teacher for the 6-character class code</small>
                        </div>
                        
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i>
                            <strong>Tip:</strong> Class codes are case-insensitive. You can enter them in uppercase or lowercase.
                        </div>
                        
                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-sign-in-alt me-2"></i>Join Class
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="/assets/js/main.js"></script>
    
    <script>
        // Copy class code to clipboard
        function copyClassCode(code) {
            navigator.clipboard.writeText(code).then(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Copied!',
                    text: 'Class code copied to clipboard',
                    timer: 2000,
                    showConfirmButton: false
                });
            }).catch(err => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to copy code'
                });
            });
        }
        
        // Auto-format class code input
        document.getElementById('classCode').addEventListener('input', function(e) {
            // Convert to uppercase and remove non-alphanumeric characters
            let value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
            e.target.value = value;
        });
        
        // Handle form submission
        document.getElementById('joinClassForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const classCodeInput = document.getElementById('classCode');
            
            // Validate code format
            if (!/^[A-Z0-9]{6}$/.test(classCodeInput.value)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Invalid Code',
                    text: 'Please enter a valid 6-character class code'
                });
                return;
            }
            
            // Disable button during submission
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Joining...';
            
            try {
                const response = await fetch('/api/classroom/join', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Show success message
                    await Swal.fire({
                        icon: 'success',
                        title: 'Welcome!',
                        text: `You have successfully joined ${result.class.class_name}`,
                        confirmButtonText: 'Go to Class',
                        timer: 3000
                    });
                    
                    // Add new class card to grid dynamically
                    const newClassCard = `
                        <div class="col-md-6 col-lg-4">
                            <div class="class-card h-100">
                                <div class="class-banner">
                                    <div class="class-banner-placeholder">
                                        <i class="fas fa-book"></i>
                                    </div>
                                </div>
                                <div class="text-center">
                                    <div class="class-code-badge">
                                        <i class="fas fa-key me-2"></i>${result.class.class_code}
                                    </div>
                                </div>
                                <div class="class-body">
                                    <h5 class="class-title">${escapeHtml(result.class.class_name)}</h5>
                                    <p class="teacher-name">
                                        <i class="fas fa-chalkboard-teacher me-1"></i>
                                        ${escapeHtml(result.class.teacher_name)}
                                    </p>
                                    ${result.class.description ? `<p class="class-description">${escapeHtml(result.class.description.substring(0, 80))}${result.class.description.length > 80 ? '...' : ''}</p>` : ''}
                                    <div class="class-stats">
                                        <div class="stat-item">
                                            <i class="fas fa-calendar-alt"></i>
                                            <span>Joined just now</span>
                                        </div>
                                    </div>
                                    <div class="class-actions">
                                        <a href="/classroom/view?id=${result.class.id}" class="btn btn-outline-primary btn-class">
                                            <i class="fas fa-enter me-1"></i>Enter Class
                                        </a>
                                        <button class="btn btn-outline-secondary btn-class" onclick="copyClassCode('${result.class.class_code}')">
                                            <i class="fas fa-copy me-1"></i>Copy Code
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    
                    // Remove empty state if exists
                    const emptyState = document.querySelector('.empty-state');
                    if (emptyState) {
                        emptyState.parentElement.innerHTML = '';
                    }
                    
                    // Add new card to grid
                    document.getElementById('classesGrid').insertAdjacentHTML('beforeend', newClassCard);
                    
                    // Close modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('joinClassModal'));
                    modal.hide();
                    
                    // Reset form
                    this.reset();
                    
                } else {
                    throw new Error(result.error || 'Failed to join class');
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message
                });
            } finally {
                // Re-enable button
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-sign-in-alt me-2"></i>Join Class';
            }
        });
        
        // Helper function to escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Focus on code input when modal opens
        document.getElementById('joinClassModal').addEventListener('shown.bs.modal', function() {
            document.getElementById('classCode').focus();
        });
    </script>
</body>
</html>
