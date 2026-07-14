<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$teacher_id = $_SESSION['user_id'];
$current_session = getCurrentSession();

// Get session start date
$session_year = explode('-', $current_session)[0];
$session_start = $session_year . '-04-01'; // April 1st
$current_date = date('Y-m-d');

// Default date range
$start_date = $_GET['start_date'] ?? $session_start;
$end_date = $_GET['end_date'] ?? $current_date;

// Get teacher's classes
$teacher_classes = $conn->query("
    SELECT DISTINCT c.id, c.class_name
    FROM teacher_subjects ts
    JOIN classes c ON ts.class_id = c.id
    WHERE ts.teacher_id = $teacher_id
    ORDER BY c.id
");

$classes = [];
while ($class = $teacher_classes->fetch_assoc()) {
    $classes[] = $class;
}

ob_start();
?>

<style>
    .page-title { color: #2c3e50; font-weight: 600; margin-bottom: 5px; }
    .page-subtitle { color: #6c757d; margin-bottom: 0; font-size: 1rem; }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-header mb-4">
                <h2 class="page-title"><i class="fas fa-chart-line me-2"></i>Teacher Analysis</h2>
                <p class="page-subtitle">Monthly performance analysis for your classes</p>
            </div>

            <!-- Date Range Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Start Date</label>
                            <input type="date" class="form-control" name="start_date" value="<?= htmlspecialchars($start_date, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">End Date</label>
                            <input type="date" class="form-control" name="end_date" value="<?= htmlspecialchars($end_date, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-chart-bar me-1"></i>Generate Report
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Analysis Report -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-table me-2"></i>Monthly Analysis Report</h5>
                    <small class="text-muted">Period: <?= date('M d, Y', strtotime($start_date)) ?> to <?= date('M d, Y', strtotime($end_date)) ?></small>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Month</th>
                                    <?php foreach ($classes as $class): ?>
                                        <th><?= $class['class_name'] ?></th>
                                    <?php endforeach; ?>
                                    <th>Total Students</th>
                                    <th>Boys</th>
                                    <th>Girls</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody id="analysis-data">
                                <?php
                                // Generate months between start and end date
                                $start = new DateTime($start_date);
                                $end = new DateTime($end_date);
                                $start->modify('first day of this month');
                                
                                while ($start <= $end) {
                                    $month_year = $start->format('Y-m');
                                    $month_name = $start->format('M Y');
                                    
                                    echo "<tr>";
                                    echo "<td><strong>$month_name</strong></td>";
                                    
                                    // Class-wise student counts
                                    $total_students = 0;
                                    $total_boys = 0;
                                    $total_girls = 0;
                                    
                                    foreach ($classes as $class) {
                                        $class_students = $conn->query("
                                            SELECT COUNT(DISTINCT s.id) as count,
                                                   COUNT(DISTINCT CASE WHEN s.gender = 'male' THEN s.id END) as boys,
                                                   COUNT(DISTINCT CASE WHEN s.gender = 'female' THEN s.id END) as girls
                                            FROM students s
                                            JOIN student_subjects ss ON s.id = ss.student_id
                                            JOIN teacher_subjects ts ON ss.subject_id = ts.subject_id AND s.class_id = ts.class_id
                                            WHERE s.class_id = {$class['id']} 
                                            AND ts.teacher_id = $teacher_id
                                            AND s.status = 'active' 
                                            AND ss.status = 'active'
                                            AND s.session = '$current_session'
                                            AND ss.session = '$current_session'
                                            AND s.created_at <= '$month_year-31'
                                        ")->fetch_assoc();
                                        
                                        $count = $class_students['count'];
                                        $total_students += $count;
                                        $total_boys += $class_students['boys'];
                                        $total_girls += $class_students['girls'];
                                        
                                        echo "<td><span class='badge bg-primary'>$count</span></td>";
                                    }
                                    
                                    // Get revenue for this month - calculate from fee payments
                                    $revenue_result = $conn->query("
                                        SELECT SUM(
                                            CASE 
                                                WHEN s.class_id IN (1,2) THEN 1000 * 0.84
                                                WHEN sub.subject_name IN ('English', 'Urdu') THEN 750 * 0.84
                                                ELSE 1500 * 0.84
                                            END
                                        ) as revenue
                                        FROM fee_payments fp
                                        JOIN students s ON fp.student_id = s.id
                                        JOIN student_subjects ss ON s.id = ss.student_id
                                        JOIN subjects sub ON ss.subject_id = sub.id
                                        JOIN teacher_subjects ts ON sub.id = ts.subject_id AND s.class_id = ts.class_id
                                        WHERE ts.teacher_id = $teacher_id
                                        AND fp.month_year = '$month_year'
                                        AND fp.status IN ('paid', 'partial')
                                        AND ss.status = 'active'
                                        AND ss.session = '$current_session'
                                    ");
                                    $revenue = $revenue_result ? ($revenue_result->fetch_assoc()['revenue'] ?? 0) : 0;
                                    
                                    echo "<td><span class='badge bg-success'>$total_students</span></td>";
                                    echo "<td><span class='badge bg-info'>$total_boys</span></td>";
                                    echo "<td><span class='badge bg-warning'>$total_girls</span></td>";
                                    echo "<td><strong>₨ " . number_format($revenue, 0) . "</strong></td>";
                                    echo "</tr>";
                                    
                                    $start->modify('+1 month');
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
$page_title = 'Teacher Analysis';
require_once 'layout.php';
?>