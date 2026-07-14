<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$chapter_id = $_GET['chapter_id'] ?? 0;
$page_title = 'Questions Management';
ob_start();
?>

<div class="container-fluid">
    <div class="page-header mb-4 d-none d-md-block">
        <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%); color: #333;">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-1"><i class="fas fa-question me-2"></i>Questions Management</h2>
                    <small class="opacity-75">Create and manage quiz questions</small>
                </div>
                <div class="col-md-4 text-end">
                    <a href="quiz_chapters.php" class="btn btn-light btn-sm me-2">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    <button class="btn btn-success btn-sm" onclick="showAddQuestion()">
                        <i class="fas fa-plus-circle"></i> Add Question
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="d-block d-md-none mb-3">
        <div class="card">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between">
                    <a href="quiz_chapters.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    <button class="btn btn-success btn-sm" onclick="showAddQuestion()">
                        <i class="fas fa-plus-circle"></i> Add Question
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Select Chapter to View Questions:</label>
                    <select class="form-select" id="filter-chapter" onchange="loadQuestionsByChapter()">
                        <option value="">-- Select Chapter --</option>
                    </select>
                </div>
            </div>
            
            <div class="mb-3" id="difficulty-tabs" style="display: none;">
                <ul class="nav nav-pills">
                    <li class="nav-item">
                        <a class="nav-link active" href="#" onclick="filterByDifficulty('all')" id="tab-all">All</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" onclick="filterByDifficulty('Easy')" id="tab-easy">Easy</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" onclick="filterByDifficulty('Medium')" id="tab-medium">Medium</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" onclick="filterByDifficulty('Hard')" id="tab-hard">Hard</a>
                    </li>
                </ul>
            </div>
            
            <div id="questions-list">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> Please select a chapter to view questions.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Question Modal -->
<div class="modal fade" id="questionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Question</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="question-form">
                    <div class="mb-3" id="chapter-selection">
                        <label class="form-label">Chapter</label>
                        <select class="form-select" id="question-chapter">
                            <option value="">Select Chapter</option>
                        </select>
                    </div>
                    <input type="hidden" id="selected-chapter-id">
                    <div class="mb-3">
                        <label class="form-label">Question Text</label>
                        <textarea class="form-control" id="question-text" rows="3" required></textarea>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Option A</label>
                            <input type="text" class="form-control" id="opt-a" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Option B</label>
                            <input type="text" class="form-control" id="opt-b" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Option C</label>
                            <input type="text" class="form-control" id="opt-c">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Option D</label>
                            <input type="text" class="form-control" id="opt-d">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Correct Answer</label>
                            <select class="form-select" id="correct-answer" required>
                                <option value="">Select Correct Answer</option>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="C">C</option>
                                <option value="D">D</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Difficulty</label>
                            <select class="form-select" id="question-difficulty">
                                <option value="Easy" selected>Easy</option>
                                <option value="Medium">Medium</option>
                                <option value="Hard">Hard</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Topic</label>
                        <select class="form-select" id="question-topic">
                            <option value="">Select Topic (Optional)</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="saveQuestion(true)">Save & Add Next</button>
                <button type="button" class="btn btn-primary" onclick="saveQuestion(false)">Save Question</button>
            </div>
        </div>
    </div>
</div>

<style>
#difficulty-tabs .nav-pills .nav-link {
    color: #495057;
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    margin-right: 5px;
    padding: 8px 16px;
    border-radius: 20px;
    text-decoration: none;
    transition: all 0.2s;
}

#difficulty-tabs .nav-pills .nav-link:hover {
    background-color: #e9ecef;
    color: #495057;
}

#difficulty-tabs .nav-pills .nav-link.active {
    background-color: #007bff;
    color: white;
    border-color: #007bff;
}

#difficulty-tabs .nav-pills #tab-easy.active {
    background-color: #28a745;
    border-color: #28a745;
    color: white;
}

