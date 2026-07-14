<?php
require_once 'config.php';
requireAdmin();

// Handle form submissions
if ($_POST) {
    if (isset($_POST['add_teacher'])) {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $subject_ids = $_POST['subject_ids'] ?? [];
        
        // Insert teacher
        $stmt = $conn->prepare("INSERT INTO teachers (name, email, phone) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $email, $phone);
        
        if ($stmt->execute()) {
            $teacher_id = $conn->insert_id;
            
            // Insert teacher subjects
            foreach ($subject_ids as $subject_id) {
                $stmt2 = $conn->prepare("INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)");
                $stmt2->bind_param("ii", $teacher_id, $subject_id);
                $stmt2->execute();
            }
            
            $success = "Teacher added successfully!";
        } else {
            $error = "Error adding teacher.";
        }
    }
}

// Get all teachers with their subjects
$teachers = $conn->query("
    SELECT t.*, 
           GROUP_CONCAT(tss.subject_name SEPARATOR ', ') as subjects
    FROM teachers t 
    LEFT JOIN teacher_subjects ts ON t.id = ts.teacher_id
    LEFT JOIN test_session_subjects tss ON ts.subject_id = tss.id
    GROUP BY t.id
    ORDER BY t.name
");

// Get all subjects for dropdown
$subjects = $conn->query("SELECT * FROM test_session_subjects ORDER BY subject_name");

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-chalkboard-teacher"></i> Teachers Management</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
        <i class="fas fa-plus"></i> Add Teacher
    </button>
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
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Subject</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($teacher = $teachers->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($teacher['name']) ?></td>
                            <td><?= htmlspecialchars($teacher['email']) ?></td>
                            <td><?= htmlspecialchars($teacher['phone']) ?></td>
                            <td>
                                <?php if (!empty($teacher['subjects'])): ?>
                                    <?php foreach (explode(', ', $teacher['subjects']) as $subject): ?>
                                        <span class="badge bg-info me-1"><?= htmlspecialchars($subject) ?></span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="text-muted">No subjects assigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?= $teacher['status'] === 'active' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($teacher['status']) ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary">Edit</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Teacher Modal -->
<div class="modal fade" id="addTeacherModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Teacher</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" class="form-control" name="phone">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subjects (Select multiple)</label>
                        <select class="form-select" name="subject_ids[]" multiple required>
                            <?php 
                            $subjects->data_seek(0);
                            while ($subject = $subjects->fetch_assoc()): 
                            ?>
                                <option value="<?= $subject['id'] ?>"><?= $subject['subject_name'] ?></option>
                            <?php endwhile; ?>
                        </select>
                        <small class="text-muted">Hold Ctrl/Cmd to select multiple subjects</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_teacher" class="btn btn-primary">Add Teacher</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'layout.php';
?>