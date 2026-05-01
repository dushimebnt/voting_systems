<?php
// admin/dashboard.php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$db = getDB();

$stats = [
    'elections' => $db->query("SELECT COUNT(*) FROM elections")->fetchColumn(),
    'active'    => $db->query("SELECT COUNT(*) FROM elections WHERE status='active'")->fetchColumn(),
    'voters'    => $db->query("SELECT COUNT(*) FROM voters WHERE is_active=1")->fetchColumn(),
    'votes'     => $db->query("SELECT COUNT(*) FROM votes")->fetchColumn(),
    'candidates'=> $db->query("SELECT COUNT(*) FROM candidates")->fetchColumn(),
    'positions' => $db->query("SELECT COUNT(*) FROM positions")->fetchColumn(),
];

// Participation rate
$participated = $db->query("SELECT COUNT(DISTINCT voter_id) FROM votes")->fetchColumn();
$participationRate = $stats['voters'] > 0 ? round(($participated / $stats['voters']) * 100) : 0;

// Recent elections
$recentElections = $db->query("
    SELECT e.*, COUNT(DISTINCT v.voter_id) as participated_voters,
           COUNT(DISTINCT v.id) as total_votes
    FROM elections e
    LEFT JOIN votes v ON v.election_id = e.id
    GROUP BY e.id
    ORDER BY e.created_at DESC LIMIT 5
")->fetchAll();

$isAdmin   = true;
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-wrapper">
<div class="admin-layout">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div style="padding:0 1.25rem 1rem;border-bottom:1px solid rgba(255,255,255,0.08);">
      <p style="font-size:0.78rem;color:var(--slate);">Logged in as</p>
      <p style="color:var(--white);font-weight:600;font-size:0.9rem;"><?= e($_SESSION['admin_name']) ?></p>
    </div>
    <p class="sidebar-section-title">Management</p>
    <a href="<?= SITE_URL ?>/admin/dashboard.php" class="sidebar-link active"><span class="icon">📊</span> Dashboard</a>
    <a href="<?= SITE_URL ?>/admin/elections.php" class="sidebar-link"><span class="icon">🗓️</span> Elections</a>
    <a href="<?= SITE_URL ?>/admin/candidates.php" class="sidebar-link"><span class="icon">👤</span> Candidates</a>
    <a href="<?= SITE_URL ?>/admin/voters.php" class="sidebar-link"><span class="icon">🧑‍🤝‍🧑</span> Voters</a>
    <a href="<?= SITE_URL ?>/admin/positions.php" class="sidebar-link"><span class="icon">🏷️</span> Positions</a>
    <p class="sidebar-section-title">Reports</p>
    <a href="<?= SITE_URL ?>/admin/results.php" class="sidebar-link"><span class="icon">📈</span> Results</a>
    <a href="<?= SITE_URL ?>/voter/results.php" class="sidebar-link" target="_blank"><span class="icon">🌐</span> Public View</a>
    <p class="sidebar-section-title">Account</p>
    <a href="<?= SITE_URL ?>/admin/logout.php" class="sidebar-link"><span class="icon">🚪</span> Logout</a>
  </aside>

  <!-- Content -->
  <main class="admin-content">
    <div class="page-header">
      <div class="page-header-left">
        <h1>Dashboard</h1>
        <p>System overview — <?= date('l, F j, Y') ?></p>
      </div>
      <a href="<?= SITE_URL ?>/admin/elections.php?action=new" class="btn btn-gold">+ New Election</a>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);">
      <div class="stat-card">
        <div class="stat-value text-gold"><?= $stats['active'] ?></div>
        <div class="stat-label">Active Elections</div>
      </div>
      <div class="stat-card">
        <div class="stat-value"><?= number_format($stats['voters']) ?></div>
        <div class="stat-label">Registered Voters</div>
      </div>
      <div class="stat-card">
        <div class="stat-value"><?= number_format($stats['votes']) ?></div>
        <div class="stat-label">Votes Cast</div>
      </div>
      <div class="stat-card">
        <div class="stat-value"><?= $participationRate ?>%</div>
        <div class="stat-label">Participation Rate</div>
      </div>
    </div>

    <!-- Secondary stats -->
    <div class="grid-3 mb-3">
      <div class="stat-card"><div class="stat-value"><?= $stats['elections'] ?></div><div class="stat-label">Total Elections</div></div>
      <div class="stat-card"><div class="stat-value"><?= $stats['candidates'] ?></div><div class="stat-label">Candidates</div></div>
      <div class="stat-card"><div class="stat-value"><?= $stats['positions'] ?></div><div class="stat-label">Positions</div></div>
    </div>

    <!-- Recent Elections -->
    <div class="card">
      <div class="card-header">
        <h3>Recent Elections</h3>
        <a href="<?= SITE_URL ?>/admin/elections.php" class="btn btn-sm btn-outline">View All</a>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Election</th>
              <th>Status</th>
              <th>Participants</th>
              <th>Total Votes</th>
              <th>End Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentElections)): ?>
              <tr><td colspan="6" class="text-center text-muted" style="padding:2rem;">No elections created yet.</td></tr>
            <?php else: ?>
            <?php foreach ($recentElections as $el): ?>
            <tr>
              <td><strong><?= e($el['title']) ?></strong></td>
              <td><span class="badge badge-<?= $el['status'] ?>"><?= ucfirst($el['status']) ?></span></td>
              <td><?= $el['participated_voters'] ?></td>
              <td><?= $el['total_votes'] ?></td>
              <td class="fs-sm"><?= date('M j, Y', strtotime($el['end_date'])) ?></td>
              <td>
                <a href="<?= SITE_URL ?>/admin/results.php?election_id=<?= $el['id'] ?>" class="btn btn-sm btn-outline">📊</a>
                <a href="<?= SITE_URL ?>/admin/elections.php?edit=<?= $el['id'] ?>" class="btn btn-sm btn-outline">✏️</a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
