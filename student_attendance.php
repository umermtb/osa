<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'student') {
    header('Location: index.php');
    exit;
}

$student_id = $_SESSION['user_id'];

// Get student info
$student = $conn->query("SELECT * FROM students WHERE id = $student_id")->fetch_assoc();

// Get student's attendance records
$attendance_records = $conn->query("
    SELECT a.*, s.subject_name, c.class_name 
    FROM attendance a 
    JOIN subjects s ON a.subject_id = s.id 
    JOIN classes c ON a.class_id = c.id 
    WHERE a.student_id = $student_id 
    ORDER BY a.attendance_date DESC
");

// Get attendance summary by subject
$attendance_summary = $conn->query("
    SELECT s.subject_name,
           COUNT(*) as total_classes,
           SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
           SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
           ROUND((SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) as attendance_percentage
    FROM attendance a 
    JOIN subjects s ON a.subject_id = s.id 
    WHERE a.student_id = $student_id 
    GROUP BY s.id, s.subject_name
    ORDER BY s.subject_name
");

ob_start();
?>

<style>
    .attendance-card {
        border: none;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        border-radius: 10px;
    }
    .present-day { background-color: #d4edda; }
    .absent-day { background-color: #f8d7da; }
    .attendance-good { color: #28a745; }
    .attendance-warning { color: #ffc107; }
    .attendance-danger { color: #dc3545; }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="fas fa-calendar-check me-2"></i>My Attendance</h2>
                    <p class="text-muted">View your attendance records and statistics</p>
                </div>
                <div class="text-end">
                    <small class="text-muted">Student: <?= htmlspecialchars($student['name']) ?></small><br>
                    <small class="text-muted">Class: <?= $student['class_id'] ?></small>
                </div>
            </div>

            <div class="row">
                <!-- Attendance Summary Cards -->
                <div class="col-12 mb-4">
                    <div class="card attendance-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Attendance Summary by Subject</h5>
                        </div>
                        <div class="card-body">
                            <?php if (mysqli_num_rows($attendance_summary) > 0): ?>
                                <div class="row">
                                    <?php while ($summary = $attendance_summary->fetch_assoc()): ?>
                                        <div class="col-md-4 mb-3">
                                            <div class="card">
                                                <div class="card-body text-center">
                                                    <h6 class="card-title"><?= htmlspecialchars($summary['subject_name']) ?></h6>
                                                    <div class="mb-2">
                                                        <span class="badge bg-primary fs-6"><?= $summary['attendance_percentage'] ?>%</span>
                                                    </div>
                                                    <div class="row text-center">
                                                        <div class="col-4">
                                                            <small class="text-muted">Total</small>
                                                            <div class="fw-bold"><?= $summary['total_classes'] ?></div>
                                                        </div>
                                                        <div class="col-4">
                                                            <small class="text-success">Present</small>
                                                            <div class="fw-bold text-success"><?= $summary['present_count'] ?></div>
                                                        </div>
                                                        <div class="col-4">
                                                            <small class="text-danger">Absent</small>
                                                            <div class="fw-bold text-danger"><?= $summary['absent_count'] ?></div>
                                                        </div>
                                                    </div>
                                                    <div class="progress mt-2" style="height: 8px;">
                                                        <div class="progress-bar bg-success" style="width: <?= $summary['attendance_percentage'] ?>%"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-center text-muted">No attendance records found</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Detailed Attendance Records -->
                <div class="col-12">
                    <div class="card attendance-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Attendance History</h5>
                        </div>
                        <div class="card-body">
                            <?php if (mysqli_num_rows($attendance_records) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Date</th>
                                                <th>Subject</th>
                                                <th>Class</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($record = $attendance_records->fetch_assoc()): ?>
                                                <tr class="<?= $record['status'] == 'present' ? 'present-day' : 'absent-day' ?>">
                                                    <td><?= date('d M Y', strtotime($record['attendance_date'])) ?></td>
                                                    <td><?= htmlspecialchars($record['subject_name']) ?></td>
                                                    <td><?= htmlspecialchars($record['class_name']) ?></td>
                                                    <td>
                                                        <?php if ($record['status'] == 'present'): ?>
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check me-1"></i>Present
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">
                                                                <i class="fas fa-times me-1"></i>Absent
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-center text-muted">No attendance records found</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Overall Statistics -->
            <div class="row mt-4">
                <div class="col-md-3 mb-3">
                    <div class="card attendance-card text-center">
                        <div class="card-body">
                            <i class="fas fa-calendar-alt fa-2x text-primary mb-2"></i>
                            <h5><?php 
                                $total_classes = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE student_id = $student_id")->fetch_assoc();
                                echo $total_classes['count'];
                            ?></h5>
                            <small class="text-muted">Total Classes</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card attendance-card text-center">
                        <div class="card-body">
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <h5><?php 
                                $present_classes = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE student_id = $student_id AND status = 'present'")->fetch_assoc();
                                echo $present_classes['count'];
                            ?></h5>
                            <small class="text-muted">Present Days</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card attendance-card text-center">
                        <div class="card-body">
                            <i class="fas fa-times-circle fa-2x text-danger mb-2"></i>
                            <h5><?php 
                                $absent_classes = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE student_id = $student_id AND status = 'absent'")->fetch_assoc();
                                echo $absent_classes['count'];
                            ?></h5>
                            <small class="text-muted">Absent Days</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card attendance-card text-center">
                        <div class="card-body">
                            <i class="fas fa-percentage fa-2x text-info mb-2"></i>
                            <h5><?php 
                                $overall_percentage = $total_classes['count'] > 0 ? 
                                    round(($present_classes['count'] / $total_classes['count']) * 100, 1) : 0;
                                echo $overall_percentage . '%';
                            ?></h5>
                            <small class="text-muted">Overall Attendance</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
$page_title = 'My Attendance';
require_once 'layout.php';
?>