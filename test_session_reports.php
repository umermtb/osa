<?php
require_once 'config.php';
requireLogin();

$page_title = 'Test Session Reports';

// Get session ID from URL
$session_id = $_GET['session_id'] ?? 0;

if (!$session_id) {
    // Show session selection if no session_id provided
    $sessions = $conn->query("SELECT * FROM test_sessions ORDER BY created_at DESC");
    
    ob_start();
    ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="fas fa-chart-bar"></i> Test Reports</h2>
            <p class="text-muted mb-0">Select a test session to view reports</p>
        </div>
        <a href="test_sessions.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to Sessions
        </a>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Select Test Session</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php while ($session = $sessions->fetch_assoc()): ?>
                    <div class="col-md-6 mb-3">
                        <div class="card border">
                            <div class="card-body">
                                <h6 class="card-title"><?= htmlspecialchars($session['session_name']) ?></h6>
                                <p class="card-text">
                                    <small class="text-muted">
                                        <?= date('M d, Y', strtotime($session['start_date'])) ?> - 
                                        <?= date('M d, Y', strtotime($session['end_date'])) ?>
                                    </small>
                                </p>
                                <a href="?session_id=<?= $session['id'] ?>" class="btn btn-primary">
                                    <i class="fas fa-chart-line"></i> View Reports
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
    
    <?php
    $content = ob_get_clean();
    include 'layout.php';
    exit;
}

// Get session details
$session = $conn->query("SELECT * FROM test_sessions WHERE id = $session_id")->fetch_assoc();
if (!$session) {
    header('Location: test_sessions.php');
    exit;
}

// Get report data - subject wise breakdown with correct totals
$report_query = "
    SELECT 
        SUM(final_fee) as total_final_fee,
        SUM(english_fee) as total_english_fee,
        SUM(bio_comp_fee) as total_bio_comp_fee,
        SUM(computer_fee) as total_computer_fee,
        SUM(physics_fee) as total_physics_fee,
        SUM(chemistry_fee) as total_chemistry_fee,
        SUM(math_fee) as total_math_fee,
        SUM(urdu_fee) as total_urdu_fee,
        SUM(islamiat_fee) as total_islamiat_fee,
        SUM(pak_studies_fee) as total_pak_studies_fee,
        COUNT(CASE WHEN english_fee > 0 THEN 1 END) as english_students,
        COUNT(CASE WHEN bio_comp_fee > 0 THEN 1 END) as bio_comp_students,
        COUNT(CASE WHEN computer_fee > 0 THEN 1 END) as computer_students,
        COUNT(CASE WHEN physics_fee > 0 THEN 1 END) as physics_students,
        COUNT(CASE WHEN chemistry_fee > 0 THEN 1 END) as chemistry_students,
        COUNT(CASE WHEN math_fee > 0 THEN 1 END) as math_students,
        COUNT(CASE WHEN urdu_fee > 0 THEN 1 END) as urdu_students,
        COUNT(CASE WHEN islamiat_fee > 0 THEN 1 END) as islamiat_students,
        COUNT(CASE WHEN pak_studies_fee > 0 THEN 1 END) as pak_studies_students
    FROM test_session_students 
    WHERE test_session_id = $session_id
";

$result = $conn->query($report_query)->fetch_assoc();

// Get income report data - using correct totals
$income_data = [
    ['subject_name' => 'English', 'total_income' => $result['total_english_fee']],
    ['subject_name' => 'Biology', 'total_income' => $result['total_bio_comp_fee']],
    ['subject_name' => 'Computer', 'total_income' => $result['total_computer_fee']],
    ['subject_name' => 'Physics', 'total_income' => $result['total_physics_fee']],
    ['subject_name' => 'Chemistry', 'total_income' => $result['total_chemistry_fee']],
    ['subject_name' => 'Mathematics', 'total_income' => $result['total_math_fee']],
    ['subject_name' => 'Urdu', 'total_income' => $result['total_urdu_fee']],
    ['subject_name' => 'Islamiat', 'total_income' => $result['total_islamiat_fee']],
    ['subject_name' => 'Pakistan Studies', 'total_income' => $result['total_pak_studies_fee']]
];

