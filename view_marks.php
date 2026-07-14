<?php
require_once 'config.php';
requireLogin();

$current_user = getCurrentUser();
$is_admin = isAdmin();

$session_id = $_GET['session_id'] ?? 0;
$test_id = $_GET['test_id'] ?? 0;

if (!$session_id || !$test_id) {
    header('Location: test_sessions.php');
    exit;
}

// Get session and test details
$session = $conn->query("SELECT * FROM test_sessions WHERE id = $session_id")->fetch_assoc();
$test_details = $conn->query("
    SELECT tst.*, tss.subject_name, tsc.class_name
    FROM test_session_tests tst
    JOIN test_session_subjects tss ON tst.subject_id = tss.id
    LEFT JOIN test_session_classes tsc ON tsc.id = (
        SELECT class_id FROM test_session_students 
        WHERE test_session_id = $session_id LIMIT 1
    )
    WHERE tst.id = $test_id
")->fetch_assoc();

// Get students with marks
$students = $conn->query("
    SELECT tss.id, tss.student_name, tss.father_name, tsc.class_name,
           tsm.marks, tsm.entered_at, t.name as teacher_name
    FROM test_session_students tss
    JOIN test_session_classes tsc ON tss.class_id = tsc.id
    LEFT JOIN test_session_marks tsm ON tss.id = tsm.test_session_student_id AND tsm.test_id = $test_id
    LEFT JOIN teachers t ON tsm.teacher_id = t.id
    WHERE tss.test_session_id = $session_id 
    AND tss.status = 'active'
    ORDER BY tss.student_name
");

// Calculate statistics
$total_students = 0;
$students_with_marks = 0;
$total_marks = 0;
$highest_marks = 0;
$lowest_marks = $test_details['total_marks'];

$students_data = [];
while ($student = $students->fetch_assoc()) {
    $students_data[] = $student;
    $total_students++;
    
    if ($student['marks'] !== null) {
        $students_with_marks++;
        $total_marks += $student['marks'];
        $highest_marks = max($highest_marks, $student['marks']);
        $lowest_marks = min($lowest_marks, $student['marks']);
    }
}

$average_marks = $students_with_marks > 0 ? round($total_marks / $students_with_marks, 2) : 0;
if ($students_with_marks == 0) $lowest_marks = 0;

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2><i class="fas fa-eye"></i> View Marks</h2>
        <p class="text-muted mb-0"><?= htmlspecialchars($session['session_name']) ?> - <?= htmlspecialchars($test_details['test_name']) ?></p>
    </div>
    <div>
        <a href="add_marks.php?session_id=<?= $session_id ?>" class="btn btn-outline-secondary me-2">
            <i class="fas fa-arrow-left"></i> Back to Add Marks
        </a>
        <a href="add_marks.php?session_id=<?= $session_id ?>&test_id=<?= $test_id ?>" class="btn btn-primary">
            <i class="fas fa-edit"></i> Edit Marks
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title">Total Students</h5>
                <h3><?= $total_students ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h5 class="card-title">Marks Entered</h5>
                <h3><?= $students_with_marks ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">Average</h5>
                <h3><?= $average_marks ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h5 class="card-title">Highest</h5>
                <h3><?= $highest_marks ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Test Details -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">Test Information</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <strong>Subject:</strong> <?= htmlspecialchars($test_details['subject_name']) ?>
            </div>
            <div class="col-md-3">
                <strong>Total Marks:</strong> <?= $test_details['total_marks'] ?>
            </div>
            <div class="col-md-3">
                <strong>Test Date:</strong> <?= date('M d, Y', strtotime($test_details['test_date'])) ?>
            </div>
            <div class="col-md-3">
                <strong>Pass Percentage:</strong> <?= round(($students_with_marks / max($total_students, 1)) * 100, 1) ?>%
            </div>
        </div>
    </div>
</div>

<!-- Marks Table -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Student Marks</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Student Name</th>
                        <th>Father Name</th>
                        <th>Class</th>
                        <th>Marks</th>
                        <th>Percentage</th>
                        <th>Grade</th>
                        <th>Entered By</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students_data as $student): ?>
                        <tr>
                            <td><?= htmlspecialchars($student['student_name']) ?></td>
                            <td><?= htmlspecialchars($student['father_name']) ?></td>
                            <td><span class="badge bg-info"><?= htmlspecialchars($student['class_name']) ?></span></td>
                            <td>
                                <?php if ($student['marks'] !== null): ?>
                                    <span class="badge bg-success"><?= $student['marks'] ?>/<?= $test_details['total_marks'] ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Not Entered</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($student['marks'] !== null): ?>
                                    <?= round(($student['marks'] / $test_details['total_marks']) * 100, 1) ?>%
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                if ($student['marks'] !== null) {
                                    $percentage = ($student['marks'] / $test_details['total_marks']) * 100;
                                    if ($percentage >= 90) echo '<span class="badge bg-success">A+</span>';
                                    elseif ($percentage >= 80) echo '<span class="badge bg-primary">A</span>';
                                    elseif ($percentage >= 70) echo '<span class="badge bg-info">B</span>';
                                    elseif ($percentage >= 60) echo '<span class="badge bg-warning">C</span>';
                                    elseif ($percentage >= 50) echo '<span class="badge bg-secondary">D</span>';
                                    else echo '<span class="badge bg-danger">F</span>';
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td><?= htmlspecialchars($student['teacher_name'] ?? 'N/A') ?></td>
                            <td>
                                <?php if ($student['entered_at']): ?>
                                    <?= date('M d, Y H:i', strtotime($student['entered_at'])) ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>