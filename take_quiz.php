<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'student') {
    header('Location: student_login.php');
    exit;
}

$quiz_id = $_GET['quiz_id'] ?? 0;
$student_id = $_SESSION['user_id'];

// Check if quiz exists
$quiz = $conn->query("SELECT * FROM quizzes WHERE id = $quiz_id")->fetch_assoc();
if (!$quiz) {
    header('Location: student_dashboard.php');
    exit;
}

// Get student's class
$student_class = $conn->query("SELECT class_id FROM students WHERE id = $student_id")->fetch_assoc()['class_id'];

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
    header('Location: student_dashboard.php');
    exit;
}

// Start quiz session - always reset for new quiz attempt
$_SESSION['quiz_start_time'] = time();
$_SESSION['current_quiz_id'] = $quiz_id;

// Get quiz questions
$questions = $conn->query("
    SELECT q.*, qq.marks, qq.q_order 
    FROM questions q 
    JOIN quiz_questions qq ON q.id = qq.question_id 
    WHERE qq.quiz_id = $quiz_id 
    ORDER BY qq.q_order
");

$questions_array = [];
while ($row = $questions->fetch_assoc()) {
    $questions_array[] = $row;
}
$total_questions = count($questions_array);

// Calculate remaining time
$exam_start_time = $_SESSION['quiz_start_time'];
$total_seconds = $quiz['duration_minutes'] * 60;
$remaining_seconds = $total_seconds; // Full time available
?>

<!DOCTYPE html>
<html>
<head>
    <title>Take Quiz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <style>
        body { background: #f8f9fa; font-family: Arial, sans-serif; }
        .question-panel { background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); padding: 30px; }
        .sidebar { background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); padding: 25px; position: sticky; top: 20px; }
        .question-nav { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; margin-bottom: 20px; }
        .nav-btn { border: none; padding: 12px 8px; border-radius: 8px; cursor: pointer; font-weight: bold; transition: all 0.3s; }
        .nav-current { background: #007bff; color: white; }
        .nav-answered { background: #28a745; color: white; }
        .nav-unanswered { background: #e9ecef; color: #6c757d; }
        .question-card { display: none; }
        .question-card.active { display: block; }
        .option-btn { border: 2px solid #e9ecef; background: white; padding: 15px 20px; margin: 8px 0; border-radius: 10px; cursor: pointer; transition: all 0.3s; width: 100%; text-align: left; font-size: 16px; }
        .option-btn:hover { border-color: #007bff; background: #f8f9fa; transform: translateX(5px); }
        .option-btn.selected { border-color: #007bff; background: #e3f2fd; box-shadow: 0 3px 10px rgba(0,123,255,0.3); }
        .question-text { border-left: 4px solid #007bff; }
        .timer-display { background: #dc3545; color: white; border-radius: 50%; width: 120px; height: 120px; display: flex; flex-direction: column; align-items: center; justify-content: center; margin: 0 auto 20px; }
        .timer-display .time { font-size: 18px; font-weight: bold; }
        .timer-display .label { font-size: 12px; }
    </style>
</head>
<body>

<div class="container-fluid mt-4">
    <div class="row">
        <!-- Main Question Panel -->
        <div class="col-lg-8">
            <div class="question-panel">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="text-primary mb-3"><?= htmlspecialchars($quiz['title']) ?></h4>
                </div>

                <div id="question-container">
                    <?php $q_num = 1; foreach($questions_array as $question): ?>
                        <div class="question-card" id="question-<?= $q_num ?>" data-question-id="<?= $question['id'] ?>">
                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h3 class="text-primary mb-0">Question <?= $q_num ?></h3>
                                    <span class="badge bg-success fs-6"><?= $question['marks'] ?? 1 ?> Mark<?= ($question['marks'] ?? 1) > 1 ? 's' : '' ?></span>
                                </div>
                                <div class="question-text p-3 bg-light rounded">
                                    <h5 class="text-dark mb-0"><?= htmlspecialchars($question['question_text']) ?></h5>
                                </div>
                            </div>
                            
                            <div class="options">
                                <button type="button" class="option-btn" data-value="A">
                                    <span class="badge bg-secondary me-3">A</span><?= htmlspecialchars($question['opt_a']) ?>
                                </button>
                                <button type="button" class="option-btn" data-value="B">
                                    <span class="badge bg-secondary me-3">B</span><?= htmlspecialchars($question['opt_b']) ?>
                                </button>
                                <?php if ($question['opt_c']): ?>
                                <button type="button" class="option-btn" data-value="C">
                                    <span class="badge bg-secondary me-3">C</span><?= htmlspecialchars($question['opt_c']) ?>
                                </button>
                                <?php endif; ?>
                                <?php if ($question['opt_d']): ?>
                                <button type="button" class="option-btn" data-value="D">
                                    <span class="badge bg-secondary me-3">D</span><?= htmlspecialchars($question['opt_d']) ?>
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php $q_num++; endforeach; ?>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <button class="btn btn-secondary" id="prev-btn" disabled>Previous</button>
                    <div>
                        <button class="btn btn-primary" id="next-btn">Save & Next</button>
                        <button class="btn btn-success d-none" id="submit-btn">Submit Quiz</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Sidebar -->
        <div class="col-lg-4">
            <div class="sidebar">
                <!-- Timer -->
                <div class="text-center mb-4">
                    <div class="timer-display" id="timer-display">
                        <div class="time" id="time-display">--:--</div>
                        <div class="label">Time Left</div>
                    </div>
                </div>

                <!-- Question Navigation -->
                <h6 class="mb-3">Question Navigation</h6>
                <div class="question-nav mb-4" id="question-nav">
                    <?php for($i = 1; $i <= $total_questions; $i++): ?>
                        <button class="nav-btn nav-unanswered" data-question="<?= $i ?>"><?= $i ?></button>
                    <?php endfor; ?>
                </div>

                <!-- Legend -->
                <div class="mb-4">
                    <h6>Legend</h6>
                    <div class="d-flex align-items-center mb-2">
                        <div style="width: 20px; height: 20px; background: #007bff; border-radius: 4px;" class="me-2"></div>
                        <small>Current</small>
                    </div>
                    <div class="d-flex align-items-center mb-2">
                        <div style="width: 20px; height: 20px; background: #28a745; border-radius: 4px;" class="me-2"></div>
                        <small>Answered</small>
                    </div>
                    <div class="d-flex align-items-center">
                        <div style="width: 20px; height: 20px; background: #e9ecef; border-radius: 4px;" class="me-2"></div>
                        <small>Not Answered</small>
                    </div>
                </div>

                <!-- Quiz Stats -->
                <div class="text-center">
                    <div class="mb-2"><strong>Total Questions:</strong> <?= $total_questions ?></div>
                    <div class="mb-2"><strong>Time Limit:</strong> <?= $quiz['duration_minutes'] ?> min</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let currentQuestion = 1;
let totalQuestions = <?= $total_questions ?>;
let timeLeft = <?= $remaining_seconds ?>; // Full quiz duration
let answers = {};
let quizId = <?= $quiz_id ?>;
let timerInterval = null;
let quizSubmitted = false;

// Load saved answers and current question from localStorage
function loadSavedAnswers() {
    const saved = localStorage.getItem(`quiz_${quizId}_answers`);
    const savedQuestion = localStorage.getItem(`quiz_${quizId}_current_question`);
    
    if (saved) {
        answers = JSON.parse(saved);
        // Restore UI selections
        for (const [questionId, answer] of Object.entries(answers)) {
            const questionCard = document.querySelector(`[data-question-id="${questionId}"]`);
            if (questionCard) {
                const optionBtn = questionCard.querySelector(`[data-value="${answer}"]`);
                if (optionBtn) {
                    questionCard.querySelectorAll('.option-btn').forEach(b => b.classList.remove('selected'));
                    optionBtn.classList.add('selected');
                    const questionNum = parseInt(questionCard.id.split('-')[1]);
                    updateNavigation(questionNum, true);
                }
            }
        }
    }
    
    // Restore current question
    if (savedQuestion) {
        currentQuestion = parseInt(savedQuestion);
    }
}

// Save answers and current question to localStorage
function saveAnswers() {
    localStorage.setItem(`quiz_${quizId}_answers`, JSON.stringify(answers));
    localStorage.setItem(`quiz_${quizId}_current_question`, currentQuestion);
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    loadSavedAnswers();
    showQuestion(currentQuestion);
    startTimer();
    
    // Option selection
    document.querySelectorAll('.option-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const questionCard = this.closest('.question-card');
            const questionNum = parseInt(questionCard.id.split('-')[1]);
            const value = this.dataset.value;
            
            // Remove previous selection
            questionCard.querySelectorAll('.option-btn').forEach(b => b.classList.remove('selected'));
            
            // Add selection
            this.classList.add('selected');
            
            // Store answer
            const questionId = questionCard.dataset.questionId;
            answers[questionId] = value;
            saveAnswers();
            
            // Update navigation
            updateNavigation(questionNum, true);
        });
    });
    
    // Navigation buttons
    document.getElementById('prev-btn').addEventListener('click', () => {
        if (currentQuestion > 1) {
            showQuestion(currentQuestion - 1);
        }
    });
    
    document.getElementById('next-btn').addEventListener('click', () => {
        if (currentQuestion < totalQuestions) {
            showQuestion(currentQuestion + 1);
        }
    });
    
    document.getElementById('submit-btn').addEventListener('click', submitQuiz);
    
    // Question navigation
    document.querySelectorAll('[data-question]').forEach(btn => {
        btn.addEventListener('click', function() {
            const questionNum = parseInt(this.dataset.question);
            showQuestion(questionNum);
        });
    });
});

function showQuestion(questionNum) {
    // Hide all questions
    document.querySelectorAll('.question-card').forEach(card => {
        card.classList.remove('active');
    });
    
    // Show current question
    document.getElementById(`question-${questionNum}`).classList.add('active');
    
    currentQuestion = questionNum;
    saveAnswers(); // Save current question
    
    // Update buttons
    document.getElementById('prev-btn').disabled = questionNum === 1;
    
    if (questionNum === totalQuestions) {
        document.getElementById('next-btn').classList.add('d-none');
        document.getElementById('submit-btn').classList.remove('d-none');
    } else {
        document.getElementById('next-btn').classList.remove('d-none');
        document.getElementById('submit-btn').classList.add('d-none');
    }
    
    // Update navigation
    document.querySelectorAll('[data-question]').forEach(btn => {
        btn.classList.remove('nav-current');
    });
    document.querySelector(`[data-question="${questionNum}"]`).classList.add('nav-current');
}

function updateNavigation(questionNum, answered) {
    const navBtn = document.querySelector(`[data-question="${questionNum}"]`);
    if (answered) {
        navBtn.classList.remove('nav-unanswered');
        navBtn.classList.add('nav-answered');
    }
}

function startTimer() {
    function updateTimer() {
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        document.getElementById('time-display').textContent = 
            minutes.toString().padStart(2, '0') + ':' + seconds.toString().padStart(2, '0');
        
        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            if (!quizSubmitted) {
                quizSubmitted = true;
                Swal.fire('Time Up!', 'Exam time completed. Quiz will be submitted automatically.', 'warning')
                .then(() => {
                    submitQuiz();
                });
            }
            return;
        }
        
        timeLeft--;
    }
    
    updateTimer();
    timerInterval = setInterval(updateTimer, 1000);
}

function submitQuiz() {
    if (quizSubmitted) {
        return;
    }
    
    quizSubmitted = true;
    clearInterval(timerInterval);
    
    Swal.fire({
        title: 'Submit Quiz?',
        text: 'Are you sure you want to submit the quiz? You cannot change answers after submission.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, Submit',
        cancelButtonText: 'No'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('quiz_id', quizId);
            
            // Add all answers
            for (const [questionId, answer] of Object.entries(answers)) {
                formData.append(`answer_${questionId}`, answer);
            }
            
            fetch('api/submit_quiz.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    if (data.success) {
                        // Clear saved data after successful submission
                        localStorage.removeItem(`quiz_${quizId}_answers`);
                        localStorage.removeItem(`quiz_${quizId}_current_question`);
                        // Remove beforeunload listener to prevent browser dialog
                        window.removeEventListener('beforeunload', beforeUnloadHandler);
                        Swal.fire('Success!', `Quiz submitted successfully! Your score: ${data.score}%`, 'success')
                        .then(() => {
                            window.location.href = 'student_dashboard.php';
                        });
                    } else {
                        Swal.fire('Error!', 'Error: ' + data.message, 'error');
                    }
                } catch (e) {
                    Swal.fire('Error!', 'Server error occurred', 'error');
                }
            })
            .catch(error => {
                Swal.fire('Error!', 'Network error occurred', 'error');
            });
        }
    });
}

