<?php

if (Session::isLoggedIn()) {
    header('Location: /inventory-system/dashboard.php');
    exit;
}

$pageTitle = 'Sign In';
$bodyClass = 'login-page';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In | ABTC Inventory System</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/main.css">

</head>
<body class="login-page">

<div class="login-card">
  <div class="login-brand">
    <div class="login-brand-icon">
      <i class="bi bi-shield-plus"></i>
    </div>
    <h1>ABTC Inventory</h1>
    <p>Animal Bite Treatment Center</p>
  </div>

  <?php if ($error = Session::flash('login_error')): ?>
    <div class="form-error mb-16" style="padding:10px 14px;background:var(--danger-light);border-radius:var(--radius);border:1px solid var(--danger-border);">
      <i class="bi bi-exclamation-circle"></i> <?= e($error) ?>
    </div>
  <?php endif; ?>

  <form id="loginForm" novalidate>
    <?= Security::csrfField() ?>
    <div class="form-group">
      <label class="form-label" for="email">Email Address</label>
      <div class="input-group">
        <input type="email" id="email" name="email" class="form-control" placeholder="you@abtc.local" required autocomplete="email">
      </div>
    </div>

    <div class="form-group">
      <label class="form-label" for="password">
        Password
       
      </label>
      <div class="input-group">
        <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required autocomplete="current-password" style="border-radius:var(--radius) 0 0 var(--radius);">
        <button type="button" class="btn btn-ghost" id="togglePw" style="border-radius:0 var(--radius) var(--radius) 0;border-left:none;" aria-label="Show password">
          <i class="bi bi-eye" id="eyeIcon"></i>
        </button>
      </div>
    </div>

    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:8px;" id="loginBtn">
      <i class="bi bi-box-arrow-in-right"></i> Sign In
    </button>
  </form>

  <div class="text-center mt-24 text-xs text-muted">
    <i class="bi bi-shield-lock"></i> Secured with Argon2 &nbsp;|&nbsp;
    <i class="bi bi-clock"></i> Session expires after 2 hours
  </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script src="assets/js/app.js"></script>
<script>
document.getElementById('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();

  const btn = document.getElementById('loginBtn');

  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Signing in...';

  const fd = new FormData(e.target);

  try {

   const res = await fetch('/inventory-system/api/auth.php?action=login', {
  method: 'POST',
  credentials: 'include',
  body: fd
});

    const data = await res.json();
console.log(data);

    if (data.success) {

  Toast.success('Login successful! Redirecting...');

  setTimeout(() => {
    window.location.href = data.redirect;
  }, 500);

} else {

      Toast.error(data.message || 'Login failed.');

      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-box-arrow-in-right"></i> Sign In';
    }

  } catch (err) {

    console.error(err);

    Toast.error('Network error. Please try again.');

    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-box-arrow-in-right"></i> Sign In';
  }
});

document.getElementById('togglePw').addEventListener('click', () => {

  const pw = document.getElementById('password');
  const icon = document.getElementById('eyeIcon');

  if (pw.type === 'password') {
    pw.type = 'text';
    icon.className = 'bi bi-eye-slash';
  } else {
    pw.type = 'password';
    icon.className = 'bi bi-eye';
  }
});
</script>
</body>
</html>
