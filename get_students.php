<?php
require_once 'config.php';

$session_id = $_GET['session_id'] ?? 0;
$class_id = $_GET['class_id'] ?? 0;
$subject_id = $_GET['subject_id'] ?? 0;

if ($session_id && $class_id) {
    if ($subject_id) {
        $students_query = "
            SELECT tss.id, tss.student_name, tss.father_name, tsm.marks
            FROM test_session_students tss
            LEFT JOIN test_session_marks tsm ON tss.id = tsm.test_session_student_id AND tsm.subject_id = $subject_id
            WHERE tss.test_session_id = $session_id 
            AND tss.class_id = $class_id
            AND tss.status = 'active'
            ORDER BY tss.student_name
        ";
    } else {
        $students_query = "
            SELECT id, student_name, father_name
            FROM test_session_students
            WHERE test_session_id = $session_id 
            AND class_id = $class_id
            AND status = 'active'
            ORDER BY student_name
        ";
    }
    
    $students = $conn->query($students_query);
    
    $result = [];
    if ($students) {
        while ($student = $students->fetch_assoc()) {
            // Ensure ID is properly set
            $student['id'] = intval($student['id']);
            $result[] = $student;
        }
    }
    
    // Debug log
    error_log("Students query: " . $students_query);
    error_log("Students result: " . print_r($result, true));
    
    header('Content-Type: application/json');
    echo json_encode($result);
} else {
    error_log("Missing parameters - Session: $session_id, Class: $class_id");
    header('Content-Type: application/json');
    echo json_encode([]);
}
?>