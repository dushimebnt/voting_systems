<?php
// admin/results.php — Detailed admin results view
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

$db   = getDB();
$elId = (int)($_GET['election_id'] ?? 0);

$elections = $db->query("SELECT * FROM elections ORDER BY created_at DESC")->fetchAll();
$election  = null;
$results   = [];
$totalParticipants = 0;

if ($elId) {
    $stmt = $db->prepare("SELECT * FROM elections WHERE id=?");
    $stmt->execute([$elId]);
    $election = $stmt->fetch();
}

if (!$election && !empty($elections)) {
    $election = $elections[0];
    $elId     = $election['id'];
}

if ($election) {
    $stmt = $db->prepare("SELECT COUNT(DISTINCT voter_id) FROM votes WHERE election_id=?");
    $stmt->execute([$elId]);
    $totalParticipants = (int)$stmt->fetchColumn();

    $stmt = $db->prepare("
        SELECT p.id as pos_id, p.title as pos_title,
               c.id as cand_id, c.full_name, c.bio,
               COUNT(v.id) as vote_count
        FROM positions p
        JOIN candidates c ON c.position_id=p.id AND c.election_id=?
        LEFT JOIN votes v ON v.candidate_id=c.id AND v.election_id=?
        GROUP BY p.id, c.id
        ORDER BY p.id, vote_count DESC
    ");
    $stmt->execute([$elId, $elId]);
    foreach ($stmt->fetchAll() as $row) {
        if (!isset($results[$row['pos_id']])) {
            $results[$row['pos_id']] = ['title'=>$row['pos_title'],'candidates'=>[],'total'=>0];
        }
        $results[$row['pos_id']]['candidates'][] = $row;
        $results[$row['pos_id']]['total'] += (int)$row['vote_count'];
    }
}

$isAdmin = true; $pageTitle = 'Results';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-wrapper"><div class="admin-layout">
<aside class="sidebar">
  <p class="sidebar-section-title">Management</p>
  <?php foreach(['dashboard'=>['📊','Dashboard'],'elections'=>['🗓️','Elections'],'candidates'=>['👤','Candidates'],'voters'=>['🧑‍🤝‍🧑','Voters'],'positions'=>['🏷️','Positions'],'results'=>['📈','Results']] as $k=>[$i,$l]): ?>
    <a href="<?= SITE_URL ?>/admin/<?= $k ?>.php" class="sidebar-link <?= $k==='results'?'active':'' ?>"><span class="icon"><?= $i ?></span> <?= $l ?></a>
  <?php endforeach; ?>
  <p class="sidebar-section-title">Account</p>
  <a href="<?= SITE_URL ?>/admin/logout.php" class="sidebar-link"><span class="icon">🚪</span> Logout</a>
</aside>
<main class="admin-content">
  <div class="page-header">
    <div class="page-header-left"><h1>📊 Results &amp; Analytics</h1><p>Real-time vote tally</p></div>
    <a href="<?= SITE_URL ?>/voter/results.php?election_id=<?= $elId ?>" class="btn btn-outline btn-sm" target="_blank">🌐 Public View</a>
  </div>

  <!-- Election selector -->
  <div class="mb-3">
    <form method="GET">
      <div class="d-flex align-center gap-2">
        <label style="margin:0;white-space:nowrap;">Election:</label>
        <select name="election_id" class="form-control" style="max-width:400px;" onchange="this.form.submit()">
          <?php foreach($elections as $el): ?>
            <option value="<?= $el['id'] ?>" <?= $el['id']==$elId?'selected':'' ?>><?= e($el['title']) ?> (<?= ucfirst($el['status']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  </div>

  <?php if ($election): ?>

  <!-- Summary -->
  <div class="card mb-3">
    <div class="card-body">
      <div class="d-flex justify-between align-center" style="flex-wrap:wrap;gap:1rem;">
        <div>
          <h2 style="font-size:1.3rem;"><?= e($election['title']) ?></h2>
          <p class="text-muted fs-sm"><?= date('M j, Y', strtotime($election['start_date'])) ?> — <?= date('M j, Y', strtotime($election['end_date'])) ?></p>
        </div>
        <span class="badge badge-<?= $election['status'] ?>"><?= ucfirst($election['status']) ?></span>
      </div>
      <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-top:1.5rem;margin-bottom:0;">
        <div class="stat-card"><div class="stat-value text-gold"><?= $totalParticipants ?></div><div class="stat-label">Participated</div></div>
        <div class="stat-card"><div class="stat-value"><?= count($results) ?></div><div class="stat-label">Positions</div></div>
        <div class="stat-card"><div class="stat-value"><?= array_sum(array_column($results, 'total')) ?></div><div class="stat-label">Total Votes</div></div>
        <div class="stat-card">
          <?php
            $totalVoters = $db->query("SELECT COUNT(*) FROM voters WHERE is_active=1")->fetchColumn();
            $rate = $totalVoters > 0 ? round(($totalParticipants/$totalVoters)*100) : 0;
          ?>
          <div class="stat-value"><?= $rate ?>%</div><div class="stat-label">Turnout</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Results per position -->
  <?php if (empty($results)): ?>
    <div class="card" style="text-align:center;padding:3rem;">
      <div style="font-size:3rem;">🕐</div>
      <h3 class="mt-2">No votes yet</h3>
    </div>
  <?php else: foreach ($results as $posId => $pos): ?>
  <div class="card mb-3">
    <div class="card-header">
      <h3 style="font-family:'Playfair Display',serif;">🏷️ <?= e($pos['title']) ?></h3>
      <span class="text-muted fs-sm"><?= $pos['total'] ?> votes total</span>
    </div>
    <div class="card-body">
      <?php foreach ($pos['candidates'] as $i => $cand):
        $pct = $pos['total'] > 0 ? round(($cand['vote_count']/$pos['total'])*100,1) : 0;
        $isLeading = $i === 0 && $cand['vote_count'] > 0;
      ?>
      <div class="result-bar-wrap">
        <div class="result-bar-header">
          <div class="d-flex align-center gap-2">
            <strong class="result-candidate-name"><?= e($cand['full_name']) ?></strong>
            <?php if ($isLeading): ?><span class="winner-badge">🏆 Leading</span><?php endif; ?>
          </div>
          <div class="d-flex align-center gap-2">
            <span class="result-vote-count"><?= $cand['vote_count'] ?> votes</span>
            <span class="result-percentage"><?= $pct ?>%</span>
          </div>
        </div>
        <div class="result-bar-bg">
          <div class="result-bar-fill <?= $isLeading?'winner':'' ?>"
               style="width:0" data-width="<?= $pct ?>%"></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; endif; endif; ?>

</main></div></div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  setTimeout(() => {
    document.querySelectorAll('.result-bar-fill[data-width]').forEach(b => b.style.width = b.dataset.width);
  }, 200);
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
