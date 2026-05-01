<?php
// admin/elections.php — CRUD for elections
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$db     = getDB();
$action = $_GET['action'] ?? '';
$editId = (int)($_GET['edit'] ?? 0);
$errors = [];
$msg    = '';

// ── Handle POST ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token invalid.';
    } else {
        $id          = (int)($_POST['id'] ?? 0);
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $start_date  = $_POST['start_date'] ?? '';
        $end_date    = $_POST['end_date'] ?? '';
        $status      = in_array($_POST['status'] ?? '', ['draft','active','closed']) ? $_POST['status'] : 'draft';

        if (!$title)       $errors[] = 'Title is required.';
        if (!$start_date)  $errors[] = 'Start date is required.';
        if (!$end_date)    $errors[] = 'End date is required.';
        if ($start_date && $end_date && $start_date >= $end_date) $errors[] = 'End date must be after start date.';

        // Delete
        if (isset($_POST['delete_id'])) {
            $delId = (int)$_POST['delete_id'];
            $db->prepare("DELETE FROM elections WHERE id=?")->execute([$delId]);
            setFlash('success', 'Election deleted successfully.');
            redirect(SITE_URL . '/admin/elections.php');
        }

        if (empty($errors)) {
            if ($id) {
                // Update
                $stmt = $db->prepare("UPDATE elections SET title=?,description=?,start_date=?,end_date=?,status=? WHERE id=?");
                $stmt->execute([$title,$description,$start_date,$end_date,$status,$id]);
                setFlash('success', 'Election updated successfully.');
            } else {
                // Insert
                $stmt = $db->prepare("INSERT INTO elections (title,description,start_date,end_date,status) VALUES (?,?,?,?,?)");
                $stmt->execute([$title,$description,$start_date,$end_date,$status]);
                setFlash('success', 'Election created successfully.');
            }
            redirect(SITE_URL . '/admin/elections.php');
        }
    }
}

// Fetch for edit
$editEl = null;
if ($editId) {
    $stmt = $db->prepare("SELECT * FROM elections WHERE id=?");
    $stmt->execute([$editId]);
    $editEl = $stmt->fetch();
}

