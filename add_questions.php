<?php
require_once 'config.php';
requireLogin();

if ($_SESSION['role'] !== 'teacher') {
    header('Location: index.php');
    exit;
}

$quiz_id = $_GET['quiz_id'] ?? 0;
$teacher_id = $_SESSION['user_id'];

// Verify quiz belongs to teacher
$quiz = $conn->query("SELECT q.*, s.subject_name, c.class_name FROM quizzes q JOIN subjects s ON q.subject_id = s.id JOIN classes c ON q.class_id = c.id WHERE q.quiz_id = $quiz_id AND q.teacher_id = $teacher_id")->fetch_assoc();
if (!$quiz) {
    header('Location: quiz_management.php');
    exit;
}

ob_start();
?>

<style>
    .page-title { color: #2c3e50; font-weight: 600; margin-bottom: 5px; }
    .page-subtitle { color: #6c757d; margin-bottom: 0; font-size: 1rem; }
.question-block {
    padding: 0;
}
.option-label {
    display: inline-block;
    width: 25px;
    font-weight: 600;
    color: #495057;
}
.option-item {
    padding: 8px 0;
    border-left: 3px solid transparent;
    padding-left: 12px;
}
.btn-group-vertical .btn {
    border-radius: 4px !important;
    margin-bottom: 4px;
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="page-header">
                    <h2 class="page-title"><i class="fas fa-question-circle me-2"></i><?= htmlspecialchars($quiz['quiz_title']) ?></h2>
                    <p class="page-subtitle">Add and manage questions for this quiz</p>
                </div>
                <div>
                    <a href="quiz_management.php" class="btn btn-secondary me-2">
                        <i class="fas fa-arrow-left"></i> Back to Quizzes
                    </a>
            
                </div>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?= $success ?></div>
            <?php endif; ?>

            <!-- Exam Information Card -->
            <div class="row">
                <div class="col-md-4">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Exam Information</h5>
                        </div>
                        <div class="card-body">
                            <form id="exam_info_form">
                                <div class="mb-3">
                                    <label><b>Status</b></label>
                                    <select class="form-control" id="status_edit" required>
                                        <option value="active" <?= $quiz['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="inactive" <?= $quiz['status'] == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                        <option value="completed" <?= $quiz['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <p><b>Quiz Title:</b> <?= htmlspecialchars($quiz['quiz_title']) ?></p>
                                </div>
                                <div class="mb-3">
                                    <p><b>Class & Subject:</b> <?= $quiz['class_name'] ?> - <?= $quiz['subject_name'] ?></p>
                                </div>
                                <div class="mb-3">
                                    <p><b>Time Limit:</b> <?= $quiz['exam_time_limit'] ?> minutes</p>
                                </div>
                                <div class="mb-3">
                                    <p><b>Correct Marks:</b> +<?= $quiz['correct_marks'] ?></p>
                                </div>
                                <div class="mb-3">
                                    <p><b>Wrong Marks:</b> -<?= $quiz['wrong_marks'] ?></p>
                                </div>
                                <div class="mb-3">
                                    <p><b>Total Questions:</b> <?= $quiz['total_questions'] ?></p>
                                </div>
                                <button type="submit" class="btn btn-success">Update Status</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Questions Section -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-graduation-cap me-2"></i>Exam Questions</h5>
							
							
                            <button type="button" class="btn btn-success btn-sm" onclick="$('#add_qs_modal').modal('show')">
                                <i class="fas fa-plus"></i> Add Question
                            </button>
                        </div>
                        <div class="over-the-shadow"></div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <tbody class="addquestiondata"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Question Modal -->
<div class="modal fade" id="add_qs_modal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="add_qs_modal_form">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Question</h5>
                    <button type="button" class="btn-close" onclick="$('#add_qs_modal').modal('hide')"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Question Text *</label>
                        <textarea class="form-control" id="add_question" rows="3" required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Option A *</label>
                            <input type="text" class="form-control" id="add_ans_1" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Option B *</label>
                            <input type="text" class="form-control" id="add_ans_2" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Option C *</label>
                            <input type="text" class="form-control" id="add_ans_3" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Option D *</label>
                            <input type="text" class="form-control" id="add_ans_4" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Correct Answer *</label>
                            <select class="form-select" id="add_correct_answer" required>
                                <option value="">Select Correct Answer</option>
                                <option value="1">Option A</option>
                                <option value="2">Option B</option>
                                <option value="3">Option C</option>
                                <option value="4">Option D</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="$('#add_qs_modal').modal('hide')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Question</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Question Modal -->
<div class="modal fade" id="edit_qs_modal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="edit_qs_modal_form">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Question</h5>
                    <button type="button" class="btn-close" onclick="$('#edit_qs_modal').modal('hide')"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="question_id_edit">
                    <div class="mb-3">
                        <label class="form-label">Question Text *</label>
                        <textarea class="form-control" id="question_edit" rows="3" required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Option A *</label>
                            <input type="text" class="form-control" id="ans_1_edit" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Option B *</label>
                            <input type="text" class="form-control" id="ans_2_edit" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Option C *</label>
                            <input type="text" class="form-control" id="ans_3_edit" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Option D *</label>
                            <input type="text" class="form-control" id="ans_4_edit" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Correct Answer *</label>
                            <select class="form-select" id="correct_answer_edit" required>
                                <option value="">Select Correct Answer</option>
                                <option value="1">Option A</option>
                                <option value="2">Option B</option>
                                <option value="3">Option C</option>
                                <option value="4">Option D</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="$('#edit_qs_modal').modal('hide')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Question</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    getdata();
    
    // Update quiz status
    $('#exam_info_form').submit(function(e) {
        e.preventDefault();
        var status = $('#status_edit').val();
        $.ajax({
            type: "POST",
            url: "api/quiz_update.php",
            data: {
                'quiz_status_update': true,
                'quiz_id': <?= $quiz_id ?>,
                'status': status
            },
            success: function(response) {
                alert('Status updated successfully!');
            }
        });
    });
    
    // Add question
    $('#add_qs_modal_form').submit(function(e) {
        e.preventDefault();
        var question = $('#add_question').val();
        var ans_1 = $('#add_ans_1').val();
        var ans_2 = $('#add_ans_2').val();
        var ans_3 = $('#add_ans_3').val();
        var ans_4 = $('#add_ans_4').val();
        var correct_answer = $('#add_correct_answer').val();
        
        $.ajax({
            type: "POST",
            url: "api/quiz_questions.php",
            data: {
                'question_add': true,
                'quiz_id': <?= $quiz_id ?>,
                'question': question,
                'ans_1': ans_1,
                'ans_2': ans_2,
                'ans_3': ans_3,
                'ans_4': ans_4,
                'correct_answer': correct_answer
            },
            success: function(response) {
                $('#add_qs_modal').modal('hide');
                $('.over-the-shadow').html("");
                $('.addquestiondata').html("");
                getdata();
                $('#add_qs_modal_form')[0].reset();
                alert('Question added successfully!');
            }
        });
    });
    
    // Delete question
    $(document).on("click", ".question_delete_btn", function() {
        if (confirm('Are you sure? Data will be deleted permanently.')) {
            var question_id = $(this).closest('tr').find('#question_id').text();
            $.ajax({
                type: "POST",
                url: "api/quiz_questions.php",
                data: {
                    'question_del': true,
                    'question_id': question_id
                },
                success: function(response) {
                    $('.over-the-shadow').html("");
                    $('.addquestiondata').html("");
                    getdata();
                    alert('Question deleted successfully!');
                }
            });
        }
    });
    
    // Edit question
    $(document).on("click", ".question_edit_btn", function() {
        var question_id = $(this).closest('tr').find('#question_id').text();
        $.ajax({
            type: "POST",
            url: "api/quiz_questions.php",
            data: {
                'question_edit': true,
                'question_id': question_id
            },
            success: function(response) {
                try {
                    var data = typeof response === 'string' ? JSON.parse(response) : response;
                    data = Array.isArray(data) ? data[0] : data;
                    $('#question_id_edit').val(data.question_id);
                    $('#question_edit').val(data.question_text);
                    $('#ans_1_edit').val(data.option_1);
                    $('#ans_2_edit').val(data.option_2);
                    $('#ans_3_edit').val(data.option_3);
                    $('#ans_4_edit').val(data.option_4);
                    $('#correct_answer_edit').val(data.correct_answer);
                    $('#edit_qs_modal').modal('show');
                } catch(e) {
                    console.log('Edit Error:', e);
                    alert('Error loading question data');
                }
            }
        });
    });
    
    // Update question
    $('#edit_qs_modal_form').submit(function(e) {
        e.preventDefault();
        var question_id = $('#question_id_edit').val();
        var question = $('#question_edit').val();
        var ans_1 = $('#ans_1_edit').val();
        var ans_2 = $('#ans_2_edit').val();
        var ans_3 = $('#ans_3_edit').val();
        var ans_4 = $('#ans_4_edit').val();
        var correct_answer = $('#correct_answer_edit').val();
        
        $.ajax({
            type: "POST",
            url: "api/quiz_questions.php",
            data: {
                'qs_update': true,
                'question_id': question_id,
                'question': question,
                'ans_1': ans_1,
                'ans_2': ans_2,
                'ans_3': ans_3,
                'ans_4': ans_4,
                'correct_answer': correct_answer
            },
            success: function(response) {
                $('#edit_qs_modal').modal('hide');
                $('.over-the-shadow').html("");
                $('.addquestiondata').html("");
                getdata();
                alert('Question updated successfully!');
            }
        });
    });
});

// Load questions data
function getdata() {
    $.ajax({
        type: "POST",
        url: "api/quiz_questions.php",
        data: {
            'get_questions': true,
            'quiz_id': <?= $quiz_id ?>
        },
        success: function(response) {
            console.log('Response:', response);
            try {
                var data = typeof response === 'string' ? JSON.parse(response) : response;
            var i = 1;
            if (data.length > 0) {
                $('.over-the-shadow').html('');
                $.each(data, function(key, value) {
                    var correctClass1 = value.correct_answer == '1' ? 'text-success' : 'text-muted';
                    var correctClass2 = value.correct_answer == '2' ? 'text-success' : 'text-muted';
                    var correctClass3 = value.correct_answer == '3' ? 'text-success' : 'text-muted';
                    var correctClass4 = value.correct_answer == '4' ? 'text-success' : 'text-muted';
                    
                    $('.addquestiondata').append(
                        '<tr class="border-bottom">' +
                        '<td id="question_id" style="display:none;">' + value.question_id + '</td>' +
                        '<td class="py-1" style="width: 85%">' +
                        '<div class="question-block">' +
                        '<h6 class="text-dark fw-semibold">Question ' + (i++) + ': ' + value.question_text + '</h6>' +                       
                        '<div class="options-grid">' +
                        '<div class="option-item"><span class="option-label">A.</span> <span class="' + correctClass1 + '">' + value.option_1 + '</span></div>' +
                        '<div class="option-item"><span class="option-label">B.</span> <span class="' + correctClass2 + '">' + value.option_2 + '</span></div>' +
                        '<div class="option-item"><span class="option-label">C.</span> <span class="' + correctClass3 + '">' + value.option_3 + '</span></div>' +
                        '<div class="option-item"><span class="option-label">D.</span> <span class="' + correctClass4 + '">' + value.option_4 + '</span></div>' +
                        '</div>' +
                        '</div>' +
                        '</td>' +
                        '<td class="text-end py-1" style="width: 15%">' +
                        '<div class="btn-group-vertical" role="group">' +
                        '<button class="btn btn-outline-primary btn-sm mb-3 question_edit_btn" title="Edit">' +
                        '<i class="fas fa-edit me-1"></i>Edit' +
                        '</button>' +
                        '<button class="btn btn-outline-danger btn-sm question_delete_btn" title="Delete">' +
                        '<i class="fas fa-trash me-1"></i>Delete' +
                        '</button>' +
                        '</div>' +
                        '</td>' +
                        '</tr>'
                    );
                });
            } else {
                $('.over-the-shadow').html('<h5 class="text-center">No Questions Found</h5>');
            }
            } catch(e) {
                console.log('JSON Parse Error:', e);
                $('.over-the-shadow').html('<h5 class="text-center">Error loading questions</h5>');
            }
        },
        error: function(xhr, status, error) {
            console.log('Error:', error);
            console.log('Response:', xhr.responseText);
        }
    });
}
</script>

<?php
$content = ob_get_clean();
$page_title = 'Add Questions - ' . $quiz['quiz_title'];
require_once 'layout.php';
?>