<?php
require_once 'config.php';
requireLogin();

if (!isAdmin()) {
    header('Location: index.php');
    exit;
}

$type = $_GET['type'] ?? 'college';
$selected_month = $_GET['month'] ?? date('Y-m');
$current_session = getCurrentSession();

// Get class IDs based on type
$class_ids = $type === 'college' ? [3, 4] : [1, 2];
$class_names = $type === 'college' ? 'XI & XII' : 'IX & X';
$type_label = $type === 'college' ? 'College' : 'School';

// Get teachers data
$teachers_query = $conn->prepare("
    SELECT 
        t.name,
        SUM(te.gross_amount) as total_income,
        SUM(te.academy_share) as academy_share,
        SUM(te.institute_share) as institute_share,
        SUM(te.teacher_share) as teacher_share
    FROM teachers t
    JOIN teacher_earnings te ON t.id = te.teacher_id
    WHERE te.class_id IN (" . implode(',', $class_ids) . ")
    AND te.month_year = ? 
    AND te.session = ?
    GROUP BY t.id, t.name
    ORDER BY t.name
");
$teachers_query->bind_param('ss', $selected_month, $current_session);
$teachers_query->execute();
$teachers = $teachers_query->get_result();

// Calculate total expenses for this group
$group_totals = ['school' => 0, 'college' => 0, 'both' => 0];
$teacher_fees_query = $conn->query("
    SELECT 
        te.gross_amount,
        CASE WHEN te.class_id <= 2 THEN 'school' ELSE 'college' END as group_type
    FROM teacher_earnings te 
    WHERE te.month_year = '$selected_month' AND te.session = '$current_session' AND te.gross_amount > 0
");

while ($fee = $teacher_fees_query->fetch_assoc()) {
    $group_totals[$fee['group_type']] += $fee['gross_amount'];
    $group_totals['both'] += $fee['gross_amount'];
}

ob_start();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Academy Financial Summary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Times New Roman', serif; }
        .header-logo { width: 100px; height: 100px; }
        .academy-title { font-size: 28px; font-weight: bold; color: black; margin-bottom: 5px; }
        .academy-subtitle { font-size: 16px; color: black; margin-bottom: 0; }
        .summary-title { font-size: 20px; color: black; margin: 20px 0; }
        .financial-table th { background: rgba(0,0,0,0.1); color: black; }
        .print-btn { position: fixed; top: 20px; right: 20px; z-index: 1000; }
        @media print {
            .print-btn { display: none; }
            body { margin: 0; color: black; }
            * { color: black !important; }
        }
    </style>
</head>
<body>
    <button class="btn btn-primary print-btn" onclick="window.print()">
        <i class="fas fa-print"></i> Print
    </button>

    <div class="container-fluid p-4">
        <!-- Header -->
        <div class="text-center mb-4">
            <div class="d-flex justify-content-center align-items-center mb-3">
                <img src="images/orientLogo.png" alt="Academy Logo" class="header-logo me-3">
                <div>
                    <h1 class="academy-title">Orient Science Academy Sadiqabad</h1>
                    <p class="academy-subtitle" style="font-size: 24px; line-height: 1.2;">MTB Schools and Colleges</p>
                </div>
            </div>
            <h3 class="summary-title">
                Academy Financial Summary - Class: (<?= $class_names ?>) (Boys & Girls)<br>
                Month: <?= date('F Y', strtotime($selected_month . '-01')) ?>
            </h3>
        </div>

        <!-- Financial Summary Table -->
        <div class="table-responsive">
            <table class="table table-bordered financial-table">
                <thead>
                    <tr class="text-center">
                        <th>Lecturer Name</th>
                        <th>Total Income</th>
                        <th>10%</th>
                        <th>6%</th>
                        <th>Expenditures</th>
                        <th>Net Amount</th>
                        <th>Sign</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_income_sum = 0;
                    $total_10_percent = 0;
                    $total_6_percent = 0;
                    $total_expenditures = 0;

                    $total_net = 0;
                    
                    while ($teacher = $teachers->fetch_assoc()): 
                        // Calculate expenditures for this teacher
                        $teacher_expenditure = 0;
                        $teacher_collected_fee = $teacher['total_income'];
                        
                        if ($teacher_collected_fee > 0) {
                            $expense_query = $conn->query("SELECT amount, apply_to_school, apply_to_college FROM expenses WHERE DATE_FORMAT(expense_date, '%Y-%m') = '$selected_month'");
                            while ($exp = $expense_query->fetch_assoc()) {
                                $is_school = ($type === 'school');
                                if (($exp['apply_to_school'] == 1 && $exp['apply_to_college'] == 1) || 
                                    ($is_school && $exp['apply_to_school'] == 1) || 
                                    (!$is_school && $exp['apply_to_college'] == 1)) {
                                    
                                    $group_total = ($exp['apply_to_school'] == 1 && $exp['apply_to_college'] == 1) ? $group_totals['both'] : 
                                                  ($is_school ? $group_totals['school'] : $group_totals['college']);
                                    
                                    if ($group_total > 0) {
                                        $teacher_expenditure += ($exp['amount'] * $teacher_collected_fee) / $group_total;
                                    }
                                }
                            }
                        }
                        
                        $net_amount = $teacher['teacher_share'] - $teacher_expenditure;
                        
                        // Add to totals
                        $total_income_sum += $teacher['total_income'];
                        $total_10_percent += $teacher['institute_share'];
                        $total_6_percent += $teacher['academy_share'];
                        $total_expenditures += $teacher_expenditure;
                        $total_net += $net_amount;
                    ?>
                        <tr class="text-center">
                            <td><?= htmlspecialchars($teacher['name']) ?></td>
                            <td><?= number_format($teacher['total_income'], 0) ?></td>
                            <td><?= number_format($teacher['institute_share'], 0) ?></td>
                            <td><?= number_format($teacher['academy_share'], 0) ?></td>
                            <td><?= number_format($teacher_expenditure, 0) ?></td>
                            <td><strong><?= number_format($net_amount, 0) ?></strong></td>
                            <td style="width: 100px; border-bottom: 1px solid #000;"></td>
                        </tr>
                    <?php endwhile; ?>
                    
                    <!-- Total Row -->
                    <tr class="fw-bold text-center" style="background-color: rgba(0,0,0,0.1); color: black;">
                        <td>TOTAL (Rs.)</td>
                        <td><?= number_format($total_income_sum, 0) ?></td>
                        <td><?= number_format($total_10_percent, 0) ?></td>
                        <td><?= number_format($total_6_percent, 0) ?></td>
                        <td><?= number_format($total_expenditures, 0) ?></td>
                        <td><?= number_format($total_net, 0) ?></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Footer -->
        <div class="row mt-5">
            <div class="col-6">
                <p><strong>Prepared by:</strong></p>
                <div style="border-bottom: 1px solid #000; width: 200px; margin-top: 50px;"></div>
                <small>Academy In-Charge</small>
            </div>
            <div class="col-6 text-end">
                <p><strong>Approved by:</strong></p>
                <div style="border-bottom: 1px solid #000; width: 200px; margin-top: 50px; margin-left: auto;"></div>
                <small>S.V.Principal</small>
            </div>
        </div>
    </div>
</body>
</html>

<?php
$content = ob_get_clean();
echo $content;
?>