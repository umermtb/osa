<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$page_title = 'Quiz Management';
ob_start();
?>

<div class="container-fluid">
    <h2><i class="fas fa-question-circle"></i> Quiz Management</h2>
    
    <div class="quiz-tabs-container mt-4">
        <div class="quiz-tabs" id="quizTabs">
            <a class="quiz-tab" href="quiz_chapters.php">
                <i class="fas fa-book"></i>
                <span>Chapters</span>
            </a>
            <a class="quiz-tab" href="quiz_topics.php">
                <i class="fas fa-tags"></i>
                <span>Topics</span>
            </a>
            <a class="quiz-tab" href="quiz_questions.php">
                <i class="fas fa-question"></i>
                <span>Questions</span>
            </a>
            <a class="quiz-tab" href="quiz_builder.php">
                <i class="fas fa-puzzle-piece"></i>
                <span>Builder</span>
            </a>
            <a class="quiz-tab active" href="quiz_simple.php">
                <i class="fas fa-list"></i>
                <span>Quizzes</span>
            </a>
        </div>
    </div>
    
    <div class="alert alert-info mt-4">
        <i class="fas fa-info-circle"></i> 
        Quiz Management has been reorganized into separate sections. Use the tabs above to navigate to different areas.
    </div>
    
    <div class="row mt-4">
        <div class="col-md-12">

            <!-- Chapters Tab -->
            <div id="chapters-tab" class="tab-content-area">
                <div class="card">
                    <div class="card-header d-flex justify-content-between">
                        <h5>My Chapters</h5>
                        <button class="btn btn-success btn-sm" onclick="showAddChapter()"><i class="fas fa-plus-circle"></i> Add New Chapter</button>
                    </div>
                    <div class="card-body">
                        <div id="chapters-list">Loading chapters...</div>
                    </div>
                </div>
            </div>
            
            <!-- Topics Tab -->
            <div id="topics-tab" class="tab-content-area" style="display:none;">
                <div class="card">
                    <div class="card-header d-flex justify-content-between">
                        <h5>Topics Management</h5>
                        <button class="btn btn-success btn-sm" onclick="showAddTopic()"><i class="fas fa-plus-circle"></i> Add New Topic</button>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Select Chapter to View Topics:</label>
                                <select class="form-select" id="topics-chapter-filter" onchange="loadTopicsByChapter()">
                                    <option value="">-- Select Chapter --</option>
                                </select>
                            </div>
                        </div>
                        <div id="topics-list">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> Please select a chapter to view topics.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Questions Tab -->
            <div id="questions-tab" class="tab-content-area" style="display:none;">
                <div class="card">
                    <div class="card-header d-flex justify-content-between">
                        <h5>All Questions</h5>
                        <button class="btn btn-success btn-sm" onclick="showAddQuestion()"><i class="fas fa-plus-circle"></i> Add New Question</button>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Select Chapter to View Questions:</label>
                                <select class="form-select" id="filter-chapter" onchange="loadQuestionsByChapter()">
                                    <option value="">-- Select Chapter --</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Difficulty Filter Tabs -->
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
            
            <!-- Quiz Builder Tab -->
            <div id="builder-tab" class="tab-content-area" style="display:none;">
                <div class="card">
                    <div class="card-header">
                        <h5>Quiz Builder</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Quiz Details</h6>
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
            
            <!-- My Quizzes Tab -->
            <div id="quizzes-tab" class="tab-content-area" style="display:none;">
                <div class="card">
                    <div class="card-header">
                        <h5>My Quizzes</h5>
                    </div>
                    <div class="card-body">
                        <div id="quizzes-list">Loading quizzes...</div>
                    </div>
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

<!-- Chapter Edit Modal -->
<div class="modal fade" id="chapterEditModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Chapter</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="chapter-edit-form">
                    <div class="mb-3">
                        <label class="form-label">Chapter Title</label>
                        <input type="text" class="form-control" id="edit-chapter-title" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" id="edit-chapter-description" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="updateChapter()">Update Chapter</button>
            </div>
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

<style>
.quiz-tabs-container {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
    -ms-overflow-style: none;
}

.quiz-tabs-container::-webkit-scrollbar {
    display: none;
}

