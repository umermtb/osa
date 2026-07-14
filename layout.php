<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Academy Management' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; margin: 0; padding: 0; }
        .sidebar { background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); height: 100vh; position: fixed; width: 250px; z-index: 9999; top: 0; left: 0; overflow-y: auto; overflow-x: hidden; }
        .main-content { background: white; border-radius: 10px; margin: 15px; padding: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .card { border: none; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); background: white; margin-bottom: 20px; }
        .nav-link { color: white; border-radius: 8px; margin: 1px 0; padding: 8px 12px; font-size: 14px; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.2); color: white; }
        .sidebar h6 { color: white; }
        .sidebar hr { border-color: rgba(255,255,255,0.3); }
        .btn-close { background: none; border: none; font-size: 1.5rem; }
        .modal-header .btn-close { background-image: none; }
        .modal-header .btn-close:before { content: '×'; color: #000; }
        .modal { z-index: 10000 !important; }
        .modal-backdrop { z-index: 9999 !important; }
        .content-wrapper { margin-left: 250px; }
        @media (max-width: 768px) {
            .sidebar { left: -250px; transition: 0.3s; }
            .sidebar.show { left: 0; }
            .content-wrapper { margin-left: 0; }
            .overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9998; display: none; }
            .overlay.show { display: block; }
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
                <div class="p-3">
                    <div class="text-center mb-3">
                        <img src="images/orientLogo.png" alt="Orient Science Academy" style="width: 40px; height: 40px; border-radius: 50%; margin-bottom: 8px;">
                        <h6 class="mb-0" style="font-size: 13px;">Orient Science Academy</h6>
                    </div>
                    <nav class="nav flex-column">
                        <?php if ($_SESSION['role'] == 'teacher'): ?>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'teacher_dashboard.php' ? 'active' : '' ?>" href="teacher_dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'attendance.php' ? 'active' : '' ?>" href="attendance.php">
                                <i class="fas fa-calendar-check"></i> Attendance
                            </a>
                            <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'class_test_marks.php' || (isset($current_page) && $current_page == 'class_test_marks.php')) ? 'active' : '' ?>" href="class_test_marks.php">
                                <i class="fas fa-clipboard-list"></i> Class Test Marks
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'consolidated_marks.php' ? 'active' : '' ?>" href="consolidated_marks.php">
                                <i class="fas fa-table"></i> Consolidated Marks
                            </a>
                        <?php endif; ?>
                        <?php if (isAdmin()): ?>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'students.php' ? 'active' : '' ?>" href="students.php">
                                <i class="fas fa-user-graduate"></i> Students
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'teachers.php' ? 'active' : '' ?>" href="teachers.php">
                                <i class="fas fa-chalkboard-teacher"></i> Teachers
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : '' ?>" href="reports.php">
                                <i class="fas fa-chart-bar"></i> Reports
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'analysis.php' ? 'active' : '' ?>" href="analysis.php">
                                <i class="fas fa-chart-line"></i> Analysis
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'expenses.php' ? 'active' : '' ?>" href="expenses.php">
                                <i class="fas fa-receipt"></i> Expenses
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'schools.php' ? 'active' : '' ?>" href="schools.php">
                                <i class="fas fa-school"></i> Schools
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'test_reports.php' ? 'active' : '' ?>" href="test_reports.php">
                                <i class="fas fa-clipboard-list"></i> Test Reports
                            </a>
                        <?php endif; ?>
                
                        <?php if (isAdmin()): ?>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'attendance_history.php' ? 'active' : '' ?>" href="attendance_history.php">
                                <i class="fas fa-history"></i> Attendance History
                            </a>
                        <?php endif; ?>
                        <?php if ($_SESSION['role'] == 'student'): ?>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'student_dashboard.php' ? 'active' : '' ?>" href="student_dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'student_attendance.php' ? 'active' : '' ?>" href="student_attendance.php">
                                <i class="fas fa-calendar-check"></i> My Attendance
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'student_quiz.php' ? 'active' : '' ?>" href="student_quiz.php">
                                <i class="fas fa-question-circle"></i> My Quizzes
                            </a>
                        <?php endif; ?>
                        <?php if ($_SESSION['role'] == 'teacher'): ?>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'teacher_reports.php' ? 'active' : '' ?>" href="teacher_reports.php">
                                <i class="fas fa-chart-bar"></i> Reports
                            </a>
                            <hr>
                            <h6 class="text-white-50 mb-2">Test Sessions</h6>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'teacher_add_marks.php' ? 'active' : '' ?>" href="teacher_add_marks.php?session_id=1">
                                <i class="fas fa-clipboard-check"></i> Add Marks
                            </a>
                            <a class="nav-link <?= in_array(basename($_SERVER['PHP_SELF']), ['quiz_chapters.php', 'quiz_topics.php', 'quiz_questions.php', 'quiz_builder.php', 'quiz_quizzes.php', 'quiz_results.php', 'quiz_assignment_results.php']) ? 'active' : '' ?>" href="#" onclick="toggleQuizMenu()">
                                <i class="fas fa-question-circle"></i> Quiz Management <i class="fas fa-chevron-down ms-auto" id="quiz-chevron"></i>
                            </a>
                            <div class="quiz-submenu" id="quiz-submenu" style="display: <?= in_array(basename($_SERVER['PHP_SELF']), ['quiz_chapters.php', 'quiz_topics.php', 'quiz_questions.php', 'quiz_builder.php', 'quiz_quizzes.php', 'quiz_results.php', 'quiz_assignment_results.php']) ? 'block' : 'none' ?>; margin-left: 20px;">
                                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'quiz_chapters.php' ? 'active' : '' ?>" href="quiz_chapters.php">
                                    <i class="fas fa-book"></i> Chapters
                                </a>
                                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'quiz_topics.php' ? 'active' : '' ?>" href="quiz_topics.php">
                                    <i class="fas fa-tags"></i> Topics
                                </a>
                                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'quiz_questions.php' ? 'active' : '' ?>" href="quiz_questions.php">
                                    <i class="fas fa-question"></i> Questions
                                </a>
                                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'quiz_builder.php' ? 'active' : '' ?>" href="quiz_builder.php">
                                    <i class="fas fa-puzzle-piece"></i> Builder
                                </a>
                                <a class="nav-link <?= in_array(basename($_SERVER['PHP_SELF']), ['quiz_quizzes.php', 'quiz_results.php', 'quiz_assignment_results.php']) ? 'active' : '' ?>" href="quiz_quizzes.php">
                                    <i class="fas fa-list"></i> Quizzes
                                </a>
                            </div>
                        <?php endif; ?>
                        <?php if (isAdmin()): ?>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'fee_management.php' ? 'active' : '' ?>" href="fee_management.php">
                                <i class="fas fa-money-bill"></i> Fee Management
                            </a>
                            <hr>
                            <h6 class="text-white-50 mb-2">Test Sessions</h6>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'test_sessions.php' ? 'active' : '' ?>" href="test_sessions.php">
                                <i class="fas fa-clipboard-list"></i> Manage Sessions
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'add_marks.php' ? 'active' : '' ?>" href="add_marks.php?session_id=1">
                                <i class="fas fa-clipboard-check"></i> Add Marks
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'test_session_reports.php' ? 'active' : '' ?>" href="test_session_reports.php?session_id=1">
                                <i class="fas fa-chart-bar"></i> Test Session Reports
                            </a>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'subject_income_report.php' ? 'active' : '' ?>" href="subject_income_report.php?session_id=1">
                                <i class="fas fa-calculator"></i> Subject Income Report
                            </a>
                        <?php endif; ?>
                        <?php if (isLoggedIn()): ?>
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'test_session_reports.php' ? 'active' : '' ?>" href="test_session_reports.php">
                                <i class="fas fa-chart-line"></i> Test Reports
                            </a>
                        <?php endif; ?>
                        <hr>
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </nav>
                </div>
        </div>

        <!-- Main Content -->
        <div class="content-wrapper">
            <!-- Mobile Header -->
            <div class="d-md-none bg-white p-3 mb-3 rounded">
                <button class="btn btn-primary" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <?php if ($_SESSION['role'] == 'teacher' && basename($_SERVER['PHP_SELF']) == 'teacher_dashboard.php'): ?>
                    <span class="ms-2">
                        <span class="fw-bold text-primary" style="font-size: 1.1em;"><?= htmlspecialchars($_SESSION['name']) ?></span>
                        <span class="fw-normal text-muted ms-1">Dashboard</span>
                    </span>
                <?php else: ?>
                    <span class="ms-2 fw-bold"><?= $page_title ?? 'Academy Management' ?></span>
                <?php endif; ?>
            </div>

            <div class="main-content">
                <?= $content ?? '' ?>
            </div>
        </div>
    </div>

    <!-- Mobile Overlay -->
    <div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
            document.getElementById('overlay').classList.toggle('show');
        }
        
        function toggleQuizMenu() {
            const submenu = document.getElementById('quiz-submenu');
            const chevron = document.getElementById('quiz-chevron');
            
            if (submenu.style.display === 'none') {
                submenu.style.display = 'block';
                chevron.classList.remove('fa-chevron-down');
                chevron.classList.add('fa-chevron-up');
            } else {
                submenu.style.display = 'none';
                chevron.classList.remove('fa-chevron-up');
                chevron.classList.add('fa-chevron-down');
            }
        }
        
        // Set initial chevron state
        document.addEventListener('DOMContentLoaded', function() {
            const submenu = document.getElementById('quiz-submenu');
            const chevron = document.getElementById('quiz-chevron');
            if (submenu && submenu.style.display === 'block') {
                chevron.classList.remove('fa-chevron-down');
                chevron.classList.add('fa-chevron-up');
            }
        });
    </script>
    <?= $scripts ?? '' ?>
</body>
</html>