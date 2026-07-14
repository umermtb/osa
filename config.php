<?php



define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'academy_management');



/*
define('DB_NAME', 'u309775850_osaDB');
define('DB_USER', 'u309775850_oscUSER');
define('DB_PASSWORD', '2Xy8Ei!MM92yQpZ');
define('DB_HOST', 'localhost'); 

-----------------


define('DB_NAME', 'u373133718_osadb');
define('DB_USER', 'u373133718_osauser');
define('DB_PASSWORD', 'Ali547$$$');
define('DB_HOST', 'localhost'); 


*/
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);


// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8");

// Academy settings
define('ACADEMY_SHARE', 6); // 6%
define('INSTITUTE_SHARE', 20); // 20%
define('TEACHER_SHARE', 74); // 74%

session_start();

// Session management
function getCurrentSession() {
    return $_SESSION['current_session'] ?? '2026-27';
}

function setCurrentSession($session) {
    $_SESSION['current_session'] = $session;
}

// Initialize session if not set
if (!isset($_SESSION['current_session'])) {
    $_SESSION['current_session'] = '2026-27';
}

// Authentication functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: index.php');
        exit;
    }
}

// Get current user info
function getCurrentUser() {
    global $conn;
    if (isLoggedIn()) {
        $user_id = $_SESSION['user_id'];
        return $conn->query("SELECT * FROM teachers WHERE id = $user_id")->fetch_assoc();
    }
    return null;
}

// Update student monthly status based on fee payment
function updateMonthlyStatus($student_id, $month_year) {
    global $conn;
    $session = getCurrentSession();
    
    // Check if fee is paid for this month
    $fee_check = $conn->query("SELECT * FROM fee_payments WHERE student_id = $student_id AND month_year = '$month_year' AND session = '$session' AND status = 'paid'")->fetch_assoc();
    
    $fee_paid = $fee_check ? 'yes' : 'no';
    $status = $fee_check ? 'active' : 'inactive';
    
    // Update or insert monthly status
    $existing = $conn->query("SELECT id FROM monthly_student_status WHERE student_id = $student_id AND month_year = '$month_year' AND session = '$session'")->fetch_assoc();
    
    if ($existing) {
        $conn->query("UPDATE monthly_student_status SET status = '$status', fee_paid = '$fee_paid' WHERE id = {$existing['id']}");
    } else {
        $conn->query("INSERT INTO monthly_student_status (student_id, month_year, status, fee_paid, session) VALUES ($student_id, '$month_year', '$status', '$fee_paid', '$session')");
    }
}
?>