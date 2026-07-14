<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$page_title = 'Quiz Builder';
ob_start();
?>

<div class="container-fluid">
    <div class="page-header mb-4 d-none d-md-block">
       <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%); color: #333;">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-1"><i class="fas fa-puzzle-piece me-2"></i>Quiz Builder</h2>
                    <small class="opacity-75">Create and build custom quizzes</small>
                </div>
                <div class="col-md-4 text-end">
                    <a href="quiz_quizzes.php" class="btn btn-light btn-sm">
                        <i class="fas fa-list"></i> View Quizzes
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="d-block d-md-none mb-3">
        <div class="card">
            <div class="card-body p-3 text-center">
                <a href="quiz_quizzes.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-list"></i> View Quizzes
                </a>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                   
                    <form id="quiz-form">
                        <div class="mb-3">
                            <label class="form-label">Quiz Title</label>
                            <input type="text" class="form-control" id="quiz-title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" id="quiz-description" rows="3"></textarea>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Duration (minutes)</label>
                                <input type="number" class="form-control" id="quiz-duration" value="30" min="1">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Select Chapter</label>
                                <select class="form-select" id="quiz-chapter" onchange="loadQuestionsForQuiz()">
                                    <option value="">Select Chapter</option>
                                </select>
                            </div>
                        </div>
                    </form>
                    
                    <h6>Available Questions</h6>
                    <div id="available-questions" style="max-height: 400px; overflow-y: auto;">
                        <div class="alert alert-info">Select a chapter to view questions</div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <h6>Selected Questions <span id="selected-count" class="badge bg-primary">0</span></h6>
                    <div id="selected-questions" style="max-height: 400px; overflow-y: auto; min-height: 200px; border: 2px dashed #dee2e6; padding: 15px;">
                        <div class="text-muted text-center">No questions selected</div>
                    </div>
                    
                    <div class="mt-3">
                        <button class="btn btn-success" onclick="createQuiz()" disabled id="create-quiz-btn">
                            <i class="fas fa-plus-circle"></i> Create Quiz
                        </button>
                        <button class="btn btn-secondary" onclick="clearSelectedQuestions()">
                            <i class="fas fa-trash"></i> Clear All
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let selectedQuestions = [];

function loadChapterDropdownForQuiz() {
    fetch('api/quiz_management.php?action=get_chapters')
        .then(response => response.json())
        .then(data => {
            let options = '<option value="">Select Chapter</option>';
            if (data.success && data.chapters && data.chapters.length > 0) {
                data.chapters.forEach(chapter => {
                    options += `<option value="${chapter.id}">${chapter.title}</option>`;
                });
            }
            document.getElementById('quiz-chapter').innerHTML = options;
        });
}

