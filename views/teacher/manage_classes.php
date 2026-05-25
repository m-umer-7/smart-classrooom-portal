<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Classes - Smart Classroom</title>
    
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
            color: #667eea;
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
            color: #667eea;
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
        
        .add-class-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            font-size: 1.8rem;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            transition: transform 0.2s, box-shadow 0.2s;
            z-index: 1000;
        }
        
        .add-class-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }
        
        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px 12px 0 0;
        }
        
        .modal-body {
            padding: 30px;
        }
        
        .form-label {
            font-weight: 500;
            color: #333;
        }
        
        .file-upload-area {
            border: 2px dashed #ddd;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.2s, background-color 0.2s;
        }
        
        .file-upload-area:hover {
            border-color: #667eea;
            background-color: #f8f9ff;
        }
        
        .file-upload-area i {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .preview-image {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            margin-top: 15px;
            display: none;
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
                        <i class="fas fa-chalkboard-teacher me-2"></i>My Classes
                    </h2>
                    <p class="text-muted">Manage your classrooms and students</p>
                </div>
            </div>
            
            <!-- Classes Grid -->
            <div class="row g-4" id="classesGrid">
                <?php if (empty($classes)): ?>
                    <div class="col-12">
                        <div class="empty-state">
                            <i class="fas fa-chalkboard"></i>
                            <h4>No Classes Yet</h4>
                            <p>Create your first classroom to get started</p>
                            <button class="btn btn-primary mt-3" data-bs-toggle="modal" data-bs-target="#createClassModal">
                                <i class="fas fa-plus me-2"></i>Create Class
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
                                    
                                    <?php if (!empty($class['description'])): ?>
                                        <p class="class-description">
                                            <?= htmlspecialchars(substr($class['description'], 0, 80)) ?>
                                            <?= strlen($class['description']) > 80 ? '...' : '' ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <div class="class-stats">
                                        <div class="stat-item">
                                            <i class="fas fa-users"></i>
                                            <span><?= $classModel->getEnrollmentCount($class['id']) ?> students</span>
                                        </div>
                                        <div class="stat-item">
                                            <i class="fas fa-file-alt"></i>
                                            <span><?= count($classModel->getRecentAssignments($class['id'])) ?> assignments</span>
                                        </div>
                                    </div>
                                    
                                    <div class="class-actions">
                                        <a href="/classroom/view?id=<?= $class['id'] ?>" class="btn btn-outline-primary btn-class">
                                            <i class="fas fa-eye me-1"></i>View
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
    
    <!-- Floating Add Button -->
    <button class="add-class-btn" data-bs-toggle="modal" data-bs-target="#createClassModal">
        <i class="fas fa-plus"></i>
    </button>
    
    <!-- Create Class Modal -->
    <div class="modal fade" id="createClassModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2"></i>Create New Classroom
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="createClassForm" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                        
                        <div class="mb-3">
                            <label for="className" class="form-label">Class Name *</label>
                            <input type="text" class="form-control" id="className" name="class_name" 
                                   placeholder="e.g., Mathematics 101" required maxlength="100">
                        </div>
                        
                        <div class="mb-3">
                            <label for="department" class="form-label">Department (Optional)</label>
                            <select class="form-select" id="department" name="department_id">
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['id'] ?>"><?= htmlspecialchars($dept['department_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description (Optional)</label>
                            <textarea class="form-control" id="description" name="description" 
                                      rows="3" placeholder="Brief description of the class..." maxlength="500"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Banner Image (Optional)</label>
                            <div class="file-upload-area" onclick="document.getElementById('bannerInput').click()">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p class="mb-0">Click to upload or drag and drop</p>
                                <small class="text-muted">JPG, PNG, GIF (Max 2MB)</small>
                                <input type="file" id="bannerInput" name="banner" accept="image/*" style="display: none;" onchange="previewImage(this)">
                            </div>
                            <img id="imagePreview" class="preview-image" alt="Preview">
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-plus-circle me-2"></i>Create Classroom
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
        
        // Preview uploaded image
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const file = input.files[0];
            
            if (file) {
                // Validate file size (2MB)
                if (file.size > 2 * 1024 * 1024) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'File Too Large',
                        text: 'Maximum file size is 2MB'
                    });
                    input.value = '';
                    preview.style.display = 'none';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        }
        
        // Handle form submission
        document.getElementById('createClassForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            
            // Disable button during submission
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating...';
            
            try {
                const response = await fetch('/api/classroom/create', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Show success message
                    await Swal.fire({
                        icon: 'success',
                        title: 'Class Created!',
                        html: `Class code: <strong>${result.class_code}</strong><br>Share this code with your students`,
                        confirmButtonText: 'Add Another Class',
                        cancelButtonText: 'Go to Classes',
                        showCancelButton: true
                    }).then((res) => {
                        if (res.isConfirmed) {
                            location.reload();
                        } else {
                            window.location.href = '/teacher/classes';
                        }
                    });
                } else {
                    throw new Error(result.error || 'Failed to create class');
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
                submitBtn.innerHTML = '<i class="fas fa-plus-circle me-2"></i>Create Classroom';
            }
        });
        
        // Drag and drop support
        const uploadArea = document.querySelector('.file-upload-area');
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#667eea';
            uploadArea.style.backgroundColor = '#f8f9ff';
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.style.borderColor = '#ddd';
            uploadArea.style.backgroundColor = 'transparent';
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#ddd';
            uploadArea.style.backgroundColor = 'transparent';
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                document.getElementById('bannerInput').files = files;
                previewImage({ files: files });
            }
        });
    </script>
</body>
</html>
