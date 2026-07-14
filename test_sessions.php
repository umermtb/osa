<?php
require_once 'config.php';
requireAdmin();

// Handle form submissions
if ($_POST) {
    if (isset($_POST['add_session'])) {
        $session_name = $_POST['session_name'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        
        $stmt = $conn->prepare("INSERT INTO test_sessions (session_name, start_date, end_date) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $session_name, $start_date, $end_date);
        
        if ($stmt->execute()) {
            $success = "Test session created successfully!";
        } else {
            $error = "Error creating test session.";
        }
    }
    
    if (isset($_POST['toggle_status'])) {
        $session_id = $_POST['session_id'];
        $new_status = $_POST['current_status'] === 'active' ? 'inactive' : 'active';
        
        $stmt = $conn->prepare("UPDATE test_sessions SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $session_id);
        $stmt->execute();
        
        $success = "Session status updated!";
    }
}

// Get all test sessions
$sessions = $conn->query("SELECT * FROM test_sessions ORDER BY created_at DESC");

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-clipboard-list"></i> Test Sessions Management</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSessionModal">
        <i class="fas fa-plus"></i> Add Test Session
    </button>
</div>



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
                        <th>Session Name</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Students</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($session = $sessions->fetch_assoc()): ?>
                        <?php
                        // Get student count
                        $student_count = $conn->query("SELECT COUNT(*) as count FROM test_session_students WHERE test_session_id = {$session['id']}")->fetch_assoc()['count'];
                        ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($session['session_name']) ?></div>
                                <small class="text-muted">Created: <?= date('M d, Y', strtotime($session['created_at'])) ?></small>
                            </td>
                            <td><?= date('M d, Y', strtotime($session['start_date'])) ?></td>
                            <td><?= date('M d, Y', strtotime($session['end_date'])) ?></td>
                            <td>
                                <span class="badge bg-info"><?= $student_count ?> Students</span>
                            </td>
                            <td>
                                <span class="badge bg-<?= $session['status'] === 'active' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($session['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="test_session_students.php?session_id=<?= $session['id'] ?>" class="btn btn-outline-primary">
                                        <i class="fas fa-users"></i> Students
                                    </a>
                                    <a href="test_session_reports.php?session_id=<?= $session['id'] ?>" class="btn btn-outline-info">
                                        <i class="fas fa-chart-line"></i> Reports
                                    </a>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="session_id" value="<?= $session['id'] ?>">
                                        <input type="hidden" name="current_status" value="<?= $session['status'] ?>">
                                        <button type="submit" name="toggle_status" class="btn btn-outline-<?= $session['status'] === 'active' ? 'warning' : 'success' ?>">
                                            <i class="fas fa-<?= $session['status'] === 'active' ? 'pause' : 'play' ?>"></i>
                                            <?= $session['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Session Modal -->
<div class="modal fade" id="addSessionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Test Session</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Session Name</label>
                        <input type="text" class="form-control" name="session_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Start Date</label>
                        <input type="date" class="form-control" name="start_date" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">End Date</label>
                        <input type="date" class="form-control" name="end_date" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_session" class="btn btn-primary">Create Session</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>