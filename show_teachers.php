<?php
require_once 'config.php';

$teachers = $conn->query("SELECT name, username, password FROM teachers ORDER BY name");

echo "<h3>Teachers Login Details</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Name</th><th>Username</th><th>Password</th></tr>";

while ($teacher = $teachers->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($teacher['name']) . "</td>";
    echo "<td>" . htmlspecialchars($teacher['username']) . "</td>";
    echo "<td>" . htmlspecialchars($teacher['password']) . "</td>";
    echo "</tr>";
}

echo "</table>";
?>