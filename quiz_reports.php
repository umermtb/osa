<?php
require_once 'config.php';
requireLogin();

if (!isAdmin()) {
    header('Location: index.php');
    exit;
}

$page_title = 'Quiz Reports';
$current_session = getCurrentSession();
$selected_class = $_GET['class_id'] ?? '';
$selected_subject = $_GET['subject_id'] ?? '';
$selected_month = $_GET['month'] ?? date('Y-m');

ob_start();
?>

<div class="container-fluid">
    <div class="page-header mb-4 d-none d-md-block">
        <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-1"><i class="fas fa-question-circle me-2"></i>Quiz Reports</h2>
                    <small class="opacity-75">View quiz performance reports by class and subject</small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="d-block d-md-none mb-3">
        <div class="card">
            <div class="card-body p-3 text-center">
                <h5><i class="fas fa-question-circle me-2"></i>Quiz Reports</h5>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <h5><i class="fas fa-filter"></i> Filters</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label d-none d-md-block">Select Class</label>
                    <select class="form-select" name="class_id" onchange="this.form.submit()">
                        <option value="">Select Class</option>
                        <?php
                        $classes = $conn->query("SELECT * FROM classes ORDER BY class_name");
                        while ($class = $classes->fetch_assoc()):
                        ?>
                            <option value="<?= $class['id'] ?>" <?= $selected_class == $class['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($class['class_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label d-none d-md-block">Select Subject</label>
                    <select class="form-select" name="subject_id" onchange="this.form.submit()">
                        <option value="">All Subjects</option>
                        <?php
                        if ($selected_class) {
                            $subjects = $conn->query("SELECT DISTINCT s.* FROM subjects s 
                                                    JOIN teacher_subjects ts ON s.id = ts.subject_id 
                                                    WHERE ts.class_id = $selected_class 
                                                    ORDER BY s.subject_name");
                            while ($subject = $subjects->fetch_assoc()):
                        ?>
                                <option value="<?= $subject['id'] ?>" <?= $selected_subject == $subject['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($subject['subject_name']) ?>
                                </option>
                        <?php 
                            endwhile;
                        }
                        ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label d-none d-md-block">Select Month</label>
                    <input type="month" class="form-control" name="month" value="<?= $selected_month ?>" onchange="this.form.submit()">
                </div>
                
                <div class="col-md-3">
                    <label class="form-label d-none d-md-block">&nbsp;</label>
                    <a href="quiz_reports.php" class="btn btn-outline-secondary d-block">
                        <i class="fas fa-refresh"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Quiz Reports -->
    <?php if ($selected_class): ?>
        <div class="card">
            <div class="card-body">
                <?php
                // Build query based on filters
                $where_conditions = ["ct.class_id = $selected_class"];
                
                if ($selected_subject) {
                    $where_conditions[] = "ct.subject_id = $selected_subject";
                }
                
                if ($selected_month) {
                    $where_conditions[] = "DATE_FORMAT(ct.test_date, '%Y-%m') = '$selected_month'";
                }
                
                $where_clause = implode(' AND ', $where_conditions);
                
                $tests_query = "SELECT ct.*, c.class_name, s.subject_name, t.name as teacher_name,
                               COUNT(DISTINCT ctm.student_id) as total_attempts,
                               COUNT(DISTINCT CASE WHEN ctm.is_absent = 0 THEN ctm.student_id END) as completed_count,
                               COUNT(DISTINCT CASE WHEN ctm.is_absent = 1 THEN ctm.student_id END) as started_count,
                               AVG(CASE WHEN ctm.is_absent = 0 THEN (ctm.obtained_marks / ct.total_marks) * 100 END) as avg_score
                               FROM class_tests ct
                               JOIN classes c ON ct.class_id = c.id
                               JOIN subjects s ON ct.subject_id = s.id
                               JOIN teachers t ON ct.teacher_id = t.id
                               LEFT JOIN class_test_marks ctm ON ct.id = ctm.test_id
                               WHERE $where_clause
                               GROUP BY ct.id
                               ORDER BY ct.test_date DESC, s.subject_name";
                
                $tests = $conn->query($tests_query);
                ?>
                
                <?php if ($tests->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead class="table-primary">
                                <tr>
                                    <th>Test Name</th>
                                    <th class="d-none d-md-table-cell">Subject</th>
                                    <th class="d-none d-md-table-cell">Teacher</th>
                                    <th>Total Marks</th>
                                    <th>Students</th>
                                    <th class="d-none d-md-table-cell">Present</th>
                                    <th class="d-none d-md-table-cell">Absent</th>
                                    <th>Avg %</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($test = $tests->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <a href="test_detail_report.php?test_id=<?= $test['id'] ?>" class="text-decoration-none">
                                                <strong><?= htmlspecialchars($test['test_name']) ?></strong>
                                            </a>
                                            <div class="d-md-none">
                                                <small class="text-muted">
                                                    <?= htmlspecialchars($test['subject_name']) ?> - <?= htmlspecialchars($test['teacher_name']) ?>
                                                </small>
                                            </div>
                                        </td>
                                        <td class="d-none d-md-table-cell">
                                            <span class="badge bg-info"><?= htmlspecialchars($test['subject_name']) ?></span>
                                        </td>
                                        <td class="d-none d-md-table-cell"><?= htmlspecialchars($test['teacher_name']) ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-primary"><?= $test['total_marks'] ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary"><?= $test['total_attempts'] ?></span>
                                        </td>
                                        <td class="text-center d-none d-md-table-cell">
                                            <span class="badge bg-success"><?= $test['completed_count'] ?></span>
                                        </td>
                                        <td class="text-center d-none d-md-table-cell">
                                            <span class="badge bg-warning"><?= $test['started_count'] ?></span>
                                        </td>
                                        <td class="text-center">
                                            <?php 
                                            $avg = $test['avg_score'] ? round($test['avg_score']) : 0;
                                            $badge_class = $avg >= 80 ? 'success' : ($avg >= 60 ? 'warning' : 'danger');
                                            ?>
                                            <span class="badge bg-<?= $badge_class ?>"><?= $avg ?>%</span>
                                        </td>
                                        <td class="text-center">
                                            <small><?= date('d-m-Y', strtotime($test['test_date'])) ?></small>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Summary Stats -->
                    <?php
                    $tests->data_seek(0);
                    $total_tests = $tests->num_rows;
                    $total_students = 0;
                    $total_present = 0;
                    $total_absent = 0;
                    $avg_scores = [];
                    
                    while ($test = $tests->fetch_assoc()) {
                        $total_students += $test['total_attempts'];
                        $total_present += $test['completed_count'];
                        $total_absent += $test['started_count'];
                        if ($test['avg_score']) {
                            $avg_scores[] = $test['avg_score'];
                        }
                    }
                    
                    $overall_avg = count($avg_scores) > 0 ? round(array_sum($avg_scores) / count($avg_scores)) : 0;
                    ?>
                    
                    <div class="row mt-4">
                        <div class="col-md-3 col-6 mb-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h5 class="text-primary"><?= $total_tests ?></h5>
                                    <small>Total Tests</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h5 class="text-info"><?= $total_students ?></h5>
                                    <small>Total Attempts</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h5 class="text-success"><?= $total_present ?></h5>
                                    <small>Completed</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h5 class="text-warning"><?= $overall_avg ?>%</h5>
                                    <small>Overall Average</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No quiz reports found for the selected criteria.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> Please select a class to view quiz reports.
        </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>