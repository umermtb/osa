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
    <div class="page-header mb-4 d-none d-md-block">
        
		   <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%); color: #333;">
		
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-1"><i class="fas fa-clipboard-list me-2"></i>Class Test Marks</h2>
                    <small class="opacity-75">Manage and track student test performance</small>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-success btn-sm" onclick="showAddTestModal()">
                        <i class="fas fa-plus-circle"></i> Add New Test
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="d-block d-md-none mb-3">
       
            <div class="card-body p-3 text-center">
                <button class="btn btn-success btn-sm" onclick="showAddTestModal()">
                    <i class="fas fa-plus-circle"></i> Add New Test
                </button>
            </div>
      
    </div>
    
   
 
            <div id="tests-list">Loading tests...</div>
  
   
</div>


<!-- Add Test Modal -->
<div class="modal fade" id="addTestModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Test</h5>
                <button type="button" class="btn-close" onclick="closeModal()"></button>
            </div>
            <div class="modal-body">
                <form id="new-test-form">
                    <div class="mb-3">
                        <label class="form-label">Select Class</label>
                        <select class="form-select" id="modal-class-select" onchange="loadModalSubjects()">
                            <option value="">Select Class</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Select Subject</label>
                        <select class="form-select" id="modal-subject-select" disabled>
                            <option value="">Select Subject</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Gender</label>
                        <select class="form-select" id="modal-gender-select">
                            <option value="both">Both</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Test Date</label>
                        <input type="date" class="form-control" id="modal-test-date" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Test Name *</label>
                        <input type="text" class="form-control" id="modal-test-name" placeholder="e.g., Unit Test 1, Monthly Test" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" class="form-control" id="modal-test-description" placeholder="Test description (optional)">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Total Marks *</label>
                        <input type="number" class="form-control" id="modal-total-marks" value="100" min="1" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="createTest()">Create Test</button>
            </div>
        </div>
    </div>
</div>

<!-- Enter Marks Modal -->
<div class="modal fade" id="enterMarksModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="marks-modal-title">Enter Marks</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="modal-students-list"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="saveModalMarks()">Save Marks</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let currentTestId = null;