// All elections
$elections = $db->query("
    SELECT e.*, COUNT(DISTINCT c.id) as candidate_count, COUNT(DISTINCT v.id) as vote_count
    FROM elections e
    LEFT JOIN candidates c ON c.election_id=e.id
    LEFT JOIN votes v ON v.election_id=e.id
    GROUP BY e.id ORDER BY e.created_at DESC
")->fetchAll();

$showForm  = ($action === 'new' || $editId || !empty($errors));
$isAdmin   = true;
$pageTitle = 'Elections';
include __DIR__ . '/../includes/header.php';

// Sidebar helper
function adminSidebar($active) {
    $links = [
        'dashboard'  => ['📊','Dashboard','dashboard.php'],
        'elections'  => ['🗓️','Elections','elections.php'],
        'candidates' => ['👤','Candidates','candidates.php'],
        'voters'     => ['🧑‍🤝‍🧑','Voters','voters.php'],
        'positions'  => ['🏷️','Positions','positions.php'],
        'results'    => ['📈','Results','results.php'],
    ];
    echo '<aside class="sidebar">';
    echo '<p class="sidebar-section-title">Management</p>';
    foreach ($links as $key => [$icon, $label, $url]) {
        $cls = $key === $active ? ' active' : '';
        echo "<a href='" . SITE_URL . "/admin/$url' class='sidebar-link$cls'><span class='icon'>$icon</span> $label</a>";
    }
    echo '<p class="sidebar-section-title">Account</p>';
    echo "<a href='" . SITE_URL . "/admin/logout.php' class='sidebar-link'><span class='icon'>🚪</span> Logout</a>";
    echo '</aside>';
}
?>
<div class="page-wrapper">
<div class="admin-layout">
<?php adminSidebar('elections'); ?>
<main class="admin-content">
  <div class="page-header">
    <div class="page-header-left">
      <h1>Elections</h1>
      <p>Create and manage election campaigns</p>
    </div>
    <?php if (!$showForm): ?>
      <a href="?action=new" class="btn btn-gold">+ New Election</a>
    <?php else: ?>
      <a href="<?= SITE_URL ?>/admin/elections.php" class="btn btn-outline">← Cancel</a>
    <?php endif; ?>
  </div>

  <?php if (!empty($errors)): ?>
  <div class="alert alert-error">
    <?php foreach ($errors as $e): ?><div>❌ <?= e($e) ?></div><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Form -->
  <?php if ($showForm): ?>
  <div class="card mb-3">
    <div class="card-header"><h3><?= $editEl ? 'Edit Election' : 'Create New Election' ?></h3></div>
    <div class="card-body">
      <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <?php if ($editEl): ?>
          <input type="hidden" name="id" value="<?= $editEl['id'] ?>">
        <?php endif; ?>

        <div class="grid-2">
          <div class="form-group" style="grid-column:1/-1;">
            <label>Election Title *</label>
            <input type="text" name="title" class="form-control" required
                   value="<?= e($editEl['title'] ?? $_POST['title'] ?? '') ?>"
                   placeholder="e.g. 2025 Student Council General Election">
          </div>
          <div class="form-group" style="grid-column:1/-1;">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="3"
                      placeholder="Brief description of this election..."><?= e($editEl['description'] ?? $_POST['description'] ?? '') ?></textarea>
          </div>
          <div class="form-group">
            <label>Start Date *</label>
            <input type="datetime-local" name="start_date" class="form-control" required
                   value="<?= e(isset($editEl['start_date']) ? date('Y-m-d\TH:i', strtotime($editEl['start_date'])) : ($_POST['start_date'] ?? '')) ?>">
          </div>
          <div class="form-group">
            <label>End Date *</label>
            <input type="datetime-local" name="end_date" class="form-control" required
                   value="<?= e(isset($editEl['end_date']) ? date('Y-m-d\TH:i', strtotime($editEl['end_date'])) : ($_POST['end_date'] ?? '')) ?>">
          </div>
          <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control">
              <?php foreach (['draft','active','closed'] as $s): ?>
                <option value="<?= $s ?>" <?= ($editEl['status'] ?? $_POST['status'] ?? 'draft') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <button type="submit" class="btn btn-gold"><?= $editEl ? '💾 Save Changes' : '+ Create Election' ?></button>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- List -->
  <div class="card">
    <div class="card-header"><h3>All Elections (<?= count($elections) ?>)</h3></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Title</th><th>Status</th><th>Candidates</th><th>Votes</th><th>End Date</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($elections)): ?>
            <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--slate);">No elections yet.</td></tr>
          <?php else: ?>
          <?php foreach ($elections as $el): ?>
          <tr>
            <td><strong><?= e($el['title']) ?></strong></td>
            <td><span class="badge badge-<?= $el['status'] ?>"><?= ucfirst($el['status']) ?></span></td>
            <td><?= $el['candidate_count'] ?></td>
            <td><?= $el['vote_count'] ?></td>
            <td class="fs-sm"><?= date('M j, Y', strtotime($el['end_date'])) ?></td>
            <td>
              <div class="d-flex gap-1">
                <a href="?edit=<?= $el['id'] ?>" class="btn btn-sm btn-outline">✏️ Edit</a>
                <a href="<?= SITE_URL ?>/admin/candidates.php?election_id=<?= $el['id'] ?>" class="btn btn-sm btn-outline">👤</a>
                <a href="<?= SITE_URL ?>/admin/results.php?election_id=<?= $el['id'] ?>" class="btn btn-sm btn-outline">📊</a>
                <form method="POST" onsubmit="return confirm('Delete this election and all its data?');" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                  <input type="hidden" name="delete_id" value="<?= $el['id'] ?>">
                  <button class="btn btn-sm btn-danger">🗑️</button>
                </form>
              </div>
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
