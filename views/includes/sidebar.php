<!-- Sidebar Navigation -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="/dashboard" class="sidebar-brand">
            <i class="fas fa-graduation-cap"></i>
            <span>Smart Classroom</span>
        </a>
        <button class="sidebar-toggle d-lg-none" id="sidebarToggle">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <ul class="sidebar-menu">
        <?php if (Auth::user()['role'] === 'admin'): ?>
            <!-- Admin Menu -->
            <li class="menu-item <?= request()->path() === 'dashboard' ? 'active' : '' ?>">
                <a href="/dashboard">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'users') !== false ? 'active' : '' ?>">
                <a href="/admin/users">
                    <i class="fas fa-users"></i>
                    <span>Users</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'classes') !== false ? 'active' : '' ?>">
                <a href="/admin/classes">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>Classes</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'departments') !== false ? 'active' : '' ?>">
                <a href="/admin/departments">
                    <i class="fas fa-building"></i>
                    <span>Departments</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'logs') !== false ? 'active' : '' ?>">
                <a href="/admin/logs">
                    <i class="fas fa-history"></i>
                    <span>Activity Logs</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'settings') !== false ? 'active' : '' ?>">
                <a href="/admin/settings">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </li>
            
        <?php elseif (Auth::user()['role'] === 'teacher'): ?>
            <!-- Teacher Menu -->
            <li class="menu-item <?= request()->path() === 'dashboard' ? 'active' : '' ?>">
                <a href="/dashboard">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'classes') !== false ? 'active' : '' ?>">
                <a href="/teacher/classes">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>My Classes</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'attendance') !== false ? 'active' : '' ?>">
                <a href="/teacher/attendance">
                    <i class="fas fa-clipboard-check"></i>
                    <span>Attendance</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'assignments') !== false ? 'active' : '' ?>">
                <a href="/teacher/assignments">
                    <i class="fas fa-file-alt"></i>
                    <span>Assignments</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'quizzes') !== false ? 'active' : '' ?>">
                <a href="/teacher/quizzes">
                    <i class="fas fa-question-circle"></i>
                    <span>Quizzes</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'grades') !== false ? 'active' : '' ?>">
                <a href="/teacher/grades">
                    <i class="fas fa-star"></i>
                    <span>Grades</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'analytics') !== false ? 'active' : '' ?>">
                <a href="/teacher/analytics">
                    <i class="fas fa-chart-line"></i>
                    <span>Analytics</span>
                </a>
            </li>
            
        <?php elseif (Auth::user()['role'] === 'student'): ?>
            <!-- Student Menu -->
            <li class="menu-item <?= request()->path() === 'dashboard' ? 'active' : '' ?>">
                <a href="/dashboard">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'classes') !== false ? 'active' : '' ?>">
                <a href="/student/classes">
                    <i class="fas fa-book"></i>
                    <span>My Classes</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'attendance') !== false ? 'active' : '' ?>">
                <a href="/student/attendance">
                    <i class="fas fa-clipboard-check"></i>
                    <span>Attendance</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'assignments') !== false ? 'active' : '' ?>">
                <a href="/student/assignments">
                    <i class="fas fa-file-alt"></i>
                    <span>Assignments</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'quizzes') !== false ? 'active' : '' ?>">
                <a href="/student/quizzes">
                    <i class="fas fa-question-circle"></i>
                    <span>Quizzes</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'grades') !== false ? 'active' : '' ?>">
                <a href="/student/grades">
                    <i class="fas fa-star"></i>
                    <span>My Grades</span>
                </a>
            </li>
            <li class="menu-item <?= strpos(request()->path(), 'timetable') !== false ? 'active' : '' ?>">
                <a href="/student/timetable">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Timetable</span>
                </a>
            </li>
        <?php endif; ?>
    </ul>
    
    <div class="sidebar-footer">
        <a href="/logout" class="text-danger">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</nav>

<style>
    .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        width: 260px;
        background: #fff;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        z-index: 1000;
        transition: transform 0.3s;
        overflow-y: auto;
    }
    
    .sidebar-header {
        padding: 20px;
        border-bottom: 1px solid #eee;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .sidebar-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1.3rem;
        font-weight: bold;
        color: #667eea;
        text-decoration: none;
    }
    
    .sidebar-toggle {
        background: none;
        border: none;
        font-size: 1.2rem;
        cursor: pointer;
        color: #666;
    }
    
    .sidebar-menu {
        list-style: none;
        padding: 20px 0;
        margin: 0;
    }
    
    .menu-item a {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 20px;
        color: #666;
        text-decoration: none;
        transition: all 0.2s;
    }
    
    .menu-item a:hover,
    .menu-item.active a {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    .menu-item i {
        width: 20px;
        text-align: center;
    }
    
    .sidebar-footer {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        padding: 20px;
        border-top: 1px solid #eee;
        background: #fff;
    }
    
    .sidebar-footer a {
        display: flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        font-weight: 500;
    }
    
    @media (max-width: 991px) {
        .sidebar {
            transform: translateX(-100%);
        }
        
        .sidebar.show {
            transform: translateX(0);
        }
    }
</style>

<script>
    document.getElementById('sidebarToggle')?.addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('show');
    });
</script>
