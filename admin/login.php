<?php
// admin/login.php
require_once __DIR__ . '/../includes/config.php';

if (isset($_SESSION['admin_id'])) redirect(SITE_URL . '/admin/dashboard.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token invalid.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$username || !$password) {
            $error = 'Please enter username and password.';
        } else {
            $db   = getDB();
            $stmt = $db->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id']   = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                redirect(SITE_URL . '/admin/dashboard.php');
            } else {
                $error = 'Invalid username or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — VoteSecure</title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="logo-circle">⚙️</div>
      <h1>Admin Panel</h1>
      <p>System administrator access</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error">❌ <?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" class="form-control"
               placeholder="admin" required autofocus
               value="<?= e($_POST['username'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control"
               placeholder="••••••••" required>
      </div>

      <button type="submit" class="btn btn-primary btn-block btn-lg">
        🔐 Admin Login
      </button>
    </form>

    <div class="auth-divider"><span>Demo credentials</span></div>
    <div style="background:var(--cream);border-radius:8px;padding:1rem;font-size:0.8rem;color:var(--slate);">
      👤 Username: <code>admin</code> / Password: <code>password</code>
    </div>

    <p class="text-center mt-2 fs-sm">
      <a href="<?= SITE_URL ?>/voter/login.php" style="color:var(--slate);">← Voter login</a>
    </p>
  </div>
</div>
</body>
</html>