// Get test session expenses
$test_session_expenses = $conn->query("
    SELECT 
        e.title,
        e.amount,
        e.expense_date,
        ec.category_name
    FROM expenses e
    LEFT JOIN expense_categories ec ON e.category_id = ec.id
    WHERE e.apply_to_test_sessions = 1 AND e.test_session_id = $session_id
    ORDER BY e.expense_date DESC
");

// Calculate total expenses for this session
$total_session_expenses = 0;
if ($test_session_expenses) {
    $expenses_array = [];
    while ($expense = $test_session_expenses->fetch_assoc()) {
        $expenses_array[] = $expense;
        $total_session_expenses += $expense['amount'];
    }
    $test_session_expenses = $expenses_array;
} else {
    $test_session_expenses = [];
}

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2><i class="fas fa-chart-line"></i> Test Session Reports</h2>
        <p class="text-muted mb-0"><?= htmlspecialchars($session['session_name']) ?></p>
    </div>
    <div>
        <a href="test_sessions.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Back to Sessions
        </a>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Gross Amount</h6>
                        <h4>Rs. <?= number_format($result['total_final_fee'], 2) ?></h4>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-money-bill-wave fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Total Students</h6>
                        <?php 
                        $total_students = $conn->query("SELECT COUNT(*) as count FROM test_session_students WHERE test_session_id = $session_id")->fetch_assoc()['count'];
                        ?>
                        <h4><?= $total_students ?></h4>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php 
    $subjects = [
        ['name' => 'English', 'fee' => $result['total_english_fee'], 'students' => $result['english_students'], 'color' => 'primary'],
        ['name' => 'Biology', 'fee' => $result['total_bio_comp_fee'], 'students' => $result['bio_comp_students'], 'color' => 'warning'],
        ['name' => 'Computer', 'fee' => $result['total_computer_fee'], 'students' => $result['computer_students'], 'color' => 'danger'],
        ['name' => 'Physics', 'fee' => $result['total_physics_fee'], 'students' => $result['physics_students'], 'color' => 'secondary'],
        ['name' => 'Chemistry', 'fee' => $result['total_chemistry_fee'], 'students' => $result['chemistry_students'], 'color' => 'dark'],
        ['name' => 'Mathematics', 'fee' => $result['total_math_fee'], 'students' => $result['math_students'], 'color' => 'primary'],
        ['name' => 'Urdu', 'fee' => $result['total_urdu_fee'], 'students' => $result['urdu_students'], 'color' => 'warning'],
        ['name' => 'Islamiat', 'fee' => $result['total_islamiat_fee'], 'students' => $result['islamiat_students'], 'color' => 'danger'],
        ['name' => 'Pakistan Studies', 'fee' => $result['total_pak_studies_fee'], 'students' => $result['pak_studies_students'], 'color' => 'secondary']
    ];
    
    foreach ($subjects as $subject): 
        if ($subject['fee'] > 0):
    ?>
    <div class="col-md-3 mb-3">
        <div class="card bg-<?= $subject['color'] ?> text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title"><?= $subject['name'] ?></h6>
                        <h5>Rs. <?= number_format($subject['fee'], 2) ?></h5>
                        <small><?= $subject['students'] ?> Students</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-book fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php 
        endif;
    endforeach; 
    ?>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0">Subject Income Report</h5>
    </div>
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
                        <th>Expenses</th>
                        <th>Final Net</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $grand_total = 0;
                    $grand_10_percent = 0;
                    $grand_6_percent = 0;
                    $grand_net = 0;
                    $grand_expenses = 0;
                    $grand_final_net = 0;
                    
                    foreach ($income_data as $row): 
                        if ($row['total_income'] > 0):
                            $total_income = $row['total_income'];
                            $ten_percent = $total_income * 0.10;
                            $six_percent = $total_income * 0.06;
                            $net_amount = $total_income - $ten_percent - $six_percent;
                            
                            // Calculate subject-wise expenses (distribute total expenses proportionally)
                            $total_income_sum = array_sum(array_column($income_data, 'total_income'));
                            $subject_expenses = ($total_session_expenses > 0 && $total_income_sum > 0) ? 
                                ($total_income / $total_income_sum) * $total_session_expenses : 0;
                            
                            $final_net = $net_amount - $subject_expenses;
                            
                            $grand_total += $total_income;
                            $grand_10_percent += $ten_percent;
                            $grand_6_percent += $six_percent;
                            $grand_net += $net_amount;
                            $grand_expenses += $subject_expenses;
                            $grand_final_net += $final_net;
                    ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($row['subject_name']) ?></strong></td>
                            <td>Rs. <?= number_format($total_income, 2) ?></td>
                            <td>Rs. <?= number_format($ten_percent, 2) ?></td>
                            <td>Rs. <?= number_format($six_percent, 2) ?></td>
                            <td>Rs. <?= number_format($net_amount, 2) ?></td>
                            <td>Rs. <?= number_format($subject_expenses, 2) ?></td>
                            <td>Rs. <?= number_format($final_net, 2) ?></td>
                        </tr>
                        <?php 
                        endif;
                    endforeach; 
                    ?>
                </tbody>
                <tfoot class="table-secondary">
                    <tr>
                        <th>Total</th>
                        <th>Rs. <?= number_format($grand_total, 2) ?></th>
                        <th>Rs. <?= number_format($grand_10_percent, 2) ?></th>
                        <th>Rs. <?= number_format($grand_6_percent, 2) ?></th>
                        <th>Rs. <?= number_format($grand_net, 2) ?></th>
                        <th>Rs. <?= number_format($grand_expenses, 2) ?></th>
                        <th>Rs. <?= number_format($grand_final_net, 2) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- Test Session Expenses -->
<div class="card mt-4">
    <div class="card-header">
        <h5 class="card-title mb-0">Test Session Expenses</h5>
    </div>
    <div class="card-body">
        <?php if (!empty($test_session_expenses)): ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($test_session_expenses as $expense): ?>
                            <tr>
                                <td><?= htmlspecialchars($expense['title']) ?></td>
                                <td><?= htmlspecialchars($expense['category_name']) ?></td>
                                <td><?= date('M d, Y', strtotime($expense['expense_date'])) ?></td>
                                <td>Rs. <?= number_format($expense['amount'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-secondary">
                        <tr>
                            <th colspan="3">Total Expenses</th>
                            <th>Rs. <?= number_format($total_session_expenses, 2) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-4">
                <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                <p class="text-muted">No expenses found for this test session.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>