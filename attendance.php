<?php
require_once 'config.php';
requireLogin();

$page_title = 'Attendance Management';
$current_user = getCurrentUser();

// Handle attendance marking
if ($_POST['action'] ?? '' === 'mark_attendance') {
    $class_id = $_POST['class_id'];
    $subject_id = $_POST['subject_id'];
    $attendance_date = $_POST['attendance_date'];
    $student_attendances = $_POST['attendance'] ?? [];
    
    $session = getCurrentSession();
    
    foreach ($student_attendances as $student_id => $status) {
        // Check if attendance already exists
        $existing = $conn->query("SELECT id FROM attendance WHERE student_id = $student_id AND subject_id = $subject_id AND class_id = $class_id AND attendance_date = '$attendance_date' AND session = '$session'")->fetch_assoc();
        
        if ($existing) {
            // Update existing attendance
            $conn->query("UPDATE attendance SET status = '$status', marked_by = {$current_user['id']} WHERE id = {$existing['id']}");
        } else {
            // Insert new attendance
            $conn->query("INSERT INTO attendance (student_id, subject_id, class_id, attendance_date, status, marked_by, session) VALUES ($student_id, $subject_id, $class_id, '$attendance_date', '$status', {$current_user['id']}, '$session')");
        }
    }
    
    $success = true;
}

// Get selected filters
$selected_class = $_GET['class_id'] ?? '';
$selected_subject = $_GET['subject_id'] ?? '';
$selected_date = $_GET['date'] ?? date('Y-m-d');
$selected_gender = $_GET['gender'] ?? '';

