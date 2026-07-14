<?php
require_once 'config.php';

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['message' => 'Method not allowed']);
    exit;
}

requireAdmin();

$page_title = 'Students Management';

// ------------ Helpers ------------ //
function getParam($key, $default = '') {
    return isset($_GET[$key]) ? $_GET[$key] : $default;
}

$session = getCurrentSession();
$current_month = date('Y-m');

// ------------ Handle Add Student ------------ //
if (isset($_POST['action']) && $_POST['action'] === 'add_student') {
    $name           = trim($_POST['name']);
    $father_name    = trim($_POST['father_name']);
    $phone          = trim($_POST['phone']);
    $gender         = trim($_POST['gender']);
    $class_id       = (int)$_POST['class_id'];
    $school_college = $_POST['school_college'] !== '' ? (int)$_POST['school_college'] : null;
    $monthly_fee    = (float)$_POST['monthly_fee'];
    $discount       = (float)($_POST['discount'] ?? 0);
    $subjects       = $_POST['subjects'] ?? [];
    
    // Calculate final fee based on class
    if ($class_id <= 2) {
        // 9th and 10th - fixed fee
        $final_fee = $monthly_fee - ($monthly_fee * $discount / 100);
    } else {
        // 11th and 12th - subject wise fee
        $subject_total = 0;
        if (!empty($subjects)) {
            $placeholders = str_repeat('?,', count($subjects) - 1) . '?';
            $stmt_fees = $conn->prepare("SELECT SUM(fee_amount) as total FROM subjects WHERE id IN ($placeholders)");
            $stmt_fees->bind_param(str_repeat('i', count($subjects)), ...array_map('intval', $subjects));
            $stmt_fees->execute();
            $subject_total = $stmt_fees->get_result()->fetch_assoc()['total'] ?? 0;
            $stmt_fees->close();
        }
        $final_fee = $subject_total - ($subject_total * $discount / 100);
    }

    $last4    = substr(preg_replace('/\D/', '', $phone), -4);
    $plain_password = 'osa' . $last4;
    $password = password_hash($plain_password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO students (name, father_name, phone, gender, class_id, school_college_id, monthly_fee, discount_percentage, final_fee, session, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    // ssssiiiddss: name, father_name, phone, gender, class_id, school_college, monthly_fee, discount, final_fee, session, password
    $stmt->bind_param('ssssiiiddss', $name, $father_name, $phone, $gender, $class_id, $school_college, $monthly_fee, $discount, $final_fee, $session, $password);

    if ($stmt->execute()) {
        $student_id = $conn->insert_id;

        if (!empty($subjects)) {
            $ins = $conn->prepare("INSERT INTO student_subjects (student_id, subject_id, enrollment_date, status, session) VALUES (?, ?, CURDATE(), 'active', ?)");
            foreach ($subjects as $sid) {
                $sid = (int)$sid;
                $ins->bind_param('iis', $student_id, $sid, $session);
                $ins->execute();
            }
            $ins->close();
        }

        $success = "Student added successfully!";
    } else {
        $error = "Error adding student! " . htmlspecialchars($stmt->error);
    }
    $stmt->close();
}

// ------------ Handle Edit Student ------------ //
elseif (isset($_POST['action']) && $_POST['action'] === 'edit_student') {
    $id             = (int)$_POST['student_id'];
    $name           = trim($_POST['name']);
    $father_name    = trim($_POST['father_name']);
    $phone          = trim($_POST['phone']);
    $gender         = trim($_POST['gender']);
    $class_id       = (int)$_POST['class_id'];
    $school_college = $_POST['school_college'] !== '' ? (int)$_POST['school_college'] : null;
    $monthly_fee    = (float)$_POST['monthly_fee'];
    $discount       = (float)($_POST['discount'] ?? 0);
    $final_fee      = $monthly_fee - ($monthly_fee * $discount / 100);

    $stmt = $conn->prepare("UPDATE students SET name = ?, father_name = ?, phone = ?, gender = ?, class_id = ?, school_college_id = ?, monthly_fee = ?, discount_percentage = ?, final_fee = ? WHERE id = ?");
    $stmt->bind_param('ssssiiiddi', $name, $father_name, $phone, $gender, $class_id, $school_college, $monthly_fee, $discount, $final_fee, $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $success = "Student updated successfully!";
        } else {
            $error = "No changes made or student not found!";
        }
    } else {
        $error = "Error updating student: " . htmlspecialchars($stmt->error);
    }
    $stmt->close();
}

// ------------ Filters ------------ //
$class_filter  = getParam('class', '');
$gender_filter = getParam('gender', '');
$status_filter = getParam('status', 'active');

$where_conditions = ["s.status = ?", "s.session = ?"]; // use prepared conditions
$params = [$status_filter, $session];
$types  = 'ss';

if ($class_filter !== '') {
    $where_conditions[] = "s.class_id = ?";
    $params[] = (int)$class_filter;
    $types   .= 'i';
}
if ($gender_filter !== '') {
    $where_conditions[] = "s.gender = ?";
    $params[] = $gender_filter;
    $types   .= 's';
}

$where_clause = implode(' AND ', $where_conditions);

$sql = "
    SELECT s.*, c.class_name, sc.name AS school_name,
           COALESCE(SUM(fp.amount_paid), 0) AS paid_this_month,
           (s.final_fee - COALESCE(SUM(fp.amount_paid), 0)) AS outstanding_balance,
           GROUP_CONCAT(DISTINCT sub.subject_name ORDER BY sub.subject_name SEPARATOR ', ') as subjects
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    LEFT JOIN schools_colleges sc ON s.school_college_id = sc.id
    LEFT JOIN fee_payments fp ON s.id = fp.student_id AND fp.month_year = ? AND fp.session = ?
    LEFT JOIN student_subjects ss ON s.id = ss.student_id AND ss.status = 'active' AND ss.session = ?
    LEFT JOIN subjects sub ON ss.subject_id = sub.id
    WHERE $where_clause
    GROUP BY s.id
    ORDER BY 
        CASE WHEN (s.final_fee - COALESCE(fp.amount_paid, 0)) > 0 THEN 0 ELSE 1 END,
        s.name
";

$types_list = 'sss' . $types; // fp.month_year, fp.session, ss.session + dynamic filters
$params_list = array_merge([$current_month, $session, $session], $params);

$stmt_students = $conn->prepare($sql);
$stmt_students->bind_param($types_list, ...$params_list);
$stmt_students->execute();
$students = $stmt_students->get_result();

$classes  = $conn->query("SELECT * FROM classes ORDER BY id ASC");
$subjects = $conn->query("SELECT * FROM subjects ORDER BY subject_name");

ob_start();
?>
<style>
    .table th { border-top: none; font-weight: 600; }
    .badge { font-size: 0.75em; }
    .student-row.hidden-search { display: none !important; }
    .search-no-results { text-align: center; padding: 40px 20px; color: #6c757d; }
    .search-no-results i { font-size: 48px; margin-bottom: 10px; opacity: 0.5; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-user-graduate"></i> Students Management</h2>
    <div class="d-flex gap-2">
        <div>
            <input type="text" class="form-control" id="searchInput" placeholder="Search student name..." onkeyup="searchStudents()" style="min-width: 250px;">
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
            <i class="fas fa-plus"></i> Add Student
        </button>
    </div>
</div>

<?php if (isset($success)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= $success ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['payment_success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Fee payment recorded successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Status Tabs -->
<div class="btn-group mb-4" role="group">
    <a href="?status=active<?= $class_filter ? '&class=' . $class_filter : '' ?><?= $gender_filter ? '&gender=' . $gender_filter : '' ?>" 
       class="btn <?= $status_filter === 'active' ? 'btn-primary' : 'btn-outline-primary' ?>">
        <i class="fas fa-user-check"></i> Active Students
    </a>
    <a href="?status=inactive<?= $class_filter ? '&class=' . $class_filter : '' ?><?= $gender_filter ? '&gender=' . $gender_filter : '' ?>" 
       class="btn <?= $status_filter === 'inactive' ? 'btn-danger' : 'btn-outline-danger' ?>">
        <i class="fas fa-user-times"></i> Inactive Students
    </a>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="status" value="<?= $status_filter ?>">
            <div class="col-md-4">
                <label class="form-label">Class</label>
                <select class="form-select" name="class" onchange="this.form.submit()">
                    <option value="">All Classes</option>
                    <?php 
                    $classes_filter = $conn->query("SELECT * FROM classes ORDER BY id ASC");
                    while ($class = $classes_filter->fetch_assoc()): 
                    ?>
                        <option value="<?= $class['id'] ?>" <?= $class_filter == $class['id'] ? 'selected' : '' ?>>
                            <?= $class['class_name'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Gender</label>
                <select class="form-select" name="gender" onchange="this.form.submit()">
                    <option value="">All</option>
                    <option value="male"   <?= $gender_filter === 'male' ? 'selected' : '' ?>>Male</option>
                    <option value="female" <?= $gender_filter === 'female' ? 'selected' : '' ?>>Female</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <div>
                    <a href="students.php?status=<?= $status_filter ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-refresh"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Students Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <!-- <th>Father Name</th> -->
                        <!-- <th>School/College</th> -->
                        <th>Class</th>
                        <!-- <th>Gender</th> -->
                        <th>Subjects</th>
                        <th>Count</th>
                        <th>Final Fee</th>
                        <!-- <th>Outstanding</th> -->
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="studentsTableBody">
                    <?php while ($student = $students->fetch_assoc()): ?>
                    <tr class="student-row" data-student-name="<?= htmlspecialchars(strtolower($student['name'])) ?>" data-father-name="<?= htmlspecialchars(strtolower($student['father_name'])) ?>">
                            <td>
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-<?= $student['gender'] === 'male' ? 'mars text-primary' : 'venus text-danger' ?> me-2" title="<?= ucfirst($student['gender']) ?>"></i>
                                    <div>
                                        <div class="fw-bold"><?= htmlspecialchars($student['name']) ?></div>
                                        <small class="text-muted">Password: osa****</small>
                                    </div>
                                </div>
                            </td>
                            <!-- <td>
                                <div class="d-flex align-items-center">
                                    <div>
                                        <div class="fw-bold"><?= htmlspecialchars($student['father_name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($student['phone']) ?></small>
                                    </div>
                                </div>
                            </td> -->
                            <!-- <td><small class="text-muted"><?= htmlspecialchars($student['school_name'] ?? 'N/A') ?></small></td> -->
                            <td><span class="badge bg-info"><?= htmlspecialchars($student['class_name']) ?></span></td>
                            <!-- <td>
                                <i class="fas fa-<?= $student['gender'] === 'male' ? 'mars text-primary' : 'venus text-danger' ?>" title="<?= ucfirst($student['gender']) ?>"></i>
                            </td> -->
                            <td>
                                <?php 
                                // Fixed order of subjects
                                $all_subjects = ['Urdu', 'English', 'Physics', 'Mathematics', 'Biology', 'Chemistry', 'Computer'];
                                $enrolled_subjects = !empty($student['subjects']) ? explode(', ', $student['subjects']) : [];
                                
                                // Calculate subject wise fee
                                $class_id = $student['class_id'];
                                $final_fee = $student['final_fee'];
                                $subject_fees = [];
                                
                                if (!empty($enrolled_subjects)) {
                                    if ($class_id <= 2) { // 9th, 10th - equal distribution
                                        $fee_per_subject = $final_fee / count($enrolled_subjects);
                                        foreach ($enrolled_subjects as $subject) {
                                            $subject_fees[$subject] = $fee_per_subject;
                                        }
                                    } else { // 11th, 12th - weighted distribution
                                        $total_weight = 0;
                                        foreach ($enrolled_subjects as $subject) {
                                            $weight = (strtolower($subject) === 'urdu' || strtolower($subject) === 'english') ? 750 : 1500;
                                            $total_weight += $weight;
                                        }
                                        foreach ($enrolled_subjects as $subject) {
                                            $weight = (strtolower($subject) === 'urdu' || strtolower($subject) === 'english') ? 750 : 1500;
                                            $subject_fees[$subject] = ($final_fee * $weight) / $total_weight;
                                        }
                                    }
                                }
                                
                                ?>
                                <table style="font-size: 10px; width: 100%;">
                                    <tr>
                                        <?php foreach ($all_subjects as $subject): ?>
                                            <?php 
                                            $lower = strtolower($subject);
                                            $short_name = ($lower === 'mathematics' || $lower === 'computer') ? substr($subject, 0, 4) : substr($subject, 0, 3);
                                            ?>
                                            <td style="text-align: center; padding: 2px;">
                                                <?php if (in_array($subject, $enrolled_subjects)): ?>
                                                    <span class="text-muted"><?= $short_name ?></span>
                                                <?php else: ?>
                                                    <span style="text-decoration: line-through; opacity: 0.5; color: #6c757d;"><?= $short_name ?></span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <tr>
                                        <?php foreach ($all_subjects as $subject): ?>
                                            <td style="text-align: center; padding: 2px;">
                                                <?php if (in_array($subject, $enrolled_subjects)): ?>
                                                    <?php $fee = isset($subject_fees[$subject]) ? number_format($subject_fees[$subject], 0) : '0'; ?>
                                                    <small style="color: #28a745; font-size: 9px;"><?= $fee ?></small>
                                                <?php else: ?>
                                                    <small style="opacity: 0.3;">-</small>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                </table>
                            </td>
                            <td>
                                <?php if (!empty($student['subjects'])): ?>
                                    <?php $subject_count = count(explode(', ', $student['subjects'])); ?>
                                    <span class="rounded-circle" style="width: 20px; height: 20px; font-size: 10px; display: inline-flex; align-items: center; justify-content: center; border: 2px solid #28a745; color: #28a745; background: white;"><?= $subject_count ?></span>
                                <?php else: ?>
                                    <span class="rounded-circle" style="width: 20px; height: 20px; font-size: 10px; display: inline-flex; align-items: center; justify-content: center; border: 2px solid #6c757d; color: #6c757d; background: white;">0</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                Rs. <?= number_format((float)$student['final_fee'], 0) ?>
                                <?php if ((float)$student['discount_percentage'] > 0): ?>
                                    <small class="text-success">(<?= (float)$student['discount_percentage'] ?>% off)</small>
                                <?php endif; ?>
                            </td>
                            <!-- <td>
                                <?php if ((float)$student['outstanding_balance'] > 0): ?>
                                    <span class="badge bg-danger">Rs. <?= number_format((float)$student['outstanding_balance']) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-success">Paid</span>
                                <?php endif; ?>
                            </td> -->
                             <td>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" <?= $student['status'] === 'active' ? 'checked' : '' ?> 
                                           onchange="toggleStatus(<?= $student['id'] ?>, this.checked)">
                                </div>
                            </td> 
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-info" onclick="openStudentDetail(<?= (int)$student['id'] ?>)" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-outline-primary" onclick="openEnrollModal(<?= (int)$student['id'] ?>, '<?= htmlspecialchars($student['name'], ENT_QUOTES) ?>')" title="Subjects">
                                        <i class="fas fa-book"></i>
                                    </button>
                                    <?php if ((float)$student['outstanding_balance'] <= 0): ?>
                                        <button class="btn btn-outline-success" disabled title="Already Paid">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-outline-success" onclick="openPaymentModal(<?= (int)$student['id'] ?>, '<?= htmlspecialchars($student['name'], ENT_QUOTES) ?>', <?= (float)$student['final_fee'] ?>, <?= (float)$student['outstanding_balance'] ?>)" title="Fee Payment">
                                            <i class="fas fa-money-bill"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn btn-outline-warning" onclick="editStudent(<?= (int)$student['id'] ?>, '<?= htmlspecialchars($student['name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($student['father_name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($student['phone'], ENT_QUOTES) ?>', '<?= $student['gender'] ?>', <?= (int)$student['class_id'] ?>, <?= isset($student['school_college_id']) ? (int)$student['school_college_id'] : 'null' ?>, <?= (float)$student['monthly_fee'] ?>, <?= (float)$student['discount_percentage'] ?>)" title="Edit Student">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-outline-danger" onclick="deleteStudent(<?= (int)$student['id'] ?>, '<?= htmlspecialchars($student['name'], ENT_QUOTES) ?>')" title="Delete Student">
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

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_student">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Student Name *</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Father Name *</label>
                                <input type="text" class="form-control" name="father_name" required>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">School/College</label>
                        <select class="form-select" name="school_college">
                            <option value="">Select School/College</option>
                            <?php 
                            $schools_list = $conn->query("SELECT * FROM schools_colleges ORDER BY name");
                            while ($school = $schools_list->fetch_assoc()): 
                            ?>
                                <option value="<?= (int)$school['id'] ?>"><?= htmlspecialchars($school['name']) ?> (<?= ucfirst($school['type']) ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" class="form-control" name="phone">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Gender *</label>
                                <select class="form-select" name="gender" required>
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Class *</label>
                                <select class="form-select" name="class_id" required>
                                    <option value="">Select Class</option>
                                    <?php $classes->data_seek(0); while ($class = $classes->fetch_assoc()): ?>
                                        <option value="<?= (int)$class['id'] ?>"><?= $class['class_name'] ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Monthly Fee *</label>
                                <input type="number" class="form-control" name="monthly_fee" step="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Discount (%)</label>
                                <input type="number" class="form-control" name="discount" step="0.01" min="0" max="100" value="0">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Select Subjects</label>
                        <div class="row">
                            <?php $subjects->data_seek(0); while ($subject = $subjects->fetch_assoc()): ?>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="subjects[]" value="<?= (int)$subject['id'] ?>">
                                        <label class="form-check-label"><?= htmlspecialchars($subject['subject_name']) ?></label>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal fade" id="editStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit_student">
                    <input type="hidden" name="student_id" id="edit_student_id">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Student Name *</label>
                                <input type="text" class="form-control" name="name" id="edit_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Father Name *</label>
                                <input type="text" class="form-control" name="father_name" id="edit_father_name" required>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">School/College</label>
                        <select class="form-select" name="school_college" id="edit_school_college">
                            <option value="">Select School/College</option>
                            <?php 
                            $schools_edit = $conn->query("SELECT * FROM schools_colleges ORDER BY name");
                            while ($school = $schools_edit->fetch_assoc()): 
                            ?>
                                <option value="<?= (int)$school['id'] ?>"><?= htmlspecialchars($school['name']) ?> (<?= ucfirst($school['type']) ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <input type="text" class="form-control" name="phone" id="edit_phone">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Gender *</label>
                                <select class="form-select" name="gender" id="edit_gender" required>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Class *</label>
                                <select class="form-select" name="class_id" id="edit_class_id" required>
                                    <?php 
                                    $classes_edit = $conn->query("SELECT * FROM classes ORDER BY id ASC");
                                    while ($class = $classes_edit->fetch_assoc()): 
                                    ?>
                                        <option value="<?= (int)$class['id'] ?>"><?= $class['class_name'] ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Monthly Fee *</label>
                                <input type="number" class="form-control" name="monthly_fee" id="edit_monthly_fee" step="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Discount (%)</label>
                                <input type="number" class="form-control" name="discount" id="edit_discount" step="0.01" min="0" max="100">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Update Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Enroll Subjects Modal -->
<div class="modal fade" id="enrollSubjectsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Enroll Subjects - <span id="enroll_student_name"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="enrollModalBody">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pay Fee Modal (legacy) -->
<div class="modal fade" id="payFeeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Fee Payment - <span id="pay_student_name"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="payFeeModalBody">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Modal (direct) -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="pay_fee.php">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-money-bill"></i> Fee Payment
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="pay_fee">
                    <input type="hidden" name="student_id" id="modal_student_id">

                    <div class="alert alert-info">
                        <strong id="modal_student_name"></strong><br>
                        <small>Outstanding Amount: Rs. <span id="modal_outstanding"></span></small>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Month</label>
                                <input type="month" class="form-control" name="month_year" value="<?= date('Y-m') ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Payment Date</label>
                                <input type="date" class="form-control" name="payment_date" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Amount Paid</label>
                        <input type="number" class="form-control" name="amount_paid" id="modal_amount" step="0.01" min="0" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Payment Method</label>
                        <select class="form-select" name="payment_method">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="online">Online Payment</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Record Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();

// SweetAlert + page scripts
$scripts = <<<'SCRIPTS'
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function openPaymentModal(studentId, studentName, totalFee, outstanding) {
    document.getElementById("modal_student_id").value = studentId;
    document.getElementById("modal_student_name").textContent = studentName;
    document.getElementById("modal_outstanding").textContent = Number(outstanding).toLocaleString();
    document.getElementById("modal_amount").value = outstanding;

    var modal = new bootstrap.Modal(document.getElementById("paymentModal"));
    modal.show();
}

function editStudent(id, name, father_name, phone, gender, class_id, school_id, monthly_fee, discount) {
    const addModal = bootstrap.Modal.getInstance(document.getElementById("addStudentModal"));
    if (addModal) addModal.hide();

    document.getElementById("edit_student_id").value = id;
    document.getElementById("edit_name").value = name;
    document.getElementById("edit_father_name").value = father_name;
    document.getElementById("edit_phone").value = phone || "";
    document.getElementById("edit_gender").value = gender;
    document.getElementById("edit_class_id").value = class_id;
    document.getElementById("edit_school_college").value = school_id || "";
    document.getElementById("edit_monthly_fee").value = monthly_fee;
    document.getElementById("edit_discount").value = discount || 0;

    new bootstrap.Modal(document.getElementById("editStudentModal")).show();
}

function openEnrollModal(studentId, studentName) {
    document.getElementById("enroll_student_name").textContent = studentName;
    const modal = new bootstrap.Modal(document.getElementById("enrollSubjectsModal"));
    modal.show();

    fetch("enroll_subjects.php?student_id=" + studentId + "&modal=1")
        .then(response => response.text())
        .then(html => {
            document.getElementById("enrollModalBody").innerHTML = html;
        })
        .catch(error => {
            document.getElementById("enrollModalBody").innerHTML = "<div class=\"alert alert-danger\">Error loading subjects</div>";
        });
}

function openPayFeeModal(studentId, studentName, finalFee) {
    document.getElementById("pay_student_name").textContent = studentName;
    const modal = new bootstrap.Modal(document.getElementById("payFeeModal"));
    modal.show();

    fetch("pay_fee.php?student_id=" + studentId + "&modal=1")
        .then(response => response.text())
        .then(html => {
            document.getElementById("payFeeModalBody").innerHTML = html;
        })
        .catch(error => {
            document.getElementById("payFeeModalBody").innerHTML = "<div class=\"alert alert-danger\">Error loading payment form</div>";
        });
}

function openStudentDetail(studentId) {
    var url = 'student_detail.php?id=' + studentId;
    window.open(url, 'StudentDetail', 'width=1200,height=800,scrollbars=yes,resizable=yes');
}

function deleteStudent(studentId, studentName) {
    Swal.fire({
        title: 'Delete ' + studentName + '?',
        text: 'Iska sara record (fee, attendance, subjects) bhi delete ho jae ga. Yeh action undo nahi ho sakta!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Haan, Delete Karo',
        cancelButtonText: 'Cancel'
    }).then(function(result) {
        if (result.isConfirmed) {
            fetch('api/delete_student.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ student_id: studentId })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    Swal.fire({ icon: 'success', title: 'Deleted!', text: studentName + ' delete ho gaya.', timer: 1500, showConfirmButton: false })
                    .then(function() { location.reload(); });
                } else {
                    Swal.fire({ icon: 'error', title: 'Error!', text: data.message || 'Delete failed' });
                }
            })
            .catch(function() {
                Swal.fire({ icon: 'error', title: 'Error!', text: 'Network error occurred' });
            });
        }
    });
}

function toggleStatus(studentId, isActive) {
    var status = isActive ? "active" : "inactive";
    
    fetch("api/toggle_student_status.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({
            student_id: studentId,
            status: status
        })
    })
    .then(function(response) { return response.json(); })
    .then(function(data) {
        if (data.success) {
            Swal.fire({
                icon: "success",
                title: "Status Updated!",
                text: "Student status changed to " + status,
                timer: 1500,
                showConfirmButton: false
            });
        } else {
            Swal.fire({
                icon: "error",
                title: "Error!",
                text: data.message || "Failed to update status"
            });
        }
    })
    .catch(function(error) {
        Swal.fire({
            icon: "error",
            title: "Error!",
            text: "Network error occurred"
        });
    });
}

function searchStudents() {
    const searchInput = document.getElementById("searchInput").value.toLowerCase().trim();
    const tableRows = document.querySelectorAll(".student-row");
    let visibleCount = 0;
    
    if (searchInput === "") {
        // Reset all rows
        tableRows.forEach(row => row.classList.remove("hidden-search"));
        // Remove any existing "no results" message
        const noResults = document.querySelector(".search-no-results-message");
        if (noResults) noResults.remove();
        return;
    }
    
    // Filter rows
    tableRows.forEach(row => {
        const studentName = row.getAttribute("data-student-name");
        const fatherName = row.getAttribute("data-father-name");
        
        const matches = studentName.includes(searchInput) || fatherName.includes(searchInput);
        
        if (matches) {
            row.classList.remove("hidden-search");
            visibleCount++;
        } else {
            row.classList.add("hidden-search");
        }
    });
    
    // Add "no results" message if needed
    const tbody = document.getElementById("studentsTableBody");
    let noResultsRow = tbody.querySelector(".search-no-results-message");
    
    if (visibleCount === 0 && searchInput !== "") {
        if (!noResultsRow) {
            noResultsRow = document.createElement("tr");
            noResultsRow.className = "search-no-results-message";
            noResultsRow.innerHTML = `<td colspan="100%" class="search-no-results"><div><i class="fas fa-search"></i><p>No students found matching "<strong>${searchInput}</strong>"</p></div></td>`;
            tbody.appendChild(noResultsRow);
        }
    } else if (noResultsRow) {
        noResultsRow.remove();
    }
}

// SweetAlert triggers from query params
(function() {
    const params = new URLSearchParams(window.location.search);
    if (params.has("enroll_success")) {
        Swal.fire({
            icon: "success",
            title: "Subjects Updated!",
            text: "Student subjects updated successfully.",
            timer: 2000,               // auto close in 2 sec
            showConfirmButton: false,  // remove OK button
        });
        // remove the param to avoid repeat on refresh
        params.delete("enroll_success");
        const url = window.location.pathname + (params.toString() ? ("?" + params.toString()) : "");
        window.history.replaceState({}, "", url);
    }
    if (params.has("enroll_error")) {
        Swal.fire({
            icon: "error",
            title: "Update Failed",
            text: params.get("enroll_error") || "Unable to update subjects.",
            timer: 3000,
            showConfirmButton: false,
        });
        params.delete("enroll_error");
        const url = window.location.pathname + (params.toString() ? ("?" + params.toString()) : "");
        window.history.replaceState({}, "", url);
    }
})();
</script>
SCRIPTS;

require_once 'layout.php';
?>
