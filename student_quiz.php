<?php
require_once 'config.php';
requireLogin();
if ($_SESSION['role'] !== 'student') {
    header('Location: index.php');
    exit;
}

// Clear any in-progress exam state from old flows
if (isset($_SESSION['exam_id'])) {
    unset($_SESSION['exam_id']);
}

$student_id = (int)$_SESSION['user_id'];

// Get student record and resolve class value (compat with legacy schemas)
$student = null;
$class_value = null;
if ($stmt = $conn->prepare("SELECT id, class_id, name FROM students WHERE id = ? LIMIT 1")) {
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $student = $res->fetch_assoc();
    $stmt->close();
}
if (!$student) {
    http_response_code(404);
    echo 'Student not found';
    exit;
}
$class_value = $student['class_id'];

// Load available quizzes for this class (legacy fields: class/status/title/subject/duration/total_questions)
$quizzes = [];
if ($class_value !== null) {
    if ($stmt = $conn->prepare("SELECT DISTINCT q.id as quiz_id, q.title, q.duration_minutes as duration, q.total_marks, COALESCE(s.subject_name, 'General') as subject_name, qat.start_time as attempt_date FROM quizzes q JOIN quiz_assignments qa ON q.id = qa.quiz_id LEFT JOIN subjects s ON qa.subject_id = s.id LEFT JOIN quiz_attempts qat ON q.id = qat.quiz_id AND qat.student_id = ? WHERE qa.class_id = ? ORDER BY q.id DESC")) {
        $stmt->bind_param('ii', $student_id, $class_value);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            // Determine if attempted by this student
            $attempted = 0;
            if ($s2 = $conn->prepare("SELECT COUNT(*) AS cnt FROM quiz_attempts WHERE student_id = ? AND quiz_id = ?")) {
                $s2->bind_param('ii', $student_id, $row['quiz_id']);
                $s2->execute();
                $attempted = (int)$s2->get_result()->fetch_assoc()['cnt'];
                $s2->close();
            }
            $row['subject'] = $row['subject_name'];
            $row['total_questions'] = $row['total_marks'] ?? 0;
            $row['attempted'] = $attempted > 0;
            $quizzes[] = $row;
        }
        $stmt->close();
    }
}

$page_title = 'My Quizzes';
ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0"><i class="fas fa-question-circle me-2"></i>My Quizzes</h3>
        <div class="text-end">
            <small class="text-muted">Student: <?= htmlspecialchars($student['name'] ?? '') ?></small>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <strong>Available Quizzes</strong>
        </div>
        <div class="card-body">
            <?php if (!empty($quizzes)): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th style="display:none;">Quiz ID</th>
                                <th>Quiz Title</th>
                                <th class="text-center">Subject</th>
                                <th class="text-center">Duration</th>
                                <th class="text-center">Questions</th>
                                <th class="text-center">Attempt Date</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($quizzes as $q): ?>
                                <tr>
                                    <td class="quiz-id" style="display:none;"><?= (int)$q['quiz_id'] ?></td>
                                    <td><?= htmlspecialchars($q['title'] ?? '') ?></td>
                                    <td class="text-center"><?= htmlspecialchars($q['subject'] ?? '') ?></td>
                                    <td class="text-center"><?= htmlspecialchars((string)($q['duration'] ?? '')) ?> Minutes</td>
                                    <td class="text-center"><?= (int)($q['total_questions'] ?? 0) ?></td>
                                    <td class="text-center">
                                        <?php if ($q['attempted']): ?>
                                            <?= date('d-m-Y', strtotime($q['attempt_date'])) ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($q['attempted']): ?>
                                            <span class="badge bg-success">Completed</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($q['attempted']): ?>
                                            <button class="btn btn-success btn-sm show-results" title="Results">
                                                Results
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-primary btn-sm start-quiz" title="Start">
                                                Start
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-center text-muted mb-0">No Quizzes Available</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function postForm(url, data) {
    const formData = new URLSearchParams();
    Object.entries(data).forEach(([k, v]) => formData.append(k, v));
    return fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: formData.toString()
    });
}

function closest(el, selector) {
    while (el && el !== document) {
        if (el.matches(selector)) return el;
        el = el.parentNode;
    }
    return null;
}

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('start-quiz')) {
        const row = closest(e.target, 'tr');
        const quizId = row.querySelector('.quiz-id').textContent.trim();
        postForm('api/student_quiz.php', { start_quiz_btn: '1', quiz_id: quizId })
            .then(() => { window.location.href = 'quiz_instructions.php'; });
    }
    if (e.target.classList.contains('show-results')) {
        const row = closest(e.target, 'tr');
        const quizId = row.querySelector('.quiz-id').textContent.trim();
        postForm('api/student_quiz.php', { show_quiz_results_btn: '1', quiz_id: quizId })
            .then(() => { window.location.href = 'quiz_result.php'; });
    }
});
</script>

<?php
$content = ob_get_clean();
require_once 'layout.php';
