<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$page_title = 'Chapters Management';
ob_start();
?>

<div class="container-fluid">
    <div class="page-header mb-4 d-none d-md-block">
       <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%); color: #333;">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-1"><i class="fas fa-book me-2"></i>Chapters Management</h2>
                    <small class="opacity-75">Create and manage quiz chapters</small>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-success btn-sm" onclick="showAddChapter()">
                        <i class="fas fa-plus-circle"></i> Add New Chapter
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="d-block d-md-none mb-3">
        <div class="card">
            <div class="card-body p-3 text-center">
                <button class="btn btn-success btn-sm" onclick="showAddChapter()">
                    <i class="fas fa-plus-circle"></i> Add New Chapter
                </button>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div id="chapters-list">Loading chapters...</div>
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

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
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
                                        <a href="quiz_topics.php?chapter_id=${chapter.id}" class="btn btn-outline-info btn-sm">
                                            <i class="fas fa-tags"></i> Manage Topics
                                        </a>
                                        <a href="quiz_questions.php?chapter_id=${chapter.id}" class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-plus"></i> Add Questions
                                        </a>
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

function showAddChapter() {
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

function editChapter(id) {
    const button = event.target.closest('button');
    const title = button.getAttribute('data-title');
    const description = button.getAttribute('data-description');
    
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
            });
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    loadChapters();
});
</script>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>