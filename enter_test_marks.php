<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$test_id = $_GET['test_id'] ?? 0;
$teacher_id = $_SESSION['user_id'];

// Get test details
$test_query = $conn->prepare("SELECT ct.*, c.class_name, s.subject_name FROM class_tests ct 
                              JOIN classes c ON ct.class_id = c.id 
                              JOIN subjects s ON ct.subject_id = s.id 
                              WHERE ct.id = ? AND ct.teacher_id = ?");
$test_query->bind_param('ii', $test_id, $teacher_id);
$test_query->execute();
$test = $test_query->get_result()->fetch_assoc();

if (!$test) {
    header('Location: class_test_marks.php');
    exit;
}

$page_title = 'Enter Test Marks';
$current_page = 'class_test_marks.php';
$active_page = 'class_test_marks.php';
ob_start();
?>

<div class="container-fluid">
    <div class="page-header mb-4 d-none d-md-block">
          <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%); color: #333;">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-1"><i class="fas fa-clipboard-check me-2"></i>Enter Marks</h2>
                    <h6 class="mb-0"><?= htmlspecialchars($test['test_name']) ?></h6>
                    <small class="opacity-75">Enter student marks or leave blank for absent</small>
                </div>
                <div class="col-md-4 text-end">
                    <a href="class_test_marks.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Back to Tests
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="d-block d-md-none mb-3">
       
            <div class="card-body p-3 text-center">
                <a href="class_test_marks.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>
      
    </div>
    
    <div class="card mb-3">
        <div class="card-body">
            <!-- Desktop Layout -->
            <div class="row d-none d-md-flex">
                <div class="col-md-3">
                    <strong>Class:</strong> <?= $test['class_name'] ?>
                </div>
                <div class="col-md-3">
                    <strong>Subject:</strong> <?= $test['subject_name'] ?>
                </div>
                <div class="col-md-3">
                    <strong>Total Marks:</strong> <?= $test['total_marks'] ?>
                </div>
                <div class="col-md-3">
                    <strong>Date:</strong> <?= date('d-m-Y', strtotime($test['test_date'])) ?>
                </div>
            </div>
            
            <!-- Mobile Layout -->
            <div class="d-md-none">
                <div class="row mb-2">
                    <div class="col-6">
                        <strong>Class:</strong> <?= $test['class_name'] ?>
                    </div>
                    <div class="col-6">
                        <strong>Subject:</strong> <?= $test['subject_name'] ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <strong>Total Marks:</strong> <?= $test['total_marks'] ?>
                    </div>
                    <div class="col-6">
                        <strong>Date:</strong> <?= date('d-m-Y', strtotime($test['test_date'])) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div id="students-list">Loading students...</div>
            <div class="mt-3">
                <button class="btn btn-success" onclick="saveAllMarks()">
                    <i class="fas fa-save"></i> Save All Marks
                </button>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="mobile-styles.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function loadStudents() {
    fetch('api/class_test_marks.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=get_test_students&test_id=<?= $test_id ?>`
    })
    .then(response => response.json())
    .then(data => {
        console.log('API Response:', data);
        if (data.success && data.students) {
            displayStudents(data.students);
        } else {
            document.getElementById('students-list').innerHTML = '<div class="alert alert-danger">Error loading students: ' + (data.message || 'Unknown error') + '</div>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        document.getElementById('students-list').innerHTML = '<div class="alert alert-danger">Failed to load students</div>';
    });
}

function displayStudents(students) {
    let html = '<div class="table-responsive"><table class="table table-striped"><thead><tr><th>Student Name</th><th>Marks</th></tr></thead><tbody>';
    
    students.forEach((student, index) => {
        const marks = student.obtained_marks;
        const marksValue = marks === 'absent' ? '' : (marks || '');
        
        html += `
            <tr>
                <td class="align-middle">
                    <span class="badge bg-primary me-2">${index + 1}</span>
                    <strong>${student.name}</strong>
                </td>
                <td>
                    <input type="number" class="form-control marks-input" id="marks-${student.id}" 
                           placeholder="Enter marks or leave empty for absent" 
                           min="0" max="<?= $test['total_marks'] ?>" step="0.5"
                           value="${marksValue}"
                           style="width: 120px; display: inline-block;"
                           onchange="updateMarks(${student.id}, this.value)"
                           onkeypress="handleEnterKey(event, ${student.id})">
                    <span class="ms-2 text-muted">/ <?= $test['total_marks'] ?></span>
                </td>
            </tr>
        `;
    });
    
    html += '</tbody></table></div>';
    document.getElementById('students-list').innerHTML = html;
}

function updateMarks(studentId, marks) {
    const totalMarks = <?= $test['total_marks'] ?>;
    if (marks && parseFloat(marks) > parseFloat(totalMarks)) {
        Swal.fire('Error', 'Obtained marks cannot be greater than total marks', 'error');
        document.getElementById(`marks-${studentId}`).value = '';
        return;
    }
}

function saveAllMarks() {
    const marks = [];
    document.querySelectorAll('[id^="marks-"]').forEach(input => {
        const studentId = input.id.replace('marks-', '');
        let obtainedMarks = null;
        let isAbsent = 0;
        
        if (input.value === '' || input.value === null || input.value === undefined) {
            obtainedMarks = null;
            isAbsent = 1;
        } else {
            obtainedMarks = input.value;
            isAbsent = 0;
        }
        
        marks.push({
            student_id: studentId,
            obtained_marks: obtainedMarks,
            is_absent: isAbsent
        });
    });
    
    const formData = new FormData();
    formData.append('action', 'save_test_marks');
    formData.append('test_id', <?= $test_id ?>);
    formData.append('marks', JSON.stringify(marks));
    
    fetch('api/class_test_marks.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire('Success!', 'Marks saved successfully!', 'success').then(() => {
                window.location.href = 'class_test_marks.php';
            });
        } else {
            Swal.fire('Error!', data.message, 'error');
        }
    });
}

function handleEnterKey(event, currentStudentId) {
    if (event.key === 'Enter') {
        event.preventDefault();
        
        // Find all marks inputs
        const allInputs = document.querySelectorAll('.marks-input');
        let currentIndex = -1;
        
        // Find current input index
        for (let i = 0; i < allInputs.length; i++) {
            if (allInputs[i].id === `marks-${currentStudentId}`) {
                currentIndex = i;
                break;
            }
        }
        
        // Move to next input
        if (currentIndex >= 0 && currentIndex < allInputs.length - 1) {
            allInputs[currentIndex + 1].focus();
            allInputs[currentIndex + 1].select();
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    loadStudents();
});
</script>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>