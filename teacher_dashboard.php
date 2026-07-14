<?php
require_once 'config.php';
requireLogin();

// Ensure only teachers can access this dashboard
if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$teacher_id = $_SESSION['user_id'];
$current_session = getCurrentSession();
$current_month = date('Y-m');

// Get teacher's classes and student counts
$teacher_classes = $conn->query("
    SELECT DISTINCT c.class_name, c.id as class_id, s.subject_name,
           COUNT(DISTINCT st.id) as student_count
    FROM teacher_subjects ts
    JOIN classes c ON ts.class_id = c.id
    JOIN subjects s ON ts.subject_id = s.id
    LEFT JOIN students st ON st.class_id = c.id AND st.status = 'active' AND st.session = '$current_session'
    WHERE ts.teacher_id = $teacher_id
    GROUP BY c.id, s.id
    ORDER BY c.class_name, s.subject_name
");

// Get teacher's monthly revenue (after expenses)
$revenue_query = $conn->query("
    SELECT SUM(te.teacher_share) as gross_revenue
    FROM teacher_earnings te 
    WHERE te.teacher_id = $teacher_id AND te.month_year = '$current_month' AND te.session = '$current_session'
");
$gross_revenue = $revenue_query->fetch_assoc()['gross_revenue'] ?? 0;

// Calculate teacher's expense share using new method
$teacher_expense_share = 0;
if ($gross_revenue > 0) {
    // Get group totals for expense calculation
    $group_totals_query = $conn->query("
        SELECT 
            SUM(CASE WHEN te.class_id <= 2 THEN te.gross_amount ELSE 0 END) as school_total,
            SUM(CASE WHEN te.class_id > 2 THEN te.gross_amount ELSE 0 END) as college_total,
            SUM(te.gross_amount) as both_total
        FROM teacher_earnings te 
        WHERE te.month_year = '$current_month' AND te.session = '$current_session' AND te.gross_amount > 0
    ");
    $group_totals = $group_totals_query->fetch_assoc();
    
    // Get teacher's collected fees by class type
    $teacher_fees_query = $conn->query("
        SELECT 
            te.gross_amount,
            CASE WHEN te.class_id <= 2 THEN 'school' ELSE 'college' END as group_type
        FROM teacher_earnings te 
        WHERE te.teacher_id = $teacher_id AND te.month_year = '$current_month' AND te.session = '$current_session'
    ");
    
    while ($fee = $teacher_fees_query->fetch_assoc()) {
        $teacher_collected_fee = $fee['gross_amount'];
        $is_school = ($fee['group_type'] === 'school');
        
        // Get applicable expenses for this teacher
        $expense_query = $conn->query("SELECT amount, apply_to_school, apply_to_college FROM expenses WHERE DATE_FORMAT(expense_date, '%Y-%m') = '$current_month'");
        while ($exp = $expense_query->fetch_assoc()) {
            if (($exp['apply_to_school'] == 1 && $exp['apply_to_college'] == 1) || 
                ($is_school && $exp['apply_to_school'] == 1) || 
                (!$is_school && $exp['apply_to_college'] == 1)) {
                
                $group_total = ($exp['apply_to_school'] == 1 && $exp['apply_to_college'] == 1) ? $group_totals['both_total'] : 
                              ($is_school ? $group_totals['school_total'] : $group_totals['college_total']);
                
                if ($group_total > 0) {
                    $teacher_expense_share += ($exp['amount'] * $teacher_collected_fee) / $group_total;
                }
            }
        }
    }
}

$monthly_revenue = $gross_revenue - $teacher_expense_share;

// Get pending fees count for teacher's classes
$pending_fees = $conn->query("
    SELECT COUNT(DISTINCT s.id) as pending_count
    FROM students s
    JOIN teacher_subjects ts ON s.class_id = ts.class_id
    LEFT JOIN fee_payments fp ON s.id = fp.student_id AND fp.month_year = '$current_month'
    WHERE ts.teacher_id = $teacher_id 
    AND s.status = 'active' 
    AND s.session = '$current_session'
    AND (fp.status IS NULL OR fp.status != 'paid')
")->fetch_assoc()['pending_count'] ?? 0;

// Get total students taught by teacher (enrolled in teacher's subjects)
$total_students = $conn->query("
    SELECT COUNT(DISTINCT ss.student_id) as total_count
    FROM student_subjects ss
    JOIN teacher_subjects ts ON ss.subject_id = ts.subject_id
    JOIN students s ON ss.student_id = s.id
    WHERE ts.teacher_id = $teacher_id 
    AND ts.class_id = s.class_id
    AND ss.status = 'active'
    AND ss.session = '$current_session'
    AND s.status = 'active'
    AND s.session = '$current_session'
")->fetch_assoc()['total_count'] ?? 0;

ob_start();
?>

<style>
    .stat-card { background: linear-gradient(135deg, var(--bs-primary) 0%, var(--bs-info) 100%); }
    .stat-card.success { background: linear-gradient(135deg, var(--bs-success) 0%, var(--bs-info) 100%); }
    .stat-card.warning { background: linear-gradient(135deg, var(--bs-warning) 0%, #e0a800 100%); }
    .stat-card.danger { background: linear-gradient(135deg, var(--bs-danger) 0%, #c82333 100%); }
    .page-title { color: #2c3e50; font-weight: 600; margin-bottom: 5px; }
    .page-subtitle { color: #6c757d; margin-bottom: 0; font-size: 1rem; }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-header mb-4 d-none d-md-block">
                 <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%); color: #333;">

                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="mb-2"><i class="fas fa-tachometer-alt me-2"></i>Teacher Dashboard</h2>
                            <h4 class="mb-0">Welcome back, <?= htmlspecialchars($_SESSION['name']) ?>!</h4>
                            <small class="opacity-75"><?= date('l, F j, Y') ?></small>
                        </div>
                        <div class="col-md-4 text-end">
                            <i class="fas fa-user-tie" style="font-size: 3rem; opacity: 0.3;"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-lg-4 col-md-6 mb-3">
                    <div class="card text-white stat-card shadow">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Monthly Revenue</h6>
                                    <h4 class="mb-0">₨ <?= number_format($monthly_revenue, 0) ?></h4>
                                    <small class="opacity-75"><?= date('F Y') ?></small>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-money-bill-wave fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 mb-3">
                    <div class="card text-white stat-card success shadow">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Total Students</h6>
                                    <h4 class="mb-0"><?= $total_students ?></h4>
                                    <small class="opacity-75">Active students</small>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-users fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 mb-3">
                    <div class="card text-white stat-card warning shadow">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Pending Fees</h6>
                                    <h4 class="mb-0"><?= $pending_fees ?></h4>
                                    <small class="opacity-75">Students with pending fees</small>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-exclamation-triangle fa-2x opacity-75"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mb-4">
                <!-- Students by Class Chart -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow">
                        <div class="card-header">
                            <h5><i class="fas fa-chart-pie me-2"></i>Students by Class</h5>
                        </div>
                        <div class="card-body">
                            <div id="class-breakdown"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Classes Details -->
            <div class="card shadow">
                <div class="card-header">
                    <h5><i class="fas fa-book me-2"></i>My Teaching Schedule</h5>
                </div>
                <div class="card-body">
                    <?php if ($teacher_classes->num_rows > 0): ?>
                        <div class="row">
                            <?php while ($class = $teacher_classes->fetch_assoc()): ?>
                                <div class="col-lg-4 col-md-6 mb-3">
                                    <div class="card border-primary">
                                        <div class="card-body">
                                            <h6 class="card-title text-primary">
                                                <i class="fas fa-book me-1"></i><?= htmlspecialchars($class['subject_name']) ?>
                                            </h6>
                                            <p class="card-text">
                                                <strong>Class:</strong> <?= htmlspecialchars($class['class_name']) ?><br>
                                                <strong>Students:</strong> <?= $class['student_count'] ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>No subjects assigned yet. Please contact admin to assign subjects.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

<script>
// Get teacher's class-wise student data
fetch('api/teacher_dashboard.php?teacher_id=<?= $teacher_id ?>')
    .then(response => response.json())
    .then(data => {
        let classBreakdownHtml = '';
        (data.class_data || []).forEach(classData => {
            const malePercent = classData.total > 0 ? Math.round((classData.male / classData.total) * 100) : 0;
            const femalePercent = classData.total > 0 ? Math.round((classData.female / classData.total) * 100) : 0;
            
            classBreakdownHtml += '<div class="mb-4">' +
                '<div class="d-flex justify-content-between align-items-center mb-1">' +
                '<small class="fw-bold">' + classData.class + ' Class</small>' +
                '<small class="text-muted">' + classData.total + ' students</small></div>' +
                '<div class="d-flex mb-1">' +
                '<div class="flex-fill me-1"><div class="progress" style="height: 8px;">' +
                '<div class="progress-bar bg-primary" style="width: ' + malePercent + '%"></div></div></div>' +
                '<div class="flex-fill ms-1"><div class="progress" style="height: 8px;">' +
                '<div class="progress-bar bg-danger" style="width: ' + femalePercent + '%"></div></div></div></div>' +
                '<div class="d-flex justify-content-between">' +
                '<small class="text-primary"><i class="fas fa-mars"></i> ' + classData.male + ' Boys</small>' +
                '<small class="text-danger"><i class="fas fa-venus"></i> ' + classData.female + ' Girls</small></div></div>';
        });
        document.getElementById('class-breakdown').innerHTML = classBreakdownHtml;
    })
    .catch(error => console.error('Error:', error));
</script>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
$page_title = 'Teacher Dashboard';
require_once 'layout.php';
?>