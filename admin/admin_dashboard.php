<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../login_form.php?role=admin");
    exit();
}

// Totals
$totalStudents = $pdo->query("SELECT COUNT(*) FROM user WHERE role='student' AND graduated IS NULL")->fetchColumn();
$totalFaculty  = $pdo->query("SELECT COUNT(*) FROM user WHERE role='faculty'")->fetchColumn();
$totalCourses  = $pdo->query("SELECT COUNT(*) FROM course")->fetchColumn();
$totalAssignments = $pdo->query("SELECT COUNT(*) FROM assignment")->fetchColumn();

// Student count per semester
$semesterCounts = [];
for($i=1;$i<=8;$i++){
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM user WHERE role='student' AND semester_id=? AND graduated IS NULL");
    $stmt->execute([$i]);
    $semesterCounts[$i] = $stmt->fetchColumn();
}

// Graduated batches
$graduatedBatches = $pdo->query("
    SELECT DISTINCT graduated 
    FROM user 
    WHERE role='student' AND graduated IS NOT NULL 
    ORDER BY SUBSTRING_INDEX(graduated, '-', 1) + 0
")->fetchAll(PDO::FETCH_COLUMN);
// Promote student per semester
if(isset($_POST['promote_sem'])){
    $sem = (int)$_POST['semester'];

    if($sem < 8){
        $stmt = $pdo->prepare("
            UPDATE user 
            SET semester_id = semester_id + 1 
            WHERE role='student' AND semester_id = ? AND graduated IS NULL
        ");
        $stmt->execute([$sem]);
    } elseif($sem == 8){
        // Mark as graduated
        $stmt = $pdo->prepare("
            UPDATE user 
            SET graduated = batch, semester_id = NULL 
            WHERE role='student' AND semester_id = 8 AND graduated IS NULL
        ");
        $stmt->execute();
    }

    header("Location: admin_dashboard.php");
    exit();
}

// Demote student per semester
if(isset($_POST['demote_sem'])){
    $sem = (int)$_POST['semester'];

    if($sem > 1){
        $stmt = $pdo->prepare("
            UPDATE user 
            SET semester_id = semester_id - 1 
            WHERE role='student' AND semester_id = ? AND graduated IS NULL
        ");
        $stmt->execute([$sem]);
    }

    header("Location: admin_dashboard.php");
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
body 
{ 
    background: #0d0b1a; 
    color: #e0e0ff; 
    font-family: 'Segoe UI', sans-serif; 
    padding: 40px;
}


h1 { 
    text-align: center; 
    color: #8b5cf6; 
    margin-bottom: 50px; 
}

.dashboard-grid { 
    display: grid; 
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); 
    gap: 30px; 
    margin-bottom: 50px; 
}

.card-neon { 
    background: #141427; 
    border-radius: 15px; 
    padding: 30px 20px; 
    text-align: center; 
    cursor: pointer; 
    border: 1px solid #2a2a4a; 
    transition: .3s; 
    box-shadow: 0 2px 6px rgba(0,0,0,.5); 
}
.card-neon:hover { 
    transform: translateY(-6px); 
    border: 1px solid #00c3ff; 
    box-shadow: 0 6px 15px rgba(0,195,255,.2); 
}
.card-neon i { 
    font-size: 2.5rem; 
    margin-bottom: 15px; 
    color: #8b5cf6; 
}
.card-neon:hover i { color: #00c3ff; }

.semester-box {
    background: #141427;
    border-radius: 15px;
    padding: 25px;
    text-align: center;
    border: 2px solid #2a2a4a;
    transition: 0.35s;
    position: relative;
    overflow: hidden;
    cursor: pointer;
    box-shadow: 0 0 0 rgba(0,195,255,0.3);
}

.semester-box:hover {
    transform: translateY(-8px) scale(1.03);
    border-color: #00c3ff;
    box-shadow: 0 0 15px rgba(0,195,255,0.5);
}

/* Neon pulse effect */
.semester-box::after {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: 15px;
    padding: 2px;
    background: linear-gradient(120deg, #00c3ff, #8b5cf6, #00c3ff);
    background-size: 300% 300%;
    animation: pulseBorder 4s ease infinite;
    opacity: 0;
    transition: opacity .4s;
    pointer-events: none;
}

.semester-box:hover::after {
    opacity: .5;
}

@keyframes pulseBorder {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

.semester-box h4 {
    font-size: 1.4rem; 
    color: #8b5cf6;
}

.semester-box p {
    margin: 5px 0 0;
    color: #c8d0ff;
}

.promote-btn {
    width: 48%;
}
.btn-neon {
    background:#8b5cf6;
    color:#fff;
    border:none;
    transition:.3s;
    box-shadow:0 2px 6px rgba(139,92,246,.6);
}
.btn-neon:hover {
    background:#00c3ff;
    box-shadow:0 2px 12px rgba(0,195,255,.7);
}

</style>
</head>

<body>

<h1>Admin Dashboard</h1>

<div class="dashboard-grid">
    <a href="manage_users.php?role=student" class="text-decoration-none">
        <div class="card-neon">
            <i class="bi bi-mortarboard-fill"></i>
            <h2><?= $totalStudents ?></h2>
            <p>Total Students</p>
        </div>
    </a>

    <a href="manage_users.php?role=faculty" class="text-decoration-none">
        <div class="card-neon">
            <i class="bi bi-person-badge-fill"></i>
            <h2><?= $totalFaculty ?></h2>
            <p>Total Faculty</p>
        </div>
    </a>

    <a href="manage_courses.php" class="text-decoration-none">
        <div class="card-neon">
            <i class="bi bi-book-fill"></i>
            <h2><?= $totalCourses ?></h2>
            <p>Total Courses</p>
        </div>
    </a>

    <a href="manage_assignments.php" class="text-decoration-none">
        <div class="card-neon">
            <i class="bi bi-journal-text"></i>
            <h2><?= $totalAssignments ?></h2>
            <p>Total Assignments</p>
        </div>
    </a>

    <a href="assign_courses.php" class="text-decoration-none">
        <div class="card-neon">
            <i class="bi bi-diagram-3-fill"></i>
            <h2>Assign</h2>
            <p>Courses to Faculty</p>
        </div>
    </a>

    <a href="graduated_batches.php" class="text-decoration-none">
        <div class="card-neon">
            <i class="bi bi-award-fill"></i>
            <h2><?= count($graduatedBatches) ?></h2>
            <p>Graduated Batch</p>
        </div>
    </a>
</div>

<h3 class="mt-5 mb-3 text-center" style="color:#8b5cf6;">Semester Management</h3>

<div class="row justify-content-center g-4">
<?php for($i=1;$i<=8;$i++): ?>
    <div class="col-md-3 col-sm-6">
        
        <a href="../logout.php" 
   class="btn btn-neon" 
   style="
       position:absolute;
       top:20px;
       right:20px;
       padding:10px 18px;
       border-radius:10px;
   ">
   <i class="bi bi-box-arrow-right"></i> Logout
</a>

        
        <!-- CLICKABLE SEMESTER BOX -->
        <a href="manage_semester.php?semester=<?= $i ?>" class="text-decoration-none">
            <div class="semester-box">
                <h4>Semester <?= $i ?></h4>
                <p><?= $semesterCounts[$i] ?> Students</p>
            </div>
        </a>

        <!-- PROMOTE / DEMOTE -->
        <form method="post" class="mt-2" style="display:flex; justify-content:space-between;">
            <input type="hidden" name="semester" value="<?= $i ?>">
            <button type="submit" name="promote_sem" class="btn btn-success promote-btn">
                <i class="bi bi-arrow-up-circle"></i> Promote
            </button>
            <button type="submit" name="demote_sem" class="btn btn-warning promote-btn">
                <i class="bi bi-arrow-down-circle"></i> Demote
            </button>
        </form>

    </div>
<?php endfor; ?>
</div>

<div class="mt-5" style="max-width:600px;margin:auto;">
    <canvas id="semesterChart"></canvas>
</div>

<script>
const ctx = document.getElementById('semesterChart').getContext('2d');
const semesterChart = new Chart(ctx, {
    type: 'pie',
    data: {
        labels: [<?php for($i=1;$i<=8;$i++){ echo "'Sem $i',"; } ?>],
        datasets: [{
            label: 'Students per Semester',
            data: [<?php for($i=1;$i<=8;$i++){ echo $semesterCounts[$i].","; } ?>],
            backgroundColor: [
                '#8b5cf6','#00c3ff','#facc15','#f87171','#34d399','#f472b6','#60a5fa','#fbbf24'
            ],
            borderWidth: 1
        }]
    }
});
</script>

</body>
</html>
