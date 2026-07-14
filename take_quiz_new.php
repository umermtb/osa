<?php
session_start();
include "connection.php";

if (!isset($_SESSION['student_id']) || !isset($_GET['quiz_id'])) {
    echo "<script>alert('Please login first'); window.location.href='student_login.php';</script>";
    exit();
}

$quiz_id = $_GET['quiz_id'];
$student_id = $_SESSION['student_id'];

// Get quiz details
$sql = "SELECT * FROM quizzes WHERE id = '$quiz_id'";
$result = mysqli_query($conn, $sql);
$quiz = mysqli_fetch_array($result);

if (!$quiz) {
    header("Location: student_dashboard.php");
    exit();
}

// Start quiz session
if (!isset($_SESSION['quiz_start_time'])) {
    $_SESSION['quiz_start_time'] = time();
    $_SESSION['current_quiz_id'] = $quiz_id;
}

// Get quiz questions
$sql = "SELECT * FROM quiz_questions WHERE quiz_id = '$quiz_id' ORDER BY id";
$result = mysqli_query($conn, $sql);
$questions = [];
while ($row = mysqli_fetch_array($result)) {
    $questions[] = $row;
}
$total_questions = count($questions);

// Calculate remaining time
$exam_start_time = $_SESSION['quiz_start_time'];
$total_seconds = $quiz['time_limit'] * 60;
$elapsed_time = time() - $exam_start_time;
$remaining_seconds = max(0, $total_seconds - $elapsed_time);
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
        .option-btn { border: 2px solid #e9ecef; background: white; padding: 20px; margin: 10px 0; border-radius: 12px; cursor: pointer; transition: all 0.3s; width: 100%; text-align: left; }
        .option-btn:hover { border-color: #007bff; background: #f8f9fa; }
        .option-btn.selected { border-color: #007bff; background: #e3f2fd; }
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
                    <h4><?php echo $quiz['title']; ?></h4>
                </div>

                <div id="question-container">
                    <?php $q_num = 1; foreach($questions as $question): ?>
                        <div class="question-card" id="question-<?php echo $q_num; ?>" data-question-id="<?php echo $question['id']; ?>">
                            <div class="mb-3">
                                <h5>Question <?php echo $q_num; ?> <span class="text-muted">(1 mark)</span></h5>
                                <p class="lead"><?php echo $question['question_text']; ?></p>
                            </div>
                            
                            <div class="options">
                                <button type="button" class="option-btn" data-value="A">
                                    <strong>A.</strong> <?php echo $question['option_a']; ?>
                                </button>
                                <button type="button" class="option-btn" data-value="B">
                                    <strong>B.</strong> <?php echo $question['option_b']; ?>
                                </button>
                                <button type="button" class="option-btn" data-value="C">
                                    <strong>C.</strong> <?php echo $question['option_c']; ?>
                                </button>
                                <button type="button" class="option-btn" data-value="D">
                                    <strong>D.</strong> <?php echo $question['option_d']; ?>
                                </button>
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
                    <div class="timer-display" id="exam_timer" data-timer="<?php echo $remaining_seconds; ?>">
                        <div class="time">--:--</div>
                        <div class="label">Time Left</div>
                    </div>
                </div>

                <!-- Question Navigation -->
                <h6 class="mb-3">Question Navigation</h6>
                <div class="question-nav mb-4" id="question-nav">
                    <?php for($i = 1; $i <= $total_questions; $i++): ?>
                        <button class="nav-btn nav-unanswered" data-question="<?php echo $i; ?>"><?php echo $i; ?></button>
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
                    <div class="mb-2"><strong>Total Questions:</strong> <?php echo $total_questions; ?></div>
                    <div class="mb-2"><strong>Time Limit:</strong> <?php echo $quiz['time_limit']; ?> min</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="js/timecircles.js"></script>
<script src="js/sweetalert.js"></script>
<script>
let currentQuestion = 1;
let totalQuestions = <?php echo $total_questions; ?>;
let timeLeft = <?php echo $remaining_seconds; ?>;
let answers = {};
let quizId = <?php echo $quiz_id; ?>;

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    showQuestion(1);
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
    $("#exam_timer").TimeCircles().addListener(function(unit, value, total) {
        if (total < 1) {
            $("#exam_timer").TimeCircles().destroy();
            swal('Time Up!', 'Exam time completed. Quiz will be submitted automatically.', 'warning')
            .then(() => {
                submitQuiz();
            });
        }
    });
}

function submitQuiz() {
    swal('Submit Quiz?', 'Are you sure you want to submit the quiz? You cannot change answers after submission.', 'warning', {
        buttons: {
            cancel: 'No',
            confirm: 'Yes, Submit'
        }
    }).then((willSubmit) => {
        if (willSubmit) {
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
                    // Clear quiz session
                    fetch('api/clear_quiz_session.php', { method: 'POST' });
                    swal('Success!', `Quiz submitted successfully! Your score: ${data.score}%`, 'success', {
                        timer: 2000
                    }).then(() => {
                        window.location.href = 'quiz_result.php';
                    });
                } else {
                    swal('Error!', 'Error: ' + data.message, 'error');
                }
            } catch (e) {
                swal('Error!', 'Server error occurred', 'error');
            }
        })
        .catch(error => {
            swal('Error!', 'Network error occurred', 'error');
        });
        }
    });
}

// Prevent page refresh/back
window.addEventListener('beforeunload', function(e) {
    e.preventDefault();
    e.returnValue = 'Quiz in progress. Are you sure you want to leave?';
});
</script>

</body>
</html>