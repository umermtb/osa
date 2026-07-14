<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$teacher_id = $_SESSION['user_id'];
$page_title = 'Class Test Marks';
ob_start();
?>

<div class="container-fluid">
    <h2><i class="fas fa-clipboard-list"></i> Class Test Marks</h2>
    
    <div class="card mt-4">
        <div class="card-body">
            <form id="test-form">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Select Class</label>
                        <select class="form-select" id="class-select" onchange="loadSubjects()">
                            <option value="">Select Class</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Select Subject</label>
                        <select class="form-select" id="subject-select" disabled>
                            <option value="">Select Subject</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Gender</label>
                        <select class="form-select" id="gender-select">
                            <option value="both">Both</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">Test Date</label>
                        <input type="date" class="form-select" id="test-date" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label">&nbsp;</label>
                        <button type="button" class="btn btn-primary d-block" onclick="loadStudents()">
                            <i class="fas fa-search"></i> Load Students
                        </button>
                    </div>
                </div>
                
                <div id="test-details" style="display: none;">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Test Name *</label>
                            <input type="text" class="form-control" id="test-name" placeholder="e.g., Unit Test 1, Monthly Test" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Description</label>
                            <input type="text" class="form-control" id="test-description" placeholder="Test description (optional)">
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="form-label">Total Marks *</label>
                            <input type="number" class="form-control" id="total-marks" value="100" min="1" required>
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="form-label">&nbsp;</label>
                            <button type="button" class="btn btn-success d-block" onclick="saveMarks()">
                                <i class="fas fa-save"></i> Save All Marks
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <div id="students-container" style="display: none;">
        <div class="card mt-4">
            <div class="card-header">
                <h5 id="students-title">Students List</h5>
            </div>
            <div class="card-body">
                <div id="students-list"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let currentTestId = null;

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

function loadStudents() {
    const classId = document.getElementById('class-select').value;
    const subjectId = document.getElementById('subject-select').value;
    const gender = document.getElementById('gender-select').value;
    const testDate = document.getElementById('test-date').value;
    
    if (!classId || !subjectId) {
        Swal.fire('Error', 'Please select class and subject', 'error');
        return;
    }
    
    // Check if test already exists for this date
    checkExistingTest(classId, subjectId, testDate);
}

function checkExistingTest(classId, subjectId, testDate) {
    fetch('api/class_test_marks.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=check_test&class_id=${classId}&subject_id=${subjectId}&test_date=${testDate}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.test) {
            // Test exists, load existing marks
            currentTestId = data.test.id;
            document.getElementById('test-name').value = data.test.test_name;
            document.getElementById('test-description').value = data.test.description || '';
            document.getElementById('total-marks').value = data.test.total_marks;
            loadStudentsWithMarks();
        } else {
            // New test
            currentTestId = null;
            document.getElementById('test-name').value = '';
            document.getElementById('test-description').value = '';
            document.getElementById('total-marks').value = '100';
            loadStudentsWithMarks();
        }
    });
}

function loadStudentsWithMarks() {
    const classId = document.getElementById('class-select').value;
    const subjectId = document.getElementById('subject-select').value;
    const gender = document.getElementById('gender-select').value;
    
    fetch('api/class_test_marks.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=get_students&class_id=${classId}&subject_id=${subjectId}&gender=${gender}&test_id=${currentTestId || ''}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.students) {
            displayStudents(data.students);
            document.getElementById('test-details').style.display = 'block';
            document.getElementById('students-container').style.display = 'block';
        } else {
            Swal.fire('Info', 'No students found for selected criteria', 'info');
        }
    });
}

