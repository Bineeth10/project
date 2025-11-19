<?php
session_start();
include '../db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../login_form.php?role=admin");
    exit();
}

$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : 1;
$search = $_GET['search'] ?? '';
$order = $_GET['order'] ?? 'admission_number';
$dir = $_GET['dir'] ?? 'ASC';

// NULL-safe helper
function safe($v){
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

// highlight helper
function highlight($text, $search){
    if($text === null) return "";
    $safe = safe($text);
    if(!$search) return $safe;

    return preg_replace(
        "/" . preg_quote($search,'/') . "/i",
        "<span class='highlight'>$0</span>",
        $safe
    );
}

// Build SQL
$sql = "SELECT * FROM user WHERE role='student' AND semester_id=?";
$params = [$semester];

if($search !== ''){
    $sql .= " AND (username LIKE ? OR admission_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$allowedOrders = ['username','admission_number'];
if(!in_array($order, $allowedOrders)) $order = 'admission_number';
$dir = ($dir === 'DESC') ? 'DESC' : 'ASC';

$sql .= " ORDER BY $order $dir";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Semester <?= safe($semester) ?> Students</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

<style>
body { background:#0d0b1a; color:#e0e0ff; font-family:'Segoe UI',sans-serif; padding:40px; }
h2 { color:#8b5cf6; margin-bottom:30px; text-align:center; }

.table thead { background:#141427; color:#fff; cursor:pointer; }
.table tbody tr:hover { background: rgba(139,92,246,.3); }

.btn-neon { background:#8b5cf6; color:#fff; border:none; transition:.3s; }
.btn-neon:hover { background:#00c3ff; }

.highlight { background:yellow; font-weight:bold; }
</style>
</head>

<body>

<a href="admin_dashboard.php" class="btn btn-neon mb-4">
    <i class="bi bi-arrow-left"></i> Back
</a>

<h2>Semester <?= safe($semester) ?> Students</h2>

<!-- Search -->
<form method="get" class="mb-3 d-flex justify-content-center">
    <input type="hidden" name="semester" value="<?= safe($semester) ?>">

    <input type="text" name="search" class="form-control w-50 me-2"
           placeholder="Search by Name or Admission No"
           value="<?= safe($search) ?>">

    <button class="btn btn-neon">Search</button>
</form>

<!-- Total count -->
<div class="text-center mb-3">
    <span class="badge bg-info p-2">
        Total Students: <?= count($students) ?>
    </span>
</div>

<table class="table table-striped table-hover">
    <thead>
        <tr>
            <th>
                <a href="?semester=<?= $semester ?>&order=username&dir=<?= ($dir=='ASC'?'DESC':'ASC') ?>" 
                   class="text-decoration-none text-light">
                    Name
                </a>
            </th>

            <th>
                <a href="?semester=<?= $semester ?>&order=admission_number&dir=<?= ($dir=='ASC'?'DESC':'ASC') ?>" 
                   class="text-decoration-none text-light">
                    Admission No
                </a>
            </th>

            <th>Actions</th>
        </tr>
    </thead>

    <tbody>
    <?php if($students): ?>
        <?php foreach($students as $s): ?>
        <tr>
            <td><?= highlight($s['username'], $search) ?></td>
            <td><?= highlight($s['admission_number'], $search) ?></td>

            <td>
                <a href="edit_user.php?id=<?= safe($s['user_id']) ?>" 
                   class="btn btn-neon btn-sm">
                    <i class="bi bi-pencil-square"></i>
                </a>

                <a href="delete_user.php?id=<?= safe($s['user_id']) ?>" 
                   onclick="return confirm('Are you sure?')" 
                   class="btn btn-danger btn-sm">
                    <i class="bi bi-trash"></i>
                </a>
            </td>
        </tr>
        <?php endforeach; ?>

    <?php else: ?>
        <tr>
            <td colspan="3" class="text-center">No students found</td>
        </tr>
    <?php endif; ?>
    </tbody>
</table>

</body>
</html>