.quiz-tabs {
    display: flex;
    gap: 8px;
    min-width: max-content;
    padding-bottom: 10px;
}

.quiz-tab {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 12px 16px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border: 2px solid #dee2e6;
    border-radius: 15px;
    text-decoration: none;
    color: #495057;
    font-weight: 500;
    transition: all 0.3s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    min-width: 80px;
    white-space: nowrap;
}

.quiz-tab i {
    font-size: 18px;
    margin-bottom: 4px;
}

.quiz-tab span {
    font-size: 12px;
    text-align: center;
}

.quiz-tab:hover {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
    border-color: #007bff;
    box-shadow: 0 4px 8px rgba(0,123,255,0.3);
    text-decoration: none;
}

.quiz-tab.active {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    color: white;
    border-color: #28a745;
    box-shadow: 0 4px 12px rgba(40,167,69,0.4);
}

@media (max-width: 768px) {
    .quiz-tab {
        min-width: 70px;
        padding: 10px 12px;
    }
    .quiz-tab i {
        font-size: 16px;
    }
    .quiz-tab span {
        font-size: 11px;
    }
}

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
function showTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content-area').forEach(tab => {
        tab.style.display = 'none';
    });
    
    // Remove active class from all quiz tabs
    document.querySelectorAll('.quiz-tab').forEach(link => {
        link.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName + '-tab').style.display = 'block';
    
    // Add active class to clicked link
    if (event && event.target) {
        const clickedTab = event.target.closest('.quiz-tab');
        if (clickedTab) clickedTab.classList.add('active');
    } else {
        // Find and activate the correct tab link when called programmatically
        document.querySelectorAll('.quiz-tab').forEach(link => {
            if (link.onclick && link.onclick.toString().includes(`showTab('${tabName}')`)) {
                link.classList.add('active');
            }
        });
    }
    
    // Load data for specific tabs
    if (tabName === 'chapters') loadChapters();
    if (tabName === 'topics') {
        loadChapterDropdownForTopics();
    }
    if (tabName === 'questions') {
        loadChapterDropdownForFilter();
    }
    if (tabName === 'builder') {
        loadChapterDropdownForQuiz();
    }
    if (tabName === 'quizzes') {
        loadMyQuizzes();
    }
}

