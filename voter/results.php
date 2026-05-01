<?php
// voter/results.php — Real-time results with visual percentage breakdown
require_once __DIR__ . '/../includes/config.php';

$db   = getDB();
$elId = (int)($_GET['election_id'] ?? 0);

// Fetch elections for nav
$allElections = $db->query("SELECT id, title, status FROM elections ORDER BY created_at DESC")->fetchAll();

// Selected election
$election = null;
if ($elId) {
    $stmt = $db->prepare("SELECT * FROM elections WHERE id = ?");
    $stmt->execute([$elId]);
    $election = $stmt->fetch();
}

// If none selected, pick first active
if (!$election && !empty($allElections)) {
    $stmt = $db->prepare("SELECT * FROM elections WHERE id = ?");
    $stmt->execute([$allElections[0]['id']]);
    $election = $stmt->fetch();
    $elId = $election['id'] ?? 0;
}

// Get results grouped by position and candidate
$results = [];
$totalVotersCount = 0;

if ($election) {
    // Total unique voters who participated
    $stmt = $db->prepare("SELECT COUNT(DISTINCT voter_id) FROM votes WHERE election_id = ?");
    $stmt->execute([$elId]);
    $totalVotersCount = (int)$stmt->fetchColumn();

    // Votes per candidate, grouped by position
    $stmt = $db->prepare("
        SELECT p.id as pos_id, p.title as pos_title,
               c.id as cand_id, c.full_name,
               COUNT(v.id) as vote_count
        FROM positions p
        JOIN candidates c ON c.position_id = p.id AND c.election_id = ?
        LEFT JOIN votes v ON v.candidate_id = c.id AND v.election_id = ?
        GROUP BY p.id, c.id
        ORDER BY p.id, vote_count DESC
    ");
    $stmt->execute([$elId, $elId]);
    $rows = $stmt->fetchAll();

    foreach ($rows as $row) {
        if (!isset($results[$row['pos_id']])) {
            $results[$row['pos_id']] = [
                'title'      => $row['pos_title'],
                'candidates' => [],
                'total'      => 0,
            ];
        }
        $results[$row['pos_id']]['candidates'][] = $row;
        $results[$row['pos_id']]['total'] += (int)$row['vote_count'];
    }
}

$isLoggedIn = isset($_SESSION['voter_id']) || isset($_SESSION['admin_id']);
$pageTitle  = 'Results';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-wrapper">
<section class="section">
<div class="container">

  <div class="page-header">
    <div class="page-header-left">
      <h1>📊 Election Results</h1>
      <p class="text-muted">Real-time vote tally with percentage breakdowns</p>
    </div>
    <?php if ($isLoggedIn): ?>
      <a href="<?= SITE_URL ?>/voter/elections.php" class="btn btn-outline btn-sm">← Elections</a>
    <?php else: ?>
      <a href="<?= SITE_URL ?>" class="btn btn-outline btn-sm">← Home</a>
    <?php endif; ?>
  </div>

  <!-- Election Selector -->
  <?php if (count($allElections) > 1): ?>
  <div class="mb-3">
    <form method="GET" action="">
      <div class="d-flex align-center gap-2" style="flex-wrap:wrap;">
        <label style="margin:0;white-space:nowrap;">Select Election:</label>
        <select name="election_id" class="form-control" style="max-width:360px;" onchange="this.form.submit()">
          <?php foreach ($allElections as $el): ?>
            <option value="<?= $el['id'] ?>" <?= $el['id'] == $elId ? 'selected' : '' ?>>
              <?= e($el['title']) ?> (<?= ucfirst($el['status']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  </div>
  <?php endif; ?>

  <?php if (!$election): ?>
    <div class="card" style="text-align:center;padding:3rem;">
      <div style="font-size:3rem;">📭</div>
      <h3 class="mt-2">No Elections Found</h3>
      <p class="text-muted">Results will appear here once elections are created.</p>
    </div>
  <?php else: ?>

  <!-- Election Header -->
  <div class="card mb-3">
    <div class="card-body">
      <div class="d-flex justify-between align-center" style="flex-wrap:wrap;gap:1rem;">
        <div>
          <h2 style="font-size:1.4rem;"><?= e($election['title']) ?></h2>
          <p class="text-muted fs-sm mt-1"><?= e($election['description'] ?? '') ?></p>
        </div>
        <span class="badge badge-<?= $election['status'] ?>" style="font-size:0.85rem;"><?= ucfirst($election['status']) ?></span>
      </div>

      <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-top:1.5rem;margin-bottom:0;">
        <div class="stat-card">
          <div class="stat-value text-gold"><?= $totalVotersCount ?></div>
          <div class="stat-label">Voters Participated</div>
        </div>
        <div class="stat-card">
          <div class="stat-value"><?= count($results) ?></div>
          <div class="stat-label">Positions</div>
        </div>
        <div class="stat-card">
          <div class="stat-value"><?= array_sum(array_column($results, 'total')) ?></div>
          <div class="stat-label">Total Votes Cast</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Results per Position -->
  <?php if (empty($results)): ?>
    <div class="card" style="text-align:center;padding:3rem;">
      <div style="font-size:3rem;">🕐</div>
      <h3 class="mt-2">No Votes Yet</h3>
      <p class="text-muted">Results will appear here as votes are cast.</p>
    </div>
  <?php else: ?>
    <?php foreach ($results as $posId => $pos):
      $posTotal   = $pos['total'];
      $isWinner   = true; // first is winner (sorted DESC)
    ?>
    <div class="card mb-3">
      <div class="card-header">
        <h3 style="font-family:'Playfair Display',serif;">🏷️ <?= e($pos['title']) ?></h3>
        <span class="text-muted fs-sm"><?= $posTotal ?> vote<?= $posTotal !== 1 ? 's' : '' ?> total</span>
      </div>
      <div class="card-body">
        <?php foreach ($pos['candidates'] as $i => $cand):
          $pct        = $posTotal > 0 ? round(($cand['vote_count'] / $posTotal) * 100, 1) : 0;
          $isTopCand  = ($i === 0 && $cand['vote_count'] > 0);
          $initials   = implode('', array_map(fn($w) => strtoupper($w[0]), array_slice(explode(' ', $cand['full_name']), 0, 2)));
        ?>
        <div class="result-bar-wrap">
          <div class="result-bar-header">
            <div class="d-flex align-center gap-2">
              <div class="candidate-avatar" style="width:36px;height:36px;font-size:0.9rem;"><?= e($initials) ?></div>
              <div>
                <div class="result-candidate-name">
                  <?= e($cand['full_name']) ?>
                  <?php if ($isTopCand && $posTotal > 0): ?>
                    <span class="winner-badge">🏆 Leading</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <div class="d-flex align-center gap-2">
              <span class="result-vote-count"><?= $cand['vote_count'] ?> vote<?= $cand['vote_count'] !== 1 ? 's' : '' ?></span>
              <span class="result-percentage"><?= $pct ?>%</span>
            </div>
          </div>
          <div class="result-bar-bg">
            <div class="result-bar-fill <?= $isTopCand ? 'winner' : '' ?>"
                 style="width:0%"
                 data-width="<?= $pct ?>%"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <!-- Live refresh notice -->
  <div class="alert alert-info" style="text-align:center;">
    ⚡ Results are live and update as votes are cast.
    <button onclick="location.reload()" class="btn btn-sm btn-outline" style="margin-left:8px;">🔄 Refresh</button>
  </div>

  <?php endif; // election exists ?>
</div>
</section>
</div>

<script>
// Animate progress bars on load
document.addEventListener('DOMContentLoaded', () => {
  setTimeout(() => {
    document.querySelectorAll('.result-bar-fill[data-width]').forEach(bar => {
      bar.style.width = bar.dataset.width;
    });
  }, 200);
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
