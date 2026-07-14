<?php
require_once 'config.php';
requireLogin();

$session_id = $_GET['session_id'] ?? 0;
if (!$session_id) {
    header('Location: test_sessions.php');
    exit;
}

$session = $conn->query("SELECT * FROM test_sessions WHERE id = $session_id")->fetch_assoc();

// Handle form submissions
if ($_POST) {
    if (isset($_POST['add_test'])) {
        $test_name = $_POST['test_name'];
        $subject_id = $_POST['subject_id'];
        $total_marks = $_POST['total_marks'];
        $test_date = $_POST['test_date'];
        
        $stmt = $conn->prepare("INSERT INTO test_session_tests (session_id, subject_id, test_name, total_marks, test_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iisis", $session_id, $subject_id, $test_name, $total_marks, $test_date);
        
        if ($stmt->execute()) {
            $success = "Test added successfully!";
        } else {
            $error = "Error adding test.";
        }
    }
}

// Get all tests for this session
$tests = $conn->query("
    SELECT tst.*, tss.subject_name 
    FROM test_session_tests tst
    JOIN test_session_subjects tss ON tst.subject_id = tss.id
    WHERE tst.session_id = $session_id
    ORDER BY tss.subject_name, tst.test_name
");

$subjects = $conn->query("SELECT * FROM test_session_subjects ORDER BY subject_name");

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2><i class="fas fa-cog"></i> Manage Tests</h2>
        <p class="text-muted mb-0"><?= htmlspecialchars($session['session_name']) ?></p>
    </div>
    <div>
        <a href="add_marks.php?session_id=<?= $session_id ?>" class="btn btn-outline-secondary me-2">
            <i class="fas fa-arrow-left"></i> Back to Marks
        </a>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTestModal">
            <i class="fas fa-plus"></i> Add Test
        </button>
    </div>
</div>

<?php if (isset($success)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= $success ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Test Name</th>
                        <th>Subject</th>
                        <th>Total Marks</th>
                        <th>Test Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($test = $tests->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($test['test_name']) ?></td>
                            <td><span class="badge bg-info"><?= htmlspecialchars($test['subject_name']) ?></span></td>
                            <td><?= $test['total_marks'] ?></td>
                            <td><?= date('M d, Y', strtotime($test['test_date'])) ?></td>
                            <td>
                                <a href="add_marks.php?session_id=<?= $session_id ?>&test_id=<?= $test['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i> Enter Marks
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Test Modal -->
<div class="modal fade" id="addTestModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Test</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="test_name" class="form-label">Test Name</label>
                        <input type="text" class="form-control" id="test_name" name="test_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="subject_id" class="form-label">Subject</label>
                        <select class="form-select" id="subject_id" name="subject_id" required>
                            <option value="">Select Subject</option>
                            <?php 
                            $subjects->data_seek(0);
                            while ($subject = $subjects->fetch_assoc()): 
                            ?>
                                <option value="<?= $subject['id'] ?>"><?= $subject['subject_name'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="total_marks" class="form-label">Total Marks</label>
                        <input type="number" class="form-control" id="total_marks" name="total_marks" min="1" max="1000" required>
                    </div>
                    <div class="mb-3">
                        <label for="test_date" class="form-label">Test Date</label>
                        <input type="date" class="form-control" id="test_date" name="test_date" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_test" class="btn btn-primary">Add Test</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>