function loadQuestionsForQuiz() {
    const chapterId = document.getElementById('quiz-chapter').value;
    
    if (!chapterId) {
        document.getElementById('available-questions').innerHTML = '<div class="alert alert-info">Select a chapter to view questions</div>';
        return;
    }
    
    fetch(`api/quiz_management.php?action=get_questions&chapter=${chapterId}`)
        .then(response => response.json())
        .then(data => {
            const questions = data.questions || [];
            let html = '';
            
            if (questions.length > 0) {
                questions.forEach(question => {
                    const isSelected = selectedQuestions.find(q => q.id === question.id);
                    const difficultyColor = question.difficulty === 'Easy' ? 'success' : question.difficulty === 'Medium' ? 'warning' : 'danger';
                    
                    html += `
                        <div class="card mb-2 ${isSelected ? 'border-primary' : ''}" id="question-${question.id}">
                            <div class="card-body p-2">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <small class="text-muted">${question.question_text.substring(0, 80)}...</small>
                                        <div class="mt-1">
                                            <span class="badge bg-${difficultyColor}">${question.difficulty}</span>
                                            ${question.topic_title ? `<span class="badge bg-info">${question.topic_title}</span>` : ''}
                                        </div>
                                    </div>
                                    <button class="btn btn-sm ${isSelected ? 'btn-danger' : 'btn-outline-primary'}" 
                                            onclick="${isSelected ? 'removeQuestion' : 'addQuestion'}(${question.id})">
                                        <i class="fas ${isSelected ? 'fa-minus' : 'fa-plus'}"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                });
            } else {
                html = '<div class="alert alert-info">No questions found in this chapter</div>';
            }
            
            document.getElementById('available-questions').innerHTML = html;
        });
}

function addQuestion(questionId) {
    const chapterId = document.getElementById('quiz-chapter').value;
    
    fetch(`api/quiz_management.php?action=get_question&id=${questionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.question) {
                selectedQuestions.push(data.question);
                updateSelectedQuestions();
                loadQuestionsForQuiz();
            }
        });
}

function removeQuestion(questionId) {
    selectedQuestions = selectedQuestions.filter(q => q.id !== questionId);
    updateSelectedQuestions();
    loadQuestionsForQuiz();
}

function updateSelectedQuestions() {
    const container = document.getElementById('selected-questions');
    const countBadge = document.getElementById('selected-count');
    const createBtn = document.getElementById('create-quiz-btn');
    
    countBadge.textContent = selectedQuestions.length;
    
    if (selectedQuestions.length === 0) {
        container.innerHTML = '<div class="text-muted text-center">No questions selected</div>';
        createBtn.disabled = true;
        return;
    }
    
    createBtn.disabled = false;
    
    let html = '';
    selectedQuestions.forEach((question, index) => {
        const difficultyColor = question.difficulty === 'Easy' ? 'success' : question.difficulty === 'Medium' ? 'warning' : 'danger';
        
        html += `
            <div class="card mb-2">
                <div class="card-body p-2">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-secondary">${index + 1}</span>
                                <span class="badge bg-${difficultyColor}">${question.difficulty}</span>
                                ${question.topic_title ? `<span class="badge bg-info">${question.topic_title}</span>` : ''}
                            </div>
                            <small class="text-muted">${question.question_text.substring(0, 60)}...</small>
                        </div>
                        <button class="btn btn-sm btn-outline-danger" onclick="removeQuestion(${question.id})">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

function clearSelectedQuestions() {
    selectedQuestions = [];
    updateSelectedQuestions();
    loadQuestionsForQuiz();
}

function createQuiz() {
    const title = document.getElementById('quiz-title').value;
    const description = document.getElementById('quiz-description').value;
    const duration = document.getElementById('quiz-duration').value;
    const editId = document.getElementById('quiz-form').getAttribute('data-edit-id');
    
    if (!title.trim()) {
        Swal.fire('Error', 'Please enter quiz title', 'error');
        return;
    }
    
    if (selectedQuestions.length === 0) {
        Swal.fire('Error', 'Please select at least one question', 'error');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'save_quiz');
    if (editId) formData.append('id', editId);
    formData.append('title', title);
    formData.append('description', description);
    formData.append('duration', duration);
    formData.append('questions', JSON.stringify(selectedQuestions.map(q => ({ id: q.id, marks: 1 }))));
    
    fetch('api/quiz_management.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(text => {
        const data = JSON.parse(text);
        if (data.success) {
            Swal.fire('Success!', editId ? 'Quiz updated successfully!' : 'Quiz created successfully!', 'success').then(() => {
                window.location.href = 'quiz_quizzes.php';
            });
        } else {
            Swal.fire('Error!', data.message, 'error');
        }
    })
    .catch(error => {
        Swal.fire('Error!', editId ? 'Failed to update quiz' : 'Failed to create quiz', 'error');
    });
}

document.addEventListener('DOMContentLoaded', function() {
    loadChapterDropdownForQuiz();
    
    // Check if editing existing quiz
    const urlParams = new URLSearchParams(window.location.search);
    const quizId = urlParams.get('quiz_id');
    if (quizId) {
        loadQuizForEdit(quizId);
    }
});

function loadQuizForEdit(quizId) {
    // Get quiz details
    fetch(`api/quiz_management.php?action=get_quizzes`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.quizzes) {
                const quiz = data.quizzes.find(q => q.id == quizId);
                if (quiz) {
                    document.getElementById('quiz-title').value = quiz.title;
                    document.getElementById('quiz-description').value = quiz.description || '';
                    document.getElementById('quiz-duration').value = quiz.duration_minutes;
                    document.getElementById('create-quiz-btn').textContent = 'Update Quiz';
                    document.getElementById('quiz-form').setAttribute('data-edit-id', quizId);
                }
            }
        });
    
    // Get quiz questions
    fetch(`api/quiz_management.php?action=get_questions&quiz_id=${quizId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.questions) {
                selectedQuestions = data.questions;
                updateSelectedQuestions();
                
                if (data.questions.length > 0) {
                    const firstQuestion = data.questions[0];
                    if (firstQuestion.chapter_id) {
                        document.getElementById('quiz-chapter').value = firstQuestion.chapter_id;
                        loadQuestionsForQuiz();
                    }
                }
            }
        })
        .catch(error => {
            console.error('Error loading quiz questions:', error);
        });
}
</script>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>