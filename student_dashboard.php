<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'student') {
    header('Location: index.php');
    exit;
}

$student_id = $_SESSION['user_id'];

// Get student info with class name and enrolled subjects
$student = $conn->query("
    SELECT s.*, c.class_name,
           GROUP_CONCAT(sub.subject_name ORDER BY sub.subject_name SEPARATOR ', ') as enrolled_subjects
    FROM students s 
    LEFT JOIN classes c ON s.class_id = c.id 
    LEFT JOIN student_subjects ss ON s.id = ss.student_id AND ss.status = 'active'
    LEFT JOIN subjects sub ON ss.subject_id = sub.id
    WHERE s.id = $student_id
    GROUP BY s.id
")->fetch_assoc();

// Get fee schedule
$fee_records = $conn->query("SELECT * FROM fee_payments WHERE student_id = $student_id ORDER BY month_year DESC");

// Example: Computer teacher (teacher_id=2) for 11th class (class_id=3), Computer subject (subject_id=7)
$quizzes = $conn->query("
    SELECT DISTINCT q.*, qa.created_at as assignment_date, qa.start_date, qa.start_time, qa.end_date, qa.end_time,
           t.name as teacher_name,
           (SELECT COUNT(*) FROM quiz_attempts 
            WHERE quiz_id = q.id AND student_id = $student_id 
            AND start_time > qa.created_at) as attempted
    FROM quizzes q 
    JOIN quiz_assignments qa ON q.id = qa.quiz_id
    JOIN teachers t ON q.teacher_id = t.id
    WHERE qa.class_id = '{$student['class_id']}' 
    AND (qa.gender = 'both' OR qa.gender = '{$student['gender']}')
    AND q.teacher_id IN (
        SELECT DISTINCT ts.teacher_id 
        FROM teacher_subjects ts 
        JOIN student_subjects ss ON ss.subject_id = ts.subject_id 
        WHERE ss.student_id = $student_id 
        AND ts.class_id = '{$student['class_id']}'
        AND ss.status = 'active'
    )
    ORDER BY qa.created_at DESC
");

// Debug: Show which teachers this student should see quizzes from
$debug_teachers = $conn->query("
    SELECT DISTINCT t.name, s.subject_name 
    FROM teacher_subjects ts 
    JOIN student_subjects ss ON ss.subject_id = ts.subject_id 
    JOIN teachers t ON t.id = ts.teacher_id
    JOIN subjects s ON s.id = ts.subject_id
    WHERE ss.student_id = $student_id 
    AND ts.class_id = '{$student['class_id']}'
    AND ss.status = 'active'
");
echo '<!-- Debug: Teachers for this student: ';
while($dt = $debug_teachers->fetch_assoc()) {
    echo $dt['name'] . ' (' . $dt['subject_name'] . '), ';
}
echo ' -->';

ob_start();
?>

<style>
    .dashboard-card {
        border: none;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        border-radius: 10px;
    }
    .fee-paid { background-color: #d4edda; }
    .fee-pending { background-color: #f8d7da; }
    .quiz-attempted { background-color: #e2e3e5; }
    .quiz-available { background-color: #d1ecf1; }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4><i class="fas fa-user-graduate me-2"></i> <span class="text-muted">Welcome, </span><?= htmlspecialchars($student['name']) ?>!</h4>
                    <small class="text-muted">Subjects: <?= $student['enrolled_subjects'] ?? 'None' ?></small>
                </div>
                <div class="text-end">
                    <small class="text-muted">Class: <?= $student['class_name'] ?? $student['class_id'] ?></small><br>
                    <small class="text-muted">Phone: <?= $student['phone'] ?></small>
                </div>
            </div>

            <!-- Quick Stats Row -->
            <div class="row mb-3">
                <div class="col-md-3 mb-3">
                    <div class="card text-white bg-success">
                        <div class="card-body text-center">
                            <i class="fas fa-money-check-alt fa-2x mb-2"></i>
                            <h3><?php 
                                $paid_fees = $conn->query("SELECT COUNT(*) as count FROM fee_payments WHERE student_id = $student_id AND status = 'paid'")->fetch_assoc();
                                echo $paid_fees['count'];
                            ?></h3>
                            <h6>Fees Paid</h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-white bg-warning">
                        <div class="card-body text-center">
                            <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                            <h3><?php 
                                $pending_fees = $conn->query("SELECT COUNT(*) as count FROM fee_payments WHERE student_id = $student_id AND status = 'pending'")->fetch_assoc();
                                echo $pending_fees['count'];
                            ?></h3>
                            <h6>Pending Fees</h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-white bg-dark">
                        <div class="card-body text-center">
                            <i class="fas fa-clipboard-check fa-2x mb-2"></i>
                            <h3><?php 
                                $completed_quizzes = $conn->query("SELECT COUNT(DISTINCT quiz_id) as count FROM quiz_attempts WHERE student_id = $student_id")->fetch_assoc();
                                echo $completed_quizzes['count'];
                            ?></h3>
                            <h6>Quizzes Completed</h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-white" style="background: linear-gradient(45deg, #ff6b6b, #ee5a24);">
                        <div class="card-body text-center">
                            <i class="fas fa-trophy fa-2x mb-2"></i>
                            <h3><?php 
                                $avg_score = $conn->query("SELECT AVG(score) as avg_score FROM quiz_attempts WHERE student_id = $student_id")->fetch_assoc();
                                echo $avg_score['avg_score'] ? round($avg_score['avg_score'], 1) . '%' : '0%';
                            ?></h3>
                            <h6>Average Score</h6>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Overall Statistics -->
            <div class="row mb-3">
                <div class="col-md-3 mb-3">
                    <div class="card text-white" style="background: linear-gradient(45deg, #667eea, #764ba2);">
                        <div class="card-body text-center">
                            <i class="fas fa-calendar-alt fa-2x mb-2"></i>
                            <h3><?php 
                                $total_classes = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE student_id = $student_id")->fetch_assoc();
                                echo $total_classes['count'];
                            ?></h3>
                            <h6>Total Classes</h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-white" style="background: linear-gradient(45deg, #56ab2f, #a8e6cf);">
                        <div class="card-body text-center">
                            <i class="fas fa-check-circle fa-2x mb-2"></i>
                            <h3><?php 
                                $present_classes = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE student_id = $student_id AND status = 'present'")->fetch_assoc();
                                echo $present_classes['count'];
                            ?></h3>
                            <h6>Present Days</h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-white" style="background: linear-gradient(45deg, #e74c3c, #c0392b);">
                        <div class="card-body text-center">
                            <i class="fas fa-times-circle fa-2x mb-2"></i>
                            <h3><?php 
                                $absent_classes = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE student_id = $student_id AND status = 'absent'")->fetch_assoc();
                                echo $absent_classes['count'];
                            ?></h3>
                            <h6>Absent Days</h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card text-white" style="background: linear-gradient(45deg, #f39c12, #e67e22);">
                        <div class="card-body text-center">
                            <i class="fas fa-percentage fa-2x mb-2"></i>
                            <h3><?php 
                                $overall_percentage = $total_classes['count'] > 0 ? 
                                    round(($present_classes['count'] / $total_classes['count']) * 100, 1) : 0;
                                echo $overall_percentage . '%';
                            ?></h3>
                            <h6>Overall Attendance</h6>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Fee Schedule Card -->
                <div class="col-md-6 mb-4">
                    <div class="card dashboard-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i>Fee Schedule</h5>
                        </div>
                        <div class="card-body">
                            <?php if (mysqli_num_rows($fee_records) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Month</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($fee = $fee_records->fetch_assoc()): ?>
                                                <tr class="<?= $fee['status'] == 'paid' ? 'fee-paid' : 'fee-pending' ?>">
                                                    <td><?= $fee['month_year'] ?></td>
                                                    <td>Rs. <?= number_format($fee['amount_paid']) ?></td>
                                                    <td>
                                                        <?php if ($fee['status'] == 'paid'): ?>
                                                            <span class="badge bg-success">Paid</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">Pending</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= $fee['payment_date'] ? date('d-m-Y', strtotime($fee['payment_date'])) : '-' ?></td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-center text-muted">No fee records found</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Available Quizzes Card -->
                <div class="col-md-6 mb-4">
                    <div class="card dashboard-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-clipboard-list me-2"></i>Available Quizzes</h5>
                        </div>
                        <div class="card-body">
                            <?php 
                            echo '<!-- Total quizzes found: ' . ($quizzes ? mysqli_num_rows($quizzes) : 0) . ' -->';
                            if ($quizzes && mysqli_num_rows($quizzes) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Quiz Title</th>
                                                <th>Teacher</th>
                                                <th>Duration</th>
                                                <th>Schedule</th>
                                                <th>Marks</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($quiz = $quizzes->fetch_assoc()): ?>
                                                <?php if ($quiz['attempted'] == 0): ?>
                                                <tr class="quiz-available">
                                                    <td><?= htmlspecialchars($quiz['title']) ?></td>
                                                    <td><?= htmlspecialchars($quiz['teacher_name']) ?></td>
                                                    <td><?= $quiz['duration_minutes'] ?> min</td>
                                                    <td>
                                                        <?php if (!empty($quiz['start_date'])): ?>
                                                            <?= date('d-m-Y', strtotime($quiz['start_date'])) ?> <?= date('h:i A', strtotime($quiz['start_time'])) ?>
                                                            <?php if (!empty($quiz['end_date'])): ?>
                                                                <br><small class="text-danger">Ends: <?= date('d-m-Y', strtotime($quiz['end_date'])) ?> <?= date('h:i A', strtotime($quiz['end_time'])) ?></small>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= $quiz['total_marks'] ?></td>
                                                    <td>
                                                        <button class="btn btn-primary btn-sm" onclick="startQuiz(<?= $quiz['id'] ?>)">
                                                            Start Quiz
                                                        </button>
                                                    </td>
                                                </tr>
                                                <?php endif; ?>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-center text-muted">No quizzes available for your class</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function startQuiz(quizId) {
    window.location.href = 'confirm_quiz.php?quiz_id=' + quizId;
}
</script>

<?php
$content = ob_get_clean();
$page_title = 'Student Dashboard';
require_once 'layout.php';
?>