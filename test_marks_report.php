<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$test_id = $_GET['test_id'] ?? 0;
$teacher_id = $_SESSION['user_id'];

// Get test details
$test_query = $conn->prepare("SELECT ct.*, c.class_name, s.subject_name FROM class_tests ct 
                              JOIN classes c ON ct.class_id = c.id 
                              JOIN subjects s ON ct.subject_id = s.id 
                              WHERE ct.id = ? AND ct.teacher_id = ?");
$test_query->bind_param('ii', $test_id, $teacher_id);
$test_query->execute();
$test = $test_query->get_result()->fetch_assoc();

if (!$test) {
    header('Location: class_test_marks.php');
    exit;
}

// Get students with marks
$students_query = "SELECT s.id, s.name, s.phone, ctm.obtained_marks, ctm.is_absent
                   FROM students s
                   JOIN student_subjects ss ON s.id = ss.student_id AND ss.status = 'active'
                   LEFT JOIN class_test_marks ctm ON s.id = ctm.student_id AND ctm.test_id = $test_id
                   WHERE s.class_id = {$test['class_id']}
                   AND ss.subject_id = {$test['subject_id']}
                   " . ($test['gender'] !== 'both' ? "AND s.gender = '{$test['gender']}'" : '') . "
                   ORDER BY s.name";

$students = $conn->query($students_query);

$page_title = 'Test Marks Report';
$current_page = 'class_test_marks.php';
ob_start();
?>

<div class="container-fluid">
    <div class="page-header mb-4 d-none d-md-block">
          <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%); color: #333;">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-1"><i class="fas fa-file-alt me-2"></i>Test Marks Report</h2>
                    <small class="opacity-75">Detailed test performance report with statistics</small>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-success btn-sm me-2" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                    <a href="class_test_marks.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="d-block d-md-none mb-3">
        <div class="card">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between">
                    <a href="class_test_marks.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    <button class="btn btn-success btn-sm" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card mb-3">
        <div class="card-body">
            <!-- Desktop Layout -->
            <div class="d-none d-md-block">
                <div class="row">
                    <div class="col-md-3">
                        <strong>Test Name:</strong> <?= htmlspecialchars($test['test_name']) ?>
                    </div>
                    <div class="col-md-3">
                        <strong>Class:</strong> <?= $test['class_name'] ?>
                    </div>
                    <div class="col-md-3">
                        <strong>Subject:</strong> <?= $test['subject_name'] ?>
                    </div>
                    <div class="col-md-3">
                        <strong>Total Marks:</strong> <?= $test['total_marks'] ?>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-3">
                        <strong>Date:</strong> <?= date('d-m-Y', strtotime($test['test_date'])) ?>
                    </div>
                    <div class="col-md-3">
                        <strong>Gender:</strong> <?= ucfirst($test['gender']) ?>
                    </div>
                    <?php if ($test['description']): ?>
                    <div class="col-md-6">
                        <strong>Description:</strong> <?= htmlspecialchars($test['description']) ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Mobile Layout -->
            <div class="d-md-none">
                <div class="row mb-2">
                    <div class="col-6">
                        <strong>Test:</strong> <?= htmlspecialchars($test['test_name']) ?>
                    </div>
                    <div class="col-6">
                        <strong>Class:</strong> <?= $test['class_name'] ?>
                    </div>
                </div>
                <div class="row mb-2">
                    <div class="col-6">
                        <strong>Subject:</strong> <?= $test['subject_name'] ?>
                    </div>
                    <div class="col-6">
                        <strong>Marks:</strong> <?= $test['total_marks'] ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <strong>Date:</strong> <?= date('d-m-Y', strtotime($test['test_date'])) ?>
                    </div>
                    <div class="col-6">
                        <strong>Gender:</strong> <?= ucfirst($test['gender']) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead class="table-primary">
                        <tr>
                            <th>S.No</th>
                            <th>Student Name</th>
                            <th>Obtained Marks</th>
                            <th class="d-none d-md-table-cell">Total Marks</th>
                            <th>Percentage</th>
                            <th class="d-none d-md-table-cell">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $sno = 1;
                        $total_students = 0;
                        $present_students = 0;
                        $absent_students = 0;
                        $total_marks_sum = 0;
                        
                        while ($student = $students->fetch_assoc()): 
                            $total_students++;
                            $marks = $student['obtained_marks'];
                            
                            $is_absent = $student['is_absent'] ?? 0;
                            
                            if ($is_absent == 1 || $marks === null) {
                                // Absent
                                $display_marks = 'Absent';
                                $percentage = '-';
                                $status = 'Absent';
                                $absent_students++;
                            } else {
                                // Has marks (including 0)
                                $display_marks = (float)$marks == (int)$marks ? (int)$marks : $marks;
                                $percentage = round(($marks / $test['total_marks']) * 100) . '%';
                                $status = 'Present';
                                $present_students++;
                                $total_marks_sum += $marks;
                            }
                        ?>
                        <tr>
                            <td><?= $sno++ ?></td>
                            <td><?= htmlspecialchars($student['name']) ?></td>
                            <td class="text-center">
                                <?php if ($status === 'Present'): ?>
                                    <?= $display_marks ?>
                                <?php else: ?>
                                    <span class="badge bg-danger">Absent</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center d-none d-md-table-cell"><?= $test['total_marks'] ?></td>
                            <td class="text-center"><?= $percentage ?></td>
                            <td class="text-center d-none d-md-table-cell">
                                <?php if ($status === 'Present'): ?>
                                    <span class="badge bg-success">Present</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Absent</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Summary -->
            <div class="row mt-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="text-primary"><?= $total_students ?></h5>
                            <small>Total Students</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="text-success"><?= $present_students ?></h5>
                            <small>Present</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="text-danger"><?= $absent_students ?></h5>
                            <small>Absent</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="text-warning">
                                <?= $present_students > 0 ? round($total_marks_sum / $present_students) : 0 ?>%
                            </h5>
                            <small>Class Average</small>
                        </div>
                    </div>
                </div>
            </div>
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