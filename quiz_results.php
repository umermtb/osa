<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$quiz_id = $_GET['quiz_id'] ?? 0;
$teacher_id = $_SESSION['user_id'];

// Get quiz details
$quiz_query = $conn->prepare("SELECT * FROM quizzes WHERE id = ? AND teacher_id = ?");
$quiz_query->bind_param('ii', $quiz_id, $teacher_id);
$quiz_query->execute();
$quiz = $quiz_query->get_result()->fetch_assoc();

if (!$quiz) {
    header('Location: quiz_simple.php');
    exit;
}

// Get assignment-wise summary - only students enrolled in teacher's subject
$assignment_summary_query = $conn->prepare("
    SELECT 
        qa.id as assignment_id,
        qa.class_id,
        c.class_name,
        qa.created_at as assignment_date,
        qa.start_date,
        qa.start_time,
        qa.gender,
        COUNT(DISTINCT s.id) as total_students,
        COUNT(DISTINCT qat.student_id) as attempted_students
    FROM quiz_assignments qa
    JOIN classes c ON qa.class_id = c.id
    JOIN students s ON s.class_id = c.id AND (qa.gender = 'both' OR s.gender = qa.gender)
    JOIN student_subjects ss ON ss.student_id = s.id AND ss.status = 'active'
    JOIN teacher_subjects ts ON ts.subject_id = ss.subject_id AND ts.teacher_id = ? AND ts.class_id = qa.class_id
    LEFT JOIN quiz_attempts qat ON qat.quiz_id = ? AND qat.student_id = s.id AND qat.start_time > qa.created_at
    WHERE qa.quiz_id = ? AND qa.teacher_id = ?
    GROUP BY qa.id, qa.class_id, c.class_name, qa.created_at, qa.gender
    ORDER BY c.class_name, qa.created_at DESC
");
$assignment_summary_query->bind_param('iiii', $teacher_id, $quiz_id, $quiz_id, $teacher_id);
$assignment_summary_query->execute();
$assignment_summary = $assignment_summary_query->get_result();

$page_title = 'Quiz Results - ' . $quiz['title'];
ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="fas fa-chart-bar"></i> Quiz Results</h2>
            <p class="text-muted"><?= htmlspecialchars($quiz['title']) ?></p>
        </div>
        <a href="quiz_quizzes.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Quizzes
        </a>
    </div>

    <?php if (mysqli_num_rows($assignment_summary) == 0): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> This quiz has not been assigned to any classes yet.
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Class Name</th>
                                <th>Assignment Date</th>
                                <th>Start Date & Time</th>
                                <th>Total Students</th>
                                <th>Attempted Students</th>
                                <th>Pending</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($assignment = $assignment_summary->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($assignment['class_name']) ?></span>
                                        <small class="text-muted d-block"><?= ucfirst($assignment['gender']) ?></small>
                                    </td>
                                    <td><?= date('d M Y, h:i A', strtotime($assignment['assignment_date'])) ?></td>
                                    <td>
                                        <?php if (!empty($assignment['start_date'])): ?>
                                            <?= date('d M Y', strtotime($assignment['start_date'])) ?>
                                            <?= !empty($assignment['start_time']) ? '<br>' . date('h:i A', strtotime($assignment['start_time'])) : '' ?>
                                        <?php else: ?>
                                            <span class="text-muted">Not set</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge bg-primary"><?= $assignment['total_students'] ?></span></td>
                                    <td><span class="badge bg-success"><?= $assignment['attempted_students'] ?></span></td>
                                    <td><span class="badge bg-warning"><?= $assignment['total_students'] - $assignment['attempted_students'] ?></span></td>
                                    <td>
                                        <a href="quiz_assignment_results.php?assignment_id=<?= $assignment['assignment_id'] ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye"></i> View Details
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>