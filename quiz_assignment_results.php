<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$assignment_id = $_GET['assignment_id'] ?? 0;
$teacher_id = $_SESSION['user_id'];

// Get assignment details
$assignment_query = $conn->prepare("
    SELECT qa.*, q.title as quiz_title, c.class_name 
    FROM quiz_assignments qa 
    JOIN quizzes q ON qa.quiz_id = q.id 
    JOIN classes c ON qa.class_id = c.id 
    WHERE qa.id = ? AND qa.teacher_id = ?
");
$assignment_query->bind_param('ii', $assignment_id, $teacher_id);
$assignment_query->execute();
$assignment = $assignment_query->get_result()->fetch_assoc();

if (!$assignment) {
    header('Location: quiz_simple.php');
    exit;
}

// Get detailed student results - only students enrolled in teacher's subject
$results_query = $conn->prepare("
    SELECT 
        s.id as student_id,
        s.name as student_name,
        s.phone,
        qat.attempt_id,
        qat.start_time as attempt_date,
        qat.score as percentage,
        qat.correct_answers,
        (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = ?) as total_questions
    FROM students s
    JOIN student_subjects ss ON ss.student_id = s.id AND ss.status = 'active'
    JOIN teacher_subjects ts ON ts.subject_id = ss.subject_id AND ts.teacher_id = ? AND ts.class_id = ?
    LEFT JOIN quiz_attempts qat ON qat.student_id = s.id AND qat.quiz_id = ? AND qat.start_time > ?
    WHERE s.class_id = ? AND ('{$assignment['gender']}' = 'both' OR s.gender = '{$assignment['gender']}')
    ORDER BY s.name
");
$results_query->bind_param('iiiisi', $assignment['quiz_id'], $teacher_id, $assignment['class_id'], $assignment['quiz_id'], $assignment['created_at'], $assignment['class_id']);
$results_query->execute();
$results = $results_query->get_result();

$page_title = 'Quiz Results - ' . $assignment['quiz_title'];
ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="fas fa-chart-bar"></i> Quiz Results</h2>
            <p class="text-muted"><?= htmlspecialchars($assignment['quiz_title']) ?> - <?= htmlspecialchars($assignment['class_name']) ?></p>
            <small class="text-muted">
                <i class="fas fa-calendar-plus"></i> Assigned: <?= date('d M Y, h:i A', strtotime($assignment['created_at'])) ?>
            </small>
        </div>
        <a href="quiz_results.php?quiz_id=<?= $assignment['quiz_id'] ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Results
        </a>
    </div>

    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">
                <i class="fas fa-users"></i> Student Results
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Student Name</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Score</th>
                            <th>Correct Answers</th>
                            <th>Attempt Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $sr = 1;
                        $total_attempted = 0;
                        $total_students = 0;
                        $class_average = 0;
                        $attempted_count = 0;
                        
                        while ($student = $results->fetch_assoc()): 
                            $total_students++;
                            if ($student['attempt_id']) {
                                $total_attempted++;
                                $class_average += $student['percentage'];
                                $attempted_count++;
                            }
                        ?>
                            <tr class="<?= $student['attempt_id'] ? ($student['percentage'] >= 60 ? 'table-success' : 'table-warning') : 'table-light' ?>">
                                <td><?= $sr++ ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($student['student_name']) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($student['phone']) ?></td>
                                <td>
                                    <?php if ($student['attempt_id']): ?>
                                        <span class="badge bg-success">Completed</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Not Attempted</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($student['attempt_id']): ?>
                                        <strong class="<?= $student['percentage'] >= 60 ? 'text-success' : 'text-warning' ?>">
                                            <?= $student['percentage'] ?>%
                                        </strong>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($student['attempt_id']): ?>
                                        <?= $student['correct_answers'] ?>/<?= $student['total_questions'] ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($student['attempt_id']): ?>
                                        <?= date('d-m-Y H:i', strtotime($student['attempt_date'])) ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-light">
            <div class="row text-center">
                <div class="col-md-3">
                    <strong>Total Students:</strong> <?= $total_students ?>
                </div>
                <div class="col-md-3">
                    <strong>Attempted:</strong> <?= $total_attempted ?>
                </div>
                <div class="col-md-3">
                    <strong>Pending:</strong> <?= $total_students - $total_attempted ?>
                </div>
                <div class="col-md-3">
                    <strong>Class Average:</strong> 
                    <?= $attempted_count > 0 ? round($class_average / $attempted_count, 2) : 0 ?>%
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>