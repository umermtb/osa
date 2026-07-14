<?php
require_once 'config.php';
requireLogin();
requireAdmin();
$page_title = 'Expenses Management';

// Get month filter early
$month_filter = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month_filter)) {
    $month_filter = date('Y-m');
}



// Get filters
$category_filter = (int)($_GET['category'] ?? 0);

// Get expenses with prepared statement
if ($category_filter > 0) {
    $stmt = $conn->prepare("
        SELECT e.*, ec.category_name, t.name as added_by_name
        FROM expenses e
        LEFT JOIN expense_categories ec ON e.category_id = ec.id
        LEFT JOIN teachers t ON e.added_by = t.id
        WHERE DATE_FORMAT(e.expense_date, '%Y-%m') = ? AND e.category_id = ?
        ORDER BY e.expense_date DESC, e.created_at DESC
    ");
    $stmt->bind_param('si', $month_filter, $category_filter);
} else {
    $stmt = $conn->prepare("
        SELECT e.*, ec.category_name, t.name as added_by_name
        FROM expenses e
        LEFT JOIN expense_categories ec ON e.category_id = ec.id
        LEFT JOIN teachers t ON e.added_by = t.id
        WHERE DATE_FORMAT(e.expense_date, '%Y-%m') = ?
        ORDER BY e.expense_date DESC, e.created_at DESC
    ");
    $stmt->bind_param('s', $month_filter);
}
$stmt->execute();
$expenses = $stmt->get_result();
$stmt->close();

// Get categories
$categories = $conn->query("SELECT * FROM expense_categories ORDER BY category_name");

// Get monthly summary
$stmt = $conn->prepare("
    SELECT
        ec.category_name,
        SUM(e.amount) as total_amount,
        COUNT(e.id) as expense_count
    FROM expenses e
    LEFT JOIN expense_categories ec ON e.category_id = ec.id
    WHERE DATE_FORMAT(e.expense_date, '%Y-%m') = ?
    GROUP BY e.category_id, ec.category_name
    ORDER BY total_amount DESC
");
$stmt->bind_param('s', $month_filter);
$stmt->execute();
$monthly_summary = $stmt->get_result();
$stmt->close();

$stmt = $conn->prepare("
    SELECT SUM(amount) as total
    FROM expenses
    WHERE DATE_FORMAT(expense_date, '%Y-%m') = ?
");
$stmt->bind_param('s', $month_filter);
$stmt->execute();
$total_expenses = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();

ob_start();
?>
<style>
    .card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,.08); }
    .expense-card { border-left: 4px solid #dc3545; }
    .expense-card:hover { transform: translateY(-2px); transition: transform 0.2s; }
</style>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-money-bill"></i> Expense Management</h2>
    <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
        <i class="fas fa-plus"></i> Add Expense
    </button>
</div>
<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php if ($_GET['success'] == 'added'): ?>
            Expense added successfully!
        <?php elseif ($_GET['success'] == 'updated'): ?>
            Expense updated successfully!
        <?php elseif ($_GET['success'] == 'deleted'): ?>
            Expense deleted successfully!
        <?php endif; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (isset($error) || isset($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= htmlspecialchars($error ?? ($_GET['error'] == 'delete_failed' ? 'Failed to delete expense!' : 'Unknown error'), ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card text-white" style="background: linear-gradient(135deg, #dc3545, #c82333);">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-uppercase">Total Expenses</h6>
                        <h3>Rs. <?= number_format($total_expenses, 2) ?></h3>
                        <small><?= date('F Y', strtotime($month_filter . '-01')) ?></small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-money-bill-wave fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white" style="background: linear-gradient(135deg, #ffc107, #e0a800);">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-uppercase">Categories</h6>
                        <h3><?= $monthly_summary->num_rows ?></h3>
                        <small>Active categories</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-tags fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white" style="background: linear-gradient(135deg, #17a2b8, #138496);">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-uppercase">Transactions</h6>
                        <h3><?= $expenses->num_rows ?></h3>
                        <small>This month</small>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-receipt fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <!-- Filters -->
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Month</label>
                        <input type="month" class="form-control" name="month" value="<?= htmlspecialchars($month_filter, ENT_QUOTES, 'UTF-8') ?>" onchange="this.form.submit()">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Category</label>
                        <select class="form-select" name="category" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <?php
                            $categories_filter = $conn->query("SELECT * FROM expense_categories ORDER BY category_name");
                            while ($cat = $categories_filter->fetch_assoc()):
                            ?>
                                <option value="<?= $cat['id'] ?>" <?= $category_filter == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>
        <!-- Expenses List -->
        <div class="card">
            <div class="card-header">
                <h5>Expense Records</h5>
            </div>
            <div class="card-body">
                <?php if ($expenses->num_rows > 0): ?>
                    <?php while ($expense = $expenses->fetch_assoc()): ?>
                        <div class="card expense-card mb-3">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <h6 class="mb-1"><?= htmlspecialchars($expense['title'], ENT_QUOTES, 'UTF-8') ?></h6>
                                        <p class="text-muted mb-1"><?= htmlspecialchars($expense['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                                        <small class="text-muted">
                                            <i class="fas fa-tag"></i> <?= htmlspecialchars($expense['category_name'], ENT_QUOTES, 'UTF-8') ?> |
                                            <i class="fas fa-calendar"></i> <?= date('d M Y', strtotime($expense['expense_date'])) ?> |
                                            <i class="fas fa-user"></i> <?= htmlspecialchars($expense['added_by_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </small>
                                    </div>
                                    <div class="col-md-2">
                                        <?php if ($expense['apply_to_school']): ?>
                                            <span class="badge bg-primary mb-1">School</span><br>
                                        <?php endif; ?>
                                        <?php if ($expense['apply_to_college']): ?>
                                            <span class="badge bg-success mb-1">College</span><br>
                                        <?php endif; ?>
                                        <?php if ($expense['apply_to_test_sessions']): ?>
                                            <span class="badge bg-warning">Test Sessions</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-3 text-end">
                                        <h5 class="text-danger mb-1">Rs. <?= number_format($expense['amount'], 2) ?></h5>
                                        <button class="btn btn-sm btn-outline-primary me-1" onclick="editExpense(<?= $expense['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteExpense(<?= $expense['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No expenses found for the selected criteria.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <!-- Category Summary -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5>Category Summary</h5>
            </div>
            <div class="card-body">
                <?php if ($monthly_summary->num_rows > 0): ?>
                    <?php while ($summary = $monthly_summary->fetch_assoc()): ?>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <div class="fw-bold"><?= htmlspecialchars($summary['category_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <small class="text-muted"><?= $summary['expense_count'] ?> transactions</small>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-danger">Rs. <?= number_format($summary['total_amount'], 2) ?></div>
                                <small class="text-muted"><?= $total_expenses > 0 ? number_format(($summary['total_amount'] / $total_expenses) * 100, 1) : 0 ?>%</small>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted">No data available</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<!-- Add Expense Modal -->
<div class="modal fade" id="addExpenseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="expense_actions.php" onsubmit="return validateAddForm(this)">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Expense</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_expense">
                    <div class="mb-3">
                        <label class="form-label">Title *</label>
                        <input type="text" class="form-control" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category *</label>
                        <select class="form-select" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php $categories->data_seek(0); while ($cat = $categories->fetch_assoc()): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Amount *</label>
                                <input type="number" class="form-control" name="amount" step="0.01" min="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Date *</label>
                                <input type="date" class="form-control" name="expense_date" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Session</label>
                        <input type="text" class="form-control" name="session" value="2025-26" pattern="\d{4}-\d{2}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Apply To</label>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="apply_to_school" id="apply_to_school" value="1" checked>
                                    <label class="form-check-label" for="apply_to_school">
                                        School (9th & 10th)
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="apply_to_college" id="apply_to_college" value="1" checked>
                                    <label class="form-check-label" for="apply_to_college">
                                        College (11th & 12th)
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="apply_to_test_sessions" id="apply_to_test_sessions" value="1">
                                    <label class="form-check-label" for="apply_to_test_sessions">
                                        Test Sessions
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="mt-2" id="test_sessions_dropdown" style="display: none;">
                            <label class="form-label">Select Test Session</label>
                            <select class="form-select" name="test_session_id">
                                <option value="">Select Test Session</option>
                                <?php 
                                $test_sessions = $conn->query("SELECT * FROM test_sessions WHERE status = 'active' ORDER BY session_name");
                                while ($ts = $test_sessions->fetch_assoc()): 
                                ?>
                                    <option value="<?= $ts['id'] ?>"><?= htmlspecialchars($ts['session_name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Add Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Edit Expense Modal -->
<div class="modal fade" id="editExpenseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="editExpenseForm" action="expense_actions.php" onsubmit="return validateEditForm(this)">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Expense</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit_expense">
                    <input type="hidden" name="expense_id" id="edit_expense_id">
                    <div class="mb-3">
                        <label class="form-label">Title *</label>
                        <input type="text" class="form-control" name="title" id="edit_title" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category *</label>
                        <select class="form-select" name="category_id" id="edit_category_id" required>
                            <option value="">Select Category</option>
                            <?php $categories->data_seek(0); while ($cat = $categories->fetch_assoc()): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Amount *</label>
                                <input type="number" class="form-control" name="amount" id="edit_amount" step="0.01" min="0.01" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Date *</label>
                                <input type="date" class="form-control" name="expense_date" id="edit_expense_date" required>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Session</label>
                        <input type="text" class="form-control" name="session" id="edit_session" value="2025-26" pattern="\d{4}-\d{2}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Apply To</label>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="apply_to_school" id="edit_apply_to_school" value="1">
                                    <label class="form-check-label" for="edit_apply_to_school">
                                        School (9th & 10th)
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="apply_to_college" id="edit_apply_to_college" value="1">
                                    <label class="form-check-label" for="edit_apply_to_college">
                                        College (11th & 12th)
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="apply_to_test_sessions" id="edit_apply_to_test_sessions" value="1">
                                    <label class="form-check-label" for="edit_apply_to_test_sessions">
                                        Test Sessions
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="mt-2" id="edit_test_sessions_dropdown" style="display: none;">
                            <label class="form-label">Select Test Session</label>
                            <select class="form-select" name="test_session_id" id="edit_test_session_id">
                                <option value="">Select Test Session</option>
                                <?php 
                                $test_sessions_edit = $conn->query("SELECT * FROM test_sessions WHERE status = 'active' ORDER BY session_name");
                                while ($ts = $test_sessions_edit->fetch_assoc()): 
                                ?>
                                    <option value="<?= $ts['id'] ?>"><?= htmlspecialchars($ts['session_name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Show/hide test sessions dropdown
document.getElementById('apply_to_test_sessions').addEventListener('change', function() {
    const dropdown = document.getElementById('test_sessions_dropdown');
    dropdown.style.display = this.checked ? 'block' : 'none';
});

document.getElementById('edit_apply_to_test_sessions').addEventListener('change', function() {
    const dropdown = document.getElementById('edit_test_sessions_dropdown');
    dropdown.style.display = this.checked ? 'block' : 'none';
});

function validateAddForm(form) {
    const title = form.querySelector('input[name="title"]').value.trim();
    const category_id = form.querySelector('select[name="category_id"]').value;
    const amount = parseFloat(form.querySelector('input[name="amount"]').value);

    if (!title) {
        Swal.fire('Error', 'Title is required!', 'error');
        return false;
    }
    if (!category_id) {
        Swal.fire('Error', 'Please select a category!', 'error');
        return false;
    }
    if (isNaN(amount) || amount <= 0) {
        Swal.fire('Error', 'Please enter a valid amount greater than 0!', 'error');
        return false;
    }
    return true;
}

function validateEditForm(form) {
    const expense_id = form.querySelector('input[name="expense_id"]').value;
    const title = form.querySelector('input[name="title"]').value.trim();
    const category_id = form.querySelector('select[name="category_id"]').value;
    const amount = parseFloat(form.querySelector('input[name="amount"]').value);

    if (!expense_id) {
        Swal.fire('Error', 'Expense ID is missing! Please try again.', 'error');
        return false;
    }
    if (!title) {
        Swal.fire('Error', 'Title is required!', 'error');
        return false;
    }
    if (!category_id) {
        Swal.fire('Error', 'Please select a category!', 'error');
        return false;
    }
    if (isNaN(amount) || amount <= 0) {
        Swal.fire('Error', 'Please enter a valid amount greater than 0!', 'error');
        return false;
    }
    return true;
}

function editExpense(id) {
    console.log('Fetching expense with ID:', id);
    fetch(`api/get_expense.php?id=${id}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok: ' + response.statusText);
            }
            return response.json();
        })
        .then(data => {
            console.log('API response:', data);
            if (data.success && data.expense) {
                const expense = data.expense;
                document.getElementById('edit_expense_id').value = expense.id;
                document.getElementById('edit_title').value = expense.title;
                document.getElementById('edit_category_id').value = expense.category_id;
                document.getElementById('edit_amount').value = parseFloat(expense.amount).toFixed(2);
                document.getElementById('edit_expense_date').value = expense.expense_date;
                document.getElementById('edit_session').value = expense.session || '2025-26';
                document.getElementById('edit_description').value = expense.description || '';
                document.getElementById('edit_apply_to_school').checked = parseInt(expense.apply_to_school) === 1;
                document.getElementById('edit_apply_to_college').checked = parseInt(expense.apply_to_college) === 1;
                document.getElementById('edit_apply_to_test_sessions').checked = parseInt(expense.apply_to_test_sessions) === 1;
                document.getElementById('edit_test_session_id').value = expense.test_session_id || '';
                
                // Show/hide test sessions dropdown
                const editDropdown = document.getElementById('edit_test_sessions_dropdown');
                editDropdown.style.display = parseInt(expense.apply_to_test_sessions) === 1 ? 'block' : 'none';
                
                new bootstrap.Modal(document.getElementById('editExpenseModal')).show();
            } else {
                Swal.fire('Error', data.message || 'Error loading expense data', 'error');
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            Swal.fire('Error', 'Network error occurred: ' + error.message, 'error');
        });
}

function deleteExpense(id) {
    Swal.fire({
        title: 'Delete Expense?',
        text: 'This action cannot be undone!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Delete!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'expense_actions.php?action=delete&id=' + id;
        }
    });
}
</script>
<?php
$content = ob_get_clean();
require_once 'layout.php';
?>