function loadChapters() {
    fetch('api/quiz_management.php?action=get_chapters')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.chapters && data.chapters.length > 0) {
                Promise.all(data.chapters.map(chapter => 
                    fetch(`api/quiz_management.php?action=get_questions&chapter=${chapter.id}`)
                        .then(response => response.json())
                        .then(questionData => {
                            const questions = questionData.questions || [];
                            const easy = questions.filter(q => q.difficulty === 'Easy').length;
                            const medium = questions.filter(q => q.difficulty === 'Medium').length;
                            const hard = questions.filter(q => q.difficulty === 'Hard').length;
                            const total = questions.length;
                            
                            return {
                                ...chapter,
                                questionStats: { total, easy, medium, hard }
                            };
                        })
                        .catch(() => ({ ...chapter, questionStats: { total: 0, easy: 0, medium: 0, hard: 0 } }))
                )).then(chaptersWithStats => {
                    let html = '';
                    chaptersWithStats.forEach(chapter => {
                        const stats = chapter.questionStats;
                    html += `
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5>${chapter.title}</h5>
                                    <div class="btn-group">
                                        <button class="btn btn-outline-primary btn-sm" onclick="editChapter(${chapter.id})" data-title="${chapter.title}" data-description="${chapter.description || ''}">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn btn-outline-danger btn-sm" onclick="deleteChapter(${chapter.id})">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                                <p class="text-muted">${chapter.description || 'No description'}</p>
                                <div class="mb-2">
                                    ${chapter.subject_name ? `<span class="badge bg-primary me-1">Subject: ${chapter.subject_name}</span>` : ''}
                                    <span class="badge bg-info me-1">
                                        <i class="fas fa-question-circle"></i> ${stats.total} Questions
                                    </span>
                                    ${stats.easy > 0 ? `<span class="badge bg-success me-1">Easy: ${stats.easy}</span>` : ''}
                                    ${stats.medium > 0 ? `<span class="badge bg-warning me-1">Medium: ${stats.medium}</span>` : ''}
                                    ${stats.hard > 0 ? `<span class="badge bg-danger me-1">Hard: ${stats.hard}</span>` : ''}
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">Created: ${new Date(chapter.created_at).toLocaleDateString()}</small>
                                    <div class="btn-group">
                                        <button class="btn btn-outline-success btn-sm" onclick="addQuestionToChapter(${chapter.id}, '${chapter.title}')">
                                            <i class="fas fa-plus"></i> Add Questions
                                        </button>
                                        <button class="btn btn-outline-info btn-sm" onclick="viewChapterQuestions(${chapter.id}, '${chapter.title}')">
                                            <i class="fas fa-eye"></i> View Questions
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    });
                    document.getElementById('chapters-list').innerHTML = html;
                });
            } else {
                document.getElementById('chapters-list').innerHTML = '<div class="alert alert-info">No chapters found. Create your first chapter!</div>';
            }
        })
        .catch(error => {
            document.getElementById('chapters-list').innerHTML = '<div class="alert alert-danger">Error loading chapters</div>';
        });
}

let allQuestions = [];
let currentDifficultyFilter = 'all';

// Load questions by chapter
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
    
    // Update active tab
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

// Load questions (for backward compatibility)
function loadQuestions() {
    loadQuestionsByChapter();
}

function showAddChapter() {
    if (typeof Swal === 'undefined') {
        alert('SweetAlert not loaded. Using basic prompt.');
        const title = prompt('Enter chapter title:');
        if (title) {
            const description = prompt('Enter description (optional):') || '';
            addChapterBasic(title, description);
        }
        return;
    }
    
    Swal.fire({
        title: 'Add New Chapter',
        html: `
            <div style="text-align: left; margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Chapter Title *</label>
                <input id="swal-title" class="swal2-input" placeholder="Enter chapter title" required style="margin: 0; width: 100%; font-size: 16px;">
            </div>
            <div style="text-align: left;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Description</label>
                <textarea id="swal-description" class="swal2-textarea" placeholder="Enter description (optional)" style="margin: 0; width: 100%; height: 80px; font-size: 14px; resize: vertical;"></textarea>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Add Chapter',
        preConfirm: () => {
            const title = document.getElementById('swal-title').value;
            const description = document.getElementById('swal-description').value;
            
            if (!title.trim()) {
                Swal.showValidationMessage('Please enter chapter title');
                return false;
            }
            
            return { title, description };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'add_chapter');
            formData.append('title', result.value.title);
            formData.append('description', result.value.description);
            
            fetch('api/quiz_management.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', 'Chapter added successfully!', 'success');
                    loadChapters();
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            });
        }
    });
}

function loadChapterDropdownForFilter() {
    fetch('api/quiz_management.php?action=get_chapters')
        .then(response => response.json())
        .then(data => {
            let options = '<option value="">-- Select Chapter --</option>';
            if (data.chapters && data.chapters.length > 0) {
                data.chapters.forEach(chapter => {
                    options += `<option value="${chapter.id}">${chapter.title}</option>`;
                });
            }
            document.getElementById('filter-chapter').innerHTML = options;
        })
        .catch(error => {
            console.log('Error loading chapters for dropdown:', error);
        });
}

function loadChapterDropdown() {
    loadChapterDropdownForFilter();
}

function resetQuestionModal() {
    document.getElementById('questionModal').removeAttribute('data-edit-id');
    document.querySelector('#questionModal .btn-primary').textContent = 'Save Question';
    document.querySelector('#questionModal .btn-success').textContent = 'Save & Add Next';
}

