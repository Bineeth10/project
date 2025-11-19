<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../login_form.php?role=admin");
    exit();
}

// Fetch distinct graduated batches
$batches = $pdo->query("SELECT DISTINCT batch FROM user WHERE role='student' AND graduated IS NOT NULL ORDER BY batch DESC")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Graduated Batches</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background:#0d0b1a; color:#e0e0ff; font-family:'Segoe UI',sans-serif; padding:40px; }
h1 { text-align:center; color:#8b5cf6; margin-bottom:40px; }
.dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 25px; }
.card-neon { background: #141427; border-radius: 15px; padding: 35px 20px; text-align: center; cursor: pointer; border: 1px solid #2a2a4a; transition: .3s; box-shadow: 0 2px 6px rgba(0,0,0,.5); }
.card-neon:hover { transform: translateY(-6px); border: 1px solid #00c3ff; box-shadow: 0 6px 15px rgba(0,195,255,.2); }
.card-neon h2 { font-size: 1.7rem; margin-bottom: 10px; color: #8b5cf6; }
.card-neon p { font-size: 1rem; color: #c8d0ff; margin:0; }
.back-btn { margin-bottom:30px; display:inline-block; }
</style>
</head>
<body>

<div class="container">
    <!-- Back Button -->
    <a href="admin_dashboard.php" class="btn btn-primary back-btn">
        <i class="bi bi-arrow-left-circle"></i> Back to Dashboard
    </a>

    <h1>Graduated Batches</h1>

    <?php if(empty($batches)): ?>
        <p class="text-center text-muted">No graduated batches yet.</p>
    <?php else: ?>
        <div class="dashboard-grid">
            <?php foreach($batches as $batch): ?>
                <?php
                // Format batch like "2023–2027" if numeric
                if(is_numeric($batch)){
                    $batchLabel = $batch . '–' . ((int)$batch + 4);
                } else {
                    $batchLabel = $batch;
                }

                // Count students in this batch
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM user WHERE role='student' AND graduated IS NOT NULL AND batch=?");
                $stmt->execute([$batch]);
                $studentCount = $stmt->fetchColumn();
                ?>
                <a href="graduated_students.php?batch=<?= urlencode($batch) ?>" class="text-decoration-none">
                    <div class="card-neon">
                        <h2>Batch <?= htmlspecialchars($batchLabel) ?></h2>
                        <p><?= $studentCount ?> Students</p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
