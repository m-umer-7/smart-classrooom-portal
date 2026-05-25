<!-- Top Navbar -->
<nav class="top-navbar">
    <div class="navbar-left">
        <button class="menu-toggle d-lg-none" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
        <h2 class="page-title"><?= $pageTitle ?? 'Dashboard' ?></h2>
    </div>
    
    <div class="navbar-right">
        <!-- Notifications -->
        <div class="dropdown notification-dropdown">
            <button class="btn btn-light position-relative" data-bs-toggle="dropdown">
                <i class="fas fa-bell"></i>
                <span class="notification-badge">3</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end notification-menu">
                <div class="dropdown-header">Notifications</div>
                <a href="#" class="dropdown-item">
                    <div class="notification-item">
                        <i class="fas fa-exclamation-circle text-warning"></i>
                        <div>
                            <p class="mb-0">Assignment due tomorrow</p>
                            <small class="text-muted">Mathematics 101</small>
                        </div>
                    </div>
                </a>
                <a href="#" class="dropdown-item">
                    <div class="notification-item">
                        <i class="fas fa-info-circle text-info"></i>
                        <div>
                            <p class="mb-0">New quiz available</p>
                            <small class="text-muted">Physics Lab</small>
                        </div>
                    </div>
                </a>
                <a href="#" class="dropdown-item">
                    <div class="notification-item">
                        <i class="fas fa-check-circle text-success"></i>
                        <div>
                            <p class="mb-0">Assignment graded</p>
                            <small class="text-muted">English Literature</small>
                        </div>
                    </div>
                </a>
                <div class="dropdown-footer text-center">
                    <a href="/notifications">View All</a>
                </div>
            </div>
        </div>
        
        <!-- User Profile -->
        <div class="dropdown user-dropdown">
            <button class="btn btn-light d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                <?php if (!empty(Auth::user()['profile_image'])): ?>
                    <img src="/<?= htmlspecialchars(Auth::user()['profile_image']) ?>" alt="Profile" class="user-avatar">
                <?php else: ?>
                    <div class="user-avatar-placeholder">
                        <?= strtoupper(substr(Auth::user()['name'], 0, 1)) ?>
                    </div>
                <?php endif; ?>
                <span class="user-name d-none d-md-inline"><?= htmlspecialchars(Auth::user()['name']) ?></span>
                <i class="fas fa-chevron-down"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end">
                <a href="/profile" class="dropdown-item">
                    <i class="fas fa-user me-2"></i>Profile
                </a>
                <a href="/settings" class="dropdown-item">
                    <i class="fas fa-cog me-2"></i>Settings
                </a>
                <div class="dropdown-divider"></div>
                <a href="/logout" class="dropdown-item text-danger">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<style>
    .top-navbar {
        background: #fff;
        padding: 15px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid #eee;
        position: sticky;
        top: 0;
        z-index: 999;
    }
    
    .navbar-left {
        display: flex;
        align-items: center;
        gap: 20px;
    }
    
    .menu-toggle {
        background: none;
        border: none;
        font-size: 1.3rem;
        cursor: pointer;
        color: #666;
    }
    
    .page-title {
        font-size: 1.3rem;
        font-weight: 600;
        color: #333;
        margin: 0;
    }
    
    .navbar-right {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .notification-dropdown .btn {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        color: #666;
    }
    
    .notification-badge {
        position: absolute;
        top: -2px;
        right: -2px;
        background: #f5576c;
        color: white;
        font-size: 0.7rem;
        padding: 2px 6px;
        border-radius: 10px;
        min-width: 18px;
        text-align: center;
    }
    
    .notification-menu {
        width: 320px;
        max-height: 400px;
        overflow-y: auto;
    }
    
    .notification-item {
        display: flex;
        gap: 12px;
        padding: 10px 0;
    }
    
    .notification-item i {
        font-size: 1.2rem;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(0,0,0,0.05);
        border-radius: 50%;
    }
    
    .dropdown-footer {
        padding: 10px;
        border-top: 1px solid #eee;
    }
    
    .dropdown-footer a {
        color: #667eea;
        text-decoration: none;
        font-weight: 500;
    }
    
    .user-dropdown .btn {
        padding: 8px 15px;
        border-radius: 30px;
    }
    
    .user-avatar {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        object-fit: cover;
    }
    
    .user-avatar-placeholder {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
    }
    
    .user-name {
        font-weight: 500;
        color: #333;
    }
    
    @media (max-width: 768px) {
        .top-navbar {
            padding: 15px 20px;
        }
        
        .page-title {
            font-size: 1.1rem;
        }
    }
</style>

<script>
    document.getElementById('menuToggle')?.addEventListener('click', function() {
        document.querySelector('.main-content').classList.toggle('sidebar-open');
    });
</script>