function loadTests() {
    fetch('api/class_test_marks.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=get_tests'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.tests && data.tests.length > 0) {
            let html = '';
            data.tests.forEach(test => {
                const testDate = new Date(test.test_date).toLocaleDateString();
                html += `
                    <div class="card mb-2">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">${test.test_name} <small class="text-muted">${testDate}</small></h6>
                                    <small class="text-muted">${test.class_name} - ${test.subject_name} (${test.gender})</small>
                                    ${test.description ? `<br><small class="text-muted">${test.description}</small>` : ''}
                                </div>
                                <div class="text-end">
                                    <div class="mb-2">
                                        <span class="badge bg-primary">Total: ${test.total_marks}</span>
                                        <span class="badge bg-info">${test.student_count || 0} Students</span>
                                        ${test.present_count !== undefined ? `<span class="badge bg-success">Present: ${test.present_count}</span>` : ''}
                                        ${test.absent_count !== undefined ? `<span class="badge bg-danger">Absent: ${test.absent_count}</span>` : ''}
                                        ${test.avg_percentage !== undefined ? `<span class="badge bg-warning">Avg: ${test.avg_percentage}%</span>` : ''}
                                    </div>
                                    <div class="btn-group">
                                        <button class="btn btn-outline-secondary btn-sm edit-btn" data-test-id="${test.id}">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <a href="enter_test_marks.php?test_id=${test.id}" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-clipboard-check"></i> Enter Marks
                                        </a>
                                        <a href="test_marks_report.php?test_id=${test.id}" class="btn btn-outline-info btn-sm">
                                            <i class="fas fa-file-alt"></i> Report
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
            const testsContainer = document.getElementById('tests-list');
            testsContainer.innerHTML = html;
            
            // Add event listeners after HTML is inserted
            testsContainer.querySelectorAll('.marks-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const testId = this.getAttribute('data-test-id');
                    const testName = this.getAttribute('data-test-name');
                    const totalMarks = this.getAttribute('data-total-marks');
                    enterMarks(testId, testName, totalMarks);
                });
            });
            
            testsContainer.querySelectorAll('.edit-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const testId = this.getAttribute('data-test-id');
                    editTest(testId);
                });
            });
        } else {
            document.getElementById('tests-list').innerHTML = '<div class="alert alert-info">No tests found. Create your first test!</div>';
        }
    });
}

function showAddTestModal() {
    resetModal();
    loadModalClasses();
    new bootstrap.Modal(document.getElementById('addTestModal')).show();
}

function loadModalClasses() {
    return fetch('api/get_teacher_classes.php')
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
            document.getElementById('modal-class-select').innerHTML = options;
        });
}

function loadModalSubjects() {
    const classId = document.getElementById('modal-class-select').value;
    const subjectSelect = document.getElementById('modal-subject-select');
    
    if (!classId) {
        subjectSelect.innerHTML = '<option value="">Select Subject</option>';
        subjectSelect.disabled = true;
        return Promise.resolve();
    }
    
    return fetch(`api/get_teacher_subjects.php?class_id=${classId}`)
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

function createTest() {
    const classId = document.getElementById('modal-class-select').value;
    const subjectId = document.getElementById('modal-subject-select').value;
    const gender = document.getElementById('modal-gender-select').value;
    const testDate = document.getElementById('modal-test-date').value;
    const testName = document.getElementById('modal-test-name').value;
    const testDescription = document.getElementById('modal-test-description').value;
    const totalMarks = document.getElementById('modal-total-marks').value;
    
    if (!classId || !subjectId || !testName.trim()) {
        Swal.fire('Error', 'Please fill all required fields', 'error');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'create_test');
    formData.append('class_id', classId);
    formData.append('subject_id', subjectId);
    formData.append('gender', gender);
    formData.append('test_date', testDate);
    formData.append('test_name', testName);
    formData.append('test_description', testDescription);
    formData.append('total_marks', totalMarks);
    
    fetch('api/class_test_marks.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire('Success!', 'Test created successfully!', 'success');
            closeModal();
            loadTests();
        } else {
            Swal.fire('Error!', data.message, 'error');
        }
    });
}

function enterMarksHandler(button) {
    const testId = button.getAttribute('data-test-id');
    const testName = button.getAttribute('data-test-name');
    const totalMarks = button.getAttribute('data-total-marks');
    enterMarks(testId, testName, totalMarks);
}

function enterMarks(testId, testName, totalMarks) {
    currentTestId = testId;
    document.getElementById('marks-modal-title').textContent = `Enter Marks - ${testName} (Total: ${totalMarks})`;
    
    fetch('api/class_test_marks.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=get_test_students&test_id=${testId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.students) {
            displayModalStudents(data.students, totalMarks);
            new bootstrap.Modal(document.getElementById('enterMarksModal')).show();
        }
    });
}

function displayModalStudents(students, totalMarks) {
    let html = '<div class="row">';
    students.forEach(student => {
        const marks = student.obtained_marks;
        const isAbsent = marks === 'absent';
        const marksValue = isAbsent ? '' : (marks || '');
        
        html += `
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-body p-3">
                        <h6 class="card-title mb-2">${student.name}</h6>
                        <div class="input-group mb-2">
                            <input type="number" class="form-control" id="modal-marks-${student.id}" 
                                   placeholder="${isAbsent ? 'Absent' : 'Enter marks'}" 
                                   min="0" max="${totalMarks}" step="0.5"
                                   value="${marksValue}"
                                   ${isAbsent ? 'disabled' : ''}
                                   onchange="updateModalMarks(${student.id}, this.value, ${totalMarks})">
                            <span class="input-group-text">/${totalMarks}</span>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="modal-absent-${student.id}" 
                                   ${isAbsent ? 'checked' : ''}
                                   onchange="toggleModalAbsent(${student.id})">
                            <label class="form-check-label" for="modal-absent-${student.id}">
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
    
    document.getElementById('modal-students-list').innerHTML = html;
}

function updateModalMarks(studentId, marks, totalMarks) {
    if (parseFloat(marks) > parseFloat(totalMarks)) {
        Swal.fire('Error', 'Obtained marks cannot be greater than total marks', 'error');
        document.getElementById(`modal-marks-${studentId}`).value = '';
        return;
    }
    
    if (marks && marks !== '') {
        document.getElementById(`modal-absent-${studentId}`).checked = false;
    }
}

function toggleModalAbsent(studentId) {
    const absentCheckbox = document.getElementById(`modal-absent-${studentId}`);
    const marksInput = document.getElementById(`modal-marks-${studentId}`);
    
    if (absentCheckbox.checked) {
        marksInput.value = '';
        marksInput.disabled = true;
        marksInput.placeholder = 'Absent';
    } else {
        marksInput.disabled = false;
        marksInput.placeholder = 'Enter marks';
    }
}

function editTest(testId) {
    loadModalClasses().then(() => {
        fetch('api/class_test_marks.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=get_test_details&test_id=${testId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.test) {
                const test = data.test;
                document.getElementById('modal-class-select').value = test.class_id;
                loadModalSubjects().then(() => {
                    document.getElementById('modal-subject-select').value = test.subject_id;
                });
                document.getElementById('modal-gender-select').value = test.gender;
                document.getElementById('modal-test-date').value = test.test_date;
                document.getElementById('modal-test-name').value = test.test_name;
                document.getElementById('modal-test-description').value = test.description || '';
                document.getElementById('modal-total-marks').value = test.total_marks;
                
                document.querySelector('#addTestModal .modal-title').textContent = 'Edit Test';
                document.querySelector('#addTestModal .btn-primary').textContent = 'Update Test';
                document.querySelector('#addTestModal .btn-primary').setAttribute('onclick', `updateTest(${testId})`);
                
                new bootstrap.Modal(document.getElementById('addTestModal')).show();
            }
        });
    });
}

function updateTest(testId) {
    const classId = document.getElementById('modal-class-select').value;
    const subjectId = document.getElementById('modal-subject-select').value;
    const gender = document.getElementById('modal-gender-select').value;
    const testDate = document.getElementById('modal-test-date').value;
    const testName = document.getElementById('modal-test-name').value;
    const testDescription = document.getElementById('modal-test-description').value;
    const totalMarks = document.getElementById('modal-total-marks').value;
    
    if (!classId || !subjectId || !testName.trim()) {
        Swal.fire('Error', 'Please fill all required fields', 'error');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'update_test');
    formData.append('test_id', testId);
    formData.append('class_id', classId);
    formData.append('subject_id', subjectId);
    formData.append('gender', gender);
    formData.append('test_date', testDate);
    formData.append('test_name', testName);
    formData.append('test_description', testDescription);
    formData.append('total_marks', totalMarks);
    
    fetch('api/class_test_marks.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire('Success!', 'Test updated successfully!', 'success');
            closeModal();
            loadTests();
        } else {
            Swal.fire('Error!', data.message, 'error');
        }
    });
}

