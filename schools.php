<?php
require_once 'config.php';
requireAdmin();

// Debug POST data
if ($_POST) {
    error_log("POST Data: " . print_r($_POST, true));
}

if (isset($_POST['action'])) {
    if ($_POST['action'] === 'add_school') {
        $name = $_POST['name'];
        $type = $_POST['type'];
        $address = $_POST['address'];
        
        $stmt = $conn->prepare("INSERT INTO schools_colleges (name, type, address) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $type, $address);
        
        if ($stmt->execute()) {
            header('Location: schools.php?success=1');
            exit;
        }
    }
    
    if ($_POST['action'] === 'edit_school') {
        $id = $_POST['school_id'];
        $name = $_POST['name'];
        $type = $_POST['type'];
        $address = $_POST['address'];
        
        $stmt = $conn->prepare("UPDATE schools_colleges SET name = ?, type = ?, address = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $type, $address, $id);
        
        if ($stmt->execute()) {
            header('Location: schools.php?updated=1');
            exit;
        }
    }
}

$schools = $conn->query("SELECT * FROM schools_colleges ORDER BY name");
ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-school"></i> Schools & Colleges Management</h2>
    <button type="button" class="btn btn-primary" id="addSchoolBtn">
        <i class="fas fa-plus"></i> Add School/College
    </button>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">School/College added successfully!</div>
<?php endif; ?>

<?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success">School/College updated successfully!</div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Address</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($school = $schools->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm bg-<?= $school['type'] === 'school' ? 'primary' : 'success' ?> text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width:30px;height:30px;">
                                    <i class="fas fa-<?= $school['type'] === 'school' ? 'school' : 'university' ?>"></i>
                                </div>
                                <?= htmlspecialchars($school['name']) ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-<?= $school['type'] === 'school' ? 'primary' : 'success' ?>">
                                <?= ucfirst($school['type']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($school['address']) ?></td>
                        <td>
                            <button type="button" class="btn btn-outline-warning btn-sm" 
                                    onclick="editSchool(<?= $school['id'] ?>, '<?= addslashes($school['name']) ?>', '<?= $school['type'] ?>', '<?= addslashes($school['address']) ?>')">
                                <i class="fas fa-edit"></i>
                            </button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add School Modal -->
<div class="modal fade" id="addSchoolModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add School/College</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_school">
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type *</label>
                        <select class="form-select" name="type" required>
                            <option value="">Select Type</option>
                            <option value="school">School</option>
                            <option value="college">College</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" name="address" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit School Modal -->
<div class="modal fade" id="editSchoolModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="schools.php">
                <div class="modal-header">
                    <h5 class="modal-title">Edit School/College</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit_school">
                    <input type="hidden" name="school_id" id="edit_school_id">
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" class="form-control" name="name" id="edit_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type *</label>
                        <select class="form-select" name="type" id="edit_type" required>
                            <option value="school">School</option>
                            <option value="college">College</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea class="form-control" name="address" id="edit_address" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$scripts = '
<script>
function editSchool(id, name, type, address) {
    document.getElementById("edit_school_id").value = id;
    document.getElementById("edit_name").value = name;
    document.getElementById("edit_type").value = type;
    document.getElementById("edit_address").value = address;
    document.getElementById("editSchoolModal").style.display = "block";
    document.getElementById("editSchoolModal").classList.add("show");
    document.body.style.overflow = "hidden";
}

setTimeout(function() {
    document.getElementById("addSchoolBtn").onclick = function() {
        document.getElementById("addSchoolModal").style.display = "block";
        document.getElementById("addSchoolModal").classList.add("show");
        document.body.style.overflow = "hidden";
    };
    
    document.querySelectorAll("[data-bs-dismiss=\"modal\"]").forEach(btn => {
        btn.onclick = function() {
            this.closest(".modal").style.display = "none";
            this.closest(".modal").classList.remove("show");
            document.body.style.overflow = "auto";
        };
    });
}, 100);
</script>';

$content = ob_get_clean();
$page_title = 'Schools & Colleges';
require_once 'layout.php';
?>