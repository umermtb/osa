<?php
require_once 'config.php';
requireLogin();

$current_user = getCurrentUser();
$is_admin = isAdmin();

$session_id = $_GET['session_id'] ?? 0;
if (!$session_id) {
    header('Location: test_sessions.php');
    exit;
}

// Get session details
$session = $conn->query("SELECT * FROM test_sessions WHERE id = $session_id")->fetch_assoc();

// Handle form submissions
if ($_POST) {
    if (isset($_POST['add_test'])) {
        $test_name = $_POST['test_name'];
        $subject_id = $_POST['subject_id'];
        $total_marks = $_POST['total_marks'];
        $test_date = $_POST['test_date'];
        
        $stmt = $conn->prepare("INSERT INTO test_session_tests (session_id, subject_id, test_name, total_marks, test_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisis", $session_id, $subject_id, $test_name, $total_marks, $test_date);
        
        if ($stmt->execute()) {
            $success = "Test added successfully!";
        } else {
            $error = "Error adding test.";
        }
    }
}

if ($_POST && isset($_POST['save_marks'])) {
    $marks_data = $_POST['marks'] ?? [];
    $test_id = $_POST['test_id'] ?? 0;
    $teacher_id = $current_user['id'];
    
    // Get subject_id from test
    $test_info = $conn->query("SELECT subject_id FROM test_session_tests WHERE id = $test_id")->fetch_assoc();
    $subject_id = $test_info['subject_id'];
    
    $success_count = 0;
    $errors = [];
    foreach ($marks_data as $student_id => $marks) {
        if ($marks !== '' && is_numeric($marks)) {
            $marks = floatval($marks);
            $student_id = intval($student_id);
            
            // Check if record exists
            $check_stmt = $conn->prepare("SELECT id FROM test_session_marks WHERE test_session_student_id = ? AND test_id = ?");
            $check_stmt->bind_param("ii", $student_id, $test_id);
            $check_stmt->execute();
            $existing = $check_stmt->get_result()->fetch_assoc();
            
            if ($existing) {
                // Update existing record
                $stmt = $conn->prepare("UPDATE test_session_marks SET marks = ?, teacher_id = ? WHERE test_session_student_id = ? AND test_id = ?");
                $stmt->bind_param("diii", $marks, $teacher_id, $student_id, $test_id);
            } else {
                // Insert new record
                $stmt = $conn->prepare("INSERT INTO test_session_marks (test_session_student_id, subject_id, test_id, marks, teacher_id) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiidi", $student_id, $subject_id, $test_id, $marks, $teacher_id);
            }
            
            if ($stmt && $stmt->execute()) {
                $success_count++;
            } else {
                $errors[] = "Error for student ID $student_id: " . $conn->error;
            }
        }
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
    
    if ($success_count > 0) {
        if ($success_count > 0) {
        $success = "Marks saved for $success_count students!";
    }
    }
}

// Get classes
$classes = $conn->query("SELECT * FROM test_session_classes ORDER BY class_order");

// Get data based on selections
$selected_class = $_GET['class_id'] ?? 0;
$selected_subject = $_GET['subject_id'] ?? 0;
$selected_test = $_GET['test_id'] ?? 0;

$subjects = null;
$tests = null;
$students = null;

if ($selected_class) {
    $subjects = $conn->query("SELECT * FROM test_session_subjects ORDER BY subject_name");
}

if ($selected_class && $selected_subject) {
    $tests = $conn->query("
        SELECT * FROM test_session_tests 
        WHERE session_id = $session_id AND subject_id = $selected_subject 
        ORDER BY test_name
    ");
}

if ($selected_class && $selected_subject && $selected_test) {
    // Get test details
    $test_details = $conn->query("SELECT * FROM test_session_tests WHERE id = $selected_test")->fetch_assoc();
    
    $students = $conn->query("
        SELECT tss.id, tss.student_name, tss.father_name, tsm.marks
        FROM test_session_students tss
        LEFT JOIN test_session_marks tsm ON tss.id = tsm.test_session_student_id AND tsm.test_id = $selected_test
        WHERE tss.test_session_id = $session_id 
        AND tss.class_id = $selected_class
        AND tss.status = 'active'
        ORDER BY tss.student_name
    ");
}

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2><i class="fas fa-clipboard-check"></i> Add Marks</h2>
        <p class="text-muted mb-0"><?= htmlspecialchars($session['session_name']) ?></p>
    </div>
    <a href="test_session_students.php?session_id=<?= $session_id ?>" class="btn btn-outline-secondary me-2">
        <i class="fas fa-arrow-left"></i> Back to Students
    </a>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#manageTestsModal">
        <i class="fas fa-cog"></i> Manage Tests
    </button>
</div>

<?php if (isset($success)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= $success ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= $error ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Selection Form -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="session_id" value="<?= $session_id ?>">
            
            <div class="col-md-3">
                <label for="class_id" class="form-label">Select Class</label>
                <select class="form-select" id="class_id" name="class_id" onchange="this.form.submit()" autocomplete="off">
                    <option value="">Choose Class</option>
                    <?php while ($class = $classes->fetch_assoc()): ?>
                        <option value="<?= $class['id'] ?>" <?= $selected_class == $class['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($class['class_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="subject_id" class="form-label">Select Subject</label>
                <select class="form-select" id="subject_id" name="subject_id" onchange="this.form.submit()" autocomplete="off" <?= !$selected_class ? 'disabled' : '' ?>>
                    <option value="">Choose Subject</option>
                    <?php if ($subjects): ?>
                        <?php while ($subject = $subjects->fetch_assoc()): ?>
                            <option value="<?= $subject['id'] ?>" <?= $selected_subject == $subject['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($subject['subject_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>
            

        </form>
    </div>
</div>

<?php if ($selected_class && $selected_subject && $tests && $tests->num_rows > 0): ?>
<!-- Tests Display -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">Available Tests</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Test Name</th>
                        <th>Total Marks</th>
                        <th>Test Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $tests->data_seek(0);
                    while ($test = $tests->fetch_assoc()): 
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($test['test_name']) ?></td>
                            <td><?= $test['total_marks'] ?></td>
                            <td><?= date('M d, Y', strtotime($test['test_date'])) ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="?session_id=<?= $session_id ?>&class_id=<?= $selected_class ?>&subject_id=<?= $selected_subject ?>&test_id=<?= $test['id'] ?>" class="btn btn-outline-primary">
                                        <i class="fas fa-plus"></i> Add Marks
                                    </a>
                                    <button class="btn btn-outline-success" onclick="loadMarks(<?= $test['id'] ?>, '<?= htmlspecialchars($test['test_name']) ?>', <?= $test['total_marks'] ?>)" data-bs-toggle="modal" data-bs-target="#viewMarksModal">
                                        <i class="fas fa-eye"></i> View Marks
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            <a href="manage_tests.php?session_id=<?= $session_id ?>" class="btn btn-outline-secondary">
                <i class="fas fa-cog"></i> Manage Tests
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($selected_class && $selected_subject && $selected_test && $students && $students->num_rows > 0): ?>
<!-- Marks Entry Form -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            Enter Marks: <?= htmlspecialchars($test_details['test_name']) ?> 
            (Total: <?= $test_details['total_marks'] ?> marks)
        </h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="test_id" value="<?= $selected_test ?>">
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Student Name</th>
                            <th>Father Name</th>
                            <th>Marks (out of <?= $test_details['total_marks'] ?>)</th>
                            <th>Current Marks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = $students->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($student['student_name']) ?></td>
                                <td><?= htmlspecialchars($student['father_name']) ?></td>
                                <td>
                                    <input type="number" class="form-control" 
                                           name="marks[<?= $student['id'] ?>]" 
                                           min="0" max="<?= $test_details['total_marks'] ?>" 
                                           step="0.5" placeholder="Enter marks"
                                           value="<?= $student['marks'] ?? '' ?>">
                                </td>
                                <td>
                                    <?php if ($student['marks'] !== null): ?>
                                        <span class="badge bg-success"><?= $student['marks'] ?>/<?= $test_details['total_marks'] ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Not entered</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="d-flex justify-content-end mt-3">
                <button type="submit" name="save_marks" class="btn btn-success">
                    <i class="fas fa-save"></i> Save Marks
                </button>
            </div>
        </form>
    </div>
</div>

<?php elseif ($selected_class && $selected_subject && $selected_test): ?>
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle"></i> No students found for this class. Please add students first.
</div>
<?php else: ?>
<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> Please select class, subject, and test to enter marks.
</div>
<?php endif; ?>

<!-- Manage Tests Modal -->
<div class="modal fade" id="manageTestsModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Manage Tests</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Add Test Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">Add New Test</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="addTestForm">
                            <div class="row">
                                <div class="col-md-3">
                                    <label for="modal_test_name" class="form-label">Test Name</label>
                                    <input type="text" class="form-control" id="modal_test_name" name="test_name" required>
                                </div>
                                <div class="col-md-3">
                                    <label for="modal_subject_id" class="form-label">Subject</label>
                                    <select class="form-select" id="modal_subject_id" name="subject_id" required>
                                        <option value="">Select Subject</option>
                                        <?php 
                                        $modal_subjects = $conn->query("SELECT * FROM test_session_subjects ORDER BY subject_name");
                                        while ($subject = $modal_subjects->fetch_assoc()): 
                                        ?>
                                            <option value="<?= $subject['id'] ?>"><?= $subject['subject_name'] ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="modal_total_marks" class="form-label">Total Marks</label>
                                    <input type="number" class="form-control" id="modal_total_marks" name="total_marks" min="1" max="1000" required>
                                </div>
                                <div class="col-md-2">
                                    <label for="modal_test_date" class="form-label">Test Date</label>
                                    <input type="date" class="form-control" id="modal_test_date" name="test_date" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <button type="submit" name="add_test" class="btn btn-success w-100">
                                        <i class="fas fa-plus"></i> Add
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Tests List -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Existing Tests</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Test Name</th>
                                        <th>Subject</th>
                                        <th>Total Marks</th>
                                        <th>Test Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $all_tests = $conn->query("
                                        SELECT tst.*, tss.subject_name 
                                        FROM test_session_tests tst
                                        JOIN test_session_subjects tss ON tst.subject_id = tss.id
                                        WHERE tst.session_id = $session_id
                                        ORDER BY tss.subject_name, tst.test_name
                                    ");
                                    while ($test = $all_tests->fetch_assoc()): 
                                    ?>
                                        <tr>
                                            <td><?= htmlspecialchars($test['test_name']) ?></td>
                                            <td><span class="badge bg-info"><?= htmlspecialchars($test['subject_name']) ?></span></td>
                                            <td><?= $test['total_marks'] ?></td>
                                            <td><?= date('M d, Y', strtotime($test['test_date'])) ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-danger" onclick="deleteTest(<?= $test['id'] ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function deleteTest(testId) {
    if (confirm('Are you sure you want to delete this test?')) {
        fetch('delete_test.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'test_id=' + testId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error deleting test');
            }
        });
    }
}
</script>

<!-- View Marks Modal -->
<div class="modal fade" id="viewMarksModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewMarksTitle">View Marks</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Statistics Cards -->
                <div class="row mb-4" id="statsCards">
                    <!-- Stats will be loaded here -->
                </div>
                
                <!-- Marks Table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Student Name</th>
                                <th>Father Name</th>
                                <th>Class</th>
                                <th>Marks</th>
                                <th>Percentage</th>
                                <th>Grade</th>
                            </tr>
                        </thead>
                        <tbody id="marksTableBody">
                            <!-- Marks data will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function loadMarks(testId, testName, totalMarks) {
    document.getElementById('viewMarksTitle').textContent = 'View Marks: ' + testName;
    
    // Load marks data via AJAX
    fetch(`get_test_marks.php?test_id=${testId}&session_id=<?= $session_id ?>`)
        .then(response => response.json())
        .then(data => {
            // Update title with subject name
            document.getElementById('viewMarksTitle').textContent = `View Marks: ${testName} (${data.test.subject_name})`;
            
            // Update statistics
            document.getElementById('statsCards').innerHTML = `
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <h5>Total Students</h5>
                            <h3>${data.stats.total_students}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h5>Marks Entered</h5>
                            <h3>${data.stats.students_with_marks}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <h5>Average</h5>
                            <h3>${data.stats.average_marks}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body text-center">
                            <h5>Highest</h5>
                            <h3>${data.stats.highest_marks}</h3>
                        </div>
                    </div>
                </div>
            `;
            
            // Update marks table
            let tableHTML = '';
            data.students.forEach(student => {
                let percentage = student.marks ? Math.round((student.marks / totalMarks) * 100) : 0;
                let grade = getGrade(percentage);
                let marksDisplay = student.marks ? `${student.marks}/${totalMarks}` : 'Not Entered';
                let badgeClass = student.marks ? 'bg-success' : 'bg-secondary';
                
                tableHTML += `
                    <tr>
                        <td>${student.student_name}</td>
                        <td>${student.father_name}</td>
                        <td><span class="badge bg-info">${student.class_name}</span></td>
                        <td><span class="badge ${badgeClass}">${marksDisplay}</span></td>
                        <td>${student.marks ? percentage + '%' : '-'}</td>
                        <td>${grade}</td>
                    </tr>
                `;
            });
            
            document.getElementById('marksTableBody').innerHTML = tableHTML;
        })
        .catch(error => {
            console.error('Error loading marks:', error);
            alert('Error loading marks data');
        });
}

function getGrade(percentage) {
    if (percentage >= 90) return '<span class="badge bg-success">A+</span>';
    if (percentage >= 80) return '<span class="badge bg-primary">A</span>';
    if (percentage >= 70) return '<span class="badge bg-info">B</span>';
    if (percentage >= 60) return '<span class="badge bg-warning">C</span>';
    if (percentage >= 50) return '<span class="badge bg-secondary">D</span>';
    if (percentage > 0) return '<span class="badge bg-danger">F</span>';
    return '-';
}
</script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>