#difficulty-tabs .nav-pills #tab-medium.active {
    background-color: #ffc107;
    border-color: #ffc107;
    color: #212529;
}

#difficulty-tabs .nav-pills #tab-hard.active {
    background-color: #dc3545;
    border-color: #dc3545;
    color: white;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let allQuestions = [];
let currentDifficultyFilter = 'all';

function loadChapterDropdownForFilter() {
    fetch('api/quiz_management.php?action=get_chapters')
        .then(response => response.json())
        .then(data => {
            let options = '<option value="">-- Select Chapter --</option>';
            if (data.chapters && data.chapters.length > 0) {
                data.chapters.forEach(chapter => {
                    const selected = chapter.id == <?= $chapter_id ?> ? 'selected' : '';
                    options += `<option value="${chapter.id}" ${selected}>${chapter.title}</option>`;
                });
            }
            document.getElementById('filter-chapter').innerHTML = options;
            
            <?php if ($chapter_id): ?>
            loadQuestionsByChapter();
            <?php endif; ?>
        })
        .catch(error => {
            console.log('Error loading chapters for dropdown:', error);
        });
}

function loadQuestionsByChapter() {
    const chapterId = document.getElementById('filter-chapter').value;
    
    if (!chapterId) {
        document.getElementById('questions-list').innerHTML = '<div class="alert alert-info"><i class="fas fa-info-circle"></i> Please select a chapter to view questions.</div>';
        document.getElementById('difficulty-tabs').style.display = 'none';
        return;
    }
    
    fetch(`api/quiz_management.php?action=get_questions&chapter=${chapterId}`)
        .then(response => response.json())
        .then(data => {
            allQuestions = data.questions || [];
            
            if (allQuestions.length > 0) {
                document.getElementById('difficulty-tabs').style.display = 'block';
                displayFilteredQuestions();
            } else {
                document.getElementById('questions-list').innerHTML = '<div class="alert alert-info">No questions found in this chapter. Add some questions!</div>';
                document.getElementById('difficulty-tabs').style.display = 'none';
            }
        })
        .catch(error => {
            document.getElementById('questions-list').innerHTML = '<div class="alert alert-danger">Error loading questions</div>';
            document.getElementById('difficulty-tabs').style.display = 'none';
        });
}

function filterByDifficulty(difficulty) {
    currentDifficultyFilter = difficulty;
    
    document.querySelectorAll('#difficulty-tabs .nav-link').forEach(tab => {
        tab.classList.remove('active');
    });
    document.getElementById(`tab-${difficulty.toLowerCase()}`).classList.add('active');
    
    displayFilteredQuestions();
}

