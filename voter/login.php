<?php
// voter/login.php
require_once __DIR__ . '/../includes/config.php';

if (isset($_SESSION['voter_id'])) redirect(SITE_URL . '/voter/elections.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token invalid. Please try again.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $error = 'Please fill in all fields.';
        } else {
            $db   = getDB();
            $stmt = $db->prepare("SELECT * FROM voters WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $voter = $stmt->fetch();

            if ($voter && password_verify($password, $voter['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['voter_id']   = $voter['id'];
                $_SESSION['voter_name'] = $voter['full_name'];
                $_SESSION['voter_uid']  = $voter['voter_id'];
                setFlash('success', 'Welcome back, ' . $voter['full_name'] . '!');
                redirect(SITE_URL . '/voter/elections.php');
            } else {
                $error = 'Invalid email or password. Please try again.';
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
  <title>Voter Login - VoteSecure</title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">

    <div class="auth-logo">
      <div class="logo-circle">🗳️</div>
      <h1>Voter Portal</h1>
      <p>Sign in with your voter credentials</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error">❌ <?= e($error) ?></div>
    <?php endif; ?>

    <?php
    $flash = getFlash();
    if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" class="form-control"
               placeholder="your@email.edu"
               value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control"
               placeholder="........" required>
      </div>

      <button type="submit" class="btn btn-gold btn-block btn-lg" style="margin-top:0.5rem;">
        🔓 Sign In
      </button>
    </form>

    <!-- REGISTER BUTTON -->
    <div style="margin-top:1.25rem;text-align:center;">
      <p style="color:var(--slate);font-size:0.88rem;margin-bottom:0.75rem;">Don't have an account yet?</p>
      <a href="<?= SITE_URL ?>/voter/register.php"
         style="display:block;background:var(--navy);color:var(--white);padding:11px;border-radius:10px;text-decoration:none;font-weight:600;font-size:0.92rem;text-align:center;">
        📝 Register to Vote
      </a>
    </div>

    <div style="border-top:1px solid var(--border);margin:1.25rem 0;"></div>

    <div style="background:var(--cream);border-radius:8px;padding:1rem;font-size:0.8rem;color:var(--slate);">
      <strong style="color:var(--navy);">Demo credentials:</strong><br>
      📧 alice@student.edu / <code>password</code><br>
      📧 bob@student.edu / <code>password</code><br><br>
      <a href="<?= SITE_URL ?>/admin/login.php" style="color:var(--gold);font-weight:600;">→ Admin login instead</a>
    </div>

    <p class="text-center mt-2 fs-sm">
      <a href="<?= SITE_URL ?>" style="color:var(--slate);">← Back to home</a>
    </p>

  </div>
</div>
</body>
</html>