// Get classes and subjects based on user role
if (isAdmin()) {
    $classes = $conn->query("SELECT * FROM classes ORDER BY class_name");
    // For admin, show subjects that have teacher assignments
    if ($selected_class) {
        $subjects = $conn->query("
            SELECT DISTINCT s.* 
            FROM subjects s 
            JOIN teacher_subjects ts ON s.id = ts.subject_id 
            WHERE ts.class_id = $selected_class
            ORDER BY s.subject_name
        ");
    } else {
        $subjects = $conn->query("SELECT * FROM subjects ORDER BY subject_name");
    }
} else {
    // For teachers, only show their classes and subjects
    $classes = $conn->query("
        SELECT DISTINCT c.* 
        FROM classes c 
        JOIN teacher_subjects ts ON c.id = ts.class_id 
        WHERE ts.teacher_id = {$current_user['id']}
        ORDER BY c.class_name
    ");
    if ($selected_class) {
        $subjects = $conn->query("
            SELECT DISTINCT s.* 
            FROM subjects s 
            JOIN teacher_subjects ts ON s.id = ts.subject_id 
            WHERE ts.teacher_id = {$current_user['id']} AND ts.class_id = $selected_class
            ORDER BY s.subject_name
        ");
    } else {
        $subjects = $conn->query("
            SELECT DISTINCT s.* 
            FROM subjects s 
            JOIN teacher_subjects ts ON s.id = ts.subject_id 
            WHERE ts.teacher_id = {$current_user['id']}
            ORDER BY s.subject_name
        ");
    }
}

// Get students for selected class and subject
$students = [];
if ($selected_class && $selected_subject) {
    $session = getCurrentSession();
    
    // Verify teacher has access to this class-subject combination
    $access_check = true;
    if (!isAdmin()) {
        $access_result = $conn->query("
            SELECT COUNT(*) as count FROM teacher_subjects 
            WHERE teacher_id = {$current_user['id']} 
            AND class_id = $selected_class 
            AND subject_id = $selected_subject
        ")->fetch_assoc();
        $access_check = $access_result['count'] > 0;
    }
    
    if ($access_check) {
        $gender_condition = $selected_gender ? "AND s.gender = '$selected_gender'" : '';
        
        $students_query = $conn->query("
            SELECT DISTINCT s.*, 
                   a.status as attendance_status
            FROM students s 
            JOIN student_subjects ss ON s.id = ss.student_id 
            LEFT JOIN attendance a ON s.id = a.student_id 
                AND a.subject_id = $selected_subject 
                AND a.class_id = $selected_class 
                AND a.attendance_date = '$selected_date'
                AND a.session = '$session'
            WHERE s.class_id = $selected_class 
            AND ss.subject_id = $selected_subject 
            AND ss.status = 'active' 
            AND s.status = 'active'
            AND s.session = '$session'
            AND ss.session = '$session'
            $gender_condition
            ORDER BY s.name
        ");
        
        while ($student = $students_query->fetch_assoc()) {
            $students[] = $student;
        }
    }
}

ob_start();
?>
<style>
    .attendance-card { border-left: 4px solid #28a745; }
    .student-row:hover { background-color: #f8f9fa; }
    
	.attendance-toggle {
    appearance: none;
    -webkit-appearance: none;
    width: 18px;
    height: 18px;
    border: 2px solid #555;
    border-radius: 50%;
    outline: none;
    cursor: pointer;
	 transform: scale(1.2);
}


.attendance-toggle[value="present"]:checked {
    background-color: green;
    border-color: green;
}


.attendance-toggle[value="absent"]:checked {
    background-color: red;
    border-color: red;
}
</style>
<div class="container-fluid">
<div class="page-header mb-4 d-none d-md-block">
    <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%); color: #333;">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="mb-1"><i class="fas fa-calendar-check me-2"></i>Attendance Management</h2>
                <?php if (!isAdmin()): ?>
                    <h6 class="mb-0">Teacher: <?= htmlspecialchars($current_user['name']) ?></h6>
                <?php endif; ?>
                <small class="opacity-75">Mark and manage student attendance records</small>
            </div>
            <div class="col-md-4 text-end">
                <i class="fas fa-user-check" style="font-size: 3rem; opacity: 0.3;"></i>
            </div>
        </div>
    </div>
</div>
</div>



<!-- Class and Subject Selection -->
<div class="card mb-4">
    <div class="card-header">
        <h5><i class="fas fa-filter"></i> Select Class & Subject</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label d-none d-md-block">Class</label>
                <select class="form-select" id="class_select" onchange="updateFilters()">
                    <option value="">Select Class</option>
                    <?php while ($class = $classes->fetch_assoc()): ?>
                        <option value="<?= $class['id'] ?>" <?= $selected_class == $class['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($class['class_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label d-none d-md-block">Subject</label>
                <select class="form-select" id="subject_select" onchange="updateFilters()">
                    <option value="">Select Subject</option>
                    <?php while ($subject = $subjects->fetch_assoc()): ?>
                        <option value="<?= $subject['id'] ?>" <?= $selected_subject == $subject['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($subject['subject_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label d-none d-md-block">Gender</label>
                <select class="form-select" id="gender_select" onchange="updateFilters()">
                    <option value="">All</option>
                    <option value="male" <?= ($_GET['gender'] ?? '') == 'male' ? 'selected' : '' ?>>Male</option>
                    <option value="female" <?= ($_GET['gender'] ?? '') == 'female' ? 'selected' : '' ?>>Female</option>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label d-none d-md-block">Date</label>
                <input type="date" class="form-control" id="date_select" value="<?= $selected_date ?>" onchange="updateFilters()">
            </div>
            
            <div class="col-md-3">
                <label class="form-label d-none d-md-block">&nbsp;</label>
                <div>
                    <a href="attendance.php" class="btn btn-outline-secondary">
                        <i class="fas fa-refresh"></i> Reset
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Attendance Form -->
<?php if ($selected_class && $selected_subject && !empty($students)): ?>
    <div class="card attendance-card">
        <div class="card-header">
            <h5>
                <i class="fas fa-users"></i> Mark Attendance
                <div class="d-block d-md-inline">
                    <small class="text-muted d-none d-md-inline">
                        - <?= date('d M Y', strtotime($selected_date)) ?>
                        (<?= count($students) ?> students
                        <?php 
                        $male_count = count(array_filter($students, fn($s) => $s['gender'] === 'male'));
                        $female_count = count(array_filter($students, fn($s) => $s['gender'] === 'female'));
                        if ($male_count > 0 && $female_count > 0) {
                            echo " - {$male_count} Boys, {$female_count} Girls";
                        } elseif ($male_count > 0) {
                            echo " - {$male_count} Boys";
                        } elseif ($female_count > 0) {
                            echo " - {$female_count} Girls";
                        }
                        ?>)
                    </small>
                    <br class="d-md-none">
                    <small class="text-muted d-md-none" style="font-size: 0.8em;">
                        <?= date('d M Y', strtotime($selected_date)) ?> (<?= count($students) ?> students
                        <?php 
                        if ($male_count > 0 && $female_count > 0) {
                            echo " - {$male_count} Boys, {$female_count} Girls";
                        } elseif ($male_count > 0) {
                            echo " - {$male_count} Boys";
                        } elseif ($female_count > 0) {
                            echo " - {$female_count} Girls";
                        }
                        ?>)
                    </small>
                </div>
            </h5>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="mark_attendance">
                <input type="hidden" name="class_id" value="<?= $selected_class ?>">
                <input type="hidden" name="subject_id" value="<?= $selected_subject ?>">
                <input type="hidden" name="attendance_date" value="<?= $selected_date ?>">
                
                <div class="row mb-3">
                    <div class="col-12">
                        <div class="d-flex justify-content-between">
                            <!-- <button type="button" class="btn btn-success btn-sm" onclick="markAllPresent()">
                                <i class="fas fa-check-double"></i> <span class="d-none d-md-inline">Mark All Present</span><span class="d-md-none">All Present</span>
                            </button> -->
                            <button type="button" class="btn btn-success btn-sm d-none d-md-inline" onclick="markAllPresent()">
                                <i class="fas fa-check-double"></i> Mark All Present
                            </button>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-save"></i> Save Attendance
                            </button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Student Name</th>
                                <!-- <th>Father Name</th> -->
                                <!-- <th>Gender</th> -->
                                <th class="text-center">Present</th>
                                <th class="text-center">Absent</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $loop_index => $student): ?>
                                <tr class="student-row">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <span class="badge bg-primary me-2" style="min-width: 30px;"><?= $loop_index + 1 ?></span>
                                            <?= htmlspecialchars($student['name']) ?>
                                        </div>
                                    </td>
                                    <!-- <td><?= htmlspecialchars($student['father_name']) ?></td> -->
                                    <!-- <td>
                                        <i class="fas fa-<?= $student['gender'] === 'male' ? 'mars text-primary' : 'venus text-danger' ?>"></i>
                                        
                                    </td> -->
                                    <td class="text-center">
                                        <input type="radio" 
                                               name="attendance[<?= $student['id'] ?>]" 
                                               value="present" 
                                               class="form-check-input attendance-toggle"
                                               <?= ($student['attendance_status'] ?? 'present') === 'present' ? 'checked' : '' ?>>
                                    </td>
                                    <td class="text-center">
                                        <input type="radio" 
                                               name="attendance[<?= $student['id'] ?>]" 
                                               value="absent" 
                                               class="form-check-input attendance-toggle"
                                               <?= ($student['attendance_status'] ?? '') === 'absent' ? 'checked' : '' ?>>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    </div>
<?php elseif ($selected_class && $selected_subject): ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i> No students found for the selected class and subject.
    </div>
<?php endif; ?>

<?php
$content = ob_get_clean();
$scripts = '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function markAllPresent() {
    document.querySelectorAll("input[value=\"present\"]").forEach(radio => {
        radio.checked = true;
    });
}

function updateFilters() {
    const classId = document.getElementById("class_select").value;
    const subjectId = document.getElementById("subject_select").value;
    const gender = document.getElementById("gender_select").value;
    const date = document.getElementById("date_select").value;
    
    let url = "attendance.php?";
    if (classId) url += "class_id=" + classId + "&";
    if (subjectId) url += "subject_id=" + subjectId + "&";
    if (gender) url += "gender=" + gender + "&";
    if (date) url += "date=" + date;
    
    window.location.href = url;
}
</script>';

if (isset($success)) {
    $scripts .= '<script>
Swal.fire({
    title: "Success!",
    text: "Attendance marked successfully!",
    icon: "success",
    confirmButtonText: "OK",
    confirmButtonColor: "#28a745"
});
</script>';
}

require_once 'layout.php';
?>