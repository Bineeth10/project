<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../login_form.php?role=admin");
    exit();
}

if(!isset($_GET['batch']) || empty($_GET['batch'])){
    die("Batch not specified.");
}

$batch = $_GET['batch'];

$stmt = $pdo->prepare("SELECT username, admission_number, batch 
                       FROM user 
                       WHERE role='student' AND graduated IS NOT NULL AND batch = ? 
                       ORDER BY username ASC");
$stmt->execute([$batch]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Graduated Students - <?= htmlspecialchars($batch) ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

<style>
:root{
    --bg:#0d0b1a;
    --panel:#141427;
    --accent1:#8b5cf6;
    --accent2:#00c3ff;
    --text:#e0e0ff;
    --muted:#9bb0d4;
}

body{
    background:var(--bg);
    color:var(--text);
    font-family:"Segoe UI",sans-serif;
    padding:40px;
}

h1{
    text-align:center;
    color:var(--accent1);
    margin-bottom:30px;
    text-shadow:0 0 10px rgba(139,92,246,0.5);
}

/* Neon Back Button */
.btn-neon{
    background:var(--accent1);
    border:none;
    color:#fff;
    transition:.3s;
    box-shadow:0 0 8px rgba(139,92,246,0.7);
}
.btn-neon:hover{
    background:var(--accent2);
    box-shadow:0 0 12px rgba(0,195,255,0.8);
}

/* List View Styling */
.neon-list{
    background:transparent;
    padding:0;
    margin-top:20px;
}

.neon-item{
    background:var(--panel);
    border:1px solid #2a2a4a!important;
    border-radius:12px;
    padding:18px 20px;
    margin-bottom:14px;
    transition:.3s;
    color:var(--text);
}

.neon-item strong{
    color:var(--accent1);
    font-size:1.15rem;
}

.neon-item span{
    color:var(--muted);
    font-size:0.95rem;
}

.neon-item:hover{
    transform:translateX(8px);
    border-color:var(--accent2)!important;
    box-shadow:0 6px 18px rgba(0,195,255,0.25);
}

.text-muted{
    color:#8a8fb9!important;
}
</style>
</head>

<body>

<div class="container">

    <a href="graduated_batches.php" class="btn btn-neon mb-3">
        <i class="bi bi-arrow-left-circle"></i> Back to Batches
    </a>

    <h1>Graduated Students - <?= htmlspecialchars($batch) ?></h1>

    <?php if(empty($students)): ?>
        <p class="text-center text-muted">No graduated students in this batch.</p>
    <?php else: ?>

        <ul class="list-group list-group-flush neon-list">
            <?php foreach($students as $student): ?>
                <li class="list-group-item neon-item">
                    <strong><?= htmlspecialchars($student['username']) ?></strong><br>
                    <span><b>Admission No:</b> <?= htmlspecialchars($student['admission_number']) ?></span><br>
                    <span><b>Batch:</b> <?= htmlspecialchars($student['batch']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>

    <?php endif; ?>

</div>

</body>
</html>
