<?php
// index.php — Public landing page
require_once __DIR__ . '/includes/config.php';

// Redirect if already logged in
if (isset($_SESSION['voter_id'])) redirect(SITE_URL . '/voter/elections.php');
if (isset($_SESSION['admin_id'])) redirect(SITE_URL . '/admin/dashboard.php');

$db = getDB();

// Get active elections count
$activeCount = $db->query("SELECT COUNT(*) FROM elections WHERE status='active'")->fetchColumn();
$totalVoters = $db->query("SELECT COUNT(*) FROM voters WHERE is_active=1")->fetchColumn();
$totalVotes  = $db->query("SELECT COUNT(DISTINCT voter_id) FROM votes")->fetchColumn();

// Get active elections for display
$elections = $db->query("
    SELECT e.*, 
           COUNT(DISTINCT c.id) as candidate_count,
           COUNT(DISTINCT v.voter_id) as vote_count
    FROM elections e
    LEFT JOIN candidates c ON c.election_id = e.id
    LEFT JOIN votes v ON v.election_id = e.id
    WHERE e.status = 'active'
    GROUP BY e.id
    ORDER BY e.start_date DESC
    LIMIT 3
")->fetchAll();

$pageTitle = 'Home';
include __DIR__ . '/includes/header.php';
?>

<div class="page-wrapper">
  <!-- Hero -->
  <section class="hero">
    <div class="container">
      <div class="hero-content">
        <div class="hero-badge">🔒 Secure & Transparent</div>
        <h1>Democracy in the<br><span>Digital Age</span></h1>
        <p>A secure, real-time voting platform with dual-layer vote protection. Cast your vote with confidence — every ballot counts exactly once.</p>
        <div class="d-flex gap-2" style="flex-wrap:wrap;">
          <a href="<?= SITE_URL ?>/voter/login.php" class="btn btn-gold btn-lg">🗳️ Cast Your Vote</a>
          <a href="<?= SITE_URL ?>/voter/results.php" class="btn btn-outline btn-lg" style="color:white;border-color:rgba(255,255,255,0.3);">📊 View Results</a>
        </div>
      </div>
    </div>
  </section>

  <!-- Stats -->
  <section class="section" style="background:var(--white);border-bottom:1px solid var(--border);">
    <div class="container">
      <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);">
        <div class="stat-card">
          <div class="stat-value text-gold"><?= $activeCount ?></div>
          <div class="stat-label">Active Elections</div>
        </div>
        <div class="stat-card">
          <div class="stat-value"><?= number_format($totalVoters) ?></div>
          <div class="stat-label">Registered Voters</div>
        </div>
        <div class="stat-card">
          <div class="stat-value"><?= number_format($totalVotes) ?></div>
          <div class="stat-label">Votes Cast</div>
        </div>
      </div>
    </div>
  </section>

  <!-- Active Elections -->
  <?php if (!empty($elections)): ?>
  <section class="section">
    <div class="container">
      <div class="d-flex justify-between align-center mb-3">
        <div>
          <h2>Active Elections</h2>
          <p class="text-muted fs-sm">Log in to cast your vote in any open election</p>
        </div>
        <a href="<?= SITE_URL ?>/voter/login.php" class="btn btn-primary">Login to Vote →</a>
      </div>

      <div class="grid-<?= count($elections) >= 3 ? '3' : count($elections) ?>">
        <?php foreach ($elections as $el): ?>
        <div class="card">
          <div class="card-body">
            <div class="d-flex justify-between align-center mb-2">
              <span class="badge badge-active">Active</span>
              <span class="text-muted fs-sm"><?= $el['candidate_count'] ?> candidates</span>
            </div>
            <h3 style="font-family:'Playfair Display',serif;"><?= e($el['title']) ?></h3>
            <p class="text-muted fs-sm mt-1"><?= e(substr($el['description'] ?? '', 0, 120)) ?>...</p>
          </div>
          <div class="card-footer d-flex justify-between align-center">
            <span class="text-muted fs-sm">🗳️ <?= $el['vote_count'] ?> votes cast</span>
            <a href="<?= SITE_URL ?>/voter/login.php" class="btn btn-sm btn-gold">Vote Now</a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- Features -->
  <section class="section" style="background:var(--navy);">
    <div class="container">
      <h2 style="color:var(--white);text-align:center;margin-bottom:2.5rem;">Built for Security & Trust</h2>
      <div class="grid-3">
        <?php $features = [
          ['🔐','Dual-Layer Protection','Votes are validated both in the session (preventing resubmission) and at the database level via UNIQUE constraints — fraud is structurally impossible.'],
          ['⚡','Real-Time Results','Results update instantly as votes are cast. Visual progress bars show live percentage breakdowns per candidate.'],
          ['👥','Multi-Position Elections','One election can span multiple positions — President, Vice President, Secretary, Treasurer — each with their own candidate pool.'],
        ]; foreach($features as $f): ?>
        <div style="text-align:center;padding:1.5rem;">
          <div style="font-size:2.5rem;margin-bottom:1rem;"><?= $f[0] ?></div>
          <h3 style="color:var(--gold);margin-bottom:0.75rem;font-family:'DM Sans',sans-serif;"><?= $f[1] ?></h3>
          <p style="color:var(--slate-light);font-size:0.88rem;line-height:1.7;"><?= $f[2] ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- CTA -->
  <section class="section" style="text-align:center;">
    <div class="container">
      <h2>Ready to Participate?</h2>
      <p class="text-muted mt-1 mb-3">Use your voter credentials to access the voting portal. Contact your administrator if you haven't received them.</p>
      <div class="d-flex gap-2" style="justify-content:center;flex-wrap:wrap;">
        <a href="<?= SITE_URL ?>/voter/login.php" class="btn btn-primary btn-lg">Voter Login</a>
        <a href="<?= SITE_URL ?>/admin/login.php" class="btn btn-outline btn-lg">Admin Panel</a>
      </div>
    </div>
  </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