function showAddQuestion() {
    resetQuestionModal();
    
    // Check if we're in All Questions tab and a chapter is selected
    const currentTab = document.querySelector('.tab-content-area:not([style*="display: none"])');
    const isAllQuestionsTab = currentTab && currentTab.id === 'questions-tab';
    const selectedChapterId = document.getElementById('filter-chapter')?.value;
    
    if (isAllQuestionsTab && selectedChapterId) {
        // Get chapter name for header
        const chapterSelect = document.getElementById('filter-chapter');
        const chapterName = chapterSelect.options[chapterSelect.selectedIndex].text;
        
        // Hide chapter selection and show chapter name in header
        document.getElementById('chapter-selection').style.display = 'none';
        document.getElementById('selected-chapter-id').value = selectedChapterId;
        document.querySelector('#questionModal .modal-title').textContent = `Add Question to: ${chapterName}`;
    } else {
        // Show chapter selection dropdown
        document.getElementById('chapter-selection').style.display = 'block';
        document.getElementById('selected-chapter-id').value = '';
        document.querySelector('#questionModal .modal-title').textContent = 'Add Question';
        
        // Load chapters in modal dropdown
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
    
    // Clear form
    document.getElementById('question-form').reset();
    
    // Show modal
    new bootstrap.Modal(document.getElementById('questionModal')).show();
}

function addQuestionToChapter(chapterId, chapterTitle) {
    resetQuestionModal();
    
    // Hide chapter selection and show chapter name in header
    document.getElementById('chapter-selection').style.display = 'none';
    document.getElementById('selected-chapter-id').value = chapterId;
    document.querySelector('#questionModal .modal-title').textContent = `Add Question to: ${chapterTitle}`;
    
    // Clear form
    document.getElementById('question-form').reset();
    
    // Load topics for the selected chapter
    loadTopicsForQuestion(chapterId);
    
    // Show modal
    new bootstrap.Modal(document.getElementById('questionModal')).show();
}

let editingChapterId = null;

function editChapter(id) {
    const button = event.target.closest('button');
    const title = button.getAttribute('data-title');
    const description = button.getAttribute('data-description');
    
    if (typeof Swal === 'undefined') {
        alert('SweetAlert not loaded. Using basic prompt.');
        const newTitle = prompt('Edit chapter title:', title);
        if (newTitle && newTitle !== title) {
            const newDescription = prompt('Edit description:', description);
            updateChapterBasic(id, newTitle, newDescription);
        }
        return;
    }
    
    Swal.fire({
        title: 'Edit Chapter',
        html: `
            <div style="text-align: left; margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Chapter Title *</label>
                <input id="swal-edit-title" class="swal2-input" placeholder="Enter chapter title" value="${title}" required style="margin: 0; width: 100%; font-size: 16px;">
            </div>
            <div style="text-align: left;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Description</label>
                <textarea id="swal-edit-description" class="swal2-textarea" placeholder="Enter description (optional)" style="margin: 0; width: 100%; height: 80px; font-size: 14px; resize: vertical;">${description}</textarea>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Update Chapter',
        preConfirm: () => {
            const newTitle = document.getElementById('swal-edit-title').value;
            const newDescription = document.getElementById('swal-edit-description').value;
            
            if (!newTitle.trim()) {
                Swal.showValidationMessage('Please enter chapter title');
                return false;
            }
            
            return { title: newTitle, description: newDescription };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'update_chapter');
            formData.append('id', id);
            formData.append('title', result.value.title);
            formData.append('description', result.value.description);
            
            fetch('api/quiz_management.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', 'Chapter updated successfully!', 'success');
                    loadChapters();
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            })
            .catch(error => {
                Swal.fire('Error!', 'Failed to update chapter', 'error');
            });
        }
    });
}

function deleteChapter(id) {
    Swal.fire({
        title: 'Delete Chapter?',
        text: 'This will also delete all questions in this chapter. This action cannot be undone!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'delete_chapter');
            formData.append('id', id);
            
            fetch('api/quiz_management.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Deleted!', 'Chapter deleted successfully!', 'success');
                    loadChapters();
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            })
            .catch(error => {
                Swal.fire('Error!', 'Failed to delete chapter', 'error');
            });
        }
    });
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
            if (typeof Swal !== 'undefined') {
                Swal.fire('Success!', editId ? 'Question updated successfully!' : 'Question added successfully!', 'success');
            } else {
                alert(editId ? 'Question updated successfully!' : 'Question added successfully!');
            }
            
            if (addNext && !editId) {
                // Clear form for next question but keep modal open
                document.getElementById('question-text').value = '';
                document.getElementById('opt-a').value = '';
                document.getElementById('opt-b').value = '';
                document.getElementById('opt-c').value = '';
                document.getElementById('opt-d').value = '';
                document.getElementById('correct-answer').value = '';
                document.getElementById('question-difficulty').value = 'Easy';
            } else {
                // Close modal and reset
                bootstrap.Modal.getInstance(document.getElementById('questionModal')).hide();
                resetQuestionModal();
            }
            
            loadQuestions();
            loadChapters(); // Refresh chapter stats
        } else {
            if (typeof Swal !== 'undefined') {
                Swal.fire('Error!', data.message, 'error');
            } else {
                alert('Error: ' + data.message);
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        if (typeof Swal !== 'undefined') {
            Swal.fire('Error!', 'Failed to save question', 'error');
        } else {
            alert('Error adding question');
        }
    });
}

function editQuestion(questionId) {
    // Get question data first
    fetch(`api/quiz_management.php?action=get_question&id=${questionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.question) {
                const question = data.question;
                
                // Show chapter selection dropdown
                document.getElementById('chapter-selection').style.display = 'block';
                document.getElementById('selected-chapter-id').value = '';
                document.querySelector('#questionModal .modal-title').textContent = 'Edit Question';
                
                // Load chapters and pre-select current chapter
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
                        
                        // Load topics for the selected chapter
                        if (question.chapter_id) {
                            loadTopicsForQuestion(question.chapter_id, question.topic_id);
                        }
                    });
                
                // Fill form with existing data
                document.getElementById('question-text').value = question.question_text;
                document.getElementById('opt-a').value = question.opt_a;
                document.getElementById('opt-b').value = question.opt_b;
                document.getElementById('opt-c').value = question.opt_c || '';
                document.getElementById('opt-d').value = question.opt_d || '';
                document.getElementById('correct-answer').value = question.correct;
                document.getElementById('question-difficulty').value = question.difficulty;
                
                // Add chapter change listener for topic loading
                document.getElementById('question-chapter').addEventListener('change', function() {
                    loadTopicsForQuestion(this.value);
                });
                
                // Store question ID for update
                document.getElementById('questionModal').setAttribute('data-edit-id', questionId);
                
                // Change save button text
                document.querySelector('#questionModal .btn-primary').textContent = 'Update Question';
                document.querySelector('#questionModal .btn-success').textContent = 'Update & Add Next';
                
                // Show modal
                new bootstrap.Modal(document.getElementById('questionModal')).show();
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Error!', 'Error loading question data', 'error');
                } else {
                    alert('Error loading question data');
                }
            }
        })
        .catch(error => {
            if (typeof Swal !== 'undefined') {
                Swal.fire('Error!', 'Error loading question', 'error');
            } else {
                alert('Error loading question');
            }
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
                    loadChapters(); // Refresh chapter stats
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

function addChapterBasic(title, description) {
    const formData = new FormData();
    formData.append('action', 'add_chapter');
    formData.append('title', title);
    formData.append('description', description);
    
    fetch('api/quiz_management.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Chapter added successfully!');
            loadChapters();
        } else {
            alert('Error: ' + data.message);
        }
    });
}

