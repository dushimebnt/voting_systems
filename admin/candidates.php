<?php
// admin/candidates.php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$db     = getDB();
$errors = [];
$elFilter = (int)($_GET['election_id'] ?? 0);

// ── Handle POST ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token invalid.';
    } elseif (isset($_POST['delete_id'])) {
        $db->prepare("DELETE FROM candidates WHERE id=?")->execute([(int)$_POST['delete_id']]);
        setFlash('success', 'Candidate removed.');
        redirect(SITE_URL . '/admin/candidates.php' . ($elFilter ? "?election_id=$elFilter" : ''));
    } else {
        $id          = (int)($_POST['id'] ?? 0);
        $election_id = (int)($_POST['election_id'] ?? 0);
        $position_id = (int)($_POST['position_id'] ?? 0);
        $full_name   = trim($_POST['full_name'] ?? '');
        $bio         = trim($_POST['bio'] ?? '');

        if (!$election_id) $errors[] = 'Please select an election.';
        if (!$position_id) $errors[] = 'Please select a position.';
        if (!$full_name)   $errors[] = 'Candidate name is required.';

        if (empty($errors)) {
            if ($id) {
                $stmt = $db->prepare("UPDATE candidates SET election_id=?,position_id=?,full_name=?,bio=? WHERE id=?");
                $stmt->execute([$election_id,$position_id,$full_name,$bio,$id]);
                setFlash('success', 'Candidate updated.');
            } else {
                $stmt = $db->prepare("INSERT INTO candidates (election_id,position_id,full_name,bio) VALUES (?,?,?,?)");
                $stmt->execute([$election_id,$position_id,$full_name,$bio]);
                setFlash('success', 'Candidate added successfully.');
            }
            redirect(SITE_URL . '/admin/candidates.php' . ($election_id ? "?election_id=$election_id" : ''));
        }
    }
}

$editId = (int)($_GET['edit'] ?? 0);
$editCand = null;
if ($editId) {
    $stmt = $db->prepare("SELECT * FROM candidates WHERE id=?");
    $stmt->execute([$editId]);
    $editCand = $stmt->fetch();
}

$elections = $db->query("SELECT id, title FROM elections ORDER BY created_at DESC")->fetchAll();
$positions = $db->query("SELECT * FROM positions ORDER BY title")->fetchAll();

$query = "SELECT c.*, e.title as election_title, p.title as position_title
          FROM candidates c
          JOIN elections e ON e.id=c.election_id
          JOIN positions p ON p.id=c.position_id";
$params = [];
if ($elFilter) {
    $query  .= " WHERE c.election_id=?";
    $params[] = $elFilter;
}
$query .= " ORDER BY e.title, p.title, c.full_name";
$stmt   = $db->prepare($query);
$stmt->execute($params);
$candidates = $stmt->fetchAll();

$showForm = ($_GET['action'] ?? '') === 'new' || $editId || !empty($errors);
$isAdmin  = true; $pageTitle = 'Candidates';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-wrapper"><div class="admin-layout">
<aside class="sidebar">
  <p class="sidebar-section-title">Management</p>
  <?php foreach(['dashboard'=>['📊','Dashboard'],'elections'=>['🗓️','Elections'],'candidates'=>['👤','Candidates'],'voters'=>['🧑‍🤝‍🧑','Voters'],'positions'=>['🏷️','Positions'],'results'=>['📈','Results']] as $k=>[$i,$l]): ?>
    <a href="<?= SITE_URL ?>/admin/<?= $k ?>.php" class="sidebar-link <?= $k==='candidates'?'active':'' ?>"><span class="icon"><?= $i ?></span> <?= $l ?></a>
  <?php endforeach; ?>
  <p class="sidebar-section-title">Account</p>
  <a href="<?= SITE_URL ?>/admin/logout.php" class="sidebar-link"><span class="icon">🚪</span> Logout</a>
