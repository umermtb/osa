<?php
require_once 'config.php';
requireLogin();

// Handle fee payment early so POST submissions without GET student_id still process
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pay_fee') {

    $student_id = (int)($_POST['student_id'] ?? 0);
    $month_year = $_POST['month_year'] ?? '';
    $amount_paid = isset($_POST['amount_paid']) ? (float)$_POST['amount_paid'] : 0.0;
    $payment_date = $_POST['payment_date'] ?? '';
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $current_session = getCurrentSession();

    // Validate inputs
    if (!preg_match('/^\d{4}-\d{2}$/', $month_year) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $payment_date)) {
        header('Location: students.php?error=invalid_date');
        exit;
    }

    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$student) {
        // log removed
        header('Location: students.php?error=student_not_found');
        exit;
    }

    $status = ($amount_paid >= $student['final_fee']) ? 'paid' : 'partial';

    $stmt = $conn->prepare("SELECT id FROM fee_payments WHERE student_id = ? AND month_year = ? AND session = ?");
    $stmt->bind_param('iss', $student_id, $month_year, $current_session);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing) {
        $stmt = $conn->prepare("UPDATE fee_payments SET amount_paid = ?, payment_date = ?, status = ?, payment_method = ?, session = ? WHERE id = ?");
        $stmt->bind_param('dssssi', $amount_paid, $payment_date, $status, $payment_method, $current_session, $existing['id']);
        $stmt->execute();
        $stmt->close();
        $payment_id = $existing['id'];
    } else {
        $stmt = $conn->prepare("INSERT INTO fee_payments (student_id, month_year, amount_paid, payment_date, status, payment_method, session) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('isdssss', $student_id, $month_year, $amount_paid, $payment_date, $status, $payment_method, $current_session);
        $stmt->execute();
        $payment_id = $conn->insert_id;
        $stmt->close();
    }

    updateMonthlyStatus($student_id, $month_year);

    // Redirect to receipt so user can print/share
    header('Location: fee_receipt.php?payment_id=' . $payment_id);
    exit;
}

$student_id = (int)($_GET['student_id'] ?? 0);

// Check if this is a modal request
if (isset($_GET['modal'])) {
    // Get student details for modal
    $stmt = $conn->prepare("SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$student) {
        echo '<div class="alert alert-danger">Student not found</div>';
        exit;
    }
    
    ?>
    <form method="POST" action="pay_fee.php">
        <input type="hidden" name="action" value="pay_fee">
        <input type="hidden" name="student_id" value="<?= htmlspecialchars($student_id, ENT_QUOTES, 'UTF-8') ?>">
        
        <div class="mb-3">
            <h6>Student: <?= htmlspecialchars($student['name']) ?> - <?= htmlspecialchars($student['class_name']) ?> Class</h6>
            <small class="text-muted">Final Fee: Rs. <?= number_format($student['final_fee'], 2) ?></small>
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
            <input type="number" class="form-control" name="amount_paid" step="0.01" max="<?= $student['final_fee'] ?>" value="<?= $student['final_fee'] ?>" required>
            <small class="text-muted">Maximum: Rs. <?= number_format($student['final_fee'], 2) ?></small>
        </div>
        
        <div class="text-end">
            <button type="submit" class="btn btn-success">
                <i class="fas fa-save"></i> Record Payment
            </button>
        </div>
    </form>
    <?php
    exit;
}

// Get student details
$stmt = $conn->prepare("SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.id = ?");
$stmt->bind_param('i', $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    header('Location: students.php');
    exit;
}


// Get payment history
$stmt = $conn->prepare("SELECT * FROM fee_payments WHERE student_id = ? ORDER BY month_year DESC");
$stmt->bind_param('i', $student_id);
$stmt->execute();
$payment_history = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Payment - Academy Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,.08); }
    </style>