function updateChapterBasic(id, title, description) {
    const formData = new FormData();
    formData.append('action', 'update_chapter');
    formData.append('id', id);
    formData.append('title', title);
    formData.append('description', description);
    
    fetch('api/quiz_management.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Chapter updated successfully!');
            loadChapters();
        } else {
            alert('Error: ' + data.message);
        }
    });
}

function viewChapterQuestions(chapterId, chapterTitle) {
    // Switch to All Questions tab
    showTab('questions');
    
    // Reset difficulty filter
    currentDifficultyFilter = 'all';
    
    // Set the chapter in dropdown and load questions
    setTimeout(() => {
        document.getElementById('filter-chapter').value = chapterId;
        loadQuestionsByChapter();
    }, 100);
}

function viewTopicQuestions(chapterId, topicId, topicTitle) {
    // Switch to All Questions tab
    showTab('questions');
    
    // Reset difficulty filter
    currentDifficultyFilter = 'all';
    
    // Set the chapter in dropdown
    document.getElementById('filter-chapter').value = chapterId;
    
    // Load questions and filter by topic
    fetch(`api/quiz_management.php?action=get_questions&chapter=${chapterId}`)
        .then(response => response.json())
        .then(data => {
            const allChapterQuestions = data.questions || [];
            const topicQuestions = allChapterQuestions.filter(q => q.topic_id == topicId);
            allQuestions = topicQuestions;
            
            if (topicQuestions.length > 0) {
                document.getElementById('difficulty-tabs').style.display = 'block';
                displayFilteredQuestions();
                
                // Update tab title
                document.querySelector('#questions-tab .card-header h5').textContent = `Questions in Topic: ${topicTitle}`;
            } else {
                document.getElementById('questions-list').innerHTML = `<div class="alert alert-info">No questions found in topic "${topicTitle}". Add some questions!</div>`;
                document.getElementById('difficulty-tabs').style.display = 'none';
            }
        })
        .catch(error => {
            document.getElementById('questions-list').innerHTML = '<div class="alert alert-danger">Error loading questions</div>';
            document.getElementById('difficulty-tabs').style.display = 'none';
        });
}

