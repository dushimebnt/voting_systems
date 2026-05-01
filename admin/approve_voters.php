<?php
// admin/approve_voters.php — Admin approves or rejects pending voter registrations
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$db = getDB();

// Handle approve / reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Security token invalid.');
        redirect(SITE_URL . '/admin/approve_voters.php');
    }

    $voterId = (int)($_POST['voter_id'] ?? 0);
    $action  = $_POST['action'] ?? '';

    if ($voterId && $action === 'approve') {
        $db->prepare("UPDATE voters SET is_active = 1 WHERE id = ?")->execute([$voterId]);
        setFlash('success', 'Voter approved successfully. They can now log in and vote.');
    } elseif ($voterId && $action === 'reject') {
        $db->prepare("DELETE FROM voters WHERE id = ? AND is_active = 0")->execute([$voterId]);
        setFlash('success', 'Voter registration rejected and removed.');
    } elseif ($action === 'approve_all') {
        $db->query("UPDATE voters SET is_active = 1 WHERE is_active = 0");
        setFlash('success', 'All pending voters have been approved!');
    }

    redirect(SITE_URL . '/admin/approve_voters.php');
}

// Get counts
$pendingCount  = $db->query("SELECT COUNT(*) FROM voters WHERE is_active = 0")->fetchColumn();
$approvedCount = $db->query("SELECT COUNT(*) FROM voters WHERE is_active = 1")->fetchColumn();

// Get pending voters
$pending = $db->query("
    SELECT * FROM voters WHERE is_active = 0 ORDER BY created_at DESC
")->fetchAll();

// Get recently approved (last 10)
$approved = $db->query("
    SELECT * FROM voters WHERE is_active = 1 ORDER BY created_at DESC LIMIT 10
")->fetchAll();

$isAdmin   = true;
$pageTitle = 'Approve Voters';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-wrapper">
<div class="admin-layout">

<aside class="sidebar">
  <p class="sidebar-section-title">Management</p>
  <a href="<?= SITE_URL ?>/admin/dashboard.php"     class="sidebar-link"><span class="icon">📊</span> Dashboard</a>
  <a href="<?= SITE_URL ?>/admin/elections.php"     class="sidebar-link"><span class="icon">🗓️</span> Elections</a>
  <a href="<?= SITE_URL ?>/admin/candidates.php"    class="sidebar-link"><span class="icon">👤</span> Candidates</a>
  <a href="<?= SITE_URL ?>/admin/voters.php"        class="sidebar-link"><span class="icon">🧑‍🤝‍🧑</span> Voters</a>
  <a href="<?= SITE_URL ?>/admin/approve_voters.php" class="sidebar-link active">
    <span class="icon">✅</span> Approve Voters
    <?php if ($pendingCount > 0): ?>
      <span style="background:var(--danger);color:white;border-radius:10px;padding:1px 7px;font-size:0.72rem;margin-left:auto;"><?= $pendingCount ?></span>
    <?php endif; ?>
  </a>
  <a href="<?= SITE_URL ?>/admin/positions.php"     class="sidebar-link"><span class="icon">🏷️</span> Positions</a>
  <a href="<?= SITE_URL ?>/admin/results.php"       class="sidebar-link"><span class="icon">📈</span> Results</a>
  <p class="sidebar-section-title">Account</p>
  <a href="<?= SITE_URL ?>/admin/logout.php" class="sidebar-link"><span class="icon">🚪</span> Logout</a>
</aside>

<main class="admin-content">
  <div class="page-header">
    <div class="page-header-left">
      <h1>✅ Voter Approvals</h1>
      <p>Review and approve citizens who have registered to vote</p>
    </div>
    <?php if ($pendingCount > 0): ?>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="approve_all">
      <button class="btn btn-gold" onclick="return confirm('Approve ALL <?= $pendingCount ?> pending voters at once?')">
        ✅ Approve All (<?= $pendingCount ?>)
      </button>
    </form>
    <?php endif; ?>
  </div>

  <!-- Stats -->
  <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:2rem;">
    <div class="stat-card">
      <div class="stat-value" style="color:var(--warning);"><?= $pendingCount ?></div>
      <div class="stat-label">Pending Approval</div>
    </div>
    <div class="stat-card">
      <div class="stat-value text-gold"><?= $approvedCount ?></div>
      <div class="stat-label">Approved Voters</div>
    </div>
    <div class="stat-card">
      <div class="stat-value"><?= $pendingCount + $approvedCount ?></div>
      <div class="stat-label">Total Registered</div>
    </div>
  </div>

  <!-- Pending Voters -->
  <div class="card mb-3">
    <div class="card-header">
      <h3>⏳ Pending Registrations (<?= $pendingCount ?>)</h3>
    </div>

    <?php if (empty($pending)): ?>
    <div style="text-align:center;padding:3rem;color:var(--slate);">
      <div style="font-size:3rem;margin-bottom:1rem;">🎉</div>
      <p>No pending registrations. All voters have been reviewed!</p>
    </div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Full Name</th>
            <th>National ID</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Province</th>
            <th>Date of Birth</th>
            <th>Registered</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pending as $v): ?>
          <tr>
            <td><strong><?= e($v['full_name']) ?></strong></td>
            <td><code style="background:var(--cream);padding:2px 6px;border-radius:4px;font-size:0.8rem;"><?= e($v['voter_id']) ?></code></td>
            <td class="fs-sm"><?= e($v['email']) ?></td>
            <td class="fs-sm"><?= e($v['phone'] ?? '—') ?></td>
            <td class="fs-sm"><?= e($v['province'] ?? '—') ?></td>
            <td class="fs-sm"><?= $v['date_of_birth'] ? date('M j, Y', strtotime($v['date_of_birth'])) : '—' ?></td>
            <td class="fs-sm"><?= date('M j, Y', strtotime($v['created_at'])) ?></td>
            <td>
              <div class="d-flex gap-1">
                <!-- Approve -->
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                  <input type="hidden" name="voter_id" value="<?= $v['id'] ?>">
                  <input type="hidden" name="action" value="approve">
                  <button class="btn btn-sm" style="background:var(--success-bg);color:var(--success);">✅ Approve</button>
                </form>
                <!-- Reject -->
                <form method="POST" style="display:inline;" onsubmit="return confirm('Reject and delete this registration?');">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                  <input type="hidden" name="voter_id" value="<?= $v['id'] ?>">
                  <input type="hidden" name="action" value="reject">
                  <button class="btn btn-sm btn-danger">❌ Reject</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- Recently Approved -->
  <div class="card">
    <div class="card-header">
      <h3>✅ Recently Approved Voters</h3>
      <a href="<?= SITE_URL ?>/admin/voters.php" class="btn btn-sm btn-outline">View All</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Full Name</th><th>National ID</th><th>Email</th><th>Province</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php if (empty($approved)): ?>
            <tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--slate);">No approved voters yet.</td></tr>
          <?php else: ?>
          <?php foreach ($approved as $v): ?>
          <tr>
            <td><strong><?= e($v['full_name']) ?></strong></td>
            <td class="fs-sm"><?= e($v['voter_id']) ?></td>
            <td class="fs-sm"><?= e($v['email']) ?></td>
            <td class="fs-sm"><?= e($v['province'] ?? '—') ?></td>
            <td><span class="badge badge-active">Active</span></td>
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
