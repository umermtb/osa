<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$page_title = 'Monthly Analysis';
$current_session = getCurrentSession();

ob_start();
?>
<style>
    .table th { border-top: none; font-weight: 600; }
    .badge { font-size: 0.75em; }
</style>

<?php
// Get date range from form or default
$session_start = $conn->query("
    SELECT MIN(DATE_FORMAT(created_at, '%Y-%m')) as start_month 
    FROM students 
    WHERE session = '$current_session'
")->fetch_assoc()['start_month'];

$start_date = $_GET['start_date'] ?? $session_start;
$end_date = $_GET['end_date'] ?? date('Y-m');

$months = [];
$start = new DateTime($start_date . '-01');
$end = new DateTime($end_date . '-01');

while ($start <= $end) {
    $months[] = $start->format('Y-m');
    $start->modify('+1 month');
}

// Get monthly comparison data
$monthly_data = [];
foreach ($months as $month) {
    // Class-wise data for this month - only students who paid fee
    $class_data = $conn->query("
        SELECT 
            c.class_name,
            COUNT(DISTINCT s.id) as total_students,
            SUM(CASE WHEN s.gender = 'male' THEN 1 ELSE 0 END) as male_count,
            SUM(CASE WHEN s.gender = 'female' THEN 1 ELSE 0 END) as female_count
        FROM classes c
        LEFT JOIN students s ON c.id = s.class_id 
            AND s.status = 'active' 
            AND s.session = '$current_session'
        LEFT JOIN fee_payments fp ON s.id = fp.student_id 
            AND fp.month_year = '$month' 
            AND fp.status IN ('paid', 'partial')
        WHERE fp.id IS NOT NULL OR s.id IS NULL
        GROUP BY c.id, c.class_name
        ORDER BY c.class_name
    ");
    
    $classes = [];
    while ($row = $class_data->fetch_assoc()) {
        $classes[] = $row;
    }
    
    // Subject-wise data - only students who paid fee for this month
    $subject_data = $conn->query("
        SELECT 
            s.subject_name,
            COUNT(DISTINCT CASE WHEN fp.id IS NOT NULL THEN ss.student_id END) as enrolled_students
        FROM subjects s
        LEFT JOIN student_subjects ss ON s.id = ss.subject_id AND ss.status = 'active'
        LEFT JOIN students st ON ss.student_id = st.id 
            AND st.status = 'active' 
            AND st.session = '$current_session'
        LEFT JOIN fee_payments fp ON st.id = fp.student_id 
            AND fp.month_year = '$month' 
            AND fp.status IN ('paid', 'partial')
        GROUP BY s.id, s.subject_name
        ORDER BY s.subject_name
    ");
    
    $subjects = [];
    while ($row = $subject_data->fetch_assoc()) {
        $subjects[] = $row;
    }
    
    // Revenue data - using teacher_earnings table like dashboard
    $revenue_result = $conn->query("
        SELECT 
            COALESCE(SUM(te.gross_amount), 0) as total_revenue,
            COUNT(DISTINCT te.teacher_id) as paying_students
        FROM teacher_earnings te
        WHERE te.session = '$current_session' 
        AND te.month_year = '$month'
    ");
    $revenue = $revenue_result ? $revenue_result->fetch_assoc() : ['total_revenue' => 0, 'paying_students' => 0];
    
    // Attendance data - check if data exists for this month
    $attendance_result = $conn->query("
        SELECT 
            COUNT(a.id) as total_records,
            SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
            CASE 
                WHEN COUNT(a.id) > 0 THEN ROUND((SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(a.id)) * 100, 1)
                ELSE 0 
            END as attendance_rate
        FROM attendance a
        JOIN students s ON a.student_id = s.id
        WHERE s.session = '$current_session' 
        AND s.status = 'active'
        AND DATE_FORMAT(a.attendance_date, '%Y-%m') = '$month'
    ");
    $attendance = $attendance_result ? $attendance_result->fetch_assoc() : ['total_records' => 0, 'present_count' => 0, 'attendance_rate' => 0];
    
    $monthly_data[$month] = [
        'classes' => $classes,
        'subjects' => $subjects,
        'revenue' => $revenue,
        'attendance' => $attendance
    ];
}
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-chart-line"></i> Monthly Analysis Report</h2>
    <div class="badge bg-info fs-6">Session: <?= $current_session ?></div>
</div>

<!-- Date Range Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Start Date</label>
                <input type="month" class="form-control" name="start_date" value="<?= $start_date ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">End Date</label>
                <input type="month" class="form-control" name="end_date" value="<?= $end_date ?>" required>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Generate Report
                </button>
                <a href="analysis.php" class="btn btn-outline-secondary ms-2">
                    <i class="fas fa-refresh"></i> Reset
                </a>
            </div>
        </form>
    </div>
</div>

                <!-- Month-wise Comparison Table -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-table"></i> Month-wise Analysis Since Session Start</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Month</th>
                                        <th>9th Class</th>
                                        <th>10th Class</th>
                                        <th>11th Class</th>
                                        <th>12th Class</th>
                                        <th>Total Students</th>
                                        <th>Boys</th>
                                        <th>Girls</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($months as $month): ?>
                                        <?php 
                                        $data = $monthly_data[$month];
                                        $total_students = array_sum(array_column($data['classes'], 'total_students'));
                                        $total_boys = array_sum(array_column($data['classes'], 'male_count'));
                                        $total_girls = array_sum(array_column($data['classes'], 'female_count'));
                                        ?>
                                        <tr>
                                            <td><strong><?= date('M Y', strtotime($month . '-01')) ?></strong></td>
                                            <td><span class="badge bg-primary"><?= $data['classes'][0]['total_students'] ?? 0 ?></span></td>
                                            <td><span class="badge bg-success"><?= $data['classes'][1]['total_students'] ?? 0 ?></span></td>
                                            <td><span class="badge bg-warning"><?= $data['classes'][2]['total_students'] ?? 0 ?></span></td>
                                            <td><span class="badge bg-info"><?= $data['classes'][3]['total_students'] ?? 0 ?></span></td>
                                            <td><strong><?= $total_students ?></strong></td>
                                            <td><span class="badge bg-primary"><?= $total_boys ?></span></td>
                                            <td><span class="badge bg-danger"><?= $total_girls ?></span></td>
                                            <td>Rs. <?= number_format($data['revenue']['total_revenue'] ?? 0, 0) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>



                <!-- Subject-wise Monthly Comparison -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-book"></i> Subject-wise Monthly Enrollment</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th>Subject</th>
                                        <?php foreach ($months as $month): ?>
                                            <th><?= date('M', strtotime($month . '-01')) ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $all_subjects = $conn->query("SELECT subject_name FROM subjects ORDER BY subject_name");
                                    while ($subject = $all_subjects->fetch_assoc()): 
                                    ?>
                                        <tr>
                                            <td><strong><?= $subject['subject_name'] ?></strong></td>
                                            <?php foreach ($months as $month): ?>
                                                <?php 
                                                $count = 0;
                                                foreach ($monthly_data[$month]['subjects'] as $sub) {
                                                    if ($sub['subject_name'] === $subject['subject_name']) {
                                                        $count = $sub['enrolled_students'];
                                                        break;
                                                    }
                                                }
                                                ?>
                                                <td><span class="badge bg-info"><?= $count ?></span></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>



                    
            


<?php
$content = ob_get_clean();
require_once 'layout.php';
?>