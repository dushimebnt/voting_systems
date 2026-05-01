<?php
// voter/elections.php
require_once __DIR__ . '/../includes/config.php';
requireVoter();

$db = getDB();
$voterId = $_SESSION['voter_id'];

// Get all elections with voter's participation status
$stmt = $db->prepare("
    SELECT e.*,
           COUNT(DISTINCT c.id) as candidate_count,
           COUNT(DISTINCT p.id) as position_count,
           COUNT(DISTINCT v.position_id) as positions_voted,
           (SELECT COUNT(DISTINCT position_id) FROM candidates WHERE election_id = e.id) as total_positions
    FROM elections e
    LEFT JOIN candidates c ON c.election_id = e.id
    LEFT JOIN positions p ON p.id = c.position_id
    LEFT JOIN votes v ON v.election_id = e.id AND v.voter_id = ?
    WHERE e.status IN ('active','closed')
    GROUP BY e.id
    ORDER BY FIELD(e.status,'active','closed'), e.start_date DESC
");
$stmt->execute([$voterId]);
$elections = $stmt->fetchAll();

$pageTitle = 'Elections';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-wrapper">
  <section class="section">
    <div class="container">
      <div class="page-header">
        <div class="page-header-left">
          <h1>Elections</h1>
          <p>Hello, <strong><?= e($_SESSION['voter_name']) ?></strong> (<?= e($_SESSION['voter_uid']) ?>) — select an election to cast your vote.</p>
        </div>
      </div>

      <?php if (empty($elections)): ?>
        <div class="card" style="text-align:center;padding:3rem;">
          <div style="font-size:3rem;margin-bottom:1rem;">🗓️</div>
          <h3>No Elections Available</h3>
          <p class="text-muted mt-1">There are no active or past elections at this time. Check back later.</p>
        </div>
      <?php else: ?>
        <div class="grid-2" style="gap:1.5rem;">
          <?php foreach ($elections as $el):
            $hasVotedAll = ($el['positions_voted'] >= $el['total_positions']) && $el['total_positions'] > 0;
            $isActive = $el['status'] === 'active';
          ?>
          <div class="card">
            <div class="card-header">
              <div>
                <h3 style="font-family:'Playfair Display',serif;font-size:1.05rem;"><?= e($el['title']) ?></h3>
                <div class="election-meta" style="margin-top:6px;">
                  <span class="meta-item">📅 <?= date('M j, Y', strtotime($el['end_date'])) ?></span>
                  <span class="meta-item">👥 <?= $el['candidate_count'] ?> candidates</span>
                  <span class="meta-item">🏷️ <?= $el['total_positions'] ?> positions</span>
                </div>
              </div>
              <span class="badge badge-<?= $el['status'] ?>"><?= ucfirst($el['status']) ?></span>
            </div>
            <div class="card-body">
              <p class="text-muted fs-sm"><?= e(substr($el['description'] ?? '', 0, 160)) ?></p>

              <?php if ($el['total_positions'] > 0): ?>
              <div style="margin-top:1rem;">
                <div class="d-flex justify-between fs-sm mb-1">
                  <span style="font-weight:600;">Your Progress</span>
                  <span class="text-muted"><?= $el['positions_voted'] ?> / <?= $el['total_positions'] ?> positions</span>
                </div>
                <div class="result-bar-bg">
                  <div class="result-bar-fill <?= $hasVotedAll ? 'winner' : '' ?>"
                       style="width:<?= $el['total_positions'] > 0 ? round(($el['positions_voted'] / $el['total_positions']) * 100) : 0 ?>%"></div>
                </div>
              </div>
              <?php endif; ?>
            </div>
            <div class="card-footer d-flex gap-1" style="flex-wrap:wrap;">
              <?php if ($isActive && !$hasVotedAll): ?>
                <a href="<?= SITE_URL ?>/voter/vote.php?election_id=<?= $el['id'] ?>" class="btn btn-gold btn-sm">🗳️ Vote Now</a>
              <?php elseif ($hasVotedAll): ?>
                <span class="btn btn-sm" style="background:var(--success-bg);color:var(--success);cursor:default;">✅ Voted</span>
              <?php else: ?>
                <span class="btn btn-sm btn-outline" style="cursor:default;">🔒 Closed</span>
              <?php endif; ?>
              <a href="<?= SITE_URL ?>/voter/results.php?election_id=<?= $el['id'] ?>" class="btn btn-sm btn-outline">📊 Results</a>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
