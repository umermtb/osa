<?php
require_once 'config.php';
requireLogin();

$current_user = getCurrentUser();
$is_admin = isAdmin();

// Get test sessions and subjects for teacher
if ($is_admin) {
    // Admin can see all
    $sessions = $conn->query("SELECT * FROM test_sessions WHERE status = 'active' ORDER BY session_name");
} else {
    // Teacher can only see sessions where they teach subjects
    $teacher_id = $current_user['id'];
    $sessions = $conn->query("
        SELECT DISTINCT ts.* 
        FROM test_sessions ts
        JOIN test_session_students tss ON ts.id = tss.test_session_id
        JOIN test_session_student_subjects tsss ON tss.id = tsss.test_session_student_id
        WHERE ts.status = 'active' AND tsss.teacher_id = $teacher_id
        ORDER BY ts.session_name
    ");
}

$selected_session = $_GET['session_id'] ?? 0;
$selected_subject = $_GET['subject'] ?? '';

// Handle marks submission
if ($_POST && isset($_POST['save_marks'])) {
    $marks_data = $_POST['marks'] ?? [];
    
    // Get subject_id from test_session_subjects table
    $subject_id = null;
    if ($selected_subject) {
        $subject_result = $conn->query("SELECT id FROM test_session_subjects WHERE subject_name = '$selected_subject'");
        if ($subject_result && $subject_result->num_rows > 0) {
            $subject_id = $subject_result->fetch_assoc()['id'];
        }
    }
    
    foreach ($marks_data as $student_id => $marks) {
        if ($marks !== '' && $subject_id) {
            $marks = floatval($marks);
            $teacher_id = $current_user['id'];
            
            // Insert or update marks
            $stmt = $conn->prepare("
                INSERT INTO test_session_marks (test_session_student_id, subject_id, marks, teacher_id) 
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE marks = ?, teacher_id = ?
            ");
            $stmt->bind_param("iidiid", $student_id, $subject_id, $marks, $teacher_id, $marks, $teacher_id);
            $stmt->execute();
        }
    }
    
    $success = "Marks saved successfully!";
}

// Get students for selected session and subject
$students = null;
if ($selected_session && $selected_subject) {
    // Get subject_id from test_session_subjects
    $subject_result = $conn->query("SELECT id FROM test_session_subjects WHERE subject_name = '$selected_subject'");
    $subject_id = $subject_result ? $subject_result->fetch_assoc()['id'] : null;
    
    // First try to get students who have selected this subject
    if ($is_admin) {
        $students_query = "
            SELECT tss.id, tss.student_name, tss.father_name, tsc.class_name,
                   tsm.marks, tsm.total_marks
            FROM test_session_students tss
            JOIN test_session_classes tsc ON tss.class_id = tsc.id
            LEFT JOIN test_session_student_subjects tsss ON tss.id = tsss.test_session_student_id AND tsss.subject_id = $subject_id
            LEFT JOIN test_session_marks tsm ON tss.id = tsm.test_session_student_id AND tsm.subject_id = $subject_id
            WHERE tss.test_session_id = $selected_session 
            AND tss.status = 'active'
            AND (tsss.subject_id = $subject_id OR tsss.subject_id IS NULL)
            ORDER BY tss.student_name
        ";
    } else {
        $teacher_id = $current_user['id'];
        $students_query = "
            SELECT tss.id, tss.student_name, tss.father_name, tsc.class_name,
                   tsm.marks, tsm.total_marks
            FROM test_session_students tss
            JOIN test_session_classes tsc ON tss.class_id = tsc.id
            LEFT JOIN test_session_student_subjects tsss ON tss.id = tsss.test_session_student_id AND tsss.subject_id = $subject_id
            LEFT JOIN test_session_marks tsm ON tss.id = tsm.test_session_student_id AND tsm.subject_id = $subject_id
            WHERE tss.test_session_id = $selected_session 
            AND tss.status = 'active'
            AND (tsss.subject_id = $subject_id OR (tsss.teacher_id = $teacher_id OR tsss.teacher_id IS NULL))
            ORDER BY tss.student_name
        ";
    }
    
    $students = $conn->query($students_query);
    
    // If no students found with subject selection, show all students in session
    if (!$students || $students->num_rows == 0) {
        $students_query = "
            SELECT tss.id, tss.student_name, tss.father_name, tsc.class_name,
                   tsm.marks, tsm.total_marks
            FROM test_session_students tss
            JOIN test_session_classes tsc ON tss.class_id = tsc.id
            LEFT JOIN test_session_marks tsm ON tss.id = tsm.test_session_student_id AND tsm.subject_id = $subject_id
            WHERE tss.test_session_id = $selected_session 
            AND tss.status = 'active'
            ORDER BY tss.student_name
        ";
        $students = $conn->query($students_query);
    }
}

// Get all available subjects from test_session_subjects table
$subjects = null;
$debug_subjects = [];
if ($selected_session) {
    if ($is_admin) {
        // Admin can see all subjects
        $subjects = $conn->query("SELECT subject_name FROM test_session_subjects ORDER BY subject_name");
    } else {
        // Teachers can see subjects they are assigned to teach
        $teacher_id = $current_user['id'];
        $subjects = $conn->query("
            SELECT DISTINCT tss.subject_name
            FROM teacher_subjects ts
            JOIN test_session_subjects tss ON ts.subject_id = tss.id
            WHERE ts.teacher_id = $teacher_id
            ORDER BY tss.subject_name
        ");
        
        // If teacher has no assigned subjects, show all subjects
        if (!$subjects || $subjects->num_rows == 0) {
            $subjects = $conn->query("SELECT subject_name FROM test_session_subjects ORDER BY subject_name");
        }
    }
    
    if ($subjects && $subjects->num_rows > 0) {
        while ($row = $subjects->fetch_assoc()) {
            $debug_subjects[] = $row['subject_name'];
        }
        $subjects->data_seek(0); // Reset pointer
    }
}

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-clipboard-check"></i> Test Session Marks Entry</h2>
</div>

<?php if (isset($success)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= $success ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Session and Subject Selection -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Select Test Session</label>
                <select class="form-select" name="session_id" onchange="this.form.submit()">
                    <option value="">Choose Session</option>
                    <?php while ($session = $sessions->fetch_assoc()): ?>
                        <option value="<?= $session['id'] ?>" <?= $selected_session == $session['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($session['session_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Select Subject</label>
                <select class="form-select" name="subject" onchange="this.form.submit()" <?= !$selected_session ? 'disabled' : '' ?>>
                    <option value="">Choose Subject</option>
                    <?php if ($subjects && $subjects->num_rows > 0): ?>
                        <?php while ($subject = $subjects->fetch_assoc()): ?>
                            <option value="<?= $subject['subject_name'] ?>" <?= $selected_subject === $subject['subject_name'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($subject['subject_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
                <?php if ($selected_session && empty($debug_subjects)): ?>
                    <small class="text-danger">Debug: No subjects found for session <?= $selected_session ?></small>
                <?php elseif (!empty($debug_subjects)): ?>
                    <small class="text-success">Debug: Found subjects: <?= implode(', ', $debug_subjects) ?></small>
                <?php endif; ?>
                <?php if ($selected_session): ?>
                    <input type="hidden" name="session_id" value="<?= $selected_session ?>">
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if ($selected_session && $selected_subject && $students): ?>
<!-- Marks Entry Form -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Enter Marks for <?= htmlspecialchars($selected_subject) ?></h5>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Student Name</th>
                            <th>Father Name</th>
                            <th>Class</th>
                            <th>Marks (out of 100)</th>
                            <th>Current Marks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = $students->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?= htmlspecialchars($student['student_name']) ?></div>
                                </td>
                                <td><?= htmlspecialchars($student['father_name']) ?></td>
                                <td><span class="badge bg-info"><?= htmlspecialchars($student['class_name']) ?></span></td>
                                <td>
                                    <input type="number" 
                                           class="form-control" 
                                           name="marks[<?= $student['id'] ?>]" 
                                           min="0" 
                                           max="100" 
                                           step="0.5"
                                           placeholder="Enter marks"
                                           value="<?= $student['marks'] ?? '' ?>">
                                </td>
                                <td>
                                    <?php if ($student['marks'] !== null): ?>
                                        <span class="badge bg-success"><?= $student['marks'] ?>/<?= $student['total_marks'] ?? 100 ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Not entered</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="d-flex justify-content-between mt-3">
                <div>
                    <small class="text-muted">
                        <i class="fas fa-info-circle"></i> 
                        Enter marks out of 100. You can use decimal values (e.g., 85.5)
                    </small>
                </div>
                <button type="submit" name="save_marks" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Marks
                </button>
            </div>
        </form>
    </div>
</div>

<?php elseif ($selected_session && $selected_subject): ?>
<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> No students found for the selected session and subject.
</div>

<?php else: ?>
<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> Please select a test session and subject to view students and enter marks.
</div>
<?php endif; ?>

<!-- Teacher Subject Assignment (Admin Only) -->
<?php if ($is_admin && $selected_session): ?>
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0">Assign Teachers to Subjects</h5>
    </div>
    <div class="card-body">
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i> 
            Teacher assignment feature will be added in the next update. Currently, all teachers can enter marks for all subjects.
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$content = ob_get_clean();
include 'layout.php';
?>