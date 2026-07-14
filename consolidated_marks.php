<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$teacher_id = $_SESSION['user_id'];
$page_title = 'Consolidated Marks';
$current_page = 'consolidated_marks.php';
ob_start();
?>

<div class="container-fluid">
    <div class="page-header mb-4 d-none d-md-block">
         <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%); color: #333;">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-1"><i class="fas fa-table me-2"></i>Consolidated Marks</h2>
                    <small class="opacity-75">View all test marks in one comprehensive table</small>
                </div>
                <div class="col-md-4 text-end d-none d-md-block">
                    <a href="class_test_marks.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Back to Tests
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card mb-3">
        <div class="card-body">
            <form id="filter-form">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label d-none d-md-block">Select Class</label>
                        <select class="form-select" id="class-select" onchange="loadSubjects()">
                            <option value="">Select Class</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label d-none d-md-block">Select Subject</label>
                        <select class="form-select" id="subject-select" disabled>
                            <option value="">Select Subject</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label d-none d-md-block">Gender</label>
                        <select class="form-select" id="gender-select">
                            <option value="">Select Gender</option>
                            <option value="both">Both</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label d-none d-md-block">&nbsp;</label>
                        <button type="button" class="btn btn-primary d-block" onclick="loadConsolidatedMarks()">
                            <i class="fas fa-search"></i> Load Marks
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div id="marks-table">Select class and subject to view consolidated marks</div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function loadClasses() {
    fetch('api/get_teacher_classes.php')
        .then(response => response.json())
        .then(data => {
            let options = '<option value="">Select Class</option>';
            if (data.success && data.classes) {
                const uniqueClasses = {};
                data.classes.forEach(cls => {
                    if (!uniqueClasses[cls.class_id]) {
                        uniqueClasses[cls.class_id] = cls.class_name;
                    }
                });
                
                Object.keys(uniqueClasses).forEach(classId => {
                    options += `<option value="${classId}">${uniqueClasses[classId]}</option>`;
                });
            }
            document.getElementById('class-select').innerHTML = options;
        });
}

function loadSubjects() {
    const classId = document.getElementById('class-select').value;
    const subjectSelect = document.getElementById('subject-select');
    
    if (!classId) {
        subjectSelect.innerHTML = '<option value="">Select Subject</option>';
        subjectSelect.disabled = true;
        return;
    }
    
    fetch(`api/get_teacher_subjects.php?class_id=${classId}`)
        .then(response => response.json())
        .then(data => {
            let options = '<option value="">Select Subject</option>';
            if (data.success && data.subjects) {
                data.subjects.forEach(subject => {
                    options += `<option value="${subject.subject_id}">${subject.subject_name}</option>`;
                });
            }
            subjectSelect.innerHTML = options;
            subjectSelect.disabled = false;
        });
}

function loadConsolidatedMarks() {
    const classId = document.getElementById('class-select').value;
    const subjectId = document.getElementById('subject-select').value;
    const gender = document.getElementById('gender-select').value;
    
    if (!classId || !subjectId) {
        Swal.fire('Error', 'Please select class and subject', 'error');
        return;
    }
    
    document.getElementById('marks-table').innerHTML = 'Loading...';
    
    fetch('api/consolidated_marks.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=get_consolidated_marks&class_id=${classId}&subject_id=${subjectId}&gender=${gender}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayConsolidatedMarks(data.students, data.tests);
        } else {
            document.getElementById('marks-table').innerHTML = '<div class="alert alert-info">No data found</div>';
        }
    })
    .catch(error => {
        document.getElementById('marks-table').innerHTML = '<div class="alert alert-danger">Error loading data</div>';
    });
}

function displayConsolidatedMarks(students, tests) {
    if (!students || students.length === 0) {
        document.getElementById('marks-table').innerHTML = '<div class="alert alert-info">No students found</div>';
        return;
    }
    
    let html = '<div class="table-responsive"><table class="table table-striped table-bordered"><thead class="table-primary"><tr>';
    html += '<th>Sr.</th><th>Student Name</th>';
    
    // Test headers
    tests.forEach(test => {
        html += `<th>${test.test_name}<br><small>(${test.total_marks})</small></th>`;
    });
    
    html += '<th>Total Obtained</th><th>Total Out Of</th><th>Percentage</th></tr></thead><tbody>'
    
    // Student rows
    students.forEach((student, index) => {
        html += `<tr><td>${index + 1}</td><td><strong>${student.name}</strong></td>`;
        
        let totalObtained = 0;
        let totalOutOf = 0;
        
        tests.forEach(test => {
            const mark = student.marks[test.id];
            if (mark && mark.is_absent != 1) {
                html += `<td class="text-center">${mark.obtained_marks}</td>`;
                totalObtained += parseFloat(mark.obtained_marks);
                totalOutOf += parseFloat(test.total_marks);
            } else {
                html += '<td class="text-center"><span class="badge bg-danger">Absent</span></td>';
            }
        });
        
        const percentage = totalOutOf > 0 ? Math.round((totalObtained / totalOutOf) * 100) : 0;
        html += `<td class="text-center"><strong>${totalObtained}</strong></td>`;
        html += `<td class="text-center"><strong>${totalOutOf}</strong></td>`;
        
        if (percentage < 40) {
            html += `<td class="text-center"><span class="badge bg-warning text-dark">${percentage}%</span></td>`;
        } else {
            html += `<td class="text-center"><strong>${percentage}%</strong></td>`;
        }
        html += '</tr>';
    });
    
    html += '</tbody></table></div>';
    document.getElementById('marks-table').innerHTML = html;
}

document.addEventListener('DOMContentLoaded', function() {
    loadClasses();
});
</script>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>