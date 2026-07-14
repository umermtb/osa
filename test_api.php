<?php
require_once 'config.php';

// Test API directly
$teacher_id = 1; // Replace with actual teacher ID

$query = "SELECT ct.*, c.class_name, s.subject_name FROM class_tests ct
          JOIN classes c ON ct.class_id = c.id
          JOIN subjects s ON ct.subject_id = s.id
          WHERE ct.teacher_id = $teacher_id
          LIMIT 1";

$result = $conn->query($query);
if ($result && $result->num_rows > 0) {
    $test = $result->fetch_assoc();
    echo "Test found: " . $test['test_name'] . "<br>";
    echo "API should work<br>";
} else {
    echo "No tests found for teacher ID: $teacher_id<br>";
}

// Test if API file exists
if (file_exists('api/class_test_marks.php')) {
    echo "API file exists<br>";
} else {
    echo "API file missing<br>";
}
?>