<?php
session_start();
$role = $_GET['role'] ?? 'student';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo ucfirst($role); ?> Login - RecordX</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
body {
  background: linear-gradient(135deg,#0f172a,#1e293b);
  color:#f1f5f9;
}
.login-card {
  background:#1e293b;
  padding:3rem;
  border-radius:1rem;
  box-shadow:0 8px 20px rgba(0,0,0,0.5);
}
.form-control {
  border-radius:0.6rem;
  background:#0f172a;
  border:1px solid #334155;
  color:#f1f5f9;
}
.form-control:focus {
  background:#0f172a;
  border-color:#38bdf8;
  box-shadow:0 0 8px #38bdf8;
  color:#f1f5f9;
}

/* Glassy Button Base */
.btn-glass {
  display: inline-flex;
  justify-content: center;
  align-items: center;
  gap: 8px;
  width: 100%;
  border-radius: 50px;
  font-weight: 600;
  padding: 0.6rem 1.2rem;
  transition: 0.3s;
  text-decoration: none;
  backdrop-filter: blur(8px);
  box-shadow: 0 4px 10px rgba(0,0,0,0.4);
  border: 1px solid rgba(255, 255, 255, 0.2);
}

/* Back Button */
.btn-back {
  background: rgba(255, 255, 255, 0.08);
  color: #e2e8f0;
}
.btn-back:hover {
  background: rgba(56, 189, 248, 0.2);
  color: #38bdf8;
  transform: translateY(-2px) scale(1.05);
  box-shadow: 0 8px 20px rgba(56,189,248,0.4);
}

/* Login Button (darker + stronger glow) */
.btn-login {
  background: rgba(56, 189, 248, 0.35); /* darker cyan */
  color: #e0faff;
  margin-bottom: 0.75rem;
  font-weight: 700;
}
.btn-login:hover {
  background: rgba(56,189,248,0.55);
  color: #ffffff;
  transform: translateY(-2px) scale(1.05);
  box-shadow: 0 8px 25px rgba(56,189,248,0.6);
}
</style>
</head>
<body class="d-flex justify-content-center align-items-center vh-100">
<div class="login-card" style="width:28rem;">
  <h3 class="text-center mb-4"><?php echo ucfirst($role); ?> Login</h3>
  <form action="login.php" method="post">
    <input type="hidden" name="role" value="<?php echo $role; ?>">
    
    <div class="mb-3">
      <label class="form-label">
        <?php echo ($role==='student')?'Admission No.':(($role==='faculty')?'Faculty ID':'Admin ID'); ?>
      </label>
      <input type="text" name="username" class="form-control" placeholder="Enter <?php echo ($role==='student')?'Admission No.':(($role==='faculty')?'Faculty ID':'Admin ID'); ?>" required>
    </div>

    <div class="mb-3">
      <label class="form-label">Password</label>
      <div class="input-group">
        <input type="password" id="password" name="password" class="form-control" placeholder="Enter Password" required>
        <span class="input-group-text" style="cursor:pointer;" onclick="togglePassword()">
          <i class="bi bi-eye" id="toggleIcon"></i>
        </span>
      </div>
    </div>

    <!-- Glassy Darker Login Button -->
    <button type="submit" class="btn-glass btn-login">
      <i class="bi bi-box-arrow-in-right"></i> Login
    </button>

    <!-- Glassy Back Button -->
    <a href="login_role.php" class="btn-glass btn-back">
      <i class="bi bi-arrow-left-circle"></i> Back to Role Selection
    </a>
  </form>
</div>

<script>
function togglePassword(){
  const passwordField=document.getElementById('password');
  const toggleIcon=document.getElementById('toggleIcon');
  if(passwordField.type==='password'){
    passwordField.type='text';
    toggleIcon.classList.remove('bi-eye');
    toggleIcon.classList.add('bi-eye-slash');
  } else {
    passwordField.type='password';
    toggleIcon.classList.remove('bi-eye-slash');
    toggleIcon.classList.add('bi-eye');
  }
}
</script>
</body>
</html>