function displayFilteredQuestions() {
    let filteredQuestions = allQuestions;
    
    if (currentDifficultyFilter !== 'all') {
        filteredQuestions = allQuestions.filter(q => q.difficulty === currentDifficultyFilter);
    }
    
    let html = '';
    if (filteredQuestions.length > 0) {
        filteredQuestions.forEach((question, index) => {
            html += `
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; font-size: 14px; font-weight: bold;">
                                    ${index + 1}
                                </div>
                                <span class="badge ${question.difficulty === 'Easy' ? 'bg-success' : question.difficulty === 'Medium' ? 'bg-warning' : 'bg-danger'}">${question.difficulty}</span>
                            </div>
                            <div class="btn-group">
                                <button class="btn btn-outline-primary btn-sm" onclick="editQuestion(${question.id})">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="btn btn-outline-danger btn-sm" onclick="deleteQuestion(${question.id})">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                        <h6 class="mb-3">${question.question_text}</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="p-2 mb-2 border rounded bg-light ${question.correct === 'A' ? 'text-success fw-bold' : ''}">
                                    <strong>A)</strong> ${question.opt_a}
                                </div>
                                <div class="p-2 mb-2 border rounded bg-light ${question.correct === 'B' ? 'text-success fw-bold' : ''}">
                                    <strong>B)</strong> ${question.opt_b}
                                </div>
                            </div>
                            <div class="col-md-6">
                                ${question.opt_c ? `<div class="p-2 mb-2 border rounded bg-light ${question.correct === 'C' ? 'text-success fw-bold' : ''}"><strong>C)</strong> ${question.opt_c}</div>` : ''}
                                ${question.opt_d ? `<div class="p-2 mb-2 border rounded bg-light ${question.correct === 'D' ? 'text-success fw-bold' : ''}"><strong>D)</strong> ${question.opt_d}</div>` : ''}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
    } else {
        html = `<div class="alert alert-info">No ${currentDifficultyFilter === 'all' ? '' : currentDifficultyFilter.toLowerCase()} questions found in this chapter.</div>`;
    }
    
    document.getElementById('questions-list').innerHTML = html;
}

function showAddQuestion() {
    resetQuestionModal();
    
    const selectedChapterId = document.getElementById('filter-chapter')?.value;
    
    if (selectedChapterId) {
        const chapterSelect = document.getElementById('filter-chapter');
        const chapterName = chapterSelect.options[chapterSelect.selectedIndex].text;
        
        document.getElementById('chapter-selection').style.display = 'none';
        document.getElementById('selected-chapter-id').value = selectedChapterId;
        document.querySelector('#questionModal .modal-title').textContent = `Add Question to: ${chapterName}`;
        
        loadTopicsForQuestion(selectedChapterId);
    } else {
        document.getElementById('chapter-selection').style.display = 'block';
        document.getElementById('selected-chapter-id').value = '';
        document.querySelector('#questionModal .modal-title').textContent = 'Add Question';
        
        fetch('api/quiz_management.php?action=get_chapters')
            .then(response => response.json())
            .then(data => {
                let options = '<option value="">Select Chapter</option>';
                if (data.chapters && data.chapters.length > 0) {
                    data.chapters.forEach(chapter => {
                        options += `<option value="${chapter.id}">${chapter.title}</option>`;
                    });
                }
                document.getElementById('question-chapter').innerHTML = options;
            });
    }
    
    document.getElementById('question-form').reset();
    new bootstrap.Modal(document.getElementById('questionModal')).show();
}

function resetQuestionModal() {
    document.getElementById('questionModal').removeAttribute('data-edit-id');
    document.querySelector('#questionModal .btn-primary').textContent = 'Save Question';
    document.querySelector('#questionModal .btn-success').textContent = 'Save & Add Next';
}

function saveQuestion(addNext = false) {
    const chapterId = document.getElementById('selected-chapter-id').value || document.getElementById('question-chapter').value;
    const editId = document.getElementById('questionModal').getAttribute('data-edit-id');
    
    const formData = new FormData();
    formData.append('action', editId ? 'update_question' : 'add_question');
    if (editId) formData.append('id', editId);
    formData.append('chapter_id', chapterId);
    formData.append('question_text', document.getElementById('question-text').value);
    formData.append('opt_a', document.getElementById('opt-a').value);
    formData.append('opt_b', document.getElementById('opt-b').value);
    formData.append('opt_c', document.getElementById('opt-c').value);
    formData.append('opt_d', document.getElementById('opt-d').value);
    formData.append('correct', document.getElementById('correct-answer').value);
    formData.append('difficulty', document.getElementById('question-difficulty').value);
    formData.append('topic_id', document.getElementById('question-topic').value);
    formData.append('tags', '');
    
    fetch('api/quiz_management.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire('Success!', editId ? 'Question updated successfully!' : 'Question added successfully!', 'success');
            
            if (addNext && !editId) {
                document.getElementById('question-text').value = '';
                document.getElementById('opt-a').value = '';
                document.getElementById('opt-b').value = '';
                document.getElementById('opt-c').value = '';
                document.getElementById('opt-d').value = '';
                document.getElementById('correct-answer').value = '';
                document.getElementById('question-difficulty').value = 'Easy';
            } else {
                bootstrap.Modal.getInstance(document.getElementById('questionModal')).hide();
                resetQuestionModal();
            }
            
            loadQuestionsByChapter();
        } else {
            Swal.fire('Error!', data.message, 'error');
        }
    })
    .catch(error => {
        Swal.fire('Error!', 'Failed to save question', 'error');
    });
}

function editQuestion(questionId) {
    fetch(`api/quiz_management.php?action=get_question&id=${questionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.question) {
                const question = data.question;
                
                document.getElementById('chapter-selection').style.display = 'block';
                document.getElementById('selected-chapter-id').value = '';
                document.querySelector('#questionModal .modal-title').textContent = 'Edit Question';
                
                fetch('api/quiz_management.php?action=get_chapters')
                    .then(response => response.json())
                    .then(data => {
                        let options = '<option value="">Select Chapter</option>';
                        if (data.chapters && data.chapters.length > 0) {
                            data.chapters.forEach(chapter => {
                                const selected = chapter.id == question.chapter_id ? 'selected' : '';
                                options += `<option value="${chapter.id}" ${selected}>${chapter.title}</option>`;
                            });
                        }
                        document.getElementById('question-chapter').innerHTML = options;
                        
                        if (question.chapter_id) {
                            loadTopicsForQuestion(question.chapter_id, question.topic_id);
                        }
                    });
                
                document.getElementById('question-text').value = question.question_text;
                document.getElementById('opt-a').value = question.opt_a;
                document.getElementById('opt-b').value = question.opt_b;
                document.getElementById('opt-c').value = question.opt_c || '';
                document.getElementById('opt-d').value = question.opt_d || '';
                document.getElementById('correct-answer').value = question.correct;
                document.getElementById('question-difficulty').value = question.difficulty;
                
                document.getElementById('question-chapter').addEventListener('change', function() {
                    loadTopicsForQuestion(this.value);
                });
                
                document.getElementById('questionModal').setAttribute('data-edit-id', questionId);
                document.querySelector('#questionModal .btn-primary').textContent = 'Update Question';
                document.querySelector('#questionModal .btn-success').textContent = 'Update & Add Next';
                
                new bootstrap.Modal(document.getElementById('questionModal')).show();
            } else {
                Swal.fire('Error!', 'Error loading question data', 'error');
            }
        })
        .catch(error => {
            Swal.fire('Error!', 'Error loading question', 'error');
        });
}

