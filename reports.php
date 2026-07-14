<?php
require_once 'config.php';
requireLogin();

$current_month = date('Y-m');
$selected_month = $_GET['month'] ?? $current_month;
$selected_month = mysqli_real_escape_string($conn, $selected_month);
$current_session = getCurrentSession();

// Get total expenses for the month
$total_expenses = $conn->query("
    SELECT SUM(amount) as total 
    FROM expenses 
    WHERE DATE_FORMAT(expense_date, '%Y-%m') = '$selected_month'
")->fetch_assoc()['total'] ?? 0;

// Get teacher collected fees for expense calculation
$teacher_fees_query = $conn->query("
    SELECT 
        te.teacher_id, te.subject_id, te.class_id, te.gross_amount,
        CASE WHEN te.class_id <= 2 THEN 'school' ELSE 'college' END as group_type
    FROM teacher_earnings te 
    WHERE te.month_year = '$selected_month' AND te.session = '$current_session' AND te.gross_amount > 0
");

$teacher_fees = [];
$group_totals = ['school' => 0, 'college' => 0, 'both' => 0];

while ($fee = $teacher_fees_query->fetch_assoc()) {
    $teacher_fees[] = $fee;
    $group_totals[$fee['group_type']] += $fee['gross_amount'];
    $group_totals['both'] += $fee['gross_amount'];
}

// Get filter values
$teacher_filter = $_GET['teacher'] ?? '';
$subject_filter = $_GET['subject'] ?? '';
$class_filter = $_GET['class'] ?? '';

// Build WHERE conditions
$where_conditions = ['te.month_year = ?', 'te.session = ?'];
$params = [$selected_month, $current_session];
$types = 'ss';

if ($teacher_filter) {
    $where_conditions[] = 'te.teacher_id = ?';
    $params[] = (int)$teacher_filter;
    $types .= 'i';
}
if ($subject_filter) {
    $where_conditions[] = 'te.subject_id = ?';
    $params[] = (int)$subject_filter;
    $types .= 'i';
}
if ($class_filter) {
    $where_conditions[] = 'te.class_id = ?';
    $params[] = (int)$class_filter;
    $types .= 'i';
}

$where_clause = implode(' AND ', $where_conditions);

// Get earnings report - individual records per student
$earnings_report = $conn->prepare("
    SELECT t.name as teacher_name, s.subject_name, c.class_name,
           te.total_students,
           te.fee_per_subject,
           te.gross_amount,
           te.academy_share,
           te.institute_share,
           te.teacher_share
    FROM teacher_earnings te 
    JOIN teachers t ON te.teacher_id = t.id 
    JOIN subjects s ON te.subject_id = s.id 
    JOIN classes c ON te.class_id = c.id 
    WHERE $where_clause
    ORDER BY t.name, s.subject_name, c.class_name
");
$earnings_report->bind_param($types, ...$params);
$earnings_report->execute();
$earnings_report = $earnings_report->get_result();
?>

<?php
ob_start();
?>
<style>
    .stat-card { background: linear-gradient(135deg, var(--bs-primary) 0%, var(--bs-info) 100%); }
    .stat-card.success { background: linear-gradient(135deg, var(--bs-success) 0%, var(--bs-info) 100%); }
    .stat-card.warning { background: linear-gradient(135deg, var(--bs-warning) 0%, #e0a800 100%); }
    .stat-card.danger { background: linear-gradient(135deg, var(--bs-danger) 0%, #c82333 100%); }
    .page-title { color: #2c3e50; font-weight: 600; margin-bottom: 5px; }
    .page-subtitle { color: #6c757d; margin-bottom: 0; font-size: 1rem; }
    .nav-pills .nav-link { color: #495057; background-color: #f8f9fa; border: 1px solid #dee2e6; margin-right: 5px; }
    .nav-pills .nav-link.active { background-color: #0d6efd; color: white; border-color: #0d6efd; }
    .nav-pills .nav-link:hover { background-color: #e9ecef; color: #495057; }
</style>

<div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="page-header">
                        <h2 class="page-title"><i class="fas fa-chart-bar me-2"></i>Teachers Report</h2>
                        <p class="page-subtitle">Monthly earnings and fee payment analysis</p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <form method="GET" class="d-flex align-items-center gap-2">
                            <label class="form-label mb-0">Month:</label>
                            <input type="month" class="form-control" name="month" value="<?= $selected_month ?>" onchange="this.form.submit()" style="width: 150px;">
                        </form>
                        <button class="btn btn-success btn-sm" onclick="window.location.href='reports.php'">
                            <i class="fas fa-calendar-day"></i> Current Month
                        </button>
                        <button class="btn btn-primary btn-sm" onclick="calculateEarnings('<?= $selected_month ?>')">
                            <i class="fas fa-calculator"></i> Calculate Earnings
                        </button>
                    </div>
                </div>

                <!-- College Teachers (11th & 12th) -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0"><i class="fas fa-graduation-cap"></i> College Teachers</h5>
                    <button class="btn btn-primary btn-sm" onclick="openFinancialSummary('college', '<?= $selected_month ?>')">
                        <i class="fas fa-file-invoice-dollar"></i> Financial Summary
                    </button>
                </div>
                <?php
                $college_teachers = $conn->query("
                    SELECT 
                        t.id, t.name, t.photo,
                        GROUP_CONCAT(DISTINCT s.subject_name SEPARATOR ', ') as subjects,
                        GROUP_CONCAT(DISTINCT CONCAT(c.class_name, ' (', class_students, ')') SEPARATOR '<br>') as class_details,
                        SUM(te.gross_amount) as gross_income,
                        SUM(te.teacher_share) as teacher_income,
                        0 as total_expenses
                    FROM teachers t
                    LEFT JOIN teacher_earnings te ON t.id = te.teacher_id AND te.month_year = '$selected_month' AND te.session = '$current_session'
                    LEFT JOIN subjects s ON te.subject_id = s.id
                    LEFT JOIN classes c ON te.class_id = c.id
                    LEFT JOIN (
                        SELECT teacher_id, class_id, SUM(total_students) as class_students
                        FROM teacher_earnings 
                        WHERE month_year = '$selected_month' AND session = '$current_session'
                        GROUP BY teacher_id, class_id
                    ) grouped_te ON t.id = grouped_te.teacher_id AND c.id = grouped_te.class_id
                    WHERE te.class_id IN (3, 4)
                    GROUP BY t.id, t.name, t.photo
                    ORDER BY teacher_income DESC
                ");
                $college_colors = [
                    'linear-gradient(135deg, #B8860B 0%, #DAA520 100%)',
                    'linear-gradient(135deg, #9932CC 0%, #8A2BE2 100%)',
                    'linear-gradient(135deg, #00FA9A 0%, #00CED1 100%)',
                    'linear-gradient(135deg, #808000 0%, #556B2F 100%)',
                    'linear-gradient(135deg, #663399 0%, #483D8B 100%)',
                    'linear-gradient(135deg, #FF6347 0%, #CD5C5C 100%)',
                    'linear-gradient(135deg, #9ACD32 0%, #ADFF2F 100%)',
                    'linear-gradient(135deg, #8A2BE2 0%, #9370DB 100%)'
                ];
                ?>
                
                <?php if ($college_teachers->num_rows > 0): ?>
                    <div class="row mb-4">
                        <?php $i = 0; while ($teacher = $college_teachers->fetch_assoc()): ?>
                            <?php
                            // Calculate expense share for this teacher
                            $teacher_expense_share = 0;
                            $teacher_collected_fee = $teacher['gross_income'] ?? 0;
                            
                            if ($teacher_collected_fee > 0) {
                                $expense_query = $conn->query("SELECT amount, apply_to_school, apply_to_college FROM expenses WHERE DATE_FORMAT(expense_date, '%Y-%m') = '$selected_month'");
                                while ($exp = $expense_query->fetch_assoc()) {
                                    if (($exp['apply_to_school'] == 1 && $exp['apply_to_college'] == 1) || $exp['apply_to_college'] == 1) {
                                        $group_total = ($exp['apply_to_school'] == 1 && $exp['apply_to_college'] == 1) ? $group_totals['both'] : $group_totals['college'];
                                        if ($group_total > 0) {
                                            $teacher_expense_share += ($exp['amount'] * $teacher_collected_fee) / $group_total;
                                        }
                                    }
                                }
                            }
                            $final_income = $teacher['teacher_income'] - $teacher_expense_share;
						
                            ?>
                            <div class="col-lg-3 col-md-6 mb-1">
                                <div class="card text-white shadow position-relative" style="background: <?= $college_colors[$i % 8] ?>; min-height: 110px;">
                                    <?php if ($teacher['subjects']): ?>
                                        <span class="badge bg-light text-dark position-absolute" style="top: 8px; left: 8px; font-size: 10px;"><i class="fas fa-book"></i> <?= htmlspecialchars($teacher['subjects']) ?></span>
                                    <?php endif; ?>
                                    <span class="badge bg-light text-dark position-absolute" style="top: 8px; right: 8px; font-size: 11px;">₨ <?= number_format($final_income, 0) ?></span>
                                    <div class="card-body text-center" style="padding: 12px 8px 0px 8px;">
                                        <div class="mb-2">
                                            <?php if ($teacher['photo']): ?>
                                                <img src="uploads/teachers/<?= htmlspecialchars($teacher['photo']) ?>" 
                                                     class="rounded-circle" width="35" height="35" 
                                                     style="object-fit: cover;" alt="Teacher Photo">
                                            <?php else: ?>
                                                <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                                                     style="width: 35px; height: 35px;">
                                                    <i class="fas fa-user text-primary" style="font-size: 14px;"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <h6 class="card-title mb-1" style="font-size: 17px;"><?= htmlspecialchars($teacher['name']) ?></h6>
                                        
                                        <?php if ($teacher['class_details']): ?>
                                            <small class="d-block" style="font-size: 15px; line-height: 1.2;"><?= str_replace('<br>', ', ', $teacher['class_details']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php $i++; endwhile; ?>
                    </div>
                <?php endif; ?>

                <!-- School Teachers (9th & 10th) -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0"><i class="fas fa-school"></i> School Teachers</h5>
                    <button class="btn btn-success btn-sm" onclick="openFinancialSummary('school', '<?= $selected_month ?>')">
                        <i class="fas fa-file-invoice-dollar"></i> Financial Summary
                    </button>
                </div>
                <?php
                $school_teachers = $conn->query("
                    SELECT 
                        t.id, t.name, t.photo,
                        GROUP_CONCAT(DISTINCT s.subject_name SEPARATOR ', ') as subjects,
                        GROUP_CONCAT(DISTINCT CONCAT(c.class_name, ' (', class_students, ')') SEPARATOR '<br>') as class_details,
                        SUM(te.gross_amount) as gross_income,
                        SUM(te.teacher_share) as teacher_income,
                        0 as total_expenses
                    FROM teachers t
                    LEFT JOIN teacher_earnings te ON t.id = te.teacher_id AND te.month_year = '$selected_month' AND te.session = '$current_session'
                    LEFT JOIN subjects s ON te.subject_id = s.id
                    LEFT JOIN classes c ON te.class_id = c.id
                    LEFT JOIN (
                        SELECT teacher_id, class_id, SUM(total_students) as class_students
                        FROM teacher_earnings 
                        WHERE month_year = '$selected_month' AND session = '$current_session'
                        GROUP BY teacher_id, class_id
                    ) grouped_te ON t.id = grouped_te.teacher_id AND c.id = grouped_te.class_id
                    WHERE te.class_id IN (1, 2)
                    GROUP BY t.id, t.name, t.photo
                    ORDER BY teacher_income DESC
                ");
                $school_colors = [
                    'linear-gradient(135deg, #FF8C00 0%, #FFA500 100%)',
                    'linear-gradient(135deg, #4B0082 0%, #6A5ACD 100%)',
                    'linear-gradient(135deg, #2E8B57 0%, #3CB371 100%)',
                    'linear-gradient(135deg, #8B4513 0%, #A0522D 100%)',
                    'linear-gradient(135deg, #DC143C 0%, #B22222 100%)',
                    'linear-gradient(135deg, #4682B4 0%, #5F9EA0 100%)',
                    'linear-gradient(135deg, #DAA520 0%, #FFD700 100%)',
                    'linear-gradient(135deg, #32CD32 0%, #7CFC00 100%)'
                ];
                ?>
                
                <?php if ($school_teachers->num_rows > 0): ?>
                    <div class="row mb-4">
                        <?php $i = 0; while ($teacher = $school_teachers->fetch_assoc()): ?>
                            <?php
                            // Calculate expense share for this teacher
                            $teacher_expense_share = 0;
                            $teacher_collected_fee = $teacher['gross_income'] ?? 0;
                            
                            if ($teacher_collected_fee > 0) {
                                $expense_query = $conn->query("SELECT amount, apply_to_school, apply_to_college FROM expenses WHERE DATE_FORMAT(expense_date, '%Y-%m') = '$selected_month'");
                                while ($exp = $expense_query->fetch_assoc()) {
                                    if (($exp['apply_to_school'] == 1 && $exp['apply_to_college'] == 1) || $exp['apply_to_school'] == 1) {
                                        $group_total = ($exp['apply_to_school'] == 1 && $exp['apply_to_college'] == 1) ? $group_totals['both'] : $group_totals['school'];
                                        if ($group_total > 0) {
                                            $teacher_expense_share += ($exp['amount'] * $teacher_collected_fee) / $group_total;
                                        }
                                    }
                                }
                            }
                            $final_income = $teacher['teacher_income'] - $teacher_expense_share;
                            ?>
                            <div class="col-lg-3 col-md-6 mb-1">
                                <div class="card text-white shadow position-relative" style="background: <?= $school_colors[$i % 8] ?>; min-height: 110px;">
                                    <?php if ($teacher['subjects']): ?>
                                        <span class="badge bg-light text-dark position-absolute" style="top: 8px; left: 8px; font-size: 10px;"><i class="fas fa-book"></i> <?= htmlspecialchars($teacher['subjects']) ?></span>
                                    <?php endif; ?>
                                    <span class="badge bg-light text-dark position-absolute" style="top: 8px; right: 8px; font-size: 11px;">₨ <?= number_format($final_income, 0) ?></span>
                                    <div class="card-body text-center" style="padding: 12px 8px 0px 8px;">
                                        <div class="mb-2">
                                            <?php if ($teacher['photo']): ?>
                                                <img src="uploads/teachers/<?= htmlspecialchars($teacher['photo']) ?>" 
                                                     class="rounded-circle" width="35" height="35" 
                                                     style="object-fit: cover;" alt="Teacher Photo">
                                            <?php else: ?>
                                                <div class="bg-white rounded-circle d-inline-flex align-items-center justify-content-center" 
                                                     style="width: 35px; height: 35px;">
                                                    <i class="fas fa-user text-primary" style="font-size: 14px;"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <h6 class="card-title mb-1" style="font-size: 17px;"><?= htmlspecialchars($teacher['name']) ?></h6>
                                        
                                        <?php if ($teacher['class_details']): ?>
                                            <small class="d-block" style="font-size: 15px; line-height: 1.2;"><?= str_replace('<br>', ', ', $teacher['class_details']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php $i++; endwhile; ?>
                    </div>
                <?php endif; ?>

                <!-- Filters for Teacher Earnings Report -->
                <div class="card mb-3">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <input type="hidden" name="month" value="<?= $selected_month ?>">
                            <div class="col-md-3">
                                <label class="form-label">Teacher</label>
                                <select class="form-select" name="teacher" onchange="this.form.submit()">
                                    <option value="">All Teachers</option>
                                    <?php
                                    $teachers_filter = $conn->query("SELECT DISTINCT t.id, t.name FROM teachers t JOIN teacher_earnings te ON t.id = te.teacher_id ORDER BY t.name");
                                    while ($teacher = $teachers_filter->fetch_assoc()):
                                    ?>
                                        <option value="<?= $teacher['id'] ?>" <?= ($_GET['teacher'] ?? '') == $teacher['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($teacher['name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Subject</label>
                                <select class="form-select" name="subject" onchange="this.form.submit()">
                                    <option value="">All Subjects</option>
                                    <?php
                                    $subjects_filter = $conn->query("SELECT DISTINCT s.id, s.subject_name FROM subjects s JOIN teacher_earnings te ON s.id = te.subject_id ORDER BY s.subject_name");
                                    while ($subject = $subjects_filter->fetch_assoc()):
                                    ?>
                                        <option value="<?= $subject['id'] ?>" <?= ($_GET['subject'] ?? '') == $subject['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($subject['subject_name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Class</label>
                                <select class="form-select" name="class" onchange="this.form.submit()">
                                    <option value="">All Classes</option>
                                    <?php
                                    $classes_filter = $conn->query("SELECT DISTINCT c.id, c.class_name FROM classes c JOIN teacher_earnings te ON c.id = te.class_id ORDER BY c.id");
                                    while ($class = $classes_filter->fetch_assoc()):
                                    ?>
                                        <option value="<?= $class['id'] ?>" <?= ($_GET['class'] ?? '') == $class['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($class['class_name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <div>
                                    <a href="reports.php?month=<?= $selected_month ?>" class="btn btn-outline-secondary">
                                        <i class="fas fa-refresh"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Detailed Report -->
                <div class="card">
                    <div class="card-header">
                        <h5>Teacher Earnings Report - <?= date('F Y', strtotime($selected_month . '-01')) ?></h5>
                    </div>
                    <div class="card-body">
                        <?php if ($earnings_report->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Teacher</th>
                                            <th>Subject</th>
                                            <th>Class</th>
                                            <th>Students</th>
                                            <th>Gross Amount</th>
                                            <th>Academy (6%)</th>
                                            <th>Institute (10%)</th>
                                            <th>Expenses</th>
                                            <th>Teacher (84%)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $total_students_sum = 0;
                                        $total_gross = 0;
                                        $total_academy = 0;
                                        $total_institute = 0;
                                        $total_expenses_sum = 0;
                                        $total_teacher = 0;
                                        
                                        $earnings_report->data_seek(0); // Reset pointer
                                        while ($earning = $earnings_report->fetch_assoc()): 
                                        ?>
                                            <?php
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
                                            
                                            // Add to totals
                                            $total_students_sum += $earning['total_students'];
                                            $total_gross += $earning['gross_amount'];
                                            $total_academy += $earning['academy_share'];
                                            $total_institute += $earning['institute_share'];
                                            $total_expenses_sum += $expense_share;
                                            $total_teacher += ($earning['teacher_share'] - $expense_share);
                                            ?>
                                            <tr>
                                                <td><?= htmlspecialchars($earning['teacher_name']) ?></td>
                                                <td><span class="badge bg-info"><?= htmlspecialchars($earning['subject_name']) ?></span></td>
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
                                            <td colspan="3">TOTAL</td>
                                            <td><span class="badge bg-light text-dark"><?= $total_students_sum ?></span></td>
                                            <td>Rs. <?= number_format($total_gross, 0) ?></td>
                                            <td>Rs. <?= number_format($total_academy, 0) ?></td>
                                            <td>Rs. <?= number_format($total_institute, 0) ?></td>
                                            <td class="text-danger">Rs. <?= number_format($total_expenses_sum, 0) ?></td>
                                            <td class="text-success">Rs. <?= number_format($total_teacher, 0) ?></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-info-circle"></i> No earnings data found for <?= date('F Y', strtotime($selected_month . '-01')) ?>. 
                                    Please calculate earnings first.
                                </div>
                                <button class="btn btn-primary btn-sm" onclick="calculateEarnings('<?= $selected_month ?>')">
                                    <i class="fas fa-calculator"></i> Calculate Earnings
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Fee Status Report -->
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5>Fee Payment Status - <?= date('F Y', strtotime($selected_month . '-01')) ?></h5>
                            <ul class="nav nav-pills nav-sm mt-2" id="fee-tabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="all-fee-tab" data-bs-toggle="pill" data-bs-target="#all-fee" type="button" role="tab">All</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="class9-fee-tab" data-bs-toggle="pill" data-bs-target="#class9-fee" type="button" role="tab">9th</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="class10-fee-tab" data-bs-toggle="pill" data-bs-target="#class10-fee" type="button" role="tab">10th</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="class11-fee-tab" data-bs-toggle="pill" data-bs-target="#class11-fee" type="button" role="tab">11th</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="class12-fee-tab" data-bs-toggle="pill" data-bs-target="#class12-fee" type="button" role="tab">12th</button>
                                </li>
                            </ul>
                        </div>
                        <div>
                            <button class="btn btn-primary btn-sm me-2" onclick="printReport()"><i class="fas fa-print"></i> Print</button>
                            <button class="btn btn-success btn-sm" onclick="downloadReport()"><i class="fas fa-download"></i> PDF</button>

                        </div>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="fee-tab-content">
                            <!-- All Students -->
                            <div class="tab-pane fade show active" id="all-fee" role="tabpanel">
                                <?php
                                $fee_status_all = $conn->query("
                                    SELECT s.name, c.class_name, s.final_fee, COALESCE(fp.amount_paid, 0) as paid, fp.status, fp.payment_date,
                                           (s.final_fee - COALESCE(fp.amount_paid, 0)) as pending
                                    FROM students s 
                                    LEFT JOIN classes c ON s.class_id = c.id
                                    LEFT JOIN fee_payments fp ON s.id = fp.student_id AND fp.month_year = '$selected_month'
                                    WHERE s.status = 'active' AND s.session = '$current_session'
                                    ORDER BY 
                                        CASE WHEN fp.status IS NULL THEN 0 
                                             WHEN fp.status = 'partial' THEN 1 
                                             WHEN fp.status = 'paid' THEN 2 END,
                                        c.class_name, s.name
                                ");
                                ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover">
                                        <thead class="table-light">
                                            <tr><th>Student</th><th>Class</th><th>Total Fee</th><th>Paid</th><th>Pending</th><th>Status</th><th>Payment Date</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($fee = $fee_status_all->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($fee['name']) ?></td>
                                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($fee['class_name']) ?></span></td>
                                                    <td>Rs. <?= number_format($fee['final_fee'], 0) ?></td>
                                                    <td>Rs. <?= number_format($fee['paid'], 0) ?></td>
                                                    <td>Rs. <?= number_format($fee['pending'], 0) ?></td>
                                                    <td>
                                                        <?php
                                                        $status = $fee['status'] ?? 'pending';
                                                        $badge_class = $status === 'paid' ? 'success' : ($status === 'partial' ? 'warning' : 'danger');
                                                        ?>
                                                        <span class="badge bg-<?= $badge_class ?>"><?= ucfirst($status) ?></span>
                                                    </td>
                                                    <td>
                                                        <?php if ($fee['payment_date']): ?>
                                                            <small class="text-muted"><?= date('d M Y', strtotime($fee['payment_date'])) ?></small>
                                                        <?php else: ?>
                                                            <small class="text-muted">-</small>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- 9th Class -->
                            <div class="tab-pane fade" id="class9-fee" role="tabpanel">
                                <?php
                                $fee_status_9 = $conn->query("
                                    SELECT s.name, s.final_fee, COALESCE(fp.amount_paid, 0) as paid, fp.status,
                                           (s.final_fee - COALESCE(fp.amount_paid, 0)) as pending
                                    FROM students s 
                                    LEFT JOIN fee_payments fp ON s.id = fp.student_id AND fp.month_year = '$selected_month'
                                    WHERE s.status = 'active' AND s.class_id = 1 AND s.session = '$current_session'
                                    ORDER BY 
                                        CASE WHEN fp.status IS NULL THEN 0 
                                             WHEN fp.status = 'partial' THEN 1 
                                             WHEN fp.status = 'paid' THEN 2 END,
                                        s.name
                                ");
                                ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover">
                                        <thead class="table-light">
                                            <tr><th>Student</th><th>Total Fee</th><th>Paid</th><th>Pending</th><th>Status</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($fee = $fee_status_9->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($fee['name']) ?></td>
                                                    <td>Rs. <?= number_format($fee['final_fee'], 0) ?></td>
                                                    <td>Rs. <?= number_format($fee['paid'], 0) ?></td>
                                                    <td>Rs. <?= number_format($fee['pending'], 0) ?></td>
                                                    <td>
                                                        <?php
                                                        $status = $fee['status'] ?? 'pending';
                                                        $badge_class = $status === 'paid' ? 'success' : ($status === 'partial' ? 'warning' : 'danger');
                                                        ?>
                                                        <span class="badge bg-<?= $badge_class ?>"><?= ucfirst($status) ?></span>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- 10th Class -->
                            <div class="tab-pane fade" id="class10-fee" role="tabpanel">
                                <?php
                                $fee_status_10 = $conn->query("
                                    SELECT s.name, s.final_fee, COALESCE(fp.amount_paid, 0) as paid, fp.status,
                                           (s.final_fee - COALESCE(fp.amount_paid, 0)) as pending
                                    FROM students s 
                                    LEFT JOIN fee_payments fp ON s.id = fp.student_id AND fp.month_year = '$selected_month'
                                    WHERE s.status = 'active' AND s.class_id = 2 AND s.session = '$current_session'
                                    ORDER BY 
                                        CASE WHEN fp.status IS NULL THEN 0 
                                             WHEN fp.status = 'partial' THEN 1 
                                             WHEN fp.status = 'paid' THEN 2 END,
                                        s.name
                                ");
                                ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover">
                                        <thead class="table-light">
                                            <tr><th>Student</th><th>Total Fee</th><th>Paid</th><th>Pending</th><th>Status</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($fee = $fee_status_10->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($fee['name']) ?></td>
                                                    <td>Rs. <?= number_format($fee['final_fee'], 0) ?></td>
                                                    <td>Rs. <?= number_format($fee['paid'], 0) ?></td>
                                                    <td>Rs. <?= number_format($fee['pending'], 0) ?></td>
                                                    <td>
                                                        <?php
                                                        $status = $fee['status'] ?? 'pending';
                                                        $badge_class = $status === 'paid' ? 'success' : ($status === 'partial' ? 'warning' : 'danger');
                                                        ?>
                                                        <span class="badge bg-<?= $badge_class ?>"><?= ucfirst($status) ?></span>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- 11th Class -->
                            <div class="tab-pane fade" id="class11-fee" role="tabpanel">
                                <?php
                                $fee_status_11 = $conn->query("
                                    SELECT s.name, s.final_fee, COALESCE(fp.amount_paid, 0) as paid, fp.status,
                                           (s.final_fee - COALESCE(fp.amount_paid, 0)) as pending
                                    FROM students s 
                                    LEFT JOIN fee_payments fp ON s.id = fp.student_id AND fp.month_year = '$selected_month'
                                    WHERE s.status = 'active' AND s.class_id = 3 AND s.session = '$current_session'
                                    ORDER BY 
                                        CASE WHEN fp.status IS NULL THEN 0 
                                             WHEN fp.status = 'partial' THEN 1 
                                             WHEN fp.status = 'paid' THEN 2 END,
                                        s.name
                                ");
                                ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover">
                                        <thead class="table-light">
                                            <tr><th>Student</th><th>Total Fee</th><th>Paid</th><th>Pending</th><th>Status</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($fee = $fee_status_11->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($fee['name']) ?></td>
                                                    <td>Rs. <?= number_format($fee['final_fee'], 0) ?></td>
                                                    <td>Rs. <?= number_format($fee['paid'], 0) ?></td>
                                                    <td>Rs. <?= number_format($fee['pending'], 0) ?></td>
                                                    <td>
                                                        <?php
                                                        $status = $fee['status'] ?? 'pending';
                                                        $badge_class = $status === 'paid' ? 'success' : ($status === 'partial' ? 'warning' : 'danger');
                                                        ?>
                                                        <span class="badge bg-<?= $badge_class ?>"><?= ucfirst($status) ?></span>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- 12th Class -->
                            <div class="tab-pane fade" id="class12-fee" role="tabpanel">
                                <?php
                                $fee_status_12 = $conn->query("
                                    SELECT s.name, s.final_fee, COALESCE(fp.amount_paid, 0) as paid, fp.status,
                                           (s.final_fee - COALESCE(fp.amount_paid, 0)) as pending
                                    FROM students s 
                                    LEFT JOIN fee_payments fp ON s.id = fp.student_id AND fp.month_year = '$selected_month'
                                    WHERE s.status = 'active' AND s.class_id = 4 AND s.session = '$current_session'
                                    ORDER BY 
                                        CASE WHEN fp.status IS NULL THEN 0 
                                             WHEN fp.status = 'partial' THEN 1 
                                             WHEN fp.status = 'paid' THEN 2 END,
                                        s.name
                                ");
                                ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover">
                                        <thead class="table-light">
                                            <tr><th>Student</th><th>Total Fee</th><th>Paid</th><th>Pending</th><th>Status</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($fee = $fee_status_12->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($fee['name']) ?></td>
                                                    <td>Rs. <?= number_format($fee['final_fee'], 0) ?></td>
                                                    <td>Rs. <?= number_format($fee['paid'], 0) ?></td>
                                                    <td>Rs. <?= number_format($fee['pending'], 0) ?></td>
                                                    <td>
                                                        <?php
                                                        $status = $fee['status'] ?? 'pending';
                                                        $badge_class = $status === 'paid' ? 'success' : ($status === 'partial' ? 'warning' : 'danger');
                                                        ?>
                                                        <span class="badge bg-<?= $badge_class ?>"><?= ucfirst($status) ?></span>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
$content = ob_get_clean();
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function calculateEarnings(month) {
    fetch('api/calculate_earnings_new.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'month=' + month
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: 'Earnings calculated successfully!',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                location.reload();
            });
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('Network error occurred');
    });
}

function printReport() {
    var activeTab = document.querySelector('#fee-tabs .nav-link.active').textContent.trim();
    var activeContent = document.querySelector('#fee-tab-content .tab-pane.active').innerHTML;
    var monthYear = '<?= date('F Y', strtotime($selected_month . '-01')) ?>';
    
    var printWindow = window.open('', '_blank');
    printWindow.document.write('<html><head><title>Fee Payment Status Report</title>');
    printWindow.document.write('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">');
    printWindow.document.write('<style>@media print { body { font-size: 12px; } .table { font-size: 11px; } }</style>');
    printWindow.document.write('</head><body>');
    printWindow.document.write('<div style="display: flex; align-items: center; margin-bottom: 20px;">');
    printWindow.document.write('<img src="images/orientLogo.png" alt="Logo" style="width: 80px; height: 80px;">');
    printWindow.document.write('<div style="text-align: center; flex-grow: 1;">');
    printWindow.document.write('<h4 style="margin-bottom: 5px; font-family: Times New Roman, serif; font-weight: bold; color: #2c3e50;">Orient Science Academy</h4>');
    printWindow.document.write('<p style="margin-bottom: 0; color: #6c757d; font-size: 12px;">MTB Schools & Colleges, Sadiqabad</p>');
    printWindow.document.write('<p style="margin-bottom: 0; color: #6c757d; font-size: 12px;">Fee Payment Status Report</p>');
    printWindow.document.write('<p style="margin-bottom: 0; color: #6c757d; font-size: 12px;">' + activeTab + ' Class - ' + monthYear + '</p>');
    printWindow.document.write('</div></div>');
    printWindow.document.write('<hr style="margin: 10px 0;">');
    printWindow.document.write('<div>' + activeContent + '</div>');
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.print();
    printWindow.close();
}

function downloadReport() {
    var activeTab = document.querySelector('#fee-tabs .nav-link.active').textContent.trim();
    
    // Simple test content
    var element = document.createElement('div');
    element.innerHTML = '<h1>Orient Science Academy</h1><p>Fee Report - ' + activeTab + '</p><table border="1"><tr><th>Test</th></tr><tr><td>Data</td></tr></table>';
    
    html2pdf().from(element).save('test-report.pdf');
}

function openFinancialSummary(type, month) {
    var url = 'financial_summary.php?type=' + type + '&month=' + month;
    window.open(url, 'FinancialSummary', 'width=1200,height=800,scrollbars=yes,resizable=yes');
}
</script>

<?php
$page_title = 'Reports';
require_once 'layout.php';
?>