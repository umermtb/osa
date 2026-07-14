<?php
require_once 'config.php';
requireAdmin();

$page_title = 'Attendance History';
$current_session = getCurrentSession();

// Get filters
$selected_class = $_GET['class_id'] ?? '';
$selected_subject = $_GET['subject_id'] ?? '';
$selected_month = $_GET['month'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Get classes
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name");

// Get subjects based on selected class
$subjects = [];
if ($selected_class) {
    $subjects_query = $conn->query("
        SELECT DISTINCT s.* 
        FROM subjects s 
        JOIN teacher_subjects ts ON s.id = ts.subject_id 
        WHERE ts.class_id = $selected_class
        ORDER BY s.subject_name
    ");
    while ($subject = $subjects_query->fetch_assoc()) {
        $subjects[] = $subject;
    }
}

// Get attendance data
$attendance_data = [];
if ($selected_class && $selected_subject) {
    $date_condition = '';
    if ($selected_month) {
        $date_condition = "AND DATE_FORMAT(a.attendance_date, '%Y-%m') = '$selected_month'";
    } elseif ($start_date && $end_date) {
        $date_condition = "AND a.attendance_date BETWEEN '$start_date' AND '$end_date'";
    }
    
    $attendance_query = $conn->query("
        SELECT 
            s.id as student_id,
            s.name as student_name,
            s.gender,
            ss.enrollment_date,
            COUNT(a.id) as total_days,
            COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present_days,
            COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_days,
            ROUND((COUNT(CASE WHEN a.status = 'present' THEN 1 END) / COUNT(a.id)) * 100, 1) as percentage
        FROM students s
        JOIN student_subjects ss ON s.id = ss.student_id
        LEFT JOIN attendance a ON s.id = a.student_id 
            AND a.subject_id = $selected_subject 
            AND a.class_id = $selected_class 
            AND a.session = '$current_session'
            $date_condition
        WHERE s.class_id = $selected_class 
        AND ss.subject_id = $selected_subject
        AND s.status = 'active' 
        AND s.session = '$current_session'
        AND ss.status = 'active'
        AND ss.session = '$current_session'
        GROUP BY s.id
        ORDER BY s.name
    ");
    
    while ($row = $attendance_query->fetch_assoc()) {
        $attendance_data[] = $row;
    }
}

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-history"></i> Attendance History</h2>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-header">
        <h5><i class="fas fa-filter"></i> Filter Options</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Class *</label>
                <select class="form-select" name="class_id" onchange="this.form.submit()" required>
                    <option value="">Select Class</option>
                    <?php while ($class = $classes->fetch_assoc()): ?>
                        <option value="<?= $class['id'] ?>" <?= $selected_class == $class['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($class['class_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label">Subject *</label>
                <select class="form-select" name="subject_id" onchange="this.form.submit()" required>
                    <option value="">Select Subject</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?= $subject['id'] ?>" <?= $selected_subject == $subject['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($subject['subject_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label class="form-label">Month</label>
                <input type="month" class="form-control" name="month" value="<?= $selected_month ?>" onchange="clearDateRange()">
            </div>
            
            <div class="col-md-2">
                <label class="form-label">Start Date</label>
                <input type="date" class="form-control" name="start_date" value="<?= $start_date ?>" onchange="clearMonth()">
            </div>
            
            <div class="col-md-2">
                <label class="form-label">End Date</label>
                <input type="date" class="form-control" name="end_date" value="<?= $end_date ?>" onchange="clearMonth()">
            </div>
            
            <div class="col-12">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> View Attendance
                </button>
                <a href="attendance_history.php" class="btn btn-outline-secondary">
                    <i class="fas fa-refresh"></i> Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Attendance Data -->
<?php if (!empty($attendance_data)): ?>
    <div class="card">
        <div class="card-header">
            <h5>
                <i class="fas fa-chart-bar"></i> Attendance Report
                <?php if ($selected_month): ?>
                    - <?= date('F Y', strtotime($selected_month . '-01')) ?>
                <?php elseif ($start_date && $end_date): ?>
                    - <?= date('d M Y', strtotime($start_date)) ?> to <?= date('d M Y', strtotime($end_date)) ?>
                <?php endif; ?>
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Student Name</th>
                            <th>Gender</th>
                            <th>Enrollment Date</th>
                            <th>Total Days</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Percentage</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_students = count($attendance_data);
                        $total_days = 0;
                        $total_present = 0;
                        $total_absent = 0;
                        
                        foreach ($attendance_data as $student): 
                            $total_days += $student['total_days'];
                            $total_present += $student['present_days'];
                            $total_absent += $student['absent_days'];
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($student['student_name']) ?></td>
                                <td>
                                    <i class="fas fa-<?= $student['gender'] === 'male' ? 'mars text-primary' : 'venus text-danger' ?>"></i>
                                </td>
                                <td><?= date('d M Y', strtotime($student['enrollment_date'])) ?></td>
                                <td><span class="badge bg-info"><?= $student['total_days'] ?></span></td>
                                <td><span class="badge bg-success"><?= $student['present_days'] ?></span></td>
                                <td><span class="badge bg-danger"><?= $student['absent_days'] ?></span></td>
                                <td>
                                    <?php 
                                    $percentage = $student['percentage'] ?? 0;
                                    $badge_class = $percentage >= 75 ? 'success' : ($percentage >= 50 ? 'warning' : 'danger');
                                    ?>
                                    <span class="badge bg-<?= $badge_class ?>"><?= $percentage ?>%</span>
                                </td>
                                <td>
                                    <button class="btn btn-outline-info btn-sm" onclick="showStudentDetail(<?= $student['student_id'] ?>, '<?= htmlspecialchars($student['student_name'], ENT_QUOTES) ?>')" title="View Details">
                                        <i class="fas fa-eye"></i> Detail
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php elseif ($selected_class && $selected_subject): ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i> No attendance records found for the selected criteria.
    </div>
<?php else: ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i> Please select both Class and Subject to view attendance history.
    </div>
<?php endif; ?>

<!-- Student Detail Modal -->
<div class="modal fade" id="studentDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Student Attendance Detail</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="studentDetailBody">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" onclick="sendWhatsAppHTML()">
                    <i class="fab fa-whatsapp"></i> Send WhatsApp
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
let currentStudentId = null;
let currentStudentPhone = null;
let currentStudentName = null; // student ka name store karne ke liye

function clearMonth() {
    document.querySelector('input[name="month"]').value = '';
}

function clearDateRange() {
    document.querySelector('input[name="start_date"]').value = '';
    document.querySelector('input[name="end_date"]').value = '';
}

function showStudentDetail(studentId, studentName) {
    currentStudentId = studentId;
    currentStudentName = studentName; // studentName save karein
    const modal = new bootstrap.Modal(document.getElementById('studentDetailModal'));
    modal.show();
    
    // Load student detail data
    fetch(`api/student_attendance_detail.php?student_id=${studentId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('studentDetailBody').innerHTML = html;
            // Execute any scripts in the loaded HTML
            const scripts = document.getElementById('studentDetailBody').getElementsByTagName('script');
            for (let i = 0; i < scripts.length; i++) {
                eval(scripts[i].innerHTML);
            }
        })
        .catch(error => {
            document.getElementById('studentDetailBody').innerHTML = '<div class="alert alert-danger">Error loading student details</div>';
        });
}

// ✅ Short URL function
async function shortenUrl(longUrl) {
    const response = await fetch(`https://tinyurl.com/api-create.php?url=${encodeURIComponent(longUrl)}`);
    return response.text();
}

// ✅ English → Urdu translation function
async function englishToUrdu(name) {
    try {
        const response = await fetch(`https://api.mymemory.translated.net/get?q=${encodeURIComponent(name)}&langpair=en|ur`);
        const data = await response.json();
        return data.responseData.translatedText;
    } catch (e) {
        return name; // fallback agar API fail ho jaye
    }
}

// ✅ Send WhatsApp message
async function sendWhatsAppHTML() {
    if (currentStudentId && window.currentStudentPhone) {
        const reportUrl = `https://www.osa.mtb.edu.pk/attendance_report.php?id=${currentStudentId}`;
        const shortUrl = await shortenUrl(reportUrl);

        // English name ko Urdu me convert karo
        const studentNameUrdu = await englishToUrdu(currentStudentName);

        // WhatsApp message
        const message = `*Orient Science Academy*, _Sadiqabad_\nطالب علم: ${studentNameUrdu}، کی \nحاضری رپورٹ کے لیے نیچے دیے گئے لنک پر کلک کریں \n${shortUrl}`;
        
        const whatsappUrl = `https://wa.me/${window.currentStudentPhone}?text=${encodeURIComponent(message)}`;
        window.open(whatsappUrl, "_blank");
    } else {
        alert('Student phone number not available');
    }
}
</script>



<?php
$content = ob_get_clean();
require_once 'layout.php';
?>