function closeModal() {
    const modal = bootstrap.Modal.getInstance(document.getElementById('addTestModal'));
    if (modal) {
        modal.hide();
    }
    
    // Force remove backdrop and reset body
    setTimeout(() => {
        document.querySelectorAll('.modal-backdrop').forEach(backdrop => backdrop.remove());
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');
        resetModal();
    }, 100);
}

function resetModal() {
    document.getElementById('new-test-form').reset();
    document.querySelector('#addTestModal .modal-title').textContent = 'Add New Test';
    document.querySelector('#addTestModal .btn-primary').textContent = 'Create Test';
    document.querySelector('#addTestModal .btn-primary').setAttribute('onclick', 'createTest()');
    
    // Reset dropdowns
    document.getElementById('modal-class-select').innerHTML = '<option value="">Select Class</option>';
    document.getElementById('modal-subject-select').innerHTML = '<option value="">Select Subject</option>';
    document.getElementById('modal-subject-select').disabled = true;
}

function saveModalMarks() {
    const marks = [];
    document.querySelectorAll('[id^="modal-marks-"]').forEach(input => {
        const studentId = input.id.replace('modal-marks-', '');
        const absentCheckbox = document.getElementById(`modal-absent-${studentId}`);
        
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
    formData.append('action', 'save_test_marks');
    formData.append('test_id', currentTestId);
    formData.append('marks', JSON.stringify(marks));
    
    fetch('api/class_test_marks.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire('Success!', 'Marks saved successfully!', 'success');
            bootstrap.Modal.getInstance(document.getElementById('enterMarksModal')).hide();
            loadTests();
        } else {
            Swal.fire('Error!', data.message, 'error');
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    loadTests();

    // Event delegation for dynamic buttons
    document.getElementById('tests-list').addEventListener('click', function(e) {
        if (e.target.closest('.marks-btn')) {
            const btn = e.target.closest('.marks-btn');
            const testId = btn.dataset.testId;
            const testName = btn.dataset.testName;
            const totalMarks = btn.dataset.totalMarks;
            enterMarks(testId, testName, totalMarks);
        }

        if (e.target.closest('.edit-btn')) {
            const btn = e.target.closest('.edit-btn');
            const testId = btn.dataset.testId;
            editTest(testId);
        }
    });
});



</script>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>