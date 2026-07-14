<?php
require_once 'config.php';

echo "<h3>Updating test_session_students table...</h3>";

// Update original_fee to 13000
$conn->query("ALTER TABLE test_session_students MODIFY COLUMN original_fee DECIMAL(10,2) DEFAULT 13000.00");
echo "✓ Updated original_fee default to 13000<br>";

// Drop registration_fee column
$conn->query("ALTER TABLE test_session_students DROP COLUMN registration_fee");
echo "✓ Removed registration_fee column<br>";

echo "<br><h4>Table updated successfully!</h4>";
echo "<p>New fee structure:</p>";
echo "<ul>";
echo "<li>Total Fee: Rs. 13,000</li>";
echo "<li>Physics: Rs. 3,000</li>";
echo "<li>Chemistry: Rs. 3,000</li>";
echo "<li>Mathematics: Rs. 3,000</li>";
echo "<li>Computer: Rs. 3,000</li>";
echo "<li>Biology: Rs. 3,000</li>";
echo "<li>English: Rs. 2,000</li>";
echo "<li>Urdu: Rs. 2,000</li>";
echo "<li>Classes: 9th, 10th, 11th, 12th</li>";
echo "</ul>";

$conn->close();
?>