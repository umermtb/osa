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
if (!$session) {
    header('Location: test_sessions.php');
    exit;
}

// Handle form submissions
if ($_POST) {
    if (isset($_POST['edit_student'])) {
        $student_id = $_POST['student_id'];
        $student_name = $_POST['student_name'];
        $father_name = $_POST['father_name'];
        $phone = $_POST['phone'];
        $class_id = $_POST['class_id'];
        $final_fee = $_POST['final_fee'];
        $selected_subjects = $_POST['edit_subjects'] ?? [];
        
        // Update student basic info
        $stmt = $conn->prepare("UPDATE test_session_students SET student_name = ?, father_name = ?, phone = ?, class_id = ?, final_fee = ? WHERE id = ?");
        $stmt->bind_param("sssidi", $student_name, $father_name, $phone, $class_id, $final_fee, $student_id);
        
        if ($stmt->execute()) {
            // Delete existing subjects
            $conn->query("DELETE FROM test_session_student_subjects WHERE test_session_student_id = $student_id");
            
            // Insert updated subjects
            foreach ($selected_subjects as $subject) {
                $subject_result = $conn->query("SELECT id FROM test_session_subjects WHERE subject_name = '$subject'");
                if ($subject_result && $subject_result->num_rows > 0) {
                    $subject_id = $subject_result->fetch_assoc()['id'];
                    
                    // Get teacher_id from teacher_subjects table based on subject and class
                    $teacher_result = $conn->query("SELECT teacher_id FROM teacher_subjects WHERE subject_id = $subject_id AND class_id = $class_id LIMIT 1");
                    $teacher_id = null;
                    if ($teacher_result && $teacher_result->num_rows > 0) {
                        $teacher_id = $teacher_result->fetch_assoc()['teacher_id'];
                    }
                    
                    $stmt_subject = $conn->prepare("INSERT INTO test_session_student_subjects (test_session_student_id, subject_id, teacher_id) VALUES (?, ?, ?)");
                    $stmt_subject->bind_param("iii", $student_id, $subject_id, $teacher_id);
                    $stmt_subject->execute();
                }
            }
            
            // Redirect to prevent form resubmission
            header("Location: test_session_students.php?session_id=$session_id&updated=1");
            exit;
        } else {
            $error = "Error updating student.";
        }
    }
    
    if (isset($_POST['save_marks'])) {
        $marks_data = $_POST['marks'] ?? [];
        $subject_id = $_POST['marks_subject_id'] ?? 0;
        $teacher_id = $current_user['id'] ?? 1; // Default to admin if no user
        
        // Debug information
        error_log("POST data: " . print_r($_POST, true));
        error_log("Marks data: " . print_r($marks_data, true));
        error_log("Subject ID: " . $subject_id);
        error_log("Teacher ID: " . $teacher_id);
        
        if (empty($marks_data)) {
            $error = "No marks data received. Please try again.";
        } else if (!$subject_id) {
            $error = "Subject ID is missing. Please select a subject.";
        } else {
        
        $success_count = 0;
        $error_count = 0;
        
        foreach ($marks_data as $student_id => $marks) {
            if ($marks !== '' && is_numeric($marks)) {
                $marks = floatval($marks);
                $student_id = intval($student_id);
                
                // Simple INSERT with ON DUPLICATE KEY UPDATE
                $stmt = $conn->prepare("
                    INSERT INTO test_session_marks (test_session_student_id, subject_id, marks, teacher_id) 
                    VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE marks = VALUES(marks), teacher_id = VALUES(teacher_id)
                ");
                
                if ($stmt) {
                    $stmt->bind_param("iidi", $student_id, $subject_id, $marks, $teacher_id);
                    
                    if ($stmt->execute()) {
                        $success_count++;
                    } else {
                        $error_count++;
                        error_log("Failed to save marks for student $student_id: " . $stmt->error);
                    }
                } else {
                    $error_count++;
                    error_log("Failed to prepare statement: " . $conn->error);
                }
            }
        }
        
            if ($success_count > 0) {
                // Redirect to prevent form resubmission
                header("Location: test_session_students.php?session_id=$session_id&marks_saved=$success_count");
                exit;
            } else {
                $error = "Failed to save marks. Please check the data and try again.";
            }
        }
    }
    
    if (isset($_POST['add_student'])) {
        $student_name = $_POST['student_name'];
        $father_name = $_POST['father_name'];
        $phone = $_POST['phone'];
        $class_id = $_POST['class_id'];
        $final_fee = $_POST['final_fee'];
        $selected_subjects = $_POST['subjects'] ?? [];
        
        // Calculate subject fees based on concession
        $original_fee = 13000;
        $concession_ratio = $final_fee / $original_fee;
        
        // Default fee structure
        $default_fees = [
            'English' => 2000,
            'Urdu' => 2000, 
            'Physics' => 3000,
            'Mathematics' => 3000,
            'Biology' => 3000,
            'Chemistry' => 3000,
            'Computer' => 3000
        ];
        
        // Calculate individual subject fees
        $registration_fee = 500 * $concession_ratio;
        $english_fee = in_array('English', $selected_subjects) ? $default_fees['English'] * $concession_ratio : 0;
        $urdu_fee = in_array('Urdu', $selected_subjects) ? $default_fees['Urdu'] * $concession_ratio : 0;
        $math_fee = in_array('Mathematics', $selected_subjects) ? $default_fees['Mathematics'] * $concession_ratio : 0;
        $chemistry_fee = in_array('Chemistry', $selected_subjects) ? $default_fees['Chemistry'] * $concession_ratio : 0;
        $bio_comp_fee = in_array('Biology', $selected_subjects) ? $default_fees['Biology'] * $concession_ratio : 0;
        // Calculate subject fees based on final fee distribution
        $original_fee = 13000;
        $selected_subject_count = count($selected_subjects);
        
        // Default fee structure (for reference only)
        $default_fees = [
            'English' => 2000,
            'Urdu' => 2000, 
            'Physics' => 3000,
            'Mathematics' => 3000,
            'Biology' => 3000,
            'Chemistry' => 3000,
            'Computer' => 3000,
            'Islamiat' => 1000,
            'Pakistan Studies' => 1000
        ];
        
        // Calculate total weight of selected subjects
        $total_weight = 0;
        foreach ($selected_subjects as $subject) {
            $total_weight += $default_fees[$subject] ?? 0;
        }
        
        // Calculate individual subject fees based on proportional distribution
        $english_fee = 0;
        $urdu_fee = 0;
        $math_fee = 0;
        $chemistry_fee = 0;
        $bio_comp_fee = 0;
        $computer_fee = 0;
        $physics_fee = 0;
        $islamiat_fee = 0;
        $pak_studies_fee = 0;
        
        if ($total_weight > 0) {
            foreach ($selected_subjects as $subject) {
                $subject_weight = $default_fees[$subject] ?? 0;
                $subject_fee = ($final_fee * $subject_weight) / $total_weight;
                
                switch ($subject) {
                    case 'English':
                        $english_fee = $subject_fee;
                        break;
                    case 'Urdu':
                        $urdu_fee = $subject_fee;
                        break;
                    case 'Mathematics':
                        $math_fee = $subject_fee;
                        break;
                    case 'Chemistry':
                        $chemistry_fee = $subject_fee;
                        break;
                    case 'Biology':
                        $bio_comp_fee = $subject_fee;
                        break;
                    case 'Computer':
                        $computer_fee = $subject_fee;
                        break;
                    case 'Physics':
                        $physics_fee = $subject_fee;
                        break;
                    case 'Islamiat':
                        $islamiat_fee = $subject_fee;
                        break;
                    case 'Pakistan Studies':
                        $pak_studies_fee = $subject_fee;
                        break;
                }
            }
        }
        
        // Insert student
        $stmt = $conn->prepare("INSERT INTO test_session_students (test_session_id, student_name, father_name, phone, class_id, final_fee, english_fee, bio_comp_fee, computer_fee, physics_fee, chemistry_fee, math_fee, urdu_fee, islamiat_fee, pak_studies_fee) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        // Debug: Log the values being inserted
        error_log("Inserting student: $student_name, Urdu Fee: $urdu_fee, Selected Subjects: " . implode(', ', $selected_subjects));
        
        $stmt->bind_param("isssidddddddddd", $session_id, $student_name, $father_name, $phone, $class_id, $final_fee, 
            $english_fee, $bio_comp_fee, $computer_fee, $physics_fee, $chemistry_fee, $math_fee, $urdu_fee, $islamiat_fee, $pak_studies_fee);
        
        if ($stmt->execute()) {
            $student_id = $conn->insert_id;
            
            // Insert selected subjects
            foreach ($selected_subjects as $subject) {
                // Get subject_id from test_session_subjects table
                $subject_result = $conn->query("SELECT id FROM test_session_subjects WHERE subject_name = '$subject'");
                if ($subject_result && $subject_result->num_rows > 0) {
                    $subject_id = $subject_result->fetch_assoc()['id'];
                    
                    // Get teacher_id from teacher_subjects table based on subject and class
                    $teacher_result = $conn->query("SELECT teacher_id FROM teacher_subjects WHERE subject_id = $subject_id AND class_id = $class_id LIMIT 1");
                    $teacher_id = null;
                    if ($teacher_result && $teacher_result->num_rows > 0) {
                        $teacher_id = $teacher_result->fetch_assoc()['teacher_id'];
                    } else {
                        // If no specific class teacher found, try without class restriction
                        $teacher_result = $conn->query("SELECT teacher_id FROM teacher_subjects WHERE subject_id = $subject_id LIMIT 1");
                        if ($teacher_result && $teacher_result->num_rows > 0) {
                            $teacher_id = $teacher_result->fetch_assoc()['teacher_id'];
                        }
                    }
                    
                    // Use prepared statement for safety
                    $stmt_subject = $conn->prepare("INSERT INTO test_session_student_subjects (test_session_student_id, subject_id, teacher_id) VALUES (?, ?, ?)");
                    $stmt_subject->bind_param("iii", $student_id, $subject_id, $teacher_id);
                    
                    try {
                        $stmt_subject->execute();
                    } catch (mysqli_sql_exception $e) {
                        // If foreign key constraint fails, continue with other subjects
                        error_log("Subject insertion failed: " . $e->getMessage());
                    }
                }
            }
            
            // Redirect to prevent form resubmission
            header("Location: test_session_students.php?session_id=$session_id&success=1");
            exit;
        } else {
            $error = "Error enrolling student.";
        }
    }
}

// Get students for this session
$students = $conn->query("
    SELECT tss.*, tsc.class_name,
           GROUP_CONCAT(ts_sub.subject_name) as subjects
    FROM test_session_students tss
    LEFT JOIN test_session_classes tsc ON tss.class_id = tsc.id
    LEFT JOIN test_session_student_subjects tsss ON tss.id = tsss.test_session_student_id
    LEFT JOIN test_session_subjects ts_sub ON tsss.subject_id = ts_sub.id
    WHERE tss.test_session_id = $session_id
    GROUP BY tss.id
    ORDER BY tss.student_name
");

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2><i class="fas fa-user-graduate"></i> Test Session Students</h2>
        <p class="text-muted mb-0"><?= htmlspecialchars($session['session_name']) ?></p>
    </div>
    <div>
        <a href="test_sessions.php" class="btn btn-outline-secondary me-2">
            <i class="fas fa-arrow-left"></i> Back to Sessions
        </a>
        <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#addStudentModal">
            <i class="fas fa-plus"></i> Add Student
        </button>

    </div>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Student enrolled successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Student updated successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['marks_saved'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Marks saved successfully for <?= $_GET['marks_saved'] ?> students!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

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

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Student Name</th>
                        <th>Father Name</th>
                        <th>Phone</th>
                        <th>Class</th>
                        <th>Final Fee</th>
                        <th>Subjects</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($student = $students->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($student['student_name']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($student['father_name']) ?></td>
                            <td><?= htmlspecialchars($student['phone']) ?></td>
                            <td><span class="badge bg-info"><?= htmlspecialchars($student['class_name']) ?></span></td>
                            <td>Rs. <?= number_format($student['final_fee']) ?></td>
                            <td>
                                <small><?= htmlspecialchars($student['subjects'] ?? 'No subjects') ?></small>
                            </td>
                            <td>
                                <span class="badge bg-<?= $student['status'] === 'active' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($student['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#editStudentModal" onclick="loadStudentData(<?= $student['id'] ?>, '<?= htmlspecialchars($student['student_name']) ?>', '<?= htmlspecialchars($student['father_name']) ?>', '<?= htmlspecialchars($student['phone']) ?>', <?= $student['class_id'] ?>, <?= $student['final_fee'] ?>)">
                                        <i class="fas fa-edit"></i> Edit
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

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Student to Test Session</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="student_name" class="form-label">Student Name</label>
                                <input type="text" class="form-control" id="student_name" name="student_name" autocomplete="name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="father_name" class="form-label">Father Name</label>
                                <input type="text" class="form-control" id="father_name" name="father_name" autocomplete="off" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="phone" name="phone" autocomplete="tel">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="class_id" class="form-label">Class</label>
                                <select class="form-select" id="class_id" name="class_id" autocomplete="off" required>
                                    <option value="">Select Class</option>
                                    <option value="1">9th Class</option>
                                    <option value="2">10th Class</option>
									<option value="3">11th Class</option>
									<option value="4">12th Class</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="final_fee" class="form-label">Final Fee (Original: Rs. 13,000)</label>
                        <input type="number" class="form-control" id="final_fee" name="final_fee" value="13000" min="1" max="13000" autocomplete="off" required>
                        <small class="text-muted">Enter discounted fee if applicable</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Select Subjects</label>
                        <div class="row">
                            <?php 
                            // Get all subjects from database
                            $all_subjects = $conn->query("SELECT * FROM test_session_subjects ORDER BY subject_name");
                            $subject_count = 0;
                            ?>
                            <div class="col-md-6">
                                <?php while ($subject = $all_subjects->fetch_assoc()): ?>
                                    <?php if ($subject_count % 2 == 0 && $subject_count > 0): ?>
                                        </div><div class="col-md-6">
                                    <?php endif; ?>
                                    
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="subjects[]" value="<?= $subject['subject_name'] ?>">
                                        <label class="form-check-label"><?= htmlspecialchars($subject['subject_name']) ?></label>
                                    </div>
                                    
                                    <?php $subject_count++; ?>
                                <?php endwhile; ?>
                            </div>
                        </div>
                        <input type="hidden" name="subjects[]" value="Registration">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_student" class="btn btn-primary">Add Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelector('select[name="class_id"]').addEventListener('change', function() {
    const islamiatCheck = document.getElementById('islamiat-check');
    const pakStudiesCheck = document.getElementById('pakstudies-check');
    
    if (this.value === '1') { // 9th class
        islamiatCheck.style.display = 'block';
        pakStudiesCheck.style.display = 'none';
        pakStudiesCheck.querySelector('input').checked = false;
    } else if (this.value === '2') { // 10th class
        islamiatCheck.style.display = 'none';
        pakStudiesCheck.style.display = 'block';
        islamiatCheck.querySelector('input').checked = false;
    }
});
</script>

<!-- Edit Student Modal -->
<div class="modal fade" id="editStudentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" id="edit_student_id" name="student_id">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_student_name" class="form-label">Student Name</label>
                                <input type="text" class="form-control" id="edit_student_name" name="student_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_father_name" class="form-label">Father Name</label>
                                <input type="text" class="form-control" id="edit_father_name" name="father_name" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="edit_phone" name="phone">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_class_id" class="form-label">Class</label>
                                <select class="form-select" id="edit_class_id" name="class_id" required>
                                    <option value="1">9th Class</option>
                                    <option value="2">10th Class</option>
                                    <option value="3">11th Class</option>
                                    <option value="4">12th Class</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="edit_final_fee" class="form-label">Final Fee</label>
                        <input type="number" class="form-control" id="edit_final_fee" name="final_fee" min="1" max="13000" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Select Subjects</label>
                        <div class="row" id="edit_subjects_container">
                            <?php 
                            $edit_subjects = $conn->query("SELECT * FROM test_session_subjects ORDER BY subject_name");
                            $subject_count = 0;
                            ?>
                            <div class="col-md-6">
                                <?php while ($subject = $edit_subjects->fetch_assoc()): ?>
                                    <?php if ($subject_count % 2 == 0 && $subject_count > 0): ?>
                                        </div><div class="col-md-6">
                                    <?php endif; ?>
                                    
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="edit_subjects[]" value="<?= $subject['subject_name'] ?>" id="edit_subject_<?= $subject['id'] ?>">
                                        <label class="form-check-label" for="edit_subject_<?= $subject['id'] ?>"><?= htmlspecialchars($subject['subject_name']) ?></label>
                                    </div>
                                    
                                    <?php $subject_count++; ?>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_student" class="btn btn-success">Update Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function loadStudentData(id, name, father, phone, classId, fee) {
    document.getElementById('edit_student_id').value = id;
    document.getElementById('edit_student_name').value = name;
    document.getElementById('edit_father_name').value = father;
    document.getElementById('edit_phone').value = phone;
    document.getElementById('edit_class_id').value = classId;
    document.getElementById('edit_final_fee').value = fee;
    
    // Clear all checkboxes first
    document.querySelectorAll('input[name="edit_subjects[]"]').forEach(checkbox => {
        checkbox.checked = false;
    });
    
    // Load current subjects via AJAX
    fetch(`get_student_subjects.php?student_id=${id}`)
        .then(response => response.json())
        .then(subjects => {
            subjects.forEach(subject => {
                const checkbox = document.querySelector(`input[value="${subject.subject_name}"][name="edit_subjects[]"]`);
                if (checkbox) {
                    checkbox.checked = true;
                }
            });
        })
        .catch(error => console.error('Error loading subjects:', error));
}
</script>

<!-- Add Marks Modal -->
<div class="modal fade" id="addMarksModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Marks</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="marksForm">
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="marksClassSelect" class="form-label">Select Class</label>
                            <select class="form-select" name="marks_class_id" id="marksClassSelect" onchange="loadSubjects()" autocomplete="off" required>
                                <option value="">Choose Class</option>
                                <option value="1">9th Class</option>
                                <option value="2">10th Class</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="marksSubjectSelect" class="form-label">Select Subject</label>
                            <select class="form-select" name="marks_subject_id" id="marksSubjectSelect" onchange="loadStudents()" autocomplete="off" required disabled>
                                <option value="">Choose Subject</option>
                            </select>
                        </div>
                    </div>
                    
                    <div id="studentsContainer" style="display: none;">
                        <h6>Enter Marks for Students:</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Father Name</th>
                                        <th>Marks (out of 100)</th>
                                    </tr>
                                </thead>
                                <tbody id="studentsTableBody">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="save_marks" class="btn btn-success" id="saveMarksBtn" style="display: none;">Save Marks</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function loadSubjects() {
    const classId = document.getElementById('marksClassSelect').value;
    const subjectSelect = document.getElementById('marksSubjectSelect');
    
    if (!classId) {
        subjectSelect.disabled = true;
        subjectSelect.innerHTML = '<option value="">Choose Subject</option>';
        return;
    }
    
    // Load subjects via AJAX
    fetch(`get_subjects.php?class_id=${classId}`)
        .then(response => response.json())
        .then(subjects => {
            subjectSelect.innerHTML = '<option value="">Choose Subject</option>';
            subjects.forEach(subject => {
                subjectSelect.innerHTML += `<option value="${subject.id}">${subject.subject_name}</option>`;
            });
            subjectSelect.disabled = false;
        });
}

function loadStudents() {
    const classId = document.getElementById('marksClassSelect').value;
    const subjectId = document.getElementById('marksSubjectSelect').value;
    const container = document.getElementById('studentsContainer');
    const tableBody = document.getElementById('studentsTableBody');
    const saveBtn = document.getElementById('saveMarksBtn');
    
    if (!classId || !subjectId) {
        container.style.display = 'none';
        saveBtn.style.display = 'none';
        return;
    }
    
    // Load students via AJAX
    fetch(`get_students.php?session_id=<?= $session_id ?>&class_id=${classId}&subject_id=${subjectId}`)
        .then(response => response.json())
        .then(students => {
            console.log('Students loaded:', students); // Debug
            tableBody.innerHTML = '';
            
            if (students.length > 0) {
                students.forEach((student, index) => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${student.student_name}</td>
                        <td>${student.father_name}</td>
                        <td>
                            <label for="marks_${student.id}" class="visually-hidden">Marks for ${student.student_name}</label>
                            <input type="number" class="form-control form-control-sm" 
                                   id="marks_${student.id}" name="marks[${student.id}]" 
                                   min="0" max="100" step="0.5" autocomplete="off"
                                   placeholder="Enter marks" value="${student.marks || ''}">
                            <input type="hidden" name="student_ids[]" value="${student.id}">
                        </td>
                    `;
                    tableBody.appendChild(row);
                });
                
                container.style.display = 'block';
                saveBtn.style.display = 'block';
            } else {
                container.style.display = 'none';
                saveBtn.style.display = 'none';
                alert('No students found for this class and subject.');
            }
        })
        .catch(error => {
            console.error('Error loading students:', error);
            alert('Error loading students. Please try again.');
        });
}
</script>

<?php
$content = ob_get_clean();
include 'layout.php';
?>