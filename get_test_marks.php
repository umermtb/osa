<?php
require_once 'config.php';

$test_id = $_GET['test_id'] ?? 0;
$session_id = $_GET['session_id'] ?? 0;

if ($test_id && $session_id) {
    // Get test details
    $test_details = $conn->query("
        SELECT tst.*, tss.subject_name
        FROM test_session_tests tst
        JOIN test_session_subjects tss ON tst.subject_id = tss.id
        WHERE tst.id = $test_id
    ")->fetch_assoc();
    
    // Get students with marks
    $students_query = "
        SELECT tss.id, tss.student_name, tss.father_name, tsc.class_name,
               tsm.marks
        FROM test_session_students tss
        JOIN test_session_classes tsc ON tss.class_id = tsc.id
        LEFT JOIN test_session_marks tsm ON tss.id = tsm.test_session_student_id AND tsm.test_id = $test_id
        WHERE tss.test_session_id = $session_id 
        AND tss.status = 'active'
        ORDER BY tss.student_name
    ";
    
    $students_result = $conn->query($students_query);
    
    $students = [];
    $total_students = 0;
    $students_with_marks = 0;
    $total_marks = 0;
    $highest_marks = 0;
    
    while ($student = $students_result->fetch_assoc()) {
        $students[] = $student;
        $total_students++;
        
        if ($student['marks'] !== null) {
            $students_with_marks++;
            $total_marks += $student['marks'];
            $highest_marks = max($highest_marks, $student['marks']);
        }
    }
    
    $average_marks = $students_with_marks > 0 ? round($total_marks / $students_with_marks, 2) : 0;
    
    $response = [
        'test' => $test_details,
        'students' => $students,
        'stats' => [
            'total_students' => $total_students,
            'students_with_marks' => $students_with_marks,
            'average_marks' => $average_marks,
            'highest_marks' => $highest_marks
        ]
    ];
    
    header('Content-Type: application/json');
    echo json_encode($response);
} else {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid parameters']);
}
?>