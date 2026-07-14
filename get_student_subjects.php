<?php
require_once 'config.php';

$student_id = $_GET['student_id'] ?? 0;

if ($student_id) {
    $subjects_query = "
        SELECT tss.subject_name
        FROM test_session_student_subjects tsss
        JOIN test_session_subjects tss ON tsss.subject_id = tss.id
        WHERE tsss.test_session_student_id = $student_id
    ";
    
    $subjects = $conn->query($subjects_query);
    
    $result = [];
    if ($subjects) {
        while ($subject = $subjects->fetch_assoc()) {
            $result[] = $subject;
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($result);
} else {
    header('Content-Type: application/json');
    echo json_encode([]);
}
?>