</head>
<body style="background-color: #f8f9fa;">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-graduation-cap"></i> Academy Management
            </a>
            <div class="navbar-nav ms-auto">
                <?php if (isAdmin()): ?>
                    <a class="nav-link" href="teachers.php"><i class="fas fa-chalkboard-teacher"></i> Teachers</a>
                    <a class="nav-link" href="students.php"><i class="fas fa-user-graduate"></i> Students</a>
                    <a class="nav-link" href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a>
                    <a class="nav-link" href="expenses.php"><i class="fas fa-money-bill"></i> Expenses</a>
                <?php endif; ?>
                <a class="nav-link" href="attendance.php"><i class="fas fa-calendar-check"></i> Attendance</a>
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="fas fa-user"></i> <?= htmlspecialchars(getCurrentUser()['name']) ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-edit"></i> Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Fee Payment</h2>
                    <a href="students.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Students
                    </a>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= $success ?>
                        <div class="mt-2">
                            <a href="fee_receipt.php?student_id=<?= htmlspecialchars($student_id, ENT_QUOTES, 'UTF-8') ?>&month=<?= htmlspecialchars($_POST['month_year'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-primary" target="_blank">
                                <i class="fas fa-print"></i> Print Receipt
                            </a>
                            <button class="btn btn-sm btn-success" onclick="shareWhatsApp()">
                                <i class="fab fa-whatsapp"></i> Share on WhatsApp
                            </button>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Student Info -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Student Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <strong>Name:</strong> <?= htmlspecialchars($student['name']) ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Father Name:</strong> <?= htmlspecialchars($student['father_name']) ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Class:</strong> <?= htmlspecialchars($student['class_name']) ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Final Fee:</strong> Rs. <?= number_format($student['final_fee'], 2) ?>
                                <?php if ($student['discount_percentage'] > 0): ?>
                                    <small class="text-success">(<?= $student['discount_percentage'] ?>% discount)</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Payment Form -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Record Payment</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="pay_fee">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Month</label>
                                        <input type="month" class="form-control" name="month_year" value="<?= date('Y-m') ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Amount Paid</label>
                                        <input type="number" class="form-control" name="amount_paid" step="0.01" max="<?= $student['final_fee'] ?>" required>
                                        <small class="text-muted">Maximum: Rs. <?= number_format($student['final_fee'], 2) ?></small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Payment Date</label>
                                        <input type="date" class="form-control" name="payment_date" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Record Payment
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Payment History -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Payment History</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($payment_history->num_rows > 0): ?>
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
                                                <?php while ($payment = $payment_history->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><?= date('M Y', strtotime($payment['month_year'] . '-01')) ?></td>
                                                        <td>Rs. <?= number_format($payment['amount_paid'], 2) ?></td>
                                                        <td><?= date('d-m-Y', strtotime($payment['payment_date'])) ?></td>
                                                        <td>
                                                            <?php
                                                            $badge_class = $payment['status'] === 'paid' ? 'success' : ($payment['status'] === 'partial' ? 'warning' : 'danger');
                                                            ?>
                                                            <span class="badge bg-<?= $badge_class ?>"><?= ucfirst($payment['status']) ?></span>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info">
                                        No payment history found.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Outstanding Balance -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5>Outstanding Balance</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        // Calculate outstanding for last 6 months
                        $outstanding = [];
                        for ($i = 0; $i < 6; $i++) {
                            $month = date('Y-m', strtotime("-$i months"));
                            $stmt = $conn->prepare("SELECT amount_paid FROM fee_payments WHERE student_id = ? AND month_year = ?");
            $stmt->bind_param('is', $student_id, $month);
            $stmt->execute();
            $payment = $stmt->get_result()->fetch_assoc();
            $stmt->close();
                            $paid = $payment['amount_paid'] ?? 0;
                            $due = $student['final_fee'] - $paid;
                            
                            if ($due > 0) {
                                $outstanding[] = [
                                    'month' => date('F Y', strtotime($month . '-01')),
                                    'due' => $due,
                                    'paid' => $paid
                                ];
                            }
                        }
                        ?>
                        
                        <?php if (!empty($outstanding)): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Month</th>
                                            <th>Total Fee</th>
                                            <th>Paid</th>
                                            <th>Outstanding</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($outstanding as $item): ?>
                                            <tr>
                                                <td><?= $item['month'] ?></td>
                                                <td>Rs. <?= number_format($student['final_fee'], 2) ?></td>
                                                <td>Rs. <?= number_format($item['paid'], 2) ?></td>
                                                <td><strong class="text-danger">Rs. <?= number_format($item['due'], 2) ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-warning">
                                            <th>Total Outstanding</th>
                                            <th></th>
                                            <th></th>
                                            <th><strong>Rs. <?= number_format(array_sum(array_column($outstanding, 'due')), 2) ?></strong></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> No outstanding balance. All fees are up to date!
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function shareWhatsApp() {
            const studentName = <?= json_encode($student['name']) ?>;
            const monthYear = <?= json_encode($_POST['month_year'] ?? date('Y-m')) ?>;
            const amount = <?= json_encode($_POST['amount_paid'] ?? 0) ?>;
            const paymentDate = <?= json_encode($_POST['payment_date'] ?? date('Y-m-d')) ?>;
            
            const message = `Fee Receipt\n\nStudent: ${studentName}\nMonth: ${new Date(monthYear + '-01').toLocaleDateString('en-US', {month: 'long', year: 'numeric'})}\nAmount Paid: Rs. ${amount}\nPayment Date: ${new Date(paymentDate).toLocaleDateString()}\n\nThank you for your payment!`;
            
            const whatsappUrl = `https://wa.me/?text=${encodeURIComponent(message)}`;
            window.open(whatsappUrl, '_blank');
        }
    </script>
</body>
</html>