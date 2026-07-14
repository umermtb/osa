<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$page_title = 'My Quizzes';
ob_start();
?>

<div class="container-fluid">
    <div class="page-header mb-4 d-none d-md-block">
        <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%); color: #333;">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-1"><i class="fas fa-list me-2"></i>My Quizzes</h2>
                    <small class="opacity-75">Manage and assign your quizzes</small>
                </div>
                <div class="col-md-4 text-end">
                    <a href="quiz_builder.php" class="btn btn-success btn-sm">
                        <i class="fas fa-plus-circle"></i> Create New Quiz
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="d-block d-md-none mb-3">
        <div class="card">
            <div class="card-body p-3 text-center">
                <a href="quiz_builder.php" class="btn btn-success btn-sm">
                    <i class="fas fa-plus-circle"></i> Create New Quiz
                </a>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div id="quizzes-list">Loading quizzes...</div>
        </div>
    </div>
</div>

<!-- Quiz Assignment Modal -->
<div class="modal fade" id="assignQuizModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign Quiz to Classes</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="assign-quiz-form">
                    <input type="hidden" id="assign-quiz-id">
                    <div class="mb-3">
                        <label class="form-label">Select Classes</label>
                        <div id="classes-list">
                            <div class="text-muted">Loading classes...</div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="quiz-start-date" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Start Time</label>
                            <input type="time" class="form-control" id="quiz-start-time" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">End Date</label>
                            <input type="date" class="form-control" id="quiz-end-date" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">End Time</label>
                            <input type="time" class="form-control" id="quiz-end-time" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Instructions (Optional)</label>
                        <textarea class="form-control" id="quiz-instructions" rows="3" placeholder="Special instructions for students"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="assignQuizToClasses()">Assign Quiz</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function loadMyQuizzes() {
    fetch('api/quiz_management.php?action=get_quizzes')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.quizzes && data.quizzes.length > 0) {
                let html = '';
                data.quizzes.forEach(quiz => {
                    const createdDate = new Date(quiz.created_at).toLocaleDateString();
                    const status = getQuizStatus(quiz);
                    const statusColor = status === 'Active' ? 'success' : status === 'Scheduled' ? 'warning' : status === 'Ended' ? 'danger' : 'secondary';
                    
                    html += `
                        <div class="card mb-2">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <h5 class="mb-0">${quiz.title} &nbsp;&nbsp&nbsp;&nbsp&nbsp;&nbsp;<small class="text-muted">${createdDate}</small></h5>
                                    </div>
                                    <span class="badge bg-${statusColor}">${status}</span>
                                </div>
                                
                                <div class="row g-2 mb-2">
                                    <div class="col-3">
                                        <small class="text-muted d-block">Questions</small>
                                        <strong>${quiz.question_count || 0}</strong>
                                    </div>
                                    <div class="col-3">
                                        <small class="text-muted d-block">Duration</small>
                                        <strong>${quiz.duration_minutes}m</strong>
                                    </div>
                                    <div class="col-3">
                                        <small class="text-muted d-block">Marks</small>
                                        <strong>${quiz.total_marks}</strong>
                                    </div>
                                    <div class="col-3">
                                        <small class="text-muted d-block">Classes</small>
                                        <strong>${quiz.assigned_classes || 0}</strong>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-center justify-content-md-end align-items-center">
                                    <div class="btn-group">
                                        <button class="btn btn-outline-success btn-sm" onclick="assignQuiz(${quiz.id}, '${quiz.title}')">
                                            <i class="fas fa-share"></i> Assign
                                        </button>
                                        <button class="btn btn-outline-info btn-sm" onclick="viewQuizResults(${quiz.id})">
                                            <i class="fas fa-chart-bar"></i> Results
                                        </button>
                                        <button class="btn btn-outline-primary btn-sm" onclick="editQuiz(${quiz.id})">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn btn-outline-danger btn-sm" onclick="deleteQuiz(${quiz.id})">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
                document.getElementById('quizzes-list').innerHTML = html;
                
                const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                tooltipTriggerList.map(function (tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl);
                });
            } else {
                document.getElementById('quizzes-list').innerHTML = '<div class="alert alert-info">No quizzes found. Create your first quiz using Quiz Builder!</div>';
            }
        })
        .catch(error => {
            document.getElementById('quizzes-list').innerHTML = '<div class="alert alert-danger">Error loading quizzes</div>';
        });
}

function getQuizStatus(quiz) {
    if (!quiz.assigned_classes || quiz.assigned_classes == 0) {
        return 'Draft';
    }
    
    if (quiz.end_date && quiz.end_time) {
        const now = new Date();
        const endDateTime = new Date(quiz.end_date + ' ' + quiz.end_time);
        
        if (now > endDateTime) {
            return 'Ended';
        }
        
        if (quiz.schedule_date && quiz.schedule_time) {
            const startDateTime = new Date(quiz.schedule_date + ' ' + quiz.schedule_time);
            if (now < startDateTime) {
                return 'Scheduled';
            }
        }
        
        return 'Active';
    }
    
    return 'Active';
}

function assignQuiz(quizId, quizTitle) {
    document.getElementById('assign-quiz-id').value = quizId;
    document.querySelector('#assignQuizModal .modal-title').textContent = `Assign Quiz: ${quizTitle}`;
    
    loadTeacherClasses();
    
    const today = new Date();
    const tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1);
    
    document.getElementById('quiz-start-date').value = today.toISOString().split('T')[0];
    document.getElementById('quiz-start-time').value = '09:00';
    document.getElementById('quiz-end-date').value = tomorrow.toISOString().split('T')[0];
    document.getElementById('quiz-end-time').value = '17:00';
    
    new bootstrap.Modal(document.getElementById('assignQuizModal')).show();
}

function loadTeacherClasses() {
    fetch('api/get_teacher_classes.php')
        .then(response => response.json())
        .then(data => {
            let html = '';
            if (data.success && data.classes && data.classes.length > 0) {
                data.classes.forEach((cls, index) => {
                    html += `
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="${cls.class_id}_${cls.gender}" id="class-${index}">
                            <label class="form-check-label" for="class-${index}">
                                ${cls.display_name}
                            </label>
                        </div>
                    `;
                });
            } else {
                html = '<div class="alert alert-warning">No classes found. Please contact admin to assign you to classes.</div>';
            }
            document.getElementById('classes-list').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('classes-list').innerHTML = '<div class="alert alert-danger">Error loading classes</div>';
        });
}

function assignQuizToClasses() {
    const quizId = document.getElementById('assign-quiz-id').value;
    const startDate = document.getElementById('quiz-start-date').value;
    const startTime = document.getElementById('quiz-start-time').value;
    const endDate = document.getElementById('quiz-end-date').value;
    const endTime = document.getElementById('quiz-end-time').value;
    const instructions = document.getElementById('quiz-instructions').value;
    
    const selectedOptions = [];
    document.querySelectorAll('#classes-list input[type="checkbox"]:checked').forEach(checkbox => {
        selectedOptions.push(checkbox.value);
    });
    
    if (selectedOptions.length === 0) {
        Swal.fire('Error', 'Please select at least one class', 'error');
        return;
    }
    
    const assignments = selectedOptions.map(option => {
        const [class_id, gender] = option.split('_');
        return { class_id: parseInt(class_id), gender };
    });
    
    const formData = new FormData();
    formData.append('action', 'assign_quiz');
    formData.append('quiz_id', quizId);
    formData.append('assignments', JSON.stringify(assignments));
    formData.append('start_date', startDate);
    formData.append('start_time', startTime);
    formData.append('end_date', endDate);
    formData.append('end_time', endTime);
    formData.append('instructions', instructions);
    
    fetch('api/quiz_management.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire('Success!', 'Quiz assigned to classes successfully!', 'success');
            bootstrap.Modal.getInstance(document.getElementById('assignQuizModal')).hide();
            loadMyQuizzes();
        } else {
            Swal.fire('Error!', data.message, 'error');
        }
    })
    .catch(error => {
        Swal.fire('Error!', 'Failed to assign quiz', 'error');
    });
}

function viewQuizResults(quizId) {
    window.location.href = 'quiz_results.php?quiz_id=' + quizId;
}

function editQuiz(quizId) {
    window.location.href = 'quiz_builder.php?quiz_id=' + quizId;
}

function deleteQuiz(quizId) {
    Swal.fire({
        title: 'Delete Quiz?',
        text: 'This will also delete all assignments and attempts. This action cannot be undone!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'delete_quiz');
            formData.append('id', quizId);
            
            fetch('api/quiz_management.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Deleted!', 'Quiz deleted successfully!', 'success');
                    loadMyQuizzes();
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            })
            .catch(error => {
                Swal.fire('Error!', 'Failed to delete quiz', 'error');
            });
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    loadMyQuizzes();
});
</script>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>