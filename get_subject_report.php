<?php
require_once 'config.php';

$session_id = $_GET['session_id'] ?? 0;
$class_id = $_GET['class_id'] ?? 0;
$subject_id = $_GET['subject_id'] ?? 0;

if ($session_id && $class_id && $subject_id) {
    // Get class and subject names
    $class = $conn->query("SELECT class_name FROM test_session_classes WHERE id = $class_id")->fetch_assoc();
    $subject = $conn->query("SELECT subject_name FROM test_session_subjects WHERE id = $subject_id")->fetch_assoc();
    
    // Get all tests for this subject
    $tests_result = $conn->query("
        SELECT * FROM test_session_tests 
        WHERE session_id = $session_id AND subject_id = $subject_id 
        ORDER BY test_date, test_name
    ");
    
    $tests = [];
    while ($test = $tests_result->fetch_assoc()) {
        $tests[] = $test;
    }
    
    // Get all students in this class
    $students_result = $conn->query("
        SELECT * FROM test_session_students 
        WHERE test_session_id = $session_id AND class_id = $class_id AND status = 'active'
        ORDER BY student_name
    ");
    
    $students = [];
    while ($student = $students_result->fetch_assoc()) {
        $student['marks'] = [];
        
        // Get marks for each test
        foreach ($tests as $test) {
            $marks_result = $conn->query("
                SELECT marks FROM test_session_marks 
                WHERE test_session_student_id = {$student['id']} AND test_id = {$test['id']}
            ");
            $marks = $marks_result->fetch_assoc();
            if ($marks) {
                $student['marks'][$test['id']] = $marks['marks'];
            }
        }
        
        $students[] = $student;
    }
    
    $response = [
        'class_name' => $class['class_name'],
        'subject_name' => $subject['subject_name'],
        'tests' => $tests,
        'students' => $students,
        'total_students' => count($students)
    ];
    
    header('Content-Type: application/json');
    echo json_encode($response);
} else {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid parameters']);
}
?>