// Topics Management Functions
function loadChapterDropdownForTopics() {
    fetch('api/quiz_management.php?action=get_chapters')
        .then(response => response.json())
        .then(data => {
            let options = '<option value="">-- Select Chapter --</option>';
            if (data.chapters && data.chapters.length > 0) {
                data.chapters.forEach(chapter => {
                    options += `<option value="${chapter.id}">${chapter.title}</option>`;
                });
            }
            document.getElementById('topics-chapter-filter').innerHTML = options;
        });
}

function loadTopicsByChapter() {
    const chapterId = document.getElementById('topics-chapter-filter').value;
    
    if (!chapterId) {
        document.getElementById('topics-list').innerHTML = '<div class="alert alert-info"><i class="fas fa-info-circle"></i> Please select a chapter to view topics.</div>';
        return;
    }
    
    fetch(`api/quiz_management.php?action=get_topics&chapter_id=${chapterId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.topics && data.topics.length > 0) {
                Promise.all(data.topics.map(topic => 
                    fetch(`api/quiz_management.php?action=get_questions&chapter=${chapterId}`)
                        .then(response => response.json())
                        .then(questionData => {
                            const questions = questionData.questions || [];
                            const topicQuestions = questions.filter(q => q.topic_id == topic.id);
                            const easy = topicQuestions.filter(q => q.difficulty === 'Easy').length;
                            const medium = topicQuestions.filter(q => q.difficulty === 'Medium').length;
                            const hard = topicQuestions.filter(q => q.difficulty === 'Hard').length;
                            const total = topicQuestions.length;
                            
                            return {
                                ...topic,
                                questionStats: { total, easy, medium, hard }
                            };
                        })
                        .catch(() => ({ ...topic, questionStats: { total: 0, easy: 0, medium: 0, hard: 0 } }))
                )).then(topicsWithStats => {
                    let html = '';
                    topicsWithStats.forEach(topic => {
                        const stats = topic.questionStats;
                        html += `
                            <div class="card mb-2">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="card-title">${topic.title}</h6>
                                            <p class="card-text text-muted">${topic.description || 'No description'}</p>
                                            <div class="mb-2">
                                                <span class="badge bg-secondary me-1">Chapter: ${topic.chapter_title}</span>
                                                ${topic.class_name ? `<span class="badge bg-primary me-1">Class: ${topic.class_name}</span>` : ''}
                                                ${topic.subject_name ? `<span class="badge bg-success me-1">Subject: ${topic.subject_name}</span>` : ''}
                                            </div>
                                            <div class="mb-2">
                                                <span class="badge bg-info me-1">
                                                    <i class="fas fa-question-circle"></i> ${stats.total} Questions
                                                </span>
                                                ${stats.easy > 0 ? `<span class="badge bg-success me-1">Easy: ${stats.easy}</span>` : ''}
                                                ${stats.medium > 0 ? `<span class="badge bg-warning me-1">Medium: ${stats.medium}</span>` : ''}
                                                ${stats.hard > 0 ? `<span class="badge bg-danger me-1">Hard: ${stats.hard}</span>` : ''}
                                            </div>
                                            <small class="text-muted">Created: ${new Date(topic.created_at).toLocaleDateString()}</small>
                                        </div>
                                        <div class="btn-group">
                                            <button class="btn btn-outline-info btn-sm" onclick="viewTopicQuestions(${chapterId}, ${topic.id}, '${topic.title}')">
                                                <i class="fas fa-eye"></i> View Questions
                                            </button>
                                            <button class="btn btn-outline-primary btn-sm" onclick="editTopic(${topic.id}, '${topic.title.replace(/'/g, "\\'").replace(/"/g, '\\"')}', '${(topic.description || '').replace(/'/g, "\\'").replace(/"/g, '\\"')}')">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button class="btn btn-outline-danger btn-sm" onclick="deleteTopic(${topic.id})">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    document.getElementById('topics-list').innerHTML = html;
                });
            } else {
                document.getElementById('topics-list').innerHTML = '<div class="alert alert-info">No topics found in this chapter. Add some topics!</div>';
            }
        })
        .catch(error => {
            document.getElementById('topics-list').innerHTML = '<div class="alert alert-danger">Error loading topics</div>';
        });
}

