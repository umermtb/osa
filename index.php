<?php
require_once 'config.php';
requireLogin();

// Redirect users to their respective dashboards
if ($_SESSION['role'] == 'teacher') {
    header('Location: teacher_dashboard.php');
    exit;
} elseif ($_SESSION['role'] == 'student') {
    header('Location: student_dashboard.php');
    exit;
}

$current_user = getCurrentUser();
$current_month = date('Y-m');
$page_title = 'Dashboard';

ob_start();
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<style>
    .card:hover { transform: translateY(-2px); }
    .stat-card { background: linear-gradient(135deg, var(--bs-primary) 0%, var(--bs-info) 100%); }
    .stat-card.success { background: linear-gradient(135deg, var(--bs-success) 0%, var(--bs-info) 100%); }
    .stat-card.warning { background: linear-gradient(135deg, var(--bs-warning) 0%, var(--bs-orange) 100%); }
    .stat-card.danger { background: linear-gradient(135deg, var(--bs-danger) 0%, var(--bs-pink) 100%); }
    .nav-pills .nav-link { padding: 0.375rem 0.75rem; font-size: 0.875rem; color: #495057; background-color: #f8f9fa; border: 1px solid #dee2e6; margin-right: 5px; }
    .nav-pills .nav-link.active { background-color: #0d6efd; color: white; border-color: #0d6efd; }
    .nav-pills .nav-link:hover { background-color: #e9ecef; color: #495057; }
    .page-header { }
    .page-title { color: #2c3e50; font-weight: 600; margin-bottom: 5px; }
    .page-subtitle { color: #6c757d; margin-bottom: 0; font-size: 1rem; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
   <div class="page-header d-flex justify-content-center align-items-center">
  <h2 class="page-title mb-0 me-3">
    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
  </h2>
  <p class="page-subtitle mb-0">
    Welcome back, <?= htmlspecialchars($current_user['name']) ?>!
  </p>
</div>


    <?php if (isAdmin()): ?>
        <div class="d-flex align-items-center">
            <label class="form-label me-2 mb-0">Session:</label>
            <select class="form-select" style="width: auto;" onchange="changeSession(this.value)">
                <option value="2026-27" <?= getCurrentSession() === '2026-27' ? 'selected' : '' ?>>2026-27</option>
                <option value="2025-26" <?= getCurrentSession() === '2025-26' ? 'selected' : '' ?>>2025-26</option>
                <option value="2024-25" <?= getCurrentSession() === '2024-25' ? 'selected' : '' ?>>2024-25</option>
                <option value="2023-24" <?= getCurrentSession() === '2023-24' ? 'selected' : '' ?>>2023-24</option>
            </select>
        </div>
    <?php endif; ?>
</div>

<!-- Stats Cards - Row 1 -->
<div class="row">
    <div class="col-lg-4 col-md-6 mb-2">
        <div class="card text-white" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-uppercase">Total Students</h6>
                        <h2 id="total-students">0</h2>
                        <small>Active this month</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-user-graduate fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 col-md-6 mb-2">
        <div class="card text-white" style="background: linear-gradient(135deg, #fd7e14 0%, #ffc107 100%);">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-uppercase">Monthly Revenue</h6>
                        <h2 id="monthly-revenue">Rs. 0</h2>
                        <small><?= date('F Y') ?></small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-money-bill-wave fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 col-md-6 mb-2">
        <div class="card text-white" style="background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%);">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-uppercase">Pending Fees</h6>
                        <h2 id="pending-fees">0</h2>
                        <small>Students</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-exclamation-triangle fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stats Cards - Row 2 -->
<div class="row mb-4">
    <div class="col-lg-4 col-md-6 mb-2">
        <div class="card text-white" style="background: linear-gradient(135deg, #6f42c1 0%, #0d6efd 100%);">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-uppercase">Academy Share (6%)</h6>
                        <h2 id="academy-share">Rs. 0</h2>
                        <small><?= date('F Y') ?></small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-university fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 col-md-6 mb-2">
        <div class="card text-white" style="background: linear-gradient(135deg, #666600 0%, #999933 100%);">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-uppercase">Institute Share (10%)</h6>
                        <h2 id="institute-share">Rs. 0</h2>
                        <small><?= date('F Y') ?></small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-building fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 col-md-6 mb-2">
        <div class="card text-white" style="background: linear-gradient(135deg, #854c65 0%, #A66E87 100%);">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-uppercase">Teachers Share (84%)</h6>
                        <h2 id="teachers-share">Rs. 0</h2>
                        <small><?= date('F Y') ?></small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-chalkboard-teacher fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- School vs College Distribution -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header bg-light border-bottom">
                <h5 class="mb-0 text-dark"><i class="fas fa-chart-pie text-primary me-2"></i> School vs College</h5>
            </div>
            <div class="card-body">
                <div style="height: 300px;">
                    <canvas id="schoolCollegeChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Gender Distribution by Class -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header bg-light border-bottom">
                <h5 class="mb-0 text-dark"><i class="fas fa-chart-bar text-success me-2"></i> Gender Distribution</h5>
            </div>
            <div class="card-body">
                <div id="gender-breakdown"></div>
            </div>
        </div>
    </div>

    <!-- Subject-wise Students Chart -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header bg-light border-bottom">
                <h5 class="mb-0 text-dark"><i class="fas fa-chart-bar text-warning me-2"></i> Students by Subject</h5>
            </div>
            <div class="card-body">
                <ul class="nav nav-pills nav-sm mb-3" id="subject-tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="total-tab" data-bs-toggle="pill" data-bs-target="#total" type="button" role="tab">Total</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="class9-tab" data-bs-toggle="pill" data-bs-target="#class9" type="button" role="tab">9th</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="class10-tab" data-bs-toggle="pill" data-bs-target="#class10" type="button" role="tab">10th</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="class11-tab" data-bs-toggle="pill" data-bs-target="#class11" type="button" role="tab">11th</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="class12-tab" data-bs-toggle="pill" data-bs-target="#class12" type="button" role="tab">12th</button>
                    </li>
                </ul>
                <div class="tab-content" id="subject-tab-content">
                    <div class="tab-pane fade show active" id="total" role="tabpanel">
                        <div style="height: 250px;">
                            <canvas id="subjectChart"></canvas>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="class9" role="tabpanel">
                        <div style="height: 220px;">
                            <canvas id="subjectChart9"></canvas>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="class10" role="tabpanel">
                        <div style="height: 220px;">
                            <canvas id="subjectChart10"></canvas>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="class11" role="tabpanel">
                        <div style="height: 220px;">
                            <canvas id="subjectChart11"></canvas>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="class12" role="tabpanel">
                        <div style="height: 220px;">
                            <canvas id="subjectChart12"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Schools Distribution -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header bg-light border-bottom">
                <h5 class="mb-0 text-dark"><i class="fas fa-school text-danger me-2"></i> Schools Distribution</h5>
            </div>
            <div class="card-body">
                <div id="schools-data">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header bg-light border-bottom">
                <h5 class="mb-0 text-dark"><i class="fas fa-clock text-info me-2"></i> Recent Activities</h5>
            </div>
            <div class="card-body">
                <div id="recent-activities">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header bg-light border-bottom">
                <h5 class="mb-0 text-dark"><i class="fas fa-bolt text-secondary me-2"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <?php if (isAdmin()): ?>
                    <div class="d-grid gap-2">
                        <a href="students.php" class="btn btn-outline-primary">
                            <i class="fas fa-user-plus"></i> Add Student
                        </a>
                        <a href="teachers.php" class="btn btn-outline-success">
                            <i class="fas fa-chalkboard-teacher"></i> Add Teacher
                        </a>
                        <a href="reports.php" class="btn btn-outline-info">
                            <i class="fas fa-calculator"></i> Calculate Earnings
                        </a>
                        <a href="expenses.php" class="btn btn-outline-warning">
                            <i class="fas fa-plus"></i> Add Expense
                        </a>
                    </div>
                <?php else: ?>
                    <div class="d-grid gap-2">
                        <a href="attendance.php" class="btn btn-outline-primary">
                            <i class="fas fa-calendar-check"></i> Mark Attendance
                        </a>
                        <a href="my_students.php" class="btn btn-outline-success">
                            <i class="fas fa-users"></i> My Students
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
?>

<script>
function changeSession(session) {
    fetch('change_session.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'session=' + session
    }).then(() => location.reload());
}

// Load dashboard data with retry mechanism
function loadDashboardData(retryCount = 0) {
    fetch('api/dashboard.php')
    .then(response => {
        if (!response.ok) throw new Error('Network response was not ok');
        return response.json();
    })
    .then(data => {
        document.getElementById('total-students').textContent = data.total_students || 0;
        document.getElementById('monthly-revenue').textContent = 'Rs. ' + (data.monthly_revenue || 0);
        document.getElementById('pending-fees').textContent = data.pending_fees || 0;
        document.getElementById('academy-share').textContent = 'Rs. ' + (data.academy_share || 0);
        document.getElementById('institute-share').textContent = 'Rs. ' + (data.institute_share || 0);
        document.getElementById('teachers-share').textContent = 'Rs. ' + (data.teachers_share || 0);

        // Display class numbers

        /*
        let classNumbersHtml = '';
        (data.class_labels || []).forEach((label, index) => {
            const count = data.class_data[index] || 0;
            const colors = ['primary', 'success', 'warning', 'info'];
            const color = colors[index % colors.length];
            classNumbersHtml += '<div class="d-flex justify-content-between align-items-center mb-2 p-1 border rounded">' +
                '<div><span class="fw-bold">' + label + ' Class</span><br><small class="text-muted">Total Students</small></div>' +
                '<div class="text-end"><h4 class="text-' + color + ' mb-0">' + count + '</h4></div></div>';
        });
        document.getElementById('class-numbers').innerHTML = classNumbersHtml;

        */
        
        // Calculate school vs college counts
        const schoolCount = (data.class_data[0] || 0) + (data.class_data[1] || 0); // 9th + 10th
        const collegeCount = (data.class_data[2] || 0) + (data.class_data[3] || 0); // 11th + 12th
        
        // Create school vs college chart
        createSchoolCollegeChart(schoolCount, collegeCount);
        
        // Display gender breakdown
        let genderBreakdownHtml = '';
        (data.class_gender_data || []).forEach(classData => {
            const malePercent = classData.total > 0 ? Math.round((classData.male / classData.total) * 100) : 0;
            const femalePercent = classData.total > 0 ? Math.round((classData.female / classData.total) * 100) : 0;
            
            genderBreakdownHtml += '<div class="mb-3">' +
                '<div class="d-flex justify-content-between align-items-center mb-1">' +
                '<small class="fw-bold">' + classData.class + ' Class</small>' +
                '<small class="text-muted">' + classData.total + ' students</small></div>' +
                '<div class="d-flex mb-1">' +
                '<div class="flex-fill me-1"><div class="progress" style="height: 6px;">' +
                '<div class="progress-bar bg-primary" style="width: ' + malePercent + '%"></div></div></div>' +
                '<div class="flex-fill ms-1"><div class="progress" style="height: 6px;">' +
                '<div class="progress-bar bg-danger" style="width: ' + femalePercent + '%"></div></div></div></div>' +
                '<div class="d-flex justify-content-between">' +
                '<small class="text-primary"><i class="fas fa-mars"></i> ' + classData.male + ' Boys</small>' +
                '<small class="text-danger"><i class="fas fa-venus"></i> ' + classData.female + ' Girls</small></div></div>';
        });
        document.getElementById('gender-breakdown').innerHTML = genderBreakdownHtml;
        
        // Display schools data
        let schoolsHtml = '';
        (data.schools_colleges || []).forEach(school => {
            schoolsHtml += '<div class="d-flex justify-content-between align-items-center mb-3 p-2 border rounded">' +
                '<div><span class="fw-bold">' + school.name + '</span></div>' +
                '<div class="text-end"><h5 class="text-primary mb-0">' + school.student_count + '</h5><small class="text-muted">Students</small></div></div>';
        });
        document.getElementById('schools-data').innerHTML = schoolsHtml || '<p class="text-muted">No schools data available</p>';
        


        // Subject Charts
        createSubjectChart('subjectChart', data.subject_labels, data.subject_data);
        createSubjectChart('subjectChart9', data.subject_labels_9 || [], data.subject_data_9 || []);
        createSubjectChart('subjectChart10', data.subject_labels_10 || [], data.subject_data_10 || []);
        createSubjectChart('subjectChart11', data.subject_labels_11 || [], data.subject_data_11 || []);
        createSubjectChart('subjectChart12', data.subject_labels_12 || [], data.subject_data_12 || []);

        // Recent Activities
        let activitiesHtml = '';
        (data.recent_activities || []).forEach(activity => {
            activitiesHtml += '<div class="d-flex align-items-center mb-3">' +
                '<div class="flex-shrink-0"><i class="fas ' + activity.icon + ' text-' + activity.color + '"></i></div>' +
                '<div class="flex-grow-1 ms-3"><div class="fw-bold">' + activity.title + '</div>' +
                '<small class="text-muted">' + activity.time + '</small></div></div>';
        });
        document.getElementById('recent-activities').innerHTML = activitiesHtml || '<p class="text-muted">No recent activities</p>';
    })
    .catch(error => {
        console.error('Error loading dashboard data:', error);
        if (retryCount < 2) {
            setTimeout(() => loadDashboardData(retryCount + 1), 1000);
        }
    });
}

// Load dashboard data on page load
loadDashboardData();
   
    
function createSchoolCollegeChart(schoolCount, collegeCount) {
    const canvas = document.getElementById('schoolCollegeChart');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['School (9th-10th)', 'College (11th-12th)'],
            datasets: [{
                data: [schoolCount, collegeCount],
                backgroundColor: ['#28a745', '#6f42c1'],
                borderWidth: 0,
                cutout: '60%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: {
                duration: 2000,
                easing: 'easeOutQuart'
            },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        usePointStyle: true,
                        font: { size: 11, weight: 'bold' }
                    }
                },
                datalabels: {
                    color: '#fff',
                    font: { weight: 'bold', size: 12 },
                    formatter: (value, ctx) => {
                        const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                        return value > 0 ? `${value}\n${percentage}%` : '';
                    }
                }
            },
            layout: {
                padding: {
                    top: 10,
                    bottom: 10,
                    left: 10,
                    right: 10
                }
            }
        },
        plugins: [ChartDataLabels]
    });
}

