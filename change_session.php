<?php
require_once 'config.php';
requireAdmin();

if ($_POST['session'] ?? '') {
    setCurrentSession($_POST['session']);
    echo 'success';
} else {
    echo 'error';
}
?>