<?php
require_once 'config.php';
requireLogin();

// Handle delete student
if ($_POST['action'] ?? '' === 'delete_student') {
    $student_id = (int)$_POST['student_id'];
    
    $stmt = $conn->prepare("SELECT name FROM students WHERE id = ?");
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($student) {
        try {
            // Delete all related student records
            $tables_to_delete = [
                'attendance' => 'student_id',
                'fee_payments' => 'student_id',
                'student_subjects' => 'student_id',
                'monthly_student_status' => 'student_id',
                'class_test_marks' => 'student_id',
                'quiz_attempts' => 'student_id'
            ];
            
            foreach ($tables_to_delete as $table => $column) {
                // Check if table exists
                $check = $conn->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$table'");
                if ($check && $check->num_rows > 0) {
                    $stmt = $conn->prepare("DELETE FROM $table WHERE $column = ?");
                    $stmt->bind_param('i', $student_id);
                    $stmt->execute();
                    $stmt->close();
                }
            }
            
            // Delete student record
            $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
            $stmt->bind_param('i', $student_id);
            $stmt->execute();
            $stmt->close();
            
            header('Location: fee_management.php?success=Student ' . urlencode($student['name']) . ' and all related records deleted successfully');
            exit;
        } catch (Exception $e) {
            header('Location: fee_management.php?error=Error deleting student: ' . urlencode($e->getMessage()));
            exit;
        }
    } else {
        header('Location: fee_management.php?error=Student not found');
        exit;
    }
}

// Handle fee payment
if ($_POST['action'] ?? '' === 'pay_fee') {
    $student_id = (int)$_POST['student_id'];
    $month_year = $_POST['month_year'];
    $amount_paid = (float)$_POST['amount_paid'];
    $payment_date = $_POST['payment_date'];
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $current_session = getCurrentSession();
    
    // Validate inputs
    if (!preg_match('/^\d{4}-\d{2}$/', $month_year) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $payment_date)) {
        header('Location: fee_management.php?error=invalid_date');
        exit;
    }
    
    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$student) {
        header('Location: fee_management.php?error=student_not_found');
        exit;
    }
    
    $status = $amount_paid >= $student['final_fee'] ? 'paid' : 'partial';
    
    // Check if payment exists
    $stmt = $conn->prepare("SELECT id FROM fee_payments WHERE student_id = ? AND month_year = ? AND session = ?");
    $stmt->bind_param('iss', $student_id, $month_year, $current_session);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($existing) {
        $stmt = $conn->prepare("UPDATE fee_payments SET amount_paid = ?, payment_date = ?, status = ?, payment_method = ? WHERE id = ?");
        $stmt->bind_param('dsssi', $amount_paid, $payment_date, $status, $payment_method, $existing['id']);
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
    
    if (function_exists('updateMonthlyStatus')) {
        updateMonthlyStatus($student_id, $month_year);
    }
    
    header('Location: fee_receipt.php?payment_id=' . $payment_id);
    exit;
}

// Get current month
$current_month = date('Y-m');
$selected_month = $_GET['month'] ?? $current_month;

