<?php
require_once 'config.php';
requireLogin();

$student_id = $_GET['student_id'] ?? 0;
$student_id = (int)$student_id;

// Handle enrollment
if ($_POST && isset($_POST['student_id'])) {
    $student_id = (int)$_POST['student_id'];
    $selected_subjects = $_POST['subjects'] ?? [];

    // Delete all current enrollments
    $stmt_delete = $conn->prepare("DELETE FROM student_subjects WHERE student_id = ?");
    $stmt_delete->bind_param("i", $student_id);
    $stmt_delete->execute();
    $stmt_delete->close();

    // Insert new enrollments
    if (!empty($selected_subjects)) {
        $stmt_insert = $conn->prepare(
            "INSERT INTO student_subjects (student_id, subject_id, enrollment_date, status) 
             VALUES (?, ?, CURDATE(), 'active')"
        );

        foreach ($selected_subjects as $subject_id) {
            $subject_id = (int)$subject_id;
            $stmt_insert->bind_param("ii", $student_id, $subject_id);
            $stmt_insert->execute();
        }
        $stmt_insert->close();
    }
    
    // Update student fee for 11th/12th class
    $student_info = $conn->query("SELECT class_id, discount_percentage FROM students WHERE id = $student_id")->fetch_assoc();
    if ($student_info['class_id'] > 2) {
        $subject_ids = implode(',', array_map('intval', $selected_subjects));
        if (!empty($subject_ids)) {
            $subject_fees = $conn->query("SELECT SUM(fee_amount) as total FROM subjects WHERE id IN ($subject_ids)");
            $subject_total = $subject_fees->fetch_assoc()['total'] ?? 0;
            $final_fee = $subject_total - ($subject_total * $student_info['discount_percentage'] / 100);
            $conn->query("UPDATE students SET monthly_fee = $subject_total, final_fee = $final_fee WHERE id = $student_id");
        }
    }

   header("Location: students.php?enroll_success=1");
    exit;
}

// Get student details
$stmt_student = $conn->prepare(
    "SELECT s.*, c.class_name 
     FROM students s 
     LEFT JOIN classes c ON s.class_id = c.id 
     WHERE s.id = ?"
);
$stmt_student->bind_param("i", $student_id);
$stmt_student->execute();
$student = $stmt_student->get_result()->fetch_assoc();
$stmt_student->close();

// Get all subjects
$available_subjects = $conn->query("SELECT * FROM subjects ORDER BY subject_name");

// Get currently enrolled subjects
$enrolled_subjects = [];
$stmt_enrolled = $conn->prepare(
    "SELECT subject_id FROM student_subjects WHERE student_id = ? AND status = 'active'"
);
$stmt_enrolled->bind_param("i", $student_id);
$stmt_enrolled->execute();
$result_enrolled = $stmt_enrolled->get_result();
while ($row = $result_enrolled->fetch_assoc()) {
    $enrolled_subjects[] = $row['subject_id'];
}
$stmt_enrolled->close();

// Check if this is a modal request
if (isset($_GET['modal'])) {
    ?>
    <form method="POST" action="enroll_subjects.php?student_id=<?= $student_id ?>&modal=1">
        <input type="hidden" name="student_id" value="<?= $student_id ?>">

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="mb-3">
            <h6>Student: <?= htmlspecialchars($student['name']) ?> - <?= htmlspecialchars($student['class_name']) ?> Class</h6>
        </div>

        <div class="row">
            <?php while ($subject = $available_subjects->fetch_assoc()): ?>
                <div class="col-md-4 mb-3">
                    <div class="card <?= in_array($subject['id'], $enrolled_subjects) ? 'border-success' : '' ?>">
                        <div class="card-body">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="subjects[]" value="<?= $subject['id'] ?>" 
                                       <?= in_array($subject['id'], $enrolled_subjects) ? 'checked' : '' ?>>
                                <label class="form-check-label">
                                    <h6><?= htmlspecialchars($subject['subject_name']) ?></h6>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <div class="text-end mt-3">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Enrollment
            </button>
        </div>
    </form>
    <?php
    exit;
}
?>
