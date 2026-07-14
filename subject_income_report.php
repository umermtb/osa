<?php
require_once 'config.php';
requireLogin();

$page_title = 'Subject Income Report';

$session_id = $_GET['session_id'] ?? 1;

$session = $conn->query("SELECT * FROM test_sessions WHERE id = $session_id")->fetch_assoc();
if (!$session) {
    header('Location: test_sessions.php');
    exit;
}

$report_query = "
    SELECT 
        'English' as subject_name,
        SUM(english_fee) as total_income
    FROM test_session_students 
    WHERE test_session_id = $session_id AND english_fee > 0
    
    UNION ALL
    
    SELECT 
        'Biology/Computer' as subject_name,
        SUM(bio_comp_fee) as total_income
    FROM test_session_students 
    WHERE test_session_id = $session_id AND bio_comp_fee > 0
    
    UNION ALL
    
    SELECT 
        'Computer' as subject_name,
        SUM(computer_fee) as total_income
    FROM test_session_students 
    WHERE test_session_id = $session_id AND computer_fee > 0
    
    UNION ALL
    
    SELECT 
        'Physics' as subject_name,
        SUM(physics_fee) as total_income
    FROM test_session_students 
    WHERE test_session_id = $session_id AND physics_fee > 0
    
    UNION ALL
    
    SELECT 
        'Chemistry' as subject_name,
        SUM(chemistry_fee) as total_income
    FROM test_session_students 
    WHERE test_session_id = $session_id AND chemistry_fee > 0
    
    UNION ALL
    
    SELECT 
        'Mathematics' as subject_name,
        SUM(math_fee) as total_income
    FROM test_session_students 
    WHERE test_session_id = $session_id AND math_fee > 0
    
    UNION ALL
    
    SELECT 
        'Urdu' as subject_name,
        SUM(urdu_fee) as total_income
    FROM test_session_students 
    WHERE test_session_id = $session_id AND urdu_fee > 0
    
    UNION ALL
    
    SELECT 
        'Islamiat' as subject_name,
        SUM(islamiat_fee) as total_income
    FROM test_session_students 
    WHERE test_session_id = $session_id AND islamiat_fee > 0
    
    UNION ALL
    
    SELECT 
        'Pakistan Studies' as subject_name,
        SUM(pak_studies_fee) as total_income
    FROM test_session_students 
    WHERE test_session_id = $session_id AND pak_studies_fee > 0
";

$report_data = $conn->query($report_query);

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2><i class="fas fa-calculator"></i> Subject Income Report</h2>
        <p class="text-muted mb-0"><?= htmlspecialchars($session['session_name']) ?></p>
    </div>
    <div>
        <a href="test_sessions.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to Sessions
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Subject Name</th>
                        <th>Total Income</th>
                        <th>10%</th>
                        <th>6%</th>
                        <th>Net Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $grand_total = 0;
                    $grand_10_percent = 0;
                    $grand_6_percent = 0;
                    $grand_net = 0;
                    
                    while ($row = $report_data->fetch_assoc()): 
                        $total_income = $row['total_income'];
                        $ten_percent = $total_income * 0.10;
                        $six_percent = $total_income * 0.06;
                        $net_amount = $total_income - $ten_percent - $six_percent;
                        
                        $grand_total += $total_income;
                        $grand_10_percent += $ten_percent;
                        $grand_6_percent += $six_percent;
                        $grand_net += $net_amount;
                    ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($row['subject_name']) ?></strong></td>
                            <td>Rs. <?= number_format($total_income, 2) ?></td>
                            <td>Rs. <?= number_format($ten_percent, 2) ?></td>
                            <td>Rs. <?= number_format($six_percent, 2) ?></td>
                            <td>Rs. <?= number_format($net_amount, 2) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot class="table-secondary">
                    <tr>
                        <th>Total</th>
                        <th>Rs. <?= number_format($grand_total, 2) ?></th>
                        <th>Rs. <?= number_format($grand_10_percent, 2) ?></th>
                        <th>Rs. <?= number_format($grand_6_percent, 2) ?></th>
                        <th>Rs. <?= number_format($grand_net, 2) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>