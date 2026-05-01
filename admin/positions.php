<?php
// admin/positions.php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$db = getDB(); $errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid token.'; }
    elseif (isset($_POST['delete_id'])) {
        try {
            $db->prepare("DELETE FROM positions WHERE id=?")->execute([(int)$_POST['delete_id']]);
            setFlash('success', 'Position deleted.');
        } catch(PDOException $e) {
            setFlash('error', 'Cannot delete — position has candidates assigned.');
        }
        redirect(SITE_URL . '/admin/positions.php');
    } else {
        $id    = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        if (!$title) $errors[] = 'Title is required.';
        if (empty($errors)) {
            if ($id) {
                $db->prepare("UPDATE positions SET title=?,description=? WHERE id=?")->execute([$title,$desc,$id]);
                setFlash('success', 'Position updated.');
            } else {
                $db->prepare("INSERT INTO positions (title,description) VALUES (?,?)")->execute([$title,$desc]);
                setFlash('success', 'Position created.');
            }
            redirect(SITE_URL . '/admin/positions.php');
        }
    }
}

$editId = (int)($_GET['edit'] ?? 0);
$editPos = null;
if ($editId) { $stmt = $db->prepare("SELECT * FROM positions WHERE id=?"); $stmt->execute([$editId]); $editPos = $stmt->fetch(); }

$positions = $db->query("SELECT p.*, COUNT(c.id) as candidate_count FROM positions p LEFT JOIN candidates c ON c.position_id=p.id GROUP BY p.id ORDER BY p.title")->fetchAll();

$showForm = ($_GET['action']??'')==='new' || $editId || !empty($errors);
$isAdmin = true; $pageTitle = 'Positions';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-wrapper"><div class="admin-layout">
<aside class="sidebar">
  <p class="sidebar-section-title">Management</p>
  <?php foreach(['dashboard'=>['📊','Dashboard'],'elections'=>['🗓️','Elections'],'candidates'=>['👤','Candidates'],'voters'=>['🧑‍🤝‍🧑','Voters'],'positions'=>['🏷️','Positions'],'results'=>['📈','Results']] as $k=>[$i,$l]): ?>
    <a href="<?= SITE_URL ?>/admin/<?= $k ?>.php" class="sidebar-link <?= $k==='positions'?'active':'' ?>"><span class="icon"><?= $i ?></span> <?= $l ?></a>
  <?php endforeach; ?>
  <p class="sidebar-section-title">Account</p>
  <a href="<?= SITE_URL ?>/admin/logout.php" class="sidebar-link"><span class="icon">🚪</span> Logout</a>
</aside>
<main class="admin-content">
  <div class="page-header">
    <div class="page-header-left"><h1>Positions</h1><p>Election positions (President, Secretary, etc.)</p></div>
    <?php if (!$showForm): ?>
      <a href="?action=new" class="btn btn-gold">+ Add Position</a>
    <?php else: ?>
      <a href="<?= SITE_URL ?>/admin/positions.php" class="btn btn-outline">← Cancel</a>
    <?php endif; ?>
  </div>

  <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach($errors as $err) echo "<div>❌ ".e($err)."</div>"; ?></div><?php endif; ?>

  <?php if ($showForm): ?>
  <div class="card mb-3">
    <div class="card-header"><h3><?= $editPos ? 'Edit Position' : 'Add Position' ?></h3></div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <?php if ($editPos): ?><input type="hidden" name="id" value="<?= $editPos['id'] ?>"><?php endif; ?>
        <div class="form-group">
          <label>Position Title *</label>
          <input type="text" name="title" class="form-control" required
                 value="<?= e($editPos['title']??$_POST['title']??'') ?>" placeholder="e.g. President">
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description" class="form-control" rows="2"><?= e($editPos['description']??$_POST['description']??'') ?></textarea>
        </div>
        <button type="submit" class="btn btn-gold"><?= $editPos ? '💾 Save' : '+ Add' ?></button>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header"><h3>All Positions (<?= count($positions) ?>)</h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Title</th><th>Description</th><th>Candidates</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if (empty($positions)): ?>
            <tr><td colspan="4" style="text-align:center;padding:2rem;color:var(--slate);">No positions yet.</td></tr>
          <?php else: foreach ($positions as $p): ?>
          <tr>
            <td><strong><?= e($p['title']) ?></strong></td>
            <td class="fs-sm text-muted"><?= e($p['description'] ?? '—') ?></td>
            <td><?= $p['candidate_count'] ?></td>
            <td>
              <div class="d-flex gap-1">
                <a href="?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline">✏️</a>
                <form method="POST" onsubmit="return confirm('Delete this position?');" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                  <input type="hidden" name="delete_id" value="<?= $p['id'] ?>">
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
