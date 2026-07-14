<?php
require_once 'config.php';

$session_id = $_GET['session_id'] ?? 0;
$student_id = $_GET['student_id'] ?? 0;

if ($session_id && $student_id) {
    // Get student and class info
    $student_result = $conn->query("
        SELECT tss.*, tsc.class_name 
        FROM test_session_students tss
        JOIN test_session_classes tsc ON tss.class_id = tsc.id
        WHERE tss.id = $student_id
    ");
    $student = $student_result->fetch_assoc();
    
    // Get all subjects and their tests
    $subjects_result = $conn->query("
        SELECT DISTINCT tsub.id, tsub.subject_name
        FROM test_session_tests tst
        JOIN test_session_subjects tsub ON tst.subject_id = tsub.id
        WHERE tst.session_id = $session_id
        ORDER BY tsub.subject_name
    ");
    
    $subjects = [];
    while ($subject = $subjects_result->fetch_assoc()) {
        // Get tests for this subject
        $tests_result = $conn->query("
            SELECT tst.*, tsm.marks
            FROM test_session_tests tst
            LEFT JOIN test_session_marks tsm ON tst.id = tsm.test_id AND tsm.test_session_student_id = $student_id
            WHERE tst.session_id = $session_id AND tst.subject_id = {$subject['id']}
            ORDER BY tst.test_date, tst.test_name
        ");
        
        $tests = [];
        while ($test = $tests_result->fetch_assoc()) {
            $tests[] = $test;
        }
        
        if (!empty($tests)) {
            $subject['tests'] = $tests;
            $subjects[] = $subject;
        }
    }
    
    $response = [
        'student_name' => $student['student_name'],
        'class_name' => $student['class_name'],
        'subjects' => $subjects
    ];
    
    header('Content-Type: application/json');
    echo json_encode($response);
} else {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid parameters']);
}
?>