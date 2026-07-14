<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'student') {
    header('Location: student_login.php');
    exit;
}

$quiz_id = $_GET['quiz_id'] ?? 0;
$student_id = $_SESSION['user_id'];

// Get quiz details
$quiz_query = $conn->prepare("SELECT * FROM quizzes WHERE id = ?");
$quiz_query->bind_param('i', $quiz_id);
$quiz_query->execute();
$quiz = $quiz_query->get_result()->fetch_assoc();

if (!$quiz) {
    header('Location: student_dashboard.php');
    exit;
}

// Get student's class
$student_query = $conn->prepare("SELECT class_id FROM students WHERE id = ?");
$student_query->bind_param('i', $student_id);
$student_query->execute();
$student_class = $student_query->get_result()->fetch_assoc()['class_id'];

// Get latest assignment date for this quiz and class
$latest_assignment = $conn->prepare("
    SELECT created_at FROM quiz_assignments 
    WHERE quiz_id = ? AND class_id = ? 
    ORDER BY created_at DESC LIMIT 1
");
$latest_assignment->bind_param('ii', $quiz_id, $student_class);
$latest_assignment->execute();
$assignment_result = $latest_assignment->get_result()->fetch_assoc();

if (!$assignment_result) {
    header('Location: student_dashboard.php');
    exit;
}

// Check if attempted after this assignment date
$attempt_check = $conn->prepare("
    SELECT COUNT(*) as count 
    FROM quiz_attempts 
    WHERE quiz_id = ? AND student_id = ? AND start_time > ?
");
$attempt_check->bind_param('iis', $quiz_id, $student_id, $assignment_result['created_at']);
$attempt_check->execute();
$attempted = $attempt_check->get_result()->fetch_assoc()['count'];

if ($attempted > 0) {
    header('Location: student_dashboard.php?msg=already_attempted');
    exit;
}

$page_title = 'Confirm Quiz';
ob_start();
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4><i class="fas fa-clipboard-list"></i> Quiz Confirmation</h4>
                </div>
                <div class="card-body">
                    <h5><?= htmlspecialchars($quiz['title']) ?></h5>
                    <p class="text-muted"><?= htmlspecialchars($quiz['description']) ?></p>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <strong><i class="fas fa-clock"></i> Duration:</strong> <?= $quiz['duration_minutes'] ?> minutes
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-success">
                                <strong><i class="fas fa-star"></i> Total Marks:</strong> <?= $quiz['total_marks'] ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6><i class="fas fa-exclamation-triangle"></i> Important Instructions:</h6>
                        <ul class="mb-0">
                            <li>You have only <strong><?= $quiz['duration_minutes'] ?> minutes</strong> to complete this quiz</li>
                            <li>Once started, you cannot pause or restart the quiz</li>
                            <li>Make sure you have a stable internet connection</li>
                            <li>Do not refresh or close the browser during the quiz</li>
                            <li>Submit your answers before time runs out</li>
                        </ul>
                    </div>
                    
                    <div class="text-center">
                        <a href="student_dashboard.php" class="btn btn-secondary me-3">
                            <i class="fas fa-arrow-left"></i> Go Back
                        </a>
                        <a href="take_quiz.php?quiz_id=<?= $quiz_id ?>" class="btn btn-success btn-lg">
                            <i class="fas fa-play"></i> Start Quiz Now
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>