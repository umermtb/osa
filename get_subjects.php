<?php
require_once 'config.php';

$class_id = $_GET['class_id'] ?? 0;

if ($class_id) {
    $subjects = $conn->query("SELECT * FROM test_session_subjects ORDER BY subject_name");
    
    $result = [];
    while ($subject = $subjects->fetch_assoc()) {
        $result[] = $subject;
    }
    
    header('Content-Type: application/json');
    echo json_encode($result);
} else {
    header('Content-Type: application/json');
    echo json_encode([]);
}
?>