// Prevent page refresh/back completely during quiz
function beforeUnloadHandler(e) {
    if (!quizSubmitted) {
        e.preventDefault();
        e.returnValue = 'Quiz in progress. Leaving will end your quiz!';
        return 'Quiz in progress. Leaving will end your quiz!';
    }
}
window.addEventListener('beforeunload', beforeUnloadHandler);

// Disable F5, Ctrl+R, Ctrl+F5
document.addEventListener('keydown', function(e) {
    // F5 or Ctrl+R or Ctrl+F5
    if (e.key === 'F5' || (e.ctrlKey && e.key === 'r') || (e.ctrlKey && e.key === 'F5')) {
        e.preventDefault();
        Swal.fire({
            title: 'Page Refresh Detected!',
            text: 'Your progress has been saved. You are now back to your current question.',
            icon: 'info',
            confirmButtonText: 'Continue Quiz'
        });
        return false;
    }
    // Ctrl+Shift+I (Developer Tools)
    if (e.ctrlKey && e.shiftKey && e.key === 'I') {
        e.preventDefault();
        return false;
    }
});

// Disable right-click context menu
document.addEventListener('contextmenu', function(e) {
    e.preventDefault();
    Swal.fire('Action Blocked!', 'Right-click is disabled during quiz.', 'warning');
});
</script>

</body>
</html>