function displaySchoolsCollegesData(schoolsColleges) {
    let html = '<div class="row">';
    schoolsColleges.forEach(item => {
        const bgClass = item.type === 'School' ? 'success' : 'primary';
        html += `<div class="col-12 mb-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-1 fw-bold">${item.name}</h6>
                            <small class="text-muted">${item.location}</small>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-${bgClass} mb-1">${item.type}</span>
                            <h4 class="mb-0 text-${bgClass}">${item.student_count}</h4>
                            <small class="text-muted">Students</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>`;
    });
    html += '</div>';
    document.getElementById('schools-colleges-data').innerHTML = html;
}

function createSubjectChart(canvasId, labels, data) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Students',
                data: data,
                backgroundColor: [
                    '#36A2EB', '#FF6384', '#FFCE56', '#DD4132', '#9966FF', '#FF9F40', '#0f5132'
                ],
                borderRadius: 4
            }]
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false,
            animation: {
                duration: 1500,
                easing: 'easeOutQuart'
            },
            animations: {
                y: {
                    from: (ctx) => ctx.chart.scales.y.getPixelForValue(0)
                }
            },
            plugins: {
                legend: { display: false },
                datalabels: {
                    anchor: 'end',
                    align: 'top',
                    color: '#000',
                    font: { weight: 'bold', size: 12 },
                    formatter: (value) => value > 0 ? value : ''
                }
            },
            scales: {
                x: {
                    categoryPercentage: 0.5,
                    barPercentage: 0.7,
                    grid: { color: 'rgba(0,0,0,0.05)' }
                },
                y: {
                    beginAtZero: true,
                    suggestedMax: Math.max(...data) + 2,
                    ticks: { stepSize: 1 },
                    grid: { color: 'rgba(0,0,0,0.05)' }
                }
            }
        },
        plugins: [ChartDataLabels]
    });
}


</script>

<?php
$scripts = ob_get_clean();
require_once 'layout.php';
?>