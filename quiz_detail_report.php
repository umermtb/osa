<?php
require_once 'config.php';
requireLogin();

if (!isAdmin()) {
    header('Location: index.php');
    exit;
}

$quiz_id = $_GET['quiz_id'] ?? 0;
$page_title = 'Quiz Detail Report';

// Get quiz details
$quiz_query = $conn->prepare("SELECT q.*, s.subject_name, t.name as teacher_name 
                              FROM quizzes q 
                              JOIN subjects s ON q.subject_id = s.id 
                              JOIN teachers t ON q.created_by = t.id 
                              WHERE q.id = ?");
$quiz_query->bind_param('i', $quiz_id);
$quiz_query->execute();
$quiz = $quiz_query->get_result()->fetch_assoc();

if (!$quiz) {
    header('Location: quiz_reports.php');
    exit;
}

// Get student attempts
$attempts_query = "SELECT st.name as student_name, st.phone, qa.score, qa.status, qa.started_at, qa.completed_at,
                   c.class_name, qa.time_taken
                   FROM quiz_attempts qa
                   JOIN students st ON qa.student_id = st.id
                   JOIN classes c ON st.class_id = c.id
                   WHERE qa.quiz_id = $quiz_id
                   ORDER BY qa.score DESC, st.name";

$attempts = $conn->query($attempts_query);

ob_start();
?>

<div class="container-fluid">
    <div class="page-header mb-4 d-none d-md-block">
        <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-1"><i class="fas fa-chart-bar me-2"></i>Quiz Detail Report</h2>
                    <small class="opacity-75">Detailed student performance for quiz</small>
                </div>
                <div class="col-md-4 text-end">
                    <a href="quiz_reports.php" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-left"></i> Back to Reports
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="d-block d-md-none mb-3">
        <div class="card">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between">
                    <a href="quiz_reports.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    <button class="btn btn-success btn-sm" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Quiz Info -->
    <div class="card mb-3">
        <div class="card-body">
            <div class="row d-none d-md-flex">
                <div class="col-md-3">
                    <strong>Quiz Title:</strong> <?= htmlspecialchars($quiz['title']) ?>
                </div>
                <div class="col-md-3">
                    <strong>Subject:</strong> <?= htmlspecialchars($quiz['subject_name']) ?>
                </div>
                <div class="col-md-3">
                    <strong>Teacher:</strong> <?= htmlspecialchars($quiz['teacher_name']) ?>
                </div>
                <div class="col-md-3">
                    <strong>Total Marks:</strong> <?= $quiz['total_marks'] ?>
                </div>
            </div>
            
            <div class="d-md-none">
                <div class="row mb-2">
                    <div class="col-6">
                        <strong>Quiz:</strong> <?= htmlspecialchars($quiz['title']) ?>
                    </div>
                    <div class="col-6">
                        <strong>Subject:</strong> <?= htmlspecialchars($quiz['subject_name']) ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <strong>Teacher:</strong> <?= htmlspecialchars($quiz['teacher_name']) ?>
                    </div>
                    <div class="col-6">
                        <strong>Total:</strong> <?= $quiz['total_marks'] ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Student Results -->
    <div class="card">
        <div class="card-body">
            <?php if ($attempts->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead class="table-primary">
                            <tr>
                                <th>Rank</th>
                                <th>Student Name</th>
                                <th class="d-none d-md-table-cell">Class</th>
                                <th>Score</th>
                                <th>Percentage</th>
                                <th class="d-none d-md-table-cell">Time Taken</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $rank = 1;
                            while ($attempt = $attempts->fetch_assoc()): 
                                $percentage = round(($attempt['score'] / $quiz['total_marks']) * 100);
                                $badge_class = $percentage >= 80 ? 'success' : ($percentage >= 60 ? 'warning' : 'danger');
                                $status_class = $attempt['status'] == 'completed' ? 'success' : 'warning';
                            ?>
                                <tr>
                                    <td class="text-center">
                                        <?php if ($rank <= 3): ?>
                                            <span class="badge bg-<?= $rank == 1 ? 'warning' : ($rank == 2 ? 'secondary' : 'dark') ?>">
                                                <?= $rank ?>
                                            </span>
                                        <?php else: ?>
                                            <?= $rank ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($attempt['student_name']) ?></strong>
                                        <div class="d-md-none">
                                            <small class="text-muted"><?= htmlspecialchars($attempt['class_name']) ?></small>
                                        </div>
                                    </td>
                                    <td class="d-none d-md-table-cell">
                                        <span class="badge bg-info"><?= htmlspecialchars($attempt['class_name']) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <strong><?= $attempt['score'] ?>/<?= $quiz['total_marks'] ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-<?= $badge_class ?>"><?= $percentage ?>%</span>
                                    </td>
                                    <td class="text-center d-none d-md-table-cell">
                                        <?= $attempt['time_taken'] ? gmdate("H:i:s", $attempt['time_taken']) : '-' ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-<?= $status_class ?>">
                                            <?= ucfirst($attempt['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php 
                                $rank++;
                            endwhile; 
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Summary Stats -->
                <?php
                $attempts->data_seek(0);
                $total_attempts = $attempts->num_rows;
                $completed_count = 0;
                $total_score = 0;
                $scores = [];
                
                while ($attempt = $attempts->fetch_assoc()) {
                    if ($attempt['status'] == 'completed') {
                        $completed_count++;
                        $total_score += $attempt['score'];
                        $scores[] = ($attempt['score'] / $quiz['total_marks']) * 100;
                    }
                }
                
                $avg_percentage = count($scores) > 0 ? round(array_sum($scores) / count($scores)) : 0;
                $highest = count($scores) > 0 ? round(max($scores)) : 0;
                $lowest = count($scores) > 0 ? round(min($scores)) : 0;
                ?>
                
                <div class="row mt-4">
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-primary"><?= $total_attempts ?></h5>
                                <small>Total Attempts</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-success"><?= $completed_count ?></h5>
                                <small>Completed</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-info"><?= $avg_percentage ?>%</h5>
                                <small>Average</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-warning"><?= $highest ?>%</h5>
                                <small>Highest</small>
                            </div>
                        </div>
                    </div>
                </div>
                
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No student attempts found for this quiz.
                </div>
            <?php endif; ?>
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