function showAddTopic() {
    const selectedChapter = document.getElementById('topics-chapter-filter').value;
    
    if (!selectedChapter) {
        Swal.fire('Info', 'Please select a chapter first', 'info');
        return;
    }
    
    const chapterName = document.getElementById('topics-chapter-filter').options[document.getElementById('topics-chapter-filter').selectedIndex].text;
    
    Swal.fire({
        title: `Add Topic to: ${chapterName}`,
        html: `
            <div style="text-align: left; margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Topic Title *</label>
                <input id="swal-topic-title" class="swal2-input" placeholder="Enter topic title" required style="margin: 0; width: 100%; font-size: 16px;">
            </div>
            <div style="text-align: left;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Description</label>
                <textarea id="swal-topic-description" class="swal2-textarea" placeholder="Enter description (optional)" style="margin: 0; width: 100%; height: 80px; font-size: 14px; resize: vertical;"></textarea>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Add Topic',
        preConfirm: () => {
            const title = document.getElementById('swal-topic-title').value;
            const description = document.getElementById('swal-topic-description').value;
            
            if (!title.trim()) {
                Swal.showValidationMessage('Please enter topic title');
                return false;
            }
            
            return { title, description };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'add_topic');
            formData.append('chapter_id', selectedChapter);
            formData.append('title', result.value.title);
            formData.append('description', result.value.description);
            
            fetch('api/quiz_management.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', 'Topic added successfully!', 'success');
                    loadTopicsByChapter();
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            });
        }
    });
}

function editTopic(id, title, description) {
    Swal.fire({
        title: 'Edit Topic',
        html: `
            <div style="text-align: left; margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Topic Title *</label>
                <input id="swal-edit-topic-title" class="swal2-input" placeholder="Enter topic title" value="${title}" required style="margin: 0; width: 100%; font-size: 16px;">
            </div>
            <div style="text-align: left;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold; color: #333;">Description</label>
                <textarea id="swal-edit-topic-description" class="swal2-textarea" placeholder="Enter description (optional)" style="margin: 0; width: 100%; height: 80px; font-size: 14px; resize: vertical;">${description}</textarea>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Update Topic',
        preConfirm: () => {
            const newTitle = document.getElementById('swal-edit-topic-title').value;
            const newDescription = document.getElementById('swal-edit-topic-description').value;
            
            if (!newTitle.trim()) {
                Swal.showValidationMessage('Please enter topic title');
                return false;
            }
            
            return { title: newTitle, description: newDescription };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'update_topic');
            formData.append('id', id);
            formData.append('title', result.value.title);
            formData.append('description', result.value.description);
            
            fetch('api/quiz_management.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Success!', 'Topic updated successfully!', 'success');
                    loadTopicsByChapter();
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            });
        }
    });
}

function deleteTopic(id) {
    Swal.fire({
        title: 'Delete Topic?',
        text: 'This action cannot be undone!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'delete_topic');
            formData.append('id', id);
            
            fetch('api/quiz_management.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Deleted!', 'Topic deleted successfully!', 'success');
                    loadTopicsByChapter();
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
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
            console.error('Error loading topics:', error);
            topicSelect.innerHTML = '<option value="">Select Topic (Optional)</option>';
        });
}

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
                loadQuestionsForQuiz(); // Refresh to update button states
            }
        });
}

