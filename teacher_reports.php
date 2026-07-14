<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$teacher_id = $_SESSION['user_id'];
$current_session = getCurrentSession();
$current_month = date('Y-m');
$selected_month = $_GET['month'] ?? $current_month;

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
    .nav-pills .nav-link { color: #495057; background-color: #f8f9fa; border: 1px solid #dee2e6; margin-right: 5px; }
    .nav-pills .nav-link.active { background-color: #0d6efd; color: white; border-color: #0d6efd; }
    .nav-pills .nav-link:hover { background-color: #e9ecef; color: #495057; }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-header mb-4 d-none d-md-block">
                  <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%); color: #333;">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="mb-1"><i class="fas fa-chart-bar me-2"></i>Teacher Reports</h2>
                            <small class="opacity-75">Fee payment status and earnings for your classes</small>
                        </div>
                        <div class="col-md-4 text-end">
                            <form method="GET" class="d-flex align-items-center gap-2">
                                <label class="form-label mb-0 text-white">Month:</label>
                                <input type="month" class="form-control form-control-sm" name="month" value="<?= htmlspecialchars($selected_month, ENT_QUOTES, 'UTF-8') ?>" onchange="this.form.submit()" style="width: 150px;">
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="d-block d-md-none mb-3">
                <div class="card">
                    <div class="card-body p-3">
                        <form method="GET" class="d-flex align-items-center gap-2">
                            <label class="form-label mb-0">Month:</label>
                            <input type="month" class="form-control form-control-sm" name="month" value="<?= htmlspecialchars($selected_month, ENT_QUOTES, 'UTF-8') ?>" onchange="this.form.submit()">
                        </form>
                    </div>
                </div>
            </div>

            <!-- Teacher Earnings Report -->
            <div class="card">
                <div class="card-header">
                    <h5>My Earnings Report - <?= date('F Y', strtotime($selected_month . '-01')) ?></h5>
                </div>
                <div class="card-body">
                    <?php
                    // Get teacher collected fees for expense calculation
                    $teacher_fees_query = $conn->prepare("
                        SELECT 
                            te.teacher_id, te.subject_id, te.class_id, te.gross_amount,
                            CASE WHEN te.class_id <= 2 THEN 'school' ELSE 'college' END as group_type
                        FROM teacher_earnings te 
                        WHERE te.month_year = ? AND te.session = ? AND te.gross_amount > 0
                    ");
                    $teacher_fees_query->bind_param('ss', $selected_month, $current_session);
                    $teacher_fees_query->execute();
                    $teacher_fees_result = $teacher_fees_query->get_result();
                    
                    $teacher_fees = [];
                    $group_totals = ['school' => 0, 'college' => 0, 'both' => 0];
                    
                    while ($fee = $teacher_fees_result->fetch_assoc()) {
                        $teacher_fees[] = $fee;
                        $group_totals[$fee['group_type']] += $fee['gross_amount'];
                        $group_totals['both'] += $fee['gross_amount'];
                    }
                    $teacher_fees_query->close();
                    
                    $teacher_earnings_stmt = $conn->prepare("
                        SELECT t.name as teacher_name, s.subject_name, c.class_name,
                               te.total_students, te.fee_per_subject, te.gross_amount,
                               te.academy_share, te.institute_share, te.teacher_share
                        FROM teacher_earnings te 
                        JOIN teachers t ON te.teacher_id = t.id 
                        JOIN subjects s ON te.subject_id = s.id 
                        JOIN classes c ON te.class_id = c.id 
                        WHERE te.month_year = ? AND te.session = ? AND te.teacher_id = ?
                        ORDER BY s.subject_name, c.class_name
                    ");
                    $teacher_earnings_stmt->bind_param('ssi', $selected_month, $current_session, $teacher_id);
                    $teacher_earnings_stmt->execute();
                    $teacher_earnings = $teacher_earnings_stmt->get_result();
                    $teacher_earnings_stmt->close();
                    ?>
                    
                    <?php if ($teacher_earnings->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Class</th>
                                        <th>Students</th>
                                        <th>Gross Amount</th>
                                        <th>Academy</th>
                                        <th>Institute</th>
                                        <th>Expenses</th>
                                        <th>My Share</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $total_students = 0;
                                    $total_gross = 0;
                                    $total_academy = 0;
                                    $total_institute = 0;
                                    $total_expenses = 0;
                                    $total_teacher = 0;
                                    $row_number = 1;
                                    
                                    while ($earning = $teacher_earnings->fetch_assoc()): 
                                        // Calculate expense share based on teacher's collected fee
                                        $teacher_collected_fee = $earning['gross_amount'];
                                        $class_name = $earning['class_name'];
                                        $is_school = ($class_name == '9th' || $class_name == '10th');
                                        
                                        // Get applicable expenses for this teacher
                                        $applicable_expenses = 0;
                                        $expense_query = $conn->query("SELECT amount, apply_to_school, apply_to_college FROM expenses WHERE DATE_FORMAT(expense_date, '%Y-%m') = '$selected_month'");
                                        while ($exp = $expense_query->fetch_assoc()) {
                                            if (($exp['apply_to_school'] == 1 && $exp['apply_to_college'] == 1) || 
                                                ($is_school && $exp['apply_to_school'] == 1) || 
                                                (!$is_school && $exp['apply_to_college'] == 1)) {
                                                
                                                $group_total = ($exp['apply_to_school'] == 1 && $exp['apply_to_college'] == 1) ? $group_totals['both'] : 
                                                              ($is_school ? $group_totals['school'] : $group_totals['college']);
                                                
                                                if ($group_total > 0) {
                                                    $applicable_expenses += ($exp['amount'] * $teacher_collected_fee) / $group_total;
                                                }
                                            }
                                        }
                                        $expense_share = $applicable_expenses;
                                        
                                        $total_students += $earning['total_students'];
                                        $total_gross += $earning['gross_amount'];
                                        $total_academy += $earning['academy_share'];
                                        $total_institute += $earning['institute_share'];
                                        $total_expenses += $expense_share;
                                        $total_teacher += ($earning['teacher_share'] - $expense_share);
                                    ?>
                                        <tr>
                                            <td><?= $row_number++ ?></td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars($earning['class_name']) ?></span></td>
                                            <td><span class="badge bg-primary"><?= $earning['total_students'] ?></span></td>
                                            <td>Rs. <?= number_format($earning['gross_amount'], 0) ?></td>
                                            <td>Rs. <?= number_format($earning['academy_share'], 0) ?></td>
                                            <td>Rs. <?= number_format($earning['institute_share'], 0) ?></td>
                                            <td class="text-danger">Rs. <?= number_format($expense_share, 0) ?></td>
                                            <td><strong class="text-success">Rs. <?= number_format(($earning['teacher_share'] - $expense_share), 0) ?></strong></td>
                                        </tr>
                                    <?php endwhile; ?>
                                    <tr class="table-dark fw-bold">
                                        <td></td>
                                        <td>TOTAL</td>
                                        <td><span class="badge bg-light text-dark"><?= $total_students ?></span></td>
                                        <td>Rs. <?= number_format($total_gross, 0) ?></td>
                                        <td>Rs. <?= number_format($total_academy, 0) ?></td>
                                        <td>Rs. <?= number_format($total_institute, 0) ?></td>
                                        <td class="text-danger">Rs. <?= number_format($total_expenses, 0) ?></td>
                                        <td class="text-success">Rs. <?= number_format($total_teacher, 0) ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> No earnings data found for <?= date('F Y', strtotime($selected_month . '-01')) ?>.
                        </div>
                    <?php endif; ?>
                </div>
            </div>


            <!-- Fee Status Summary Table -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5>Fee Status Summary - <?= date('F Y', strtotime($selected_month . '-01')) ?></h5>
                </div>
                <div class="card-body">
                    <?php
                    // Get students with their subjects and calculate fee per subject
                    $fee_summary_query = "
                        SELECT s.id as student_id, s.name, s.final_fee, c.id as class_id, c.class_name, 
                               sub.id as subject_id, sub.subject_name,
                               COALESCE(fp.status, 'pending') as status,
                               COUNT(ss2.subject_id) as total_subjects
                        FROM students s 
                        JOIN classes c ON s.class_id = c.id
                        JOIN student_subjects ss ON s.id = ss.student_id
                        JOIN subjects sub ON ss.subject_id = sub.id
                        JOIN teacher_subjects ts ON sub.id = ts.subject_id AND c.id = ts.class_id
                        LEFT JOIN fee_payments fp ON s.id = fp.student_id AND fp.month_year = '$selected_month'
                        LEFT JOIN student_subjects ss2 ON s.id = ss2.student_id AND ss2.status = 'active' AND ss2.session = '$current_session'
                        WHERE s.status = 'active' AND s.session = '$current_session'
                        AND ts.teacher_id = $teacher_id
                        AND ss.status = 'active' AND ss.session = '$current_session'
                        GROUP BY s.id, sub.id
                        ORDER BY c.class_name, sub.subject_name, s.name
                    ";
                    $fee_summary = $conn->query($fee_summary_query);
                    ?>
                    
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead class="table-light">
                                <tr><th>#</th><th>Student</th><th>Class</th><th>Subject</th><th>Gross Amount</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <?php 
                                $summary_total = 0;
                                $row_number = 1;
                                while ($summary = $fee_summary->fetch_assoc()): 
                                    // Calculate fee per subject based on class
                                    $class_id = $summary['class_id'];
                                    $final_fee = $summary['final_fee'];
                                    $total_subjects = $summary['total_subjects'];
                                    $subject_name = $summary['subject_name'];
                                    
                                    if ($class_id <= 2) { // 9th, 10th - equal distribution
                                        $gross_amount = $final_fee / $total_subjects;
                                    } else { // 11th, 12th - weighted distribution
                                        $weight = (strtolower($subject_name) === 'urdu' || strtolower($subject_name) === 'english') ? 750 : 1500;
                                        // Get all subjects for this student to calculate total weight
                                        $weight_query = $conn->query("SELECT sub.subject_name FROM student_subjects ss JOIN subjects sub ON ss.subject_id = sub.id WHERE ss.student_id = {$summary['student_id']} AND ss.status = 'active' AND ss.session = '$current_session'");
                                        $total_weight = 0;
                                        while ($w = $weight_query->fetch_assoc()) {
                                            $total_weight += (strtolower($w['subject_name']) === 'urdu' || strtolower($w['subject_name']) === 'english') ? 750 : 1500;
                                        }
                                        $gross_amount = ($final_fee * $weight) / $total_weight;
                                    }
                                    
                                    $summary_total += $gross_amount;
                                ?>
                                    <tr>
                                        <td><?= $row_number++ ?></td>
                                        <td><?= htmlspecialchars($summary['name']) ?></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($summary['class_name']) ?></span></td>
                                        <td><span class="badge bg-info"><?= htmlspecialchars($summary['subject_name']) ?></span></td>
                                        <td>Rs. <?= number_format($gross_amount, 0) ?></td>
                                        <td>
                                            <?php
                                            $status = $summary['status'];
                                            $badge_class = $status === 'paid' ? 'success' : ($status === 'partial' ? 'warning' : 'danger');
                                            ?>
                                            <span class="badge bg-<?= $badge_class ?>"><?= ucfirst($status) ?></span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                <tr class="table-dark fw-bold">
                                    <td colspan="4">TOTAL</td>
                                    <td>Rs. <?= number_format($summary_total, 0) ?></td>
                                    <td>-</td>
                                </tr>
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
$page_title = 'Teacher Reports';
require_once 'layout.php';
?>