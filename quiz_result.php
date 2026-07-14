<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'student') {
    header('Location: index.php');
    exit;
}

$student_id = $_SESSION['user_id'];

// Get latest quiz attempt
$attempt = $conn->query("
    SELECT qa.*, q.title as quiz_title, q.total_marks, q.duration_minutes
    FROM quiz_attempts qa 
    JOIN quizzes q ON qa.quiz_id = q.id 
    WHERE qa.student_id = $student_id 
    ORDER BY qa.start_time DESC 
    LIMIT 1
")->fetch_assoc();

if (!$attempt) {
    header('Location: student_dashboard.php');
    exit;
}

$quiz_id = $attempt['quiz_id'];
$questions = $conn->query("SELECT COUNT(*) as count FROM quiz_questions WHERE quiz_id = $quiz_id");
$total_questions = $attempt['total_questions'] ?? $questions->fetch_assoc()['count'];

ob_start();
?>

<style>
    .result-container {
        max-width: 800px;
        margin: 50px auto;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 20px;
        padding: 40px;
        color: white;
        text-align: center;
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
    }
    .result-ribbon {
        background: rgba(255,255,255,0.2);
        padding: 20px;
        border-radius: 15px;
        margin-bottom: 30px;
    }
    .result-stats {
        background: rgba(255,255,255,0.1);
        padding: 30px;
        border-radius: 15px;
        margin: 30px 0;
    }
    .stat-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 0;
        border-bottom: 1px solid rgba(255,255,255,0.2);
        font-size: 18px;
    }
    .stat-row:last-child {
        border-bottom: none;
    }
    .score-circle {
        width: 150px;
        height: 150px;
        border: 8px solid rgba(255,255,255,0.3);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 20px auto;
        font-size: 36px;
        font-weight: bold;
        position: relative;
    }
    .score-circle.excellent { border-color: #4CAF50; color: #4CAF50; }
    .score-circle.good { border-color: #2196F3; color: #2196F3; }
    .score-circle.average { border-color: #FF9800; color: #FF9800; }
    .score-circle.poor { border-color: #F44336; color: #F44336; }

    .result-buttons { margin-top: 30px; }
    .result-buttons .btn {
        margin: 0 10px;
        padding: 12px 30px;
        font-size: 16px;
        border-radius: 25px;
        border: 2px solid white;
        background: transparent;
        color: white;
        transition: all 0.3s;
    }
    .result-buttons .btn:hover {
        background: white;
        color: #667eea;
    }

    /* Answer Review */
    .question-box {
        background: #fff;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 3px 6px rgba(0,0,0,0.1);
        text-align: left;
        color: #333;
    }
    .question-box h5 { margin-bottom: 15px; }
    .option {
        padding: 10px;
        margin: 6px 0;
        border-radius: 8px;
        border: 1px solid #ddd;
    }
    .correct {
        background: #d4edda;
        border-color: #28a745;
        color: #155724;
        font-weight: bold;
    }
    .incorrect {
        background: #f8d7da;
        border-color: #dc3545;
        color: #721c24;
        font-weight: bold;
    }
    .normal { background: #fdfdfd; }
</style>

<script>
function showAnswers() {
    const reviewSection = document.getElementById('answerReview');
    const btn = event.target;
    if (reviewSection.style.display === 'none') {
        reviewSection.style.display = 'block';
        btn.innerHTML = '<i class="fas fa-eye-slash me-2"></i>Hide Answers';
    } else {
        reviewSection.style.display = 'none';
        btn.innerHTML = '<i class="fas fa-eye me-2"></i>View Answers';
    }
}
</script>

<div class="container-fluid">
    <div class="result-container">
        <div class="result-ribbon">
            <h1><?= htmlspecialchars($attempt['quiz_title']) ?></h1>
            <p>Quiz Results</p>
        </div>

        <?php
        $score = $attempt['score'];
        $circle_class = 'poor';
        $grade = 'F';
        
        if ($score >= 90) { $circle_class = 'excellent'; $grade = 'A+'; }
        elseif ($score >= 80) { $circle_class = 'excellent'; $grade = 'A'; }
        elseif ($score >= 70) { $circle_class = 'good'; $grade = 'B'; }
        elseif ($score >= 60) { $circle_class = 'average'; $grade = 'C'; }
        elseif ($score >= 50) { $circle_class = 'average'; $grade = 'D'; }
        ?>

        <div class="score-circle <?= $circle_class ?>">
            <?= round($score, 1) ?>%
        </div>
        
        <h3>Grade: <?= $grade ?></h3>

        <div class="result-stats">
            <div class="stat-row"><span>Total Questions</span><span><?= $total_questions ?></span></div>
            <div class="stat-row"><span>Attempted Questions</span><span><?= $total_questions ?></span></div>
            <div class="stat-row"><span>Correct Answers</span><span style="color: #4CAF50;"><?= $attempt['correct_answers'] ?? 0 ?></span></div>
            <div class="stat-row"><span>Wrong Answers</span><span style="color: #F44336;"><?= $total_questions - ($attempt['correct_answers'] ?? 0) ?></span></div>
            <div class="stat-row"><span>Total Marks</span><span><?= $attempt['total_marks'] ?? 0 ?></span></div>
            <div class="stat-row"><span>Percentage</span><span><?= round($score, 1) ?>%</span></div>
        </div>

        <div class="result-buttons">
            <button class="btn" onclick="window.location.href='student_dashboard.php'"><i class="fas fa-home me-2"></i>Back to Dashboard</button>
            <button class="btn" onclick="showAnswers()"><i class="fas fa-eye me-2"></i>View Answers</button>
            <button class="btn" onclick="window.print()"><i class="fas fa-print me-2"></i>Print Result</button>
        </div>

        <!-- Answer Review Section -->
        <div id="answerReview" style="display: none; margin-top: 30px;">
            <h4 style="margin-bottom: 20px; color: #fff;">Answer Review</h4>
            <?php
            $attempt_id = $attempt['attempt_id'];

            $student_answers = $conn->query("SELECT question_id, answer FROM quiz_responses WHERE attempt_id = $attempt_id");
            $answers_array = [];
            while ($ans = $student_answers->fetch_assoc()) {
                $answers_array[$ans['question_id']] = $ans['answer'];
            }

            $quiz_questions = $conn->query("
                SELECT q.id as question_id, q.question_text, q.opt_a, q.opt_b, q.opt_c, q.opt_d, q.correct, qq.marks
                FROM questions q
                JOIN quiz_questions qq ON q.id = qq.question_id
                WHERE qq.quiz_id = $quiz_id
                ORDER BY qq.q_order
            ");

            if ($quiz_questions->num_rows == 0) {
                echo '<div class="alert alert-info">No questions found for this quiz.</div>';
            } else {
                $qno = 1;
                while ($question = $quiz_questions->fetch_assoc()):
                    $qid = $question['question_id'];
                    $student_answer = $answers_array[$qid] ?? null;
                    $correct_answer = $question['correct'];
            ?>
            <div class="question-box">
                <h5>Q<?= $qno ?>: <?= htmlspecialchars($question['question_text']) ?></h5>
                <?php foreach (['A','B','C','D'] as $opt): 
                    $opt_field = 'opt_' . strtolower($opt);
                    $class = "normal";
                    if ($opt == $student_answer && $opt == $correct_answer) $class = "correct";
                    elseif ($opt == $student_answer && $opt != $correct_answer) $class = "incorrect";
                    elseif ($opt == $correct_answer) $class = "correct";
                ?>
                    <div class="option <?= $class ?>">
                        <strong><?= $opt ?>)</strong> <?= htmlspecialchars($question[$opt_field]) ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php 
                $qno++;
                endwhile;
            }
            ?>
        </div>

        <div class="mt-4">
            <small>Completed on: <?= date('d M Y, h:i A', strtotime($attempt['end_time'] ?? $attempt['start_time'])) ?></small>
        </div>
    </div>
</div>

<!-- Mobile Overlay -->
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('overlay').classList.toggle('show');
}
</script>

<?php
$content = ob_get_clean();
$page_title = 'Quiz Result';
require_once 'layout.php';
?>
