<?php
require_once 'config.php';
requireLogin();

$student_id = $_GET['id'] ?? 0;

// Get student details
$student = $conn->query("
    SELECT s.*, c.class_name 
    FROM students s 
    LEFT JOIN classes c ON s.class_id = c.id 
    WHERE s.id = $student_id
")->fetch_assoc();

if (!$student) {
    header('Location: students.php');
    exit;
}

// Get enrolled subjects
$subjects = $conn->query("
    SELECT sub.subject_name, ts.teacher_id, t.name as teacher_name, c.class_name
    FROM student_subjects ss 
    JOIN subjects sub ON ss.subject_id = sub.id 
    LEFT JOIN teacher_subjects ts ON sub.id = ts.subject_id AND ts.class_id = {$student['class_id']}
    LEFT JOIN teachers t ON ts.teacher_id = t.id
    LEFT JOIN classes c ON ts.class_id = c.id
    WHERE ss.student_id = $student_id AND ss.status = 'active'
    ORDER BY sub.subject_name
");

// Get attendance summary
$attendance_summary = $conn->query("
    SELECT 
        COUNT(*) as total_days,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days
    FROM attendance 
    WHERE student_id = $student_id 
    AND attendance_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
")->fetch_assoc();

// Get fee history
$fee_history = $conn->query("
    SELECT * FROM fee_payments 
    WHERE student_id = $student_id 
    ORDER BY month_year DESC 
    LIMIT 6
");

$attendance_percentage = $attendance_summary['total_days'] > 0 ? 
    ($attendance_summary['present_days'] / $attendance_summary['total_days']) * 100 : 0;
?>

<?php
ob_start();
?>
<style>
    .card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,.08); }
    .profile-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
</style>

<div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-user-graduate"></i> Student Details</h2>
                    <a href="students.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Students
                    </a>
                </div>

                <div class="row">
                    <!-- Student Profile -->
                    <div class="col-lg-4 mb-4">
                        <div class="card profile-card text-white">
                            <div class="card-body text-center">
                                <div class="avatar-lg bg-white text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px; font-size: 2rem;">
                                    <?= strtoupper(substr($student['name'], 0, 1)) ?>
                                </div>
                                <h4><?= htmlspecialchars($student['name']) ?></h4>
                                <p class="mb-1"><?= htmlspecialchars($student['father_name']) ?></p>
                                <p class="mb-3"><?= htmlspecialchars($student['class_name']) ?> Class</p>
                                
                                <div class="row text-center">
                                    <div class="col-6">
                                        <h5>Rs. <?= number_format($student['final_fee'], 0) ?></h5>
                                        <small>Monthly Fee</small>
                                    </div>
                                    <div class="col-6">
                                        <h5><?= number_format($attendance_percentage, 1) ?>%</h5>
                                        <small>Attendance</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="card mt-3">
                            <div class="card-header">
                                <h6><i class="fas fa-bolt"></i> Quick Actions</h6>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <button class="btn btn-outline-primary btn-sm" onclick="openEnrollModal(<?= $student['id'] ?>, '<?= addslashes($student['name']) ?>', <?= $student['class_id'] ?>)">
                                        <i class="fas fa-book"></i> Enroll Subjects
                                    </button>
                                    <button class="btn btn-outline-success btn-sm" onclick="openPaymentModal(<?= $student['id'] ?>, '<?= addslashes($student['name']) ?>', <?= $student['final_fee'] ?>, <?= $student['outstanding'] ?? $student['final_fee'] ?>)">
                                        <i class="fas fa-money-bill"></i> Fee Payment
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Details -->
                    <div class="col-lg-8">
                        <!-- Basic Info -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6><i class="fas fa-info-circle"></i> Basic Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Phone:</strong> <?= htmlspecialchars($student['phone']) ?: 'Not provided' ?></p>
                                        <p><strong>Gender:</strong> 
                                            <i class="fas fa-<?= $student['gender'] === 'male' ? 'mars text-primary' : 'venus text-danger' ?>"></i>
                                            <?= ucfirst($student['gender']) ?>
                                        </p>
                                        <p><strong>Status:</strong> 
                                            <span class="badge bg-<?= $student['status'] === 'active' ? 'success' : 'danger' ?>">
                                                <?= ucfirst($student['status']) ?>
                                            </span>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Monthly Fee:</strong> Rs. <?= number_format($student['monthly_fee'], 0) ?></p>
                                        <p><strong>Discount:</strong> <?= $student['discount_percentage'] ?>%</p>
                                        <p><strong>Final Fee:</strong> Rs. <?= number_format($student['final_fee'], 0) ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Enrolled Subjects -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6><i class="fas fa-book"></i> Enrolled Subjects</h6>
                            </div>
                            <div class="card-body">
                                <?php if ($subjects->num_rows > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Subject</th>
                                                    <th>Teacher</th>
                                                    <th>Class</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($subject = $subjects->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($subject['subject_name']) ?></td>
                                                        <td><?= htmlspecialchars($subject['teacher_name'] ?: 'Not assigned') ?></td>
                                                        <td><?= htmlspecialchars($subject['class_name'] ?: 'N/A') ?></td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No subjects enrolled</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Attendance Summary -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6><i class="fas fa-calendar-check"></i> Attendance Summary (Last 30 Days)</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h4 class="text-info"><?= $attendance_summary['total_days'] ?></h4>
                                            <small>Total Days</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h4 class="text-success"><?= $attendance_summary['present_days'] ?></h4>
                                            <small>Present</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h4 class="text-danger"><?= $attendance_summary['absent_days'] ?></h4>
                                            <small>Absent</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center">
                                            <h4 class="text-primary"><?= number_format($attendance_percentage, 1) ?>%</h4>
                                            <small>Percentage</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="progress mt-3" style="height: 10px;">
                                    <div class="progress-bar bg-success" style="width: <?= $attendance_percentage ?>%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Fee History -->
                        <div class="card">
                            <div class="card-header">
                                <h6><i class="fas fa-money-bill-wave"></i> Fee Payment History</h6>
                            </div>
                            <div class="card-body">
                                <?php if ($fee_history->num_rows > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Month</th>
                                                    <th>Amount</th>
                                                    <th>Date</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($fee = $fee_history->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?= date('M Y', strtotime($fee['month_year'] . '-01')) ?></td>
                                                        <td>Rs. <?= number_format($fee['amount_paid'], 0) ?></td>
                                                        <td><?= date('d M Y', strtotime($fee['payment_date'])) ?></td>
                                                        <td>
                                                            <span class="badge bg-<?= $fee['status'] === 'paid' ? 'success' : ($fee['status'] === 'partial' ? 'warning' : 'danger') ?>">
                                                                <?= ucfirst($fee['status']) ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No payment history found</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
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

    <!-- Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="fee_management.php">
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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <?= ob_get_clean(); ?>
</head>
<body>
    <?= $content ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function openEnrollModal(studentId, studentName, classId) {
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
    
    function openPaymentModal(studentId, studentName, totalFee, outstanding) {
        document.getElementById("modal_student_id").value = studentId;
        document.getElementById("modal_student_name").textContent = studentName;
        document.getElementById("modal_outstanding").textContent = outstanding.toLocaleString();
        document.getElementById("modal_amount").value = outstanding;
        
        var modal = new bootstrap.Modal(document.getElementById("paymentModal"));
        modal.show();
    }
    </script>
</body>
</html>