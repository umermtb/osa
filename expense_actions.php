<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$month_filter = $_GET['month'] ?? date('Y-m');

// Handle Add Expense
if ($_POST['action'] ?? '' === 'add_expense') {
    $title = trim($_POST['title'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $expense_date = $_POST['expense_date'] ?? date('Y-m-d');
    $description = trim($_POST['description'] ?? '');
    $apply_to_school = isset($_POST['apply_to_school']) ? 1 : 0;
    $apply_to_college = isset($_POST['apply_to_college']) ? 1 : 0;
    $apply_to_test_sessions = isset($_POST['apply_to_test_sessions']) ? 1 : 0;
    $test_session_id = !empty($_POST['test_session_id']) ? (int)$_POST['test_session_id'] : null;
    $added_by = $_SESSION['user_id'];
    $session = trim($_POST['session'] ?? '2025-26');

    if ($category_id > 0 && !empty($title) && $amount > 0) {
        $stmt = $conn->prepare("INSERT INTO expenses (title, category_id, amount, expense_date, description, apply_to_school, apply_to_college, apply_to_test_sessions, test_session_id, added_by, session) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sidsiiiiiis", $title, $category_id, $amount, $expense_date, $description, $apply_to_school, $apply_to_college, $apply_to_test_sessions, $test_session_id, $added_by, $session);
        
        if ($stmt->execute()) {
            header("Location: expenses.php?month=$month_filter&success=added");
            exit;
        }
    }
    header("Location: expenses.php?month=$month_filter&error=add_failed");
    exit;
}

// Handle Edit Expense
if ($_POST['action'] ?? '' === 'edit_expense') {
    $expense_id = (int)($_POST['expense_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $expense_date = $_POST['expense_date'] ?? date('Y-m-d');
    $description = trim($_POST['description'] ?? '');
    $apply_to_school = isset($_POST['apply_to_school']) ? 1 : 0;
    $apply_to_college = isset($_POST['apply_to_college']) ? 1 : 0;
    $apply_to_test_sessions = isset($_POST['apply_to_test_sessions']) ? 1 : 0;
    $test_session_id = !empty($_POST['test_session_id']) ? (int)$_POST['test_session_id'] : null;
    $session = trim($_POST['session'] ?? '2025-26');

    if ($expense_id > 0 && $category_id > 0 && !empty($title) && $amount > 0) {
        $stmt = $conn->prepare("UPDATE expenses SET title=?, category_id=?, amount=?, expense_date=?, description=?, apply_to_school=?, apply_to_college=?, apply_to_test_sessions=?, test_session_id=?, session=? WHERE id=?");
        $stmt->bind_param("sidsiiiiisi", $title, $category_id, $amount, $expense_date, $description, $apply_to_school, $apply_to_college, $apply_to_test_sessions, $test_session_id, $session, $expense_id);
        
        if ($stmt->execute()) {
            header("Location: expenses.php?month=$month_filter&success=updated");
            exit;
        }
    }
    header("Location: expenses.php?month=$month_filter&error=edit_failed");
    exit;
}

// Handle Delete Expense
if ($_GET['action'] ?? '' === 'delete' && isset($_GET['id'])) {
    $expense_id = (int)$_GET['id'];
    
    if ($expense_id > 0) {
        $stmt = $conn->prepare("DELETE FROM expenses WHERE id=?");
        $stmt->bind_param("i", $expense_id);
        
        if ($stmt->execute()) {
            header("Location: expenses.php?month=$month_filter&success=deleted");
            exit;
        }
    }
    header("Location: expenses.php?month=$month_filter&error=delete_failed");
    exit;
}

header("Location: expenses.php");
exit;
?>