function deleteQuestion(questionId) {
    Swal.fire({
        title: 'Delete Question?',
        text: 'This action cannot be undone!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'delete_question');
            formData.append('id', questionId);
            
            fetch('api/quiz_management.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Deleted!', 'Question deleted successfully!', 'success');
                    loadQuestionsByChapter();
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            })
            .catch(error => {
                Swal.fire('Error!', 'Failed to delete question', 'error');
            });
        }
    });
}

function loadTopicsForQuestion(chapterId, selectedTopicId = null) {
    const topicSelect = document.getElementById('question-topic');
    
    if (!chapterId) {
        topicSelect.innerHTML = '<option value="">Select Topic (Optional)</option>';
        return;
    }
    
    fetch(`api/quiz_management.php?action=get_topics&chapter_id=${chapterId}`)
        .then(response => response.json())
        .then(data => {
            let options = '<option value="">Select Topic (Optional)</option>';
            if (data.success && data.topics && data.topics.length > 0) {
                data.topics.forEach(topic => {
                    const selected = topic.id == selectedTopicId ? 'selected' : '';
                    options += `<option value="${topic.id}" ${selected}>${topic.title}</option>`;
                });
            }
            topicSelect.innerHTML = options;
        })
        .catch(error => {
            topicSelect.innerHTML = '<option value="">Select Topic (Optional)</option>';
        });
}

document.addEventListener('DOMContentLoaded', function() {
    loadChapterDropdownForFilter();
});
</script>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>