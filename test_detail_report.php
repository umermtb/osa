<?php
require_once 'config.php';
requireLogin();

if (!isAdmin()) {
    header('Location: index.php');
    exit;
}

$test_id = $_GET['test_id'] ?? 0;
$page_title = 'Test Detail Report';

// Get test details
$test_query = $conn->prepare("SELECT ct.*, c.class_name, s.subject_name, t.name as teacher_name 
                              FROM class_tests ct 
                              JOIN classes c ON ct.class_id = c.id
                              JOIN subjects s ON ct.subject_id = s.id 
                              JOIN teachers t ON ct.teacher_id = t.id 
                              WHERE ct.id = ?");
$test_query->bind_param('i', $test_id);
$test_query->execute();
$test = $test_query->get_result()->fetch_assoc();

if (!$test) {
    header('Location: quiz_reports.php');
    exit;
}

// Get student marks
$marks_query = "SELECT st.name as student_name, st.phone, ctm.obtained_marks, ctm.is_absent,
                c.class_name
                FROM students st
                JOIN classes c ON st.class_id = c.id
                LEFT JOIN class_test_marks ctm ON st.id = ctm.student_id AND ctm.test_id = $test_id
                JOIN student_subjects ss ON st.id = ss.student_id AND ss.subject_id = {$test['subject_id']}
                WHERE st.class_id = {$test['class_id']}
                AND st.status = 'active'
                ORDER BY ctm.obtained_marks DESC, st.name";

$marks = $conn->query($marks_query);

ob_start();
?>

<div class="container-fluid">
    <div class="page-header mb-4 d-none d-md-block">
        <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-1"><i class="fas fa-chart-bar me-2"></i>Test Detail Report</h2>
                    <small class="opacity-75">Detailed student performance for test</small>
                </div>
                <div class="col-md-4 text-end">
                    <a href="quiz_reports.php" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-left"></i> Back to Reports
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="d-block d-md-none mb-3">
        <div class="card">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between">
                    <a href="quiz_reports.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    <button class="btn btn-success btn-sm" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Test Info -->
    <div class="card mb-3">
        <div class="card-body">
            <div class="row d-none d-md-flex">
                <div class="col-md-3">
                    <strong>Test Name:</strong> <?= htmlspecialchars($test['test_name']) ?>
                </div>
                <div class="col-md-3">
                    <strong>Subject:</strong> <?= htmlspecialchars($test['subject_name']) ?>
                </div>
                <div class="col-md-3">
                    <strong>Teacher:</strong> <?= htmlspecialchars($test['teacher_name']) ?>
                </div>
                <div class="col-md-3">
                    <strong>Total Marks:</strong> <?= $test['total_marks'] ?>
                </div>
            </div>
            
            <div class="d-md-none">
                <div class="row mb-2">
                    <div class="col-6">
                        <strong>Test:</strong> <?= htmlspecialchars($test['test_name']) ?>
                    </div>
                    <div class="col-6">
                        <strong>Subject:</strong> <?= htmlspecialchars($test['subject_name']) ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <strong>Teacher:</strong> <?= htmlspecialchars($test['teacher_name']) ?>
                    </div>
                    <div class="col-6">
                        <strong>Total:</strong> <?= $test['total_marks'] ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Student Results -->
    <div class="card">
        <div class="card-body">
            <?php if ($marks->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead class="table-primary">
                            <tr>
                                <th>Rank</th>
                                <th>Student Name</th>
                                <th class="d-none d-md-table-cell">Class</th>
                                <th>Obtained Marks</th>
                                <th>Percentage</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $rank = 1;
                            while ($mark = $marks->fetch_assoc()): 
                                $is_absent = $mark['is_absent'] ?? 0;
                                $obtained = $mark['obtained_marks'];
                                
                                if ($is_absent == 1 || $obtained === null) {
                                    $percentage = 0;
                                    $status = 'Absent';
                                    $status_class = 'danger';
                                    $display_marks = 'Absent';
                                } else {
                                    $percentage = round(($obtained / $test['total_marks']) * 100);
                                    $status = 'Present';
                                    $status_class = 'success';
                                    $display_marks = $obtained;
                                }
                                
                                $badge_class = $percentage >= 80 ? 'success' : ($percentage >= 60 ? 'warning' : 'danger');
                            ?>
                                <tr>
                                    <td class="text-center">
                                        <?php if ($status == 'Present' && $rank <= 3): ?>
                                            <span class="badge bg-<?= $rank == 1 ? 'warning' : ($rank == 2 ? 'secondary' : 'dark') ?>">
                                                <?= $rank ?>
                                            </span>
                                        <?php else: ?>
                                            <?= $status == 'Present' ? $rank : '-' ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($mark['student_name']) ?></strong>
                                        <div class="d-md-none">
                                            <small class="text-muted"><?= htmlspecialchars($mark['class_name']) ?></small>
                                        </div>
                                    </td>
                                    <td class="d-none d-md-table-cell">
                                        <span class="badge bg-info"><?= htmlspecialchars($mark['class_name']) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($status == 'Present'): ?>
                                            <strong><?= $display_marks ?>/<?= $test['total_marks'] ?></strong>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Absent</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($status == 'Present'): ?>
                                            <span class="badge bg-<?= $badge_class ?>"><?= $percentage ?>%</span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-<?= $status_class ?>">
                                            <?= $status ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php 
                                if ($status == 'Present') $rank++;
                            endwhile; 
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Summary Stats -->
                <?php
                $marks->data_seek(0);
                $total_students = $marks->num_rows;
                $present_count = 0;
                $absent_count = 0;
                $total_score = 0;
                $scores = [];
                
                while ($mark = $marks->fetch_assoc()) {
                    $is_absent = $mark['is_absent'] ?? 0;
                    if ($is_absent == 1 || $mark['obtained_marks'] === null) {
                        $absent_count++;
                    } else {
                        $present_count++;
                        $percentage = ($mark['obtained_marks'] / $test['total_marks']) * 100;
                        $scores[] = $percentage;
                    }
                }
                
                $avg_percentage = count($scores) > 0 ? round(array_sum($scores) / count($scores)) : 0;
                $highest = count($scores) > 0 ? round(max($scores)) : 0;
                $lowest = count($scores) > 0 ? round(min($scores)) : 0;
                ?>
                
                <div class="row mt-4">
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-primary"><?= $total_students ?></h5>
                                <small>Total Students</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-success"><?= $present_count ?></h5>
                                <small>Present</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-info"><?= $avg_percentage ?>%</h5>
                                <small>Average</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-warning"><?= $highest ?>%</h5>
                                <small>Highest</small>
                            </div>
                        </div>
                    </div>
                </div>
                
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No student marks found for this test.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
@media print {
    .btn, .no-print {
        display: none !important;
    }
    
    .card {
        border: 1px solid #000 !important;
        box-shadow: none !important;
    }
    
    .table-bordered th,
    .table-bordered td {
        border: 1px solid #000 !important;
    }
}
</style>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>