<nav class="col-md-3 col-lg-2 d-md-block bg-white sidebar collapse px-3 py-4 shadow-sm" style="position: fixed; top: 70px; height: calc(100vh - 70px); overflow-y: auto;">
    <div class="position-sticky">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/dashboard') !== false ? 'active fw-bold' : 'text-dark' ?>" href="/dashboard">
                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/classroom') !== false ? 'active fw-bold' : 'text-dark' ?>" href="/classroom">
                    <i class="fas fa-chalkboard me-2"></i> My Classes
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/attendance') !== false ? 'active fw-bold' : 'text-dark' ?>" href="/attendance/my">
                    <i class="fas fa-user-check me-2"></i> My Attendance
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/assignments') !== false ? 'active fw-bold' : 'text-dark' ?>" href="/assignments/my">
                    <i class="fas fa-book me-2"></i> My Assignments
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/quizzes') !== false ? 'active fw-bold' : 'text-dark' ?>" href="/quizzes/my">
                    <i class="fas fa-question-circle me-2"></i> My Quizzes
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/results') !== false ? 'active fw-bold' : 'text-dark' ?>" href="/results/my">
                    <i class="fas fa-chart-line me-2"></i> My Results
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/timetable') !== false ? 'active fw-bold' : 'text-dark' ?>" href="/timetable">
                    <i class="fas fa-calendar-alt me-2"></i> Timetable
                </a>
            </li>
        </ul>
    </div>
</nav>
<style>
.sidebar .nav-link { color: #333; padding: 10px 15px; border-radius: 8px; margin-bottom: 5px; }
.sidebar .nav-link:hover { background-color: #f8f9fa; }
.sidebar .nav-link.active { background-color: #0d6efd; color: white !important; }
</style>
