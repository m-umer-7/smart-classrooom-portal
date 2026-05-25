<!-- Admin Dashboard -->
<div class="container-fluid">
    <!-- Stats Row -->
    <div class="row">
        <!-- Total Users Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card primary h-100">
                <div class="stat-card-body">
                    <div class="stat-label">Total Users</div>
                    <div class="stat-value"><?= number_format($stats['total_users'] ?? 0) ?></div>
                    <div class="mt-2 text-muted">
                        <small><i class="fas fa-users"></i> Active users</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Teachers Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card success h-100">
                <div class="stat-card-body">
                    <div class="stat-label">Total Teachers</div>
                    <div class="stat-value"><?= number_format($stats['total_teachers'] ?? 0) ?></div>
                    <div class="mt-2 text-muted">
                        <small><i class="fas fa-chalkboard-teacher"></i> Instructors</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Students Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card info h-100">
                <div class="stat-card-body">
                    <div class="stat-label">Total Students</div>
                    <div class="stat-value"><?= number_format($stats['total_students'] ?? 0) ?></div>
                    <div class="mt-2 text-muted">
                        <small><i class="fas fa-user-graduate"></i> Enrolled</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Classes Card -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="stat-card warning h-100">
                <div class="stat-card-body">
                    <div class="stat-label">Total Classes</div>
                    <div class="stat-value"><?= number_format($stats['total_classes'] ?? 0) ?></div>
                    <div class="mt-2 text-muted">
                        <small><i class="fas fa-chalkboard"></i> Active classes</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row">
        <!-- User Growth Chart -->
        <div class="col-lg-8">
            <div class="content-card">
                <div class="content-card-header">
                    <h5 class="content-card-title">User Growth Overview</h5>
                    <button class="btn btn-sm btn-primary" onclick="refreshCharts()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div class="content-card-body">
                    <canvas id="userGrowthChart" height="80"></canvas>
                </div>
            </div>
        </div>

        <!-- Department Distribution -->
        <div class="col-lg-4">
            <div class="content-card">
                <div class="content-card-header">
                    <h5 class="content-card-title">Departments</h5>
                </div>
                <div class="content-card-body">
                    <canvas id="departmentChart" height="220"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity & Classes -->
    <div class="row">
        <!-- Recent Activity -->
        <div class="col-lg-8">
            <div class="content-card">
                <div class="content-card-header">
                    <h5 class="content-card-title">Recent System Activity</h5>
                    <a href="/logs" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="content-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>IP Address</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($stats['recent_activity'])): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No recent activity</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($stats['recent_activity'] as $activity): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($activity['user_id']) ?></td>
                                        <td><?= htmlspecialchars($activity['action']) ?></td>
                                        <td><code><?= htmlspecialchars($activity['ip_address']) ?></code></td>
                                        <td><?= date('M d, Y H:i', strtotime($activity['created_at'])) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-lg-4">
            <div class="content-card">
                <div class="content-card-header">
                    <h5 class="content-card-title">Quick Actions</h5>
                </div>
                <div class="content-card-body">
                    <div class="d-grid gap-2">
                        <a href="/users?action=create" class="btn btn-primary">
                            <i class="fas fa-plus-circle me-2"></i> Add New User
                        </a>
                        <a href="/classes?action=create" class="btn btn-success">
                            <i class="fas fa-plus-circle me-2"></i> Create Class
                        </a>
                        <a href="/departments" class="btn btn-info text-white">
                            <i class="fas fa-building me-2"></i> Manage Departments
                        </a>
                        <a href="/reports" class="btn btn-warning">
                            <i class="fas fa-file-download me-2"></i> Generate Reports
                        </a>
                    </div>
                </div>
            </div>

            <!-- System Status -->
            <div class="content-card mt-4">
                <div class="content-card-header">
                    <h5 class="content-card-title">System Status</h5>
                </div>
                <div class="content-card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Database</span>
                            <span class="text-success"><i class="fas fa-check-circle"></i> Online</span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>File Storage</span>
                            <span class="text-success"><i class="fas fa-check-circle"></i> Available</span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Email Service</span>
                            <span class="text-warning"><i class="fas fa-exclamation-circle"></i> Not Configured</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// User Growth Chart
const userGrowthCtx = document.getElementById('userGrowthChart').getContext('2d');
new Chart(userGrowthCtx, {
    type: 'line',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [{
            label: 'Users',
            data: [65, 78, 90, 115, 140, <?= $stats['total_users'] ?? 150 ?>],
            borderColor: '#4e73df',
            backgroundColor: 'rgba(78, 115, 223, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Department Chart
const deptCtx = document.getElementById('departmentChart').getContext('2d');
new Chart(deptCtx, {
    type: 'doughnut',
    data: {
        labels: ['Computer Science', 'Engineering', 'Business', 'Arts', 'Science'],
        datasets: [{
            data: [30, 25, 20, 15, 10],
            backgroundColor: [
                '#4e73df',
                '#1cc88a',
                '#36b9cc',
                '#f6c23e',
                '#e74a3b'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

function refreshCharts() {
    location.reload();
}
</script>
