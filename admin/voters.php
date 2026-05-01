<?php
// admin/voters.php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$db     = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token invalid.';
    } elseif (isset($_POST['toggle_id'])) {
        $togId = (int)$_POST['toggle_id'];
        $db->prepare("UPDATE voters SET is_active = NOT is_active WHERE id=?")->execute([$togId]);
        setFlash('success', 'Voter status updated.');
        redirect(SITE_URL . '/admin/voters.php');
    } elseif (isset($_POST['delete_id'])) {
        $db->prepare("DELETE FROM voters WHERE id=?")->execute([(int)$_POST['delete_id']]);
        setFlash('success', 'Voter removed.');
        redirect(SITE_URL . '/admin/voters.php');
    } else {
        $id        = (int)($_POST['id'] ?? 0);
        $voter_id  = strtoupper(trim($_POST['voter_id'] ?? ''));
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';

        if (!$voter_id)   $errors[] = 'Voter ID is required.';
        if (!$full_name)  $errors[] = 'Full name is required.';
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if (!$id && !$password) $errors[] = 'Password is required for new voters.';
        if ($password && strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';

        if (empty($errors)) {
            try {
                if ($id) {
                    if ($password) {
                        $stmt = $db->prepare("UPDATE voters SET voter_id=?,full_name=?,email=?,password_hash=? WHERE id=?");
                        $stmt->execute([$voter_id,$full_name,$email,password_hash($password,PASSWORD_BCRYPT),$id]);
                    } else {
                        $stmt = $db->prepare("UPDATE voters SET voter_id=?,full_name=?,email=? WHERE id=?");
                        $stmt->execute([$voter_id,$full_name,$email,$id]);
                    }
                    setFlash('success', 'Voter updated.');
                } else {
                    $stmt = $db->prepare("INSERT INTO voters (voter_id,full_name,email,password_hash) VALUES (?,?,?,?)");
                    $stmt->execute([$voter_id,$full_name,$email,password_hash($password,PASSWORD_BCRYPT)]);
                    setFlash('success', 'Voter registered successfully.');
                }
                redirect(SITE_URL . '/admin/voters.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') $errors[] = 'Voter ID or email already exists.';
                else $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

$editId   = (int)($_GET['edit'] ?? 0);
$editVoter = null;
if ($editId) {
    $stmt = $db->prepare("SELECT * FROM voters WHERE id=?");
    $stmt->execute([$editId]);
    $editVoter = $stmt->fetch();
}

// Voters with vote count
$voters = $db->query("
    SELECT v.*, COUNT(DISTINCT vt.election_id) as elections_voted
    FROM voters v
    LEFT JOIN votes vt ON vt.voter_id=v.id
    GROUP BY v.id ORDER BY v.created_at DESC
")->fetchAll();

$showForm = ($_GET['action']??'') === 'new' || $editId || !empty($errors);
$isAdmin  = true; $pageTitle = 'Voters';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-wrapper"><div class="admin-layout">
<aside class="sidebar">
  <p class="sidebar-section-title">Management</p>
  <?php foreach(['dashboard'=>['📊','Dashboard'],'elections'=>['🗓️','Elections'],'candidates'=>['👤','Candidates'],'voters'=>['🧑‍🤝‍🧑','Voters'],'positions'=>['🏷️','Positions'],'results'=>['📈','Results']] as $k=>[$i,$l]): ?>
    <a href="<?= SITE_URL ?>/admin/<?= $k ?>.php" class="sidebar-link <?= $k==='voters'?'active':'' ?>"><span class="icon"><?= $i ?></span> <?= $l ?></a>
  <?php endforeach; ?>
  <p class="sidebar-section-title">Account</p>
  <a href="<?= SITE_URL ?>/admin/logout.php" class="sidebar-link"><span class="icon">🚪</span> Logout</a>
</aside>
<main class="admin-content">
  <div class="page-header">
    <div class="page-header-left"><h1>Voters</h1><p>Register and manage voter accounts</p></div>
    <div class="d-flex gap-1">
      <?php if (!$showForm): ?>
        <a href="?action=new" class="btn btn-gold">+ Register Voter</a>
      <?php else: ?>
        <a href="<?= SITE_URL ?>/admin/voters.php" class="btn btn-outline">← Cancel</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($errors)): ?>
  <div class="alert alert-error"><?php foreach($errors as $err) echo "<div>❌ ".e($err)."</div>"; ?></div>
  <?php endif; ?>

  <!-- Form -->
  <?php if ($showForm): ?>
  <div class="card mb-3">
    <div class="card-header"><h3><?= $editVoter ? 'Edit Voter' : 'Register New Voter' ?></h3></div>
    <div class="card-body">
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <?php if ($editVoter): ?><input type="hidden" name="id" value="<?= $editVoter['id'] ?>"><?php endif; ?>
        <div class="grid-2">
          <div class="form-group">
            <label>Voter ID *</label>
            <input type="text" name="voter_id" class="form-control" required
                   value="<?= e($editVoter['voter_id']??$_POST['voter_id']??'VOT-') ?>"
                   placeholder="VOT-001">
          </div>
          <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="full_name" class="form-control" required
                   value="<?= e($editVoter['full_name']??$_POST['full_name']??'') ?>"
                   placeholder="Full legal name">
          </div>
          <div class="form-group">
            <label>Email Address *</label>
            <input type="email" name="email" class="form-control" required
                   value="<?= e($editVoter['email']??$_POST['email']??'') ?>"
                   placeholder="voter@email.edu">
          </div>
          <div class="form-group">
            <label>Password <?= $editVoter ? '(leave blank to keep)' : '*' ?></label>
            <input type="password" name="password" class="form-control"
                   <?= !$editVoter ? 'required' : '' ?>
                   placeholder="Min. 6 characters">
          </div>
        </div>
        <button type="submit" class="btn btn-gold"><?= $editVoter ? '💾 Save' : '+ Register Voter' ?></button>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- Table -->
  <div class="card">
    <div class="card-header"><h3>All Voters (<?= count($voters) ?>)</h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Voter ID</th><th>Name</th><th>Email</th><th>Status</th><th>Elections Voted</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if(empty($voters)): ?>
            <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--slate);">No voters registered.</td></tr>
          <?php else: ?>
          <?php foreach($voters as $v): ?>
          <tr>
            <td><code style="background:var(--cream);padding:2px 6px;border-radius:4px;font-size:0.82rem;"><?= e($v['voter_id']) ?></code></td>
            <td><strong><?= e($v['full_name']) ?></strong></td>
            <td class="fs-sm"><?= e($v['email']) ?></td>
            <td>
              <?php if ($v['is_active']): ?>
                <span class="badge badge-active">Active</span>
              <?php else: ?>
                <span class="badge badge-closed">Disabled</span>
              <?php endif; ?>
            </td>
            <td><?= $v['elections_voted'] ?></td>
            <td>
              <div class="d-flex gap-1">
                <a href="?edit=<?= $v['id'] ?>" class="btn btn-sm btn-outline">✏️</a>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                  <input type="hidden" name="toggle_id" value="<?= $v['id'] ?>">
                  <button class="btn btn-sm btn-outline" title="<?= $v['is_active']?'Disable':'Enable' ?>">
                    <?= $v['is_active'] ? '🔒' : '🔓' ?>
                  </button>
                </form>
                <form method="POST" onsubmit="return confirm('Delete this voter and all their votes?');" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                  <input type="hidden" name="delete_id" value="<?= $v['id'] ?>">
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