</aside>
<main class="admin-content">
  <div class="page-header">
    <div class="page-header-left"><h1>Candidates</h1><p>Manage candidates per election and position</p></div>
    <div class="d-flex gap-1">
      <?php if ($elFilter): ?>
        <a href="<?= SITE_URL ?>/admin/candidates.php" class="btn btn-sm btn-outline">Show All</a>
      <?php endif; ?>
      <?php if (!$showForm): ?>
        <a href="?action=new<?= $elFilter?"&election_id=$elFilter":'' ?>" class="btn btn-gold">+ Add Candidate</a>
      <?php else: ?>
        <a href="<?= SITE_URL ?>/admin/candidates.php<?= $elFilter?"?election_id=$elFilter":'' ?>" class="btn btn-outline">← Cancel</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($errors)): ?>
  <div class="alert alert-error"><?php foreach($errors as $e) echo "<div>❌ ".htmlspecialchars($e)."</div>"; ?></div>
  <?php endif; ?>

  <!-- Filter -->
  <?php if (!$showForm): ?>
  <div class="mb-3">
    <form method="GET">
      <div class="d-flex align-center gap-2">
        <label style="margin:0;white-space:nowrap;font-size:0.85rem;">Filter by election:</label>
        <select name="election_id" class="form-control" style="max-width:320px;" onchange="this.form.submit()">
          <option value="">All Elections</option>
          <?php foreach($elections as $el): ?>
            <option value="<?= $el['id'] ?>" <?= $el['id']==$elFilter?'selected':'' ?>><?= e($el['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  </div>
  <?php endif; ?>

  <!-- Form -->
  <?php if ($showForm): ?>
  <div class="card mb-3">
    <div class="card-header"><h3><?= $editCand ? 'Edit Candidate' : 'Add New Candidate' ?></h3></div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <?php if ($editCand): ?><input type="hidden" name="id" value="<?= $editCand['id'] ?>"><?php endif; ?>
        <div class="grid-2">
          <div class="form-group">
            <label>Election *</label>
            <select name="election_id" class="form-control" required>
              <option value="">Select election...</option>
              <?php foreach($elections as $el): ?>
                <option value="<?= $el['id'] ?>" <?= ($editCand['election_id']??$elFilter)==$el['id']?'selected':'' ?>><?= e($el['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Position *</label>
            <select name="position_id" class="form-control" required>
              <option value="">Select position...</option>
              <?php foreach($positions as $p): ?>
                <option value="<?= $p['id'] ?>" <?= ($editCand['position_id']??0)==$p['id']?'selected':'' ?>><?= e($p['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group" style="grid-column:1/-1;">
            <label>Full Name *</label>
            <input type="text" name="full_name" class="form-control" required
                   value="<?= e($editCand['full_name']??$_POST['full_name']??'') ?>"
                   placeholder="Candidate's full name">
          </div>
          <div class="form-group" style="grid-column:1/-1;">
            <label>Biography / Platform</label>
            <textarea name="bio" class="form-control" rows="4"
                      placeholder="Brief bio or platform statement..."><?= e($editCand['bio']??$_POST['bio']??'') ?></textarea>
          </div>
        </div>
        <button type="submit" class="btn btn-gold"><?= $editCand ? '💾 Save' : '+ Add Candidate' ?></button>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- Table -->
  <div class="card">
    <div class="card-header"><h3>Candidates (<?= count($candidates) ?>)</h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Name</th><th>Election</th><th>Position</th><th>Bio Preview</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if(empty($candidates)): ?>
            <tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--slate);">No candidates yet.</td></tr>
          <?php else: ?>
          <?php foreach($candidates as $c): ?>
          <tr>
            <td><strong><?= e($c['full_name']) ?></strong></td>
            <td class="fs-sm"><?= e($c['election_title']) ?></td>
            <td><span class="badge badge-active" style="background:var(--cream);color:var(--navy);"><?= e($c['position_title']) ?></span></td>
            <td class="fs-sm text-muted"><?= e(substr($c['bio']??'',0,60)) ?>...</td>
            <td>
              <div class="d-flex gap-1">
                <a href="?edit=<?= $c['id'] ?>" class="btn btn-sm btn-outline">✏️</a>
                <form method="POST" onsubmit="return confirm('Remove this candidate?');" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                  <input type="hidden" name="delete_id" value="<?= $c['id'] ?>">
                  <button class="btn btn-sm btn-danger">🗑️</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
