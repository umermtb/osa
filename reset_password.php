<?php
require_once 'config.php';

echo "<h3>Password Reset Tool</h3>";

// Check if form is submitted
if ($_POST) {
    $username = $_POST['username'];
    $new_password = $_POST['new_password'];
    
    // Hash the new password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    // Update the password in teachers table
    $stmt = $conn->prepare("UPDATE teachers SET password = ? WHERE username = ?");
    $stmt->bind_param("ss", $hashed_password, $username);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo "<div style='color: green; padding: 10px; border: 1px solid green; margin: 10px 0;'>";
        echo "✓ Password updated successfully!<br>";
        echo "Username: <strong>$username</strong><br>";
        echo "New Password: <strong>$new_password</strong>";
        echo "</div>";
    } else {
        echo "<div style='color: red; padding: 10px; border: 1px solid red; margin: 10px 0;'>";
        echo "❌ User not found or password not updated!";
        echo "</div>";
    }
}

// Show all teachers/users
echo "<h4>Current Users:</h4>";
$users = $conn->query("SELECT id, username, name, role FROM teachers WHERE username IS NOT NULL");
if ($users && $users->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th style='padding: 8px;'>ID</th><th style='padding: 8px;'>Username</th><th style='padding: 8px;'>Name</th><th style='padding: 8px;'>Role</th></tr>";
    while ($user = $users->fetch_assoc()) {
        echo "<tr>";
        echo "<td style='padding: 8px;'>" . $user['id'] . "</td>";
        echo "<td style='padding: 8px;'>" . $user['username'] . "</td>";
        echo "<td style='padding: 8px;'>" . $user['name'] . "</td>";
        echo "<td style='padding: 8px;'>" . $user['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No users found!</p>";
    
    // Create default admin if no users exist
    echo "<h4>Creating default admin user...</h4>";
    $default_password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO teachers (name, username, password, role) VALUES (?, ?, ?, ?)");
    $name = 'Administrator';
    $username = 'admin';
    $role = 'admin';
    $stmt->bind_param("ssss", $name, $username, $default_password, $role);
    
    if ($stmt->execute()) {
        echo "<div style='color: green; padding: 10px; border: 1px solid green;'>";
        echo "✓ Default admin created!<br>";
        echo "Username: <strong>admin</strong><br>";
        echo "Password: <strong>admin123</strong>";
        echo "</div>";
    }
}
?>
?>

<form method="POST" style="margin: 20px 0; padding: 20px; border: 1px solid #ccc;">
    <h4>Reset Password</h4>
    <p>
        <label>Username:</label><br>
        <input type="text" name="username" required style="padding: 5px; width: 200px;">
    </p>
    <p>
        <label>New Password:</label><br>
        <input type="text" name="new_password" required style="padding: 5px; width: 200px;">
    </p>
    <p>
        <button type="submit" style="padding: 8px 15px; background: #007bff; color: white; border: none; cursor: pointer;">
            Reset Password
        </button>
    </p>
</form>

<div style="background: #f8f9fa; padding: 15px; margin: 20px 0; border-left: 4px solid #007bff;">
    <h5>Quick Reset Options:</h5>
    <p><strong>Admin:</strong> Username: admin, Password: admin123</p>
    <p><strong>Teacher:</strong> Username: teacher, Password: teacher123</p>
</div>

<?php $conn->close(); ?>