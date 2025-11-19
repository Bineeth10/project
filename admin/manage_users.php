<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../login_form.php?role=admin");
    exit();
}

$role = $_GET['role'] ?? 'student';

// Search
$search = $_GET['search'] ?? '';
$searchQuery = "%" . $search . "%";

if($role === 'student'){
    $stmt = $pdo->prepare("SELECT * FROM user 
        WHERE role='student' 
        AND (username LIKE ? OR admission_number LIKE ?)");
} else {
    $stmt = $pdo->prepare("SELECT * FROM user 
        WHERE role='faculty' 
        AND (username LIKE ? OR faculty_id LIKE ?)");
}
$stmt->execute([$searchQuery, $searchQuery]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Add user
if(isset($_POST['add_user'])){
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if($role === 'student'){
        $admission_number = trim($_POST['admission_number']);
        $semester_id = (int)$_POST['semester_id'];
        $batch = trim($_POST['batch']); 

        $insert = $pdo->prepare("INSERT INTO user 
            (username,password,admission_number,semester_id,batch,role) 
            VALUES (?,?,?,?,?,?)");
        $insert->execute([$username,$password,$admission_number,$semester_id,$batch,'student']);
    }

    if($role === 'faculty'){
        $faculty_id = trim($_POST['faculty_id']);

        $insert = $pdo->prepare("INSERT INTO user 
            (username,password,faculty_id,role) 
            VALUES (?,?,?,?)");
        $insert->execute([$username,$password,$faculty_id,'faculty']);
    }

    header("Location: manage_users.php?role=$role");
    exit();
}

// Bulk CSV for students
if(isset($_POST['bulk_upload']) && isset($_FILES['csv_file'])){
    $file = $_FILES['csv_file']['tmp_name'];

    if(($handle = fopen($file,'r')) !== false){
        while(($data = fgetcsv($handle,1000,',')) !== false){

            if(count($data) < 5) continue;

            list($username,$password,$admission_number,$batch,$semester_id) = $data;

            $insert = $pdo->prepare("INSERT INTO user 
                (username,password,admission_number,batch,semester_id,role) 
                VALUES (?,?,?,?,?,?)");

            $insert->execute([
                trim($username),
                trim($password),
                trim($admission_number),
                trim($batch),
                (int)$semester_id,
                'student'
            ]);
        }
        fclose($handle);
    }

    header("Location: manage_users.php?role=student");
    exit();
}

// Delete user
if(isset($_GET['delete'])){
    $deleteId = (int)$_GET['delete'];
    $del = $pdo->prepare("DELETE FROM user WHERE user_id=? AND role=?");
    $del->execute([$deleteId,$role]);

    header("Location: manage_users.php?role=$role");
    exit();
}

// ===== SAFE HELPERS =====

// NULL-safe htmlspecialchars
function safe($v){
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

// highlight with null safety
function highlight($text, $search){
    if($text === null) return "";
    $safe = safe($text);
    if(!$search) return $safe;

    return preg_replace(
        "/" . preg_quote($search, '/') . "/i",
        "<span class='highlight'>$0</span>",
        $safe
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage <?= safe(ucfirst($role)) ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
    background: #0d0b1a;
    color: #000;
    font-family: 'Segoe UI', sans-serif;
    padding: 40px;
}
h1 {
    text-align: center;
    color: #8b5cf6;
    margin-bottom: 20px;
}
.table thead {
    background: #141427;
}
.table th, .table td {
    color: #000 !important;
}
.table tbody tr:hover {
    background: rgba(139,92,246,0.3);
}
.btn-neon {
    background: #8b5cf6;
    color: #fff;
    border: none;
    box-shadow: 0 2px 6px rgba(139,92,246,0.6);
    transition: 0.3s;
}
.btn-neon:hover {
    background: #00c3ff;
    box-shadow: 0 2px 12px rgba(0,195,255,0.7);
}
.highlight{
    background: yellow;
    font-weight: bold;
}
</style>
</head>

<body>

<a href="admin_dashboard.php" class="btn btn-neon mb-3">
    <i class="bi bi-arrow-left"></i> Back to Dashboard
</a>

<h1>Manage <?= safe(ucfirst($role)) ?></h1>

<!-- SEARCH -->
<form method="get" class="mb-3 d-flex justify-content-center">
    <input type="hidden" name="role" value="<?= safe($role) ?>">
    <input type="text" name="search" class="form-control w-50 me-2" 
           placeholder="Search by Name or ID" 
           value="<?= safe($search) ?>">
    <button class="btn btn-neon me-2">Search</button>
    <a href="manage_users.php?role=<?= safe($role) ?>" class="btn btn-secondary">Clear</a>
</form>

<!-- ADD USER -->
<div class="mb-4 p-3 border rounded" style="border-color:#2a2a4a;">
    <h4>Add New <?= safe(ucfirst($role)) ?></h4>

    <form method="post" class="row g-2">

        <div class="col-md-3">
            <input type="text" name="username" class="form-control" placeholder="Name" required>
        </div>

        <?php if($role === 'faculty'): ?>
        <div class="col-md-3">
            <input type="text" name="faculty_id" class="form-control" placeholder="Faculty ID" required>
        </div>
        <?php endif; ?>

        <?php if($role === 'student'): ?>
        <div class="col-md-2">
            <input type="text" name="admission_number" class="form-control" placeholder="Admission No" required>
        </div>

        <div class="col-md-2">
            <select name="semester_id" class="form-control" required>
                <?php for($i=1;$i<=8;$i++): ?>
                    <option value="<?= $i ?>">Semester <?= $i ?></option>
                <?php endfor; ?>
            </select>
        </div>

        <div class="col-md-2">
            <input type="text" name="batch" class="form-control" placeholder="2023-2027" required>
        </div>
        <?php endif; ?>

        <div class="col-md-2">
            <input type="password" name="password" class="form-control" placeholder="Password" required>
        </div>

        <div class="col-md-1">
            <button name="add_user" class="btn btn-neon w-100">Add</button>
        </div>

    </form>
</div>

<!-- BULK UPLOAD -->
<?php if($role === 'student'): ?>
<div class="mb-4 p-3 border rounded" style="border-color:#2a2a4a;">
    <h4>Bulk Upload Students (CSV)</h4>

    <form method="post" enctype="multipart/form-data" class="row g-2">
        <div class="col-md-4">
            <input type="file" name="csv_file" accept=".csv" class="form-control" required>
        </div>
        <div class="col-md-2">
            <button class="btn btn-neon w-100" name="bulk_upload">Upload</button>
        </div>
    </form>

    <small>CSV format: username,password,admission_number,batch,semester_id</small>
</div>
<?php endif; ?>

<!-- USERS TABLE -->
<table class="table table-striped table-hover">
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>

            <?php if($role === 'student'): ?>
                <th>Admission No</th>
                <th>Batch</th>
                <th>Semester</th>
            <?php endif; ?>

            <?php if($role === 'faculty'): ?>
                <th>Faculty ID</th>
            <?php endif; ?>

            <th>Actions</th>
        </tr>
    </thead>

    <tbody>
        <?php if($users): ?>
            <?php foreach($users as $u): ?>
                <tr>
                    <td><?= safe($u['user_id']) ?></td>
                    <td><?= highlight($u['username'], $search) ?></td>

                    <?php if($role === 'student'): ?>
                        <td><?= highlight($u['admission_number'], $search) ?></td>
                        <td><?= safe($u['batch']) ?></td>
                        <td><?= safe($u['semester_id']) ?></td>
                    <?php endif; ?>

                    <?php if($role === 'faculty'): ?>
                        <td><?= highlight($u['faculty_id'], $search) ?></td>
                    <?php endif; ?>

                    <td>
                        <a href="edit_user.php?id=<?= safe($u['user_id']) ?>" class="btn btn-neon btn-sm">
                            <i class="bi bi-pencil-square"></i>
                        </a>
                        <a href="manage_users.php?role=<?= safe($role) ?>&delete=<?= safe($u['user_id']) ?>"
                           onclick="return confirm('Are you sure?')" 
                           class="btn btn-danger btn-sm">
                           <i class="bi bi-trash"></i>
                        </a>
                    </td>

                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="6" class="text-center">No <?= safe($role) ?> found</td>
            </tr>
        <?php endif; ?>
    </tbody>

</table>

</body>
</html>