function displayStudents(students) {
    const className = document.getElementById('class-select').options[document.getElementById('class-select').selectedIndex].text;
    const subjectName = document.getElementById('subject-select').options[document.getElementById('subject-select').selectedIndex].text;
    
    document.getElementById('students-title').textContent = `${className} - ${subjectName} Students`;
    
    let html = '<div class="row">';
    students.forEach((student, index) => {
        html += `
            <div class="col-md-6 col-lg-4 mb-3">
                <div class="card">
                    <div class="card-body p-3">
                        <h6 class="card-title mb-2">${student.name}</h6>
                        <div class="input-group mb-2">
                            <input type="number" class="form-control" id="marks-${student.id}" 
                                   placeholder="${student.obtained_marks === 'absent' ? 'Absent' : 'Marks'}" 
                                   min="0" max="999" step="0.5"
                                   value="${student.obtained_marks === 'absent' ? '' : (student.obtained_marks || '')}"
                                   ${student.obtained_marks === 'absent' ? 'disabled' : ''}
                                   onchange="updateMarks(${student.id}, this.value)">
                            <span class="input-group-text">/ <span id="total-${student.id}">${document.getElementById('total-marks').value}</span></span>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="absent-${student.id}" 
                                   ${student.obtained_marks === 'absent' ? 'checked' : ''}
                                   onchange="toggleAbsent(${student.id})">
                            <label class="form-check-label" for="absent-${student.id}">
                                <small>Mark as Absent</small>
                            </label>
                        </div>
                        <small class="text-muted">Phone: ${student.phone}</small>
                    </div>
                </div>
            </div>
        `;
    });
    html += '</div>';
    
    document.getElementById('students-list').innerHTML = html;
}

function updateMarks(studentId, marks) {
    const totalMarks = document.getElementById('total-marks').value;
    if (parseFloat(marks) > parseFloat(totalMarks)) {
        Swal.fire('Error', 'Obtained marks cannot be greater than total marks', 'error');
        document.getElementById(`marks-${studentId}`).value = '';
        return;
    }
    
    // Uncheck absent if marks entered
    if (marks && marks !== '') {
        document.getElementById(`absent-${studentId}`).checked = false;
    }
}

function toggleAbsent(studentId) {
    const absentCheckbox = document.getElementById(`absent-${studentId}`);
    const marksInput = document.getElementById(`marks-${studentId}`);
    
    if (absentCheckbox.checked) {
        marksInput.value = '';
        marksInput.disabled = true;
        marksInput.placeholder = 'Absent';
    } else {
        marksInput.disabled = false;
        marksInput.placeholder = 'Marks';
    }
}

function saveMarks() {
    const classId = document.getElementById('class-select').value;
    const subjectId = document.getElementById('subject-select').value;
    const testDate = document.getElementById('test-date').value;
    const testName = document.getElementById('test-name').value;
    const testDescription = document.getElementById('test-description').value;
    const totalMarks = document.getElementById('total-marks').value;
    
    if (!testName.trim()) {
        Swal.fire('Error', 'Please enter test name', 'error');
        return;
    }
    
    // Collect all marks
    const marks = [];
    document.querySelectorAll('[id^="marks-"]').forEach(input => {
        const studentId = input.id.replace('marks-', '');
        const absentCheckbox = document.getElementById(`absent-${studentId}`);
        
        let obtainedMarks;
        if (absentCheckbox.checked) {
            obtainedMarks = 'absent';
        } else {
            obtainedMarks = input.value || '0';
        }
        
        marks.push({
            student_id: studentId,
            obtained_marks: obtainedMarks
        });
    });
    
    const formData = new FormData();
    formData.append('action', 'save_marks');
    formData.append('test_id', currentTestId || '');
    formData.append('class_id', classId);
    formData.append('subject_id', subjectId);
    formData.append('test_date', testDate);
    formData.append('test_name', testName);
    formData.append('test_description', testDescription);
    formData.append('total_marks', totalMarks);
    formData.append('marks', JSON.stringify(marks));
    
    fetch('api/class_test_marks.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire('Success!', 'Marks saved successfully!', 'success');
            currentTestId = data.test_id;
        } else {
            Swal.fire('Error!', data.message, 'error');
        }
    })
    .catch(error => {
        Swal.fire('Error!', 'Failed to save marks', 'error');
    });
}

// Update total marks display when changed
document.addEventListener('DOMContentLoaded', function() {
    loadClasses();
    
    document.getElementById('total-marks').addEventListener('input', function() {
        document.querySelectorAll('[id^="total-"]').forEach(span => {
            span.textContent = this.value;
        });
    });
});
</script>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>