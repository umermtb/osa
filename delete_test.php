<?php
require_once 'config.php';
requireLogin();

if ($_POST && isset($_POST['test_id'])) {
    $test_id = intval($_POST['test_id']);
    
    // First delete all marks for this test
    $conn->query("DELETE FROM test_session_marks WHERE test_id = $test_id");
    
    // Then delete the test
    $stmt = $conn->prepare("DELETE FROM test_session_tests WHERE id = ?");
    $stmt->bind_param("i", $test_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}
?>