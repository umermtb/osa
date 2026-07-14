<?php
require_once 'config.php';

// Check current table structure
$result = $conn->query("SHOW CREATE TABLE test_session_students");
$row = $result->fetch_assoc();
echo "Current table structure:\n";
echo $row['Create Table'] . "\n\n";

// Check current original_fee values
$result = $conn->query("SELECT id, student_name, original_fee FROM test_session_students LIMIT 10");
echo "Current original_fee values:\n";
while ($row = $result->fetch_assoc()) {
    echo "ID: {$row['id']}, Name: {$row['student_name']}, Original Fee: {$row['original_fee']}\n";
}
?>