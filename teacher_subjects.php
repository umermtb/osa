<?php
require_once 'config.php';
requireAdmin();

$teacher_id = $_GET['id'] ?? 0;
$teacher = $conn->query("SELECT * FROM teachers WHERE id = $teacher_id")->fetch_assoc();

if (!$teacher) {
    header('Location: teachers.php');
    exit;
}

// Handle assignment
if ($_POST['action'] ?? '' === 'assign_subjects') {
    $assignments = $_POST['assignments'] ?? [];
    
    // Clear existing assignments
    $conn->query("DELETE FROM teacher_subjects WHERE teacher_id = $teacher_id");
    
    // Add new assignments
    foreach ($assignments as $assignment) {
        list($subject_id, $class_id) = explode('-', $assignment);
        $conn->query("INSERT INTO teacher_subjects (teacher_id, subject_id, class_id) VALUES ($teacher_id, $subject_id, $class_id)");
    }
    
    $success = "Subjects assigned successfully!";
}

// Get all subjects and classes
$subjects = $conn->query("SELECT * FROM subjects ORDER BY subject_name");
$classes = $conn->query("SELECT * FROM classes ORDER BY class_name");

// Get current assignments
$current_assignments = [];
$assignments_query = $conn->query("SELECT subject_id, class_id FROM teacher_subjects WHERE teacher_id = $teacher_id");
while ($row = $assignments_query->fetch_assoc()) {
    $current_assignments[] = $row['subject_id'] . '-' . $row['class_id'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Subjects - Academy Management</title>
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
                <a class="nav-link" href="teachers.php">Teachers</a>
                <a class="nav-link" href="students.php">Students</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Assign Subjects to <?= htmlspecialchars($teacher['name']) ?></h2>
                    <a href="teachers.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= $success ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="assign_subjects">
                            
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Subject</th>
                                            <?php while ($class = $classes->fetch_assoc()): ?>
                                                <th class="text-center"><?= $class['class_name'] ?></th>
                                            <?php endwhile; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($subject = $subjects->fetch_assoc()): ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($subject['subject_name']) ?></strong></td>
                                                <?php 
                                                $classes->data_seek(0);
                                                while ($class = $classes->fetch_assoc()): 
                                                    $assignment_key = $subject['id'] . '-' . $class['id'];
                                                    $is_assigned = in_array($assignment_key, $current_assignments);
                                                ?>
                                                    <td class="text-center">
                                                        <input type="checkbox" 
                                                               class="form-check-input" 
                                                               name="assignments[]" 
                                                               value="<?= $assignment_key ?>"
                                                               <?= $is_assigned ? 'checked' : '' ?>>
                                                    </td>
                                                <?php endwhile; ?>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="text-end mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Assignments
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>