// Get students with fee status
$stmt = $conn->prepare("
    SELECT s.*, c.class_name,
           COALESCE(fp.amount_paid, 0) as paid_amount,
           fp.status as payment_status,
           fp.payment_date,
           (s.final_fee - COALESCE(fp.amount_paid, 0)) as outstanding
    FROM students s 
    LEFT JOIN classes c ON s.class_id = c.id 
    LEFT JOIN fee_payments fp ON s.id = fp.student_id AND fp.month_year = ?
    WHERE s.status = 'active' AND (fp.status IS NULL OR fp.status != 'paid')
    ORDER BY 
        CASE WHEN fp.status IS NULL THEN 0 
             WHEN fp.status = 'partial' THEN 1 
             WHEN fp.status = 'paid' THEN 2 END,
        s.name
");
$stmt->bind_param('s', $selected_month);
$stmt->execute();
$students = $stmt->get_result();
$stmt->close();
?>

<?php
ob_start();
?>
<style>
    .fee-card { transition: transform 0.2s; cursor: pointer; }
    .fee-card:hover { transform: translateY(-2px); }
    .pending-card { border-left: 4px solid #dc3545; }
    .partial-card { border-left: 4px solid #ffc107; }
    .paid-card { border-left: 4px solid #28a745; }
    .quick-amount { cursor: pointer; }
    .quick-amount:hover { background-color: #e9ecef; }
    .nav-pills .nav-link { color: #495057; background-color: #f8f9fa; border: 1px solid #dee2e6; margin-right: 5px; padding: 0.375rem 0.5rem; font-size: 0.875rem; }
    .nav-pills .nav-link.active { background-color: #0d6efd; color: white; border-color: #0d6efd; }
    .nav-pills .nav-link:hover { background-color: #e9ecef; color: #495057; }
    .search-no-results { text-align: center; padding: 40px 20px; color: #6c757d; }
    .search-no-results i { font-size: 48px; margin-bottom: 10px; opacity: 0.5; }
    @media (max-width: 768px) {
        .nav-pills .nav-link { padding: 0.25rem 0.4rem; font-size: 0.75rem; margin-right: 3px; }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-money-bill-wave"></i> Fee Management</h2>
                    <div class="d-flex gap-2">
                        <div class="flex-grow-1" style="max-width: 300px;">
                            <input type="text" class="form-control" id="searchInput" placeholder="Search student name..." onkeyup="searchStudents()">
                        </div>
                        <input type="month" class="form-control" value="<?= $selected_month ?>" onchange="location.href='?month='+this.value" style="max-width: 150px;">
                    </div>
                </div>

                <?php if (isset($success)): ?>
                    <div id="successAlert" class="alert alert-success alert-dismissible fade show">
                        <?= $success ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>



                <!-- Class Tabs -->
                <ul class="nav nav-pills mb-4" id="classTabs" role="tablist">
                    <?php
                    // Get pending counts for each class
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM students s LEFT JOIN fee_payments fp ON s.id = fp.student_id AND fp.month_year = ? WHERE s.status = 'active' AND (fp.status IS NULL OR fp.status != 'paid')");
    $stmt->bind_param('s', $selected_month);
    $stmt->execute();
    $all_pending = $stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();
                    ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="all-tab" data-bs-toggle="tab" data-bs-target="#all" type="button" role="tab">
                            All Classes <span class="badge bg-danger ms-1"><?= $all_pending ?></span>
                        </button>
                    </li>
                    <?php
                    $classes_tabs = $conn->query("SELECT * FROM classes ORDER BY class_name");
                    while ($class_tab = $classes_tabs->fetch_assoc()):
                        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM students s LEFT JOIN fee_payments fp ON s.id = fp.student_id AND fp.month_year = ? WHERE s.status = 'active' AND s.class_id = ? AND (fp.status IS NULL OR fp.status != 'paid')");
                        $stmt->bind_param('si', $selected_month, $class_tab['id']);
                        $stmt->execute();
                        $class_pending = $stmt->get_result()->fetch_assoc()['count'];
                        $stmt->close();
                    ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="class<?= $class_tab['id'] ?>-tab" data-bs-toggle="tab" data-bs-target="#class<?= $class_tab['id'] ?>" type="button" role="tab">
                                <?= $class_tab['class_name'] ?> Class <span class="badge bg-danger ms-1"><?= $class_pending ?></span>
                            </button>
                        </li>
                    <?php endwhile; ?>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="classTabContent">
                    <!-- All Classes Tab -->
                    <div class="tab-pane fade show active" id="all" role="tabpanel">
                        <div class="row">
                            <?php $students->data_seek(0); while ($student = $students->fetch_assoc()): ?>
                                <?php
                                $card_class = 'pending-card';
                                $status_badge = 'danger';
                                $status_text = 'Pending';
                                $status_icon = 'clock';
                                
                                if ($student['payment_status'] === 'paid') {
                                    $card_class = 'paid-card';
                                    $status_badge = 'success';
                                    $status_text = 'Paid';
                                    $status_icon = 'check-circle';
                                } elseif ($student['payment_status'] === 'partial') {
                                    $card_class = 'partial-card';
                                    $status_badge = 'warning';
                                    $status_text = 'Partial';
                                    $status_icon = 'exclamation-triangle';
                                }
                                ?>
                                
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="card fee-card <?= $card_class ?>" onclick="openPaymentModal(<?= $student['id'] ?>, '<?= addslashes($student['name']) ?>', <?= $student['final_fee'] ?>, <?= $student['outstanding'] ?>)" style="cursor:pointer; background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%); box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div>
                                                    <h6 class="mb-1"><?= htmlspecialchars($student['name']) ?></h6>
                                                    <small class="text-muted"><?= htmlspecialchars($student['father_name']) ?></small>
                                                    <br><small class="text-muted"><?= $student['class_name'] ?> Class</small>
                                                </div>
                                                <div class="d-flex gap-2">
                                                    <span class="badge bg-<?= $status_badge ?>">
                                                        <i class="fas fa-<?= $status_icon ?>"></i> <?= $status_text ?>
                                                    </span>
                                                    <button class="btn btn-sm btn-outline-danger" onclick="event.stopPropagation(); openDeleteModal(<?= $student['id'] ?>, '<?= addslashes($student['name']) ?>')" title="Delete Student">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            
                                            <div class="row text-center">
                                                <div class="col-4">
                                                    <small class="text-muted">Total Fee</small>
                                                    <div class="fw-bold">Rs. <?= number_format($student['final_fee'], 0) ?></div>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted">Paid</small>
                                                    <div class="fw-bold text-success">Rs. <?= number_format($student['paid_amount'], 0) ?></div>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted">Outstanding</small>
                                                    <div class="fw-bold text-danger">Rs. <?= number_format($student['outstanding'], 0) ?></div>
                                                </div>
                                            </div>
                                            
                                            <?php if ($student['payment_date']): ?>
                                                <div class="mt-2">
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar"></i> Last Payment: <?= date('d M Y', strtotime($student['payment_date'])) ?>
                                                    </small>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>

                    <!-- Individual Class Tabs -->
                    <?php
                    $classes_content = $conn->query("SELECT * FROM classes ORDER BY class_name");
                    while ($class_content = $classes_content->fetch_assoc()):
                    ?>
                        <div class="tab-pane fade" id="class<?= $class_content['id'] ?>" role="tabpanel">
                            <div class="row">
                                <?php
                                $stmt = $conn->prepare("
                                    SELECT s.*, c.class_name,
                                           COALESCE(fp.amount_paid, 0) as paid_amount,
                                           fp.status as payment_status,
                                           fp.payment_date,
                                           (s.final_fee - COALESCE(fp.amount_paid, 0)) as outstanding
                                    FROM students s 
                                    LEFT JOIN classes c ON s.class_id = c.id 
                                    LEFT JOIN fee_payments fp ON s.id = fp.student_id AND fp.month_year = ?
                                    WHERE s.status = 'active' AND s.class_id = ? AND (fp.status IS NULL OR fp.status != 'paid')
                                    ORDER BY s.name
                                ");
                                $stmt->bind_param('si', $selected_month, $class_content['id']);
                                $stmt->execute();
                                $class_students = $stmt->get_result();
                                $stmt->close();
                                while ($student = $class_students->fetch_assoc()):
                                    $card_class = 'pending-card';
                                    $status_badge = 'danger';
                                    $status_text = 'Pending';
                                    $status_icon = 'clock';
                                    
                                    if ($student['payment_status'] === 'paid') {
                                        $card_class = 'paid-card';
                                        $status_badge = 'success';
                                        $status_text = 'Paid';
                                        $status_icon = 'check-circle';
                                    } elseif ($student['payment_status'] === 'partial') {
                                        $card_class = 'partial-card';
                                        $status_badge = 'warning';
                                        $status_text = 'Partial';
                                        $status_icon = 'exclamation-triangle';
                                    }
                                ?>
                                    <div class="col-lg-4 col-md-6 mb-4">
                                        <div class="card fee-card <?= $card_class ?>" onclick="openPaymentModal(<?= $student['id'] ?>, '<?= addslashes($student['name']) ?>', <?= $student['final_fee'] ?>, <?= $student['outstanding'] ?>)" style="background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%); box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-3">
                                                    <div>
                                                        <h6 class="mb-1"><?= htmlspecialchars($student['name']) ?></h6>
                                                        <small class="text-muted"><?= htmlspecialchars($student['father_name']) ?></small>
                                                        <br><small class="text-muted"><?= $student['class_name'] ?> Class</small>
                                                    </div>
                                                    <div class="d-flex gap-2">
                                                        <span class="badge bg-<?= $status_badge ?>">
                                                            <i class="fas fa-<?= $status_icon ?>"></i> <?= $status_text ?>
                                                        </span>
                                                        <button class="btn btn-sm btn-outline-danger" onclick="event.stopPropagation(); openDeleteModal(<?= $student['id'] ?>, '<?= addslashes($student['name']) ?>')" title="Delete Student">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                                
                                                <div class="row text-center">
                                                    <div class="col-4">
                                                        <small class="text-muted">Total Fee</small>
                                                        <div class="fw-bold">Rs. <?= number_format($student['final_fee'], 0) ?></div>
                                                    </div>
                                                    <div class="col-4">
                                                        <small class="text-muted">Paid</small>
                                                        <div class="fw-bold text-success">Rs. <?= number_format($student['paid_amount'], 0) ?></div>
                                                    </div>
                                                    <div class="col-4">
                                                        <small class="text-muted">Outstanding</small>
                                                        <div class="fw-bold text-danger">Rs. <?= number_format($student['outstanding'], 0) ?></div>
                                                    </div>
                                                </div>
                                                
                                                <?php if ($student['payment_date']): ?>
                                                    <div class="mt-2">
                                                        <small class="text-muted">
                                                            <i class="fas fa-calendar"></i> Last Payment: <?= date('d M Y', strtotime($student['payment_date'])) ?>
                                                        </small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

    <!-- Payment Modal -->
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
                                    <input type="month" class="form-control" name="month_year" value="<?= $selected_month ?>" required>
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
                            
                            <!-- Quick Amount Buttons -->
                            <div class="mt-2">
                                <small class="text-muted">Quick amounts:</small><br>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-secondary quick-amount" onclick="setAmount('half')">Half</button>
                                    <button type="button" class="btn btn-outline-success quick-amount" onclick="setAmount('full')">Full Amount</button>
                                    <button type="button" class="btn btn-outline-primary quick-amount" onclick="setAmount('1000')">Rs. 1000</button>
                                    <button type="button" class="btn btn-outline-primary quick-amount" onclick="setAmount('2000')">Rs. 2000</button>
                                    <button type="button" class="btn btn-outline-primary quick-amount" onclick="setAmount('5000')">Rs. 5000</button>
                                </div>
                            </div>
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

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="fee_management.php">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title">
                            <i class="fas fa-trash-alt"></i> Delete Student
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete_student">
                        <input type="hidden" name="student_id" id="delete_student_id">
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i> <strong>Warning!</strong>
                            <p class="mb-0">This action cannot be undone. All student records will be permanently deleted.</p>
                        </div>
                        
                        <p>Are you sure you want to delete <strong id="delete_student_name"></strong>?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Yes, Delete
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php
$scripts = '
<script>
    let currentOutstanding = 0;
    let currentTotalFee = 0;
    
    function openPaymentModal(studentId, studentName, totalFee, outstanding) {
        document.getElementById("modal_student_id").value = studentId;
        document.getElementById("modal_student_name").textContent = studentName;
        document.getElementById("modal_outstanding").textContent = outstanding.toLocaleString();
        document.getElementById("modal_amount").value = outstanding;
        
        currentOutstanding = outstanding;
        currentTotalFee = totalFee;
        
        document.getElementById("paymentModal").style.display = "block";
        document.getElementById("paymentModal").classList.add("show");
        document.body.style.overflow = "hidden";
    }
    
    function openDeleteModal(studentId, studentName) {
        document.getElementById("delete_student_id").value = studentId;
        document.getElementById("delete_student_name").textContent = studentName;
        
        document.getElementById("deleteModal").style.display = "block";
        document.getElementById("deleteModal").classList.add("show");
        document.body.style.overflow = "hidden";
    }
    
    document.querySelectorAll("[data-bs-dismiss=\"modal\"]").forEach(btn => {
        btn.onclick = function() {
            this.closest(".modal").style.display = "none";
            this.closest(".modal").classList.remove("show");
            document.body.style.overflow = "auto";
        };
    });
    
    function setAmount(type) {
        const amountInput = document.getElementById("modal_amount");
        
        switch(type) {
            case "half":
                amountInput.value = Math.round(currentOutstanding / 2);
                break;
            case "full":
                amountInput.value = currentOutstanding;
                break;
            default:
                amountInput.value = type;
        }
    }
    
    function searchStudents() {
        const searchInput = document.getElementById("searchInput").value.toLowerCase().trim();
        const allCardContainers = document.querySelectorAll(".col-lg-4.col-md-6.mb-4");
        
        if (searchInput === "") {
            // Reset all
            allCardContainers.forEach(container => container.style.display = "");
            // Remove all no-results messages
            document.querySelectorAll(".search-no-results").forEach(el => el.remove());
            return;
        }
        
        // Filter each card and hide/show its container
        allCardContainers.forEach(container => {
            const card = container.querySelector(".fee-card");
            if (card) {
                const nameElement = card.querySelector("h6");
                const fatherElement = card.querySelector("small.text-muted");
                
                if (nameElement && fatherElement) {
                    const studentName = nameElement.textContent.toLowerCase();
                    const fatherName = fatherElement.textContent.toLowerCase();
                    
                    const matches = studentName.includes(searchInput) || fatherName.includes(searchInput);
                    
                    if (matches) {
                        container.style.display = "";
                    } else {
                        container.style.display = "none";
                    }
                }
            }
        });
        
        // Handle no results message - only show once per tab
        const tabContents = document.querySelectorAll(".tab-pane .row");
        tabContents.forEach(tabContent => {
            // Remove existing no results message first
            const existingNoResults = tabContent.querySelector(".search-no-results");
            if (existingNoResults) {
                existingNoResults.remove();
            }
            
            // Count visible cards
            const allCards = tabContent.querySelectorAll(".fee-card");
            let visibleCount = 0;
            allCards.forEach(card => {
                const container = card.closest(".col-lg-4.col-md-6.mb-4");
                if (container && container.style.display !== "none") {
                    visibleCount++;
                }
            });
            
            // Add no results message only if no visible cards and search is active
          
        });
    }

    // Auto-dismiss success alert after 3 seconds
    setTimeout(() => {
        const alert = document.getElementById("successAlert");
        if (alert) {
            alert.remove();
        }
    }, 3000);
</script>';

$content = ob_get_clean();
$page_title = 'Fee Management';
require_once 'layout.php';
?>