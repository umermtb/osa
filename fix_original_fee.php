<?php
require_once 'config.php';

echo "<h3>Fixing original_fee default value...</h3>";

// Update original_fee default to 13000
$conn->query("ALTER TABLE test_session_students ALTER COLUMN original_fee SET DEFAULT 13000.00");
echo "✓ Updated original_fee default to 13000<br>";

// Update existing records with 13500 to 13000
$conn->query("UPDATE test_session_students SET original_fee = 13000.00 WHERE original_fee = 13500.00");
echo "✓ Updated existing records from 13500 to 13000<br>";

echo "<br><h4>Original fee fixed!</h4>";

$conn->close();
?>