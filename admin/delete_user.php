<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='admin'){
    header("Location: ../login_form.php?role=admin");
    exit();
}

if(isset($_GET['id'])){
    $user_id = (int)$_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM user WHERE user_id=? AND role='student'");
    $stmt->execute([$user_id]);
}

header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'admin_dashboard.php'));
exit();
?>
