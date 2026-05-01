<?php
// voter/my_votes.php
require_once __DIR__ . '/../includes/config.php';
requireVoter();

$db      = getDB();
$voterId = (int)$_SESSION['voter_id'];

// Get votes with details
$stmt = $db->prepare("
    SELECT v.voted_at, e.title as election_title, e.id as election_id,
           e.status as election_status,
           p.title as position_title, c.full_name as candidate_name
    FROM votes v
    JOIN elections e ON e.id = v.election_id
    JOIN positions p ON p.id = v.position_id
    JOIN candidates c ON c.id = v.candidate_id
    WHERE v.voter_id = ?
    ORDER BY v.voted_at DESC
");
$stmt->execute([$voterId]);
$votes = $stmt->fetchAll();

// Group by election
$grouped = [];
foreach ($votes as $vote) {
    $grouped[$vote['election_id']]['title']  = $vote['election_title'];
    $grouped[$vote['election_id']]['status'] = $vote['election_status'];
    $grouped[$vote['election_id']]['votes'][] = $vote;
}

$pageTitle = 'My Votes';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-wrapper">
<section class="section">
<div class="container" style="max-width:760px;">
  <div class="page-header">
    <div class="page-header-left">
      <h1>My Voting Record</h1>
      <p class="text-muted">Your complete voting history — securely recorded</p>
    </div>
    <a href="<?= SITE_URL ?>/voter/elections.php" class="btn btn-outline btn-sm">← Elections</a>
  </div>

  <?php if (empty($grouped)): ?>
  <div class="card" style="text-align:center;padding:3rem;">
    <div style="font-size:3rem;">🗳️</div>
    <h3 class="mt-2">No Votes Yet</h3>
    <p class="text-muted">You haven't cast any votes yet. Participate in active elections!</p>
    <a href="<?= SITE_URL ?>/voter/elections.php" class="btn btn-gold mt-3">Browse Elections</a>
  </div>
  <?php else: ?>

  <!-- Success banner -->
  <div class="vote-confirmed mb-3" style="padding:1.5rem;background:var(--white);border-radius:var(--radius-lg);border:1px solid var(--border);">
    <div class="check-circle" style="margin-bottom:0.75rem;">✅</div>
    <p style="font-weight:600;">Your votes are securely recorded</p>
    <p class="text-muted fs-sm">Protected by dual-layer validation — session + database UNIQUE constraint</p>
  </div>

  <?php foreach ($grouped as $elId => $group): ?>
  <div class="card mb-3">
    <div class="card-header">
      <div>
        <h3 style="font-family:'Playfair Display',serif;font-size:1rem;"><?= e($group['title']) ?></h3>
        <span class="text-muted fs-sm"><?= count($group['votes']) ?> position<?= count($group['votes']) !== 1 ? 's' : '' ?> voted</span>
      </div>
      <div class="d-flex align-center gap-1">
        <span class="badge badge-<?= $group['status'] ?>"><?= ucfirst($group['status']) ?></span>
        <a href="<?= SITE_URL ?>/voter/results.php?election_id=<?= $elId ?>" class="btn btn-sm btn-outline">📊 Results</a>
      </div>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Position</th>
            <th>Candidate Voted</th>
            <th>Date &amp; Time</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($group['votes'] as $v): ?>
          <tr>
            <td><span class="fw-600"><?= e($v['position_title']) ?></span></td>
            <td><?= e($v['candidate_name']) ?></td>
            <td class="text-muted fs-sm"><?= date('M j, Y \a\t g:i A', strtotime($v['voted_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endforeach; ?>

  <?php endif; ?>
</div>
</section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
