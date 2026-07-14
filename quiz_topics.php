<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$chapter_id = $_GET['chapter_id'] ?? 0;
$page_title = 'Topics Management';
ob_start();
?>

<div class="container-fluid">
    <div class="page-header mb-4 d-none d-md-block">
        <div class="welcome-card p-3 rounded shadow-sm" style="background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%); color: #333;">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-1"><i class="fas fa-tags me-2"></i>Topics Management</h2>
                    <small class="opacity-75">Create and manage quiz topics</small>
                </div>
                <div class="col-md-4 text-end">
                    <a href="quiz_chapters.php" class="btn btn-light btn-sm me-2">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    <button class="btn btn-success btn-sm" onclick="showAddTopic()">
                        <i class="fas fa-plus-circle"></i> Add Topic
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
                    <button class="btn btn-success btn-sm" onclick="showAddTopic()">
                        <i class="fas fa-plus-circle"></i> Add Topic
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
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

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function loadChapterDropdownForTopics() {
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
            document.getElementById('topics-chapter-filter').innerHTML = options;
            
            <?php if ($chapter_id): ?>
            loadTopicsByChapter();
            <?php endif; ?>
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
                let html = '';
                data.topics.forEach(topic => {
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
                                        <small class="text-muted">Created: ${new Date(topic.created_at).toLocaleDateString()}</small>
                                    </div>
                                    <div class="btn-group">
                                        <button class="btn btn-outline-primary btn-sm" onclick="editTopic(${topic.id}, '${topic.title.replace(/'/g, "\\'")}', '${(topic.description || '').replace(/'/g, "\\'")}')">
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

document.addEventListener('DOMContentLoaded', function() {
    loadChapterDropdownForTopics();
});
</script>

<?php
$content = ob_get_clean();
require_once 'layout.php';
?>