function removeQuestion(questionId) {
    selectedQuestions = selectedQuestions.filter(q => q.id !== questionId);
    updateSelectedQuestions();
    loadQuestionsForQuiz(); // Refresh to update button states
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
        console.log('Server response:', text);
        const data = JSON.parse(text);
        if (data.success) {
            Swal.fire('Success!', editId ? 'Quiz updated successfully!' : 'Quiz created successfully!', 'success');
            
            // Clear form
            document.getElementById('quiz-form').reset();
            document.getElementById('quiz-form').removeAttribute('data-edit-id');
            document.getElementById('quiz-duration').value = '30';
            document.getElementById('create-quiz-btn').textContent = 'Create Quiz';
            clearSelectedQuestions();
            document.getElementById('available-questions').innerHTML = '<div class="alert alert-info">Select a chapter to view questions</div>';
            
            // Refresh My Quizzes if we were editing
            if (editId) {
                showTab('quizzes');
            }
        } else {
            Swal.fire('Error!', data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire('Error!', editId ? 'Failed to update quiz' : 'Failed to create quiz', 'error');
    });
}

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
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5>${quiz.title}</h5>
                                    <span class="badge bg-${statusColor}" ${status === 'Scheduled' && quiz.schedule_date ? `title="Scheduled for: ${new Date(quiz.schedule_date + ' ' + (quiz.schedule_time || '00:00')).toLocaleString()}" data-bs-toggle="tooltip"` : ''}>${status}${status === 'Scheduled' ? ' <i class="fas fa-info-circle"></i>' : ''}</span>
                                </div>
                                
                                <p class="text-muted">${quiz.description || 'No description'}</p>
                                
                                <div class="row mb-3">
                                    <div class="col-md-3">
                                        <small class="text-muted">Questions</small>
                                        <div class="fw-bold">${quiz.question_count || 0}</div>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted">Duration</small>
                                        <div class="fw-bold">${quiz.duration_minutes} min</div>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted">Total Marks</small>
                                        <div class="fw-bold">${quiz.total_marks}</div>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted">Created</small>
                                        <div class="fw-bold">${createdDate}</div>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-info me-1">
                                            <i class="fas fa-users"></i> ${quiz.assigned_classes || 0} Classes
                                        </span>
                                        <span class="badge bg-primary me-1">
                                            <i class="fas fa-user-graduate"></i> ${quiz.total_attempts || 0} Attempts
                                        </span>
                                    </div>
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
                
                // Initialize tooltips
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
    // If no assignments, it's a draft
    if (!quiz.assigned_classes || quiz.assigned_classes == 0) {
        return 'Draft';
    }
    
    // Check if quiz has assignment dates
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
    
    // If assigned but no dates, consider it active
    return 'Active';
}

function assignQuiz(quizId, quizTitle) {
    document.getElementById('assign-quiz-id').value = quizId;
    document.querySelector('#assignQuizModal .modal-title').textContent = `Assign Quiz: ${quizTitle}`;
    
    // Load teacher's classes
    loadTeacherClasses();
    
    // Set default dates (today to tomorrow)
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
    // This would load classes from teacher_subjects table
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
            loadMyQuizzes(); // Refresh the list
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
    // Switch to Quiz Builder tab
    showTab('builder');
    
    // Get quiz details
    fetch(`api/quiz_management.php?action=get_quizzes`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.quizzes) {
                const quiz = data.quizzes.find(q => q.id == quizId);
                if (quiz) {
                    // Fill form with quiz data
                    document.getElementById('quiz-title').value = quiz.title;
                    document.getElementById('quiz-description').value = quiz.description || '';
                    document.getElementById('quiz-duration').value = quiz.duration_minutes;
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
                
                // Set chapter if questions exist
                if (data.questions.length > 0) {
                    const firstQuestion = data.questions[0];
                    if (firstQuestion.chapter_id) {
                        document.getElementById('quiz-chapter').value = firstQuestion.chapter_id;
                        loadQuestionsForQuiz();
                    }
                }
                
                // Store quiz ID for update
                document.getElementById('quiz-form').setAttribute('data-edit-id', quizId);
                document.getElementById('create-quiz-btn').textContent = 'Update Quiz';
            }
        })
        .catch(error => {
            Swal.fire('Error!', 'Failed to load quiz questions', 'error');
        });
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

// Load chapters on page load
document.addEventListener('DOMContentLoaded', function() {
    loadChapters();
    loadChapterDropdown();
});
</script>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>