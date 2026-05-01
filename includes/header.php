<?php
// includes/header.php
// Usage: include with $pageTitle and optional $isAdmin set
$pageTitle = $pageTitle ?? 'VoteSecure';
$isAdmin   = $isAdmin ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — VoteSecure</title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🗳️</text></svg>">
</head>
<body>

<nav class="navbar">
  <a href="<?= SITE_URL ?>" class="navbar-brand">
    <div class="logo-icon">🗳️</div>
    <span class="brand-name">Vote<span>Secure</span></span>
  </a>

  <ul class="navbar-nav">
    <?php if ($isAdmin): ?>
      <li><a href="<?= SITE_URL ?>/admin/dashboard.php">Dashboard</a></li>
      <li><a href="<?= SITE_URL ?>/admin/elections.php">Elections</a></li>
      <li><a href="<?= SITE_URL ?>/admin/voters.php">Voters</a></li>
      <li><a href="<?= SITE_URL ?>/admin/results.php">Results</a></li>
      <li><a href="<?= SITE_URL ?>/admin/logout.php" class="btn-nav">Logout</a></li>
    <?php elseif (isset($_SESSION['voter_id'])): ?>
      <li><a href="<?= SITE_URL ?>/voter/elections.php">Elections</a></li>
      <li><a href="<?= SITE_URL ?>/voter/my_votes.php">My Votes</a></li>
      <li><a href="<?= SITE_URL ?>/voter/results.php">Results</a></li>
      <li><a href="<?= SITE_URL ?>/voter/logout.php" class="btn-nav">Logout</a></li>
    <?php else: ?>
      <li><a href="<?= SITE_URL ?>">Home</a></li>
      <li><a href="<?= SITE_URL ?>/voter/login.php">Voter Login</a></li>
      <li><a href="<?= SITE_URL ?>/admin/login.php">Admin</a></li>
    <?php endif; ?>
  </ul>
</nav>

<?php
// Display flash message if present
$flash = getFlash();
if ($flash):
?>
<div class="container" style="padding-top:1rem;">
  <div class="alert alert-<?= e($flash['type']) ?>">
    <span><?= $flash['type'] === 'success' ? '✅' : ($flash['type'] === 'error' ? '❌' : 'ℹ️') ?></span>
    <?= e($flash['message']) ?>
  </div>
</div>
<?php endif; ?>
