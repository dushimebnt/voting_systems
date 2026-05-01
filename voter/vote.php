<?php
// voter/vote.php — The core voting page with dual-layer protection
require_once __DIR__ . '/../includes/config.php';
requireVoter();

$db      = getDB();
$voterId = (int)$_SESSION['voter_id'];
$elId    = (int)($_GET['election_id'] ?? 0);

if (!$elId) {
    setFlash('error', 'Invalid election specified.');
    redirect(SITE_URL . '/voter/elections.php');
}

// Fetch election
$stmt = $db->prepare("SELECT * FROM elections WHERE id = ? AND status = 'active'");
$stmt->execute([$elId]);
$election = $stmt->fetch();

if (!$election) {
    setFlash('error', 'This election is not active or does not exist.');
    redirect(SITE_URL . '/voter/elections.php');
}

// Get positions + candidates for this election
$stmt = $db->prepare("
    SELECT p.id as pos_id, p.title as pos_title, p.description as pos_desc,
           c.id as cand_id, c.full_name, c.bio
    FROM positions p
    JOIN candidates c ON c.position_id = p.id AND c.election_id = ?
    ORDER BY p.id, c.full_name
");
$stmt->execute([$elId]);
$rows = $stmt->fetchAll();

// Organise by position
$positions = [];
foreach ($rows as $row) {
    if (!isset($positions[$row['pos_id']])) {
        $positions[$row['pos_id']] = [
            'id'          => $row['pos_id'],
            'title'       => $row['pos_title'],
            'description' => $row['pos_desc'],
            'candidates'  => [],
        ];
    }
    $positions[$row['pos_id']]['candidates'][] = [
        'id'        => $row['cand_id'],
        'full_name' => $row['full_name'],
        'bio'       => $row['bio'],
    ];
}

// Which positions has this voter already voted in? (DB check — Layer 1)
$stmt = $db->prepare("
    SELECT position_id FROM votes
    WHERE voter_id = ? AND election_id = ?
");
$stmt->execute([$voterId, $elId]);
$votedPositionIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Also check session (Layer 2 — prevents resubmission in same session)
$sessionKey   = "voted_{$voterId}_{$elId}";
$sessionVoted = $_SESSION[$sessionKey] ?? [];

// Merge both layers
$alreadyVotedPositions = array_unique(array_merge($votedPositionIds, $sessionVoted));

// Remaining positions to vote on
$pendingPositions = array_filter($positions, fn($p) => !in_array($p['id'], $alreadyVotedPositions));

// If all done
if (empty($pendingPositions)) {
    setFlash('success', 'You have already voted in all positions for this election. Thank you!');
    redirect(SITE_URL . '/voter/my_votes.php');
}

// ── Handle POST (vote submission) ──
$errors   = [];
$success  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security token invalid. Please refresh and try again.';
    } else {
        $submittedVotes = $_POST['candidate'] ?? []; // [position_id => candidate_id]

        if (empty($submittedVotes)) {
            $errors[] = 'Please select at least one candidate before submitting.';
        } else {
            try {
                $db->beginTransaction();
                $insertStmt = $db->prepare("
                    INSERT INTO votes (voter_id, election_id, candidate_id, position_id)
                    VALUES (?, ?, ?, ?)
                ");

                $newlyVoted = [];
                foreach ($submittedVotes as $posId => $candId) {
                    $posId  = (int)$posId;
                    $candId = (int)$candId;

                    // Validate: position must be in this election and not already voted
                    if (!isset($positions[$posId])) continue;
                    if (in_array($posId, $alreadyVotedPositions)) continue;

                    // Validate: candidate must belong to this position + election
                    $valid = false;
                    foreach ($positions[$posId]['candidates'] as $c) {
                        if ($c['id'] === $candId) { $valid = true; break; }
                    }
                    if (!$valid) continue;

                    $insertStmt->execute([$voterId, $elId, $candId, $posId]);
                    $newlyVoted[] = $posId;
                }

                $db->commit();

                // Update session layer (Layer 2)
                $_SESSION[$sessionKey] = array_unique(array_merge($sessionVoted, $newlyVoted));

                $success = true;

            } catch (PDOException $e) {
                $db->rollBack();
                // Duplicate vote attempted — caught by UNIQUE constraint
                if ($e->getCode() === '23000') {
                    $errors[] = 'Duplicate vote detected. Your vote was already recorded for one or more positions.';
                } else {
                    $errors[] = 'An unexpected error occurred. Please try again.';
                }
            }
        }
    }

    if ($success) {
        setFlash('success', 'Your vote has been securely recorded. Thank you for participating!');
        redirect(SITE_URL . '/voter/my_votes.php');
    }
}

// Icons per position
$posIcons = ['👑','🌟','📋','💰','🏅','🔑'];
$iconIdx  = 0;

$pageTitle = 'Cast Your Vote';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-wrapper">
  <section class="section">
    <div class="container" style="max-width:820px;">
      <div class="page-header">
        <div class="page-header-left">
          <h1>🗳️ Cast Your Vote</h1>
          <p class="text-muted"><?= e($election['title']) ?> &mdash; Select one candidate per position</p>
        </div>
        <a href="<?= SITE_URL ?>/voter/elections.php" class="btn btn-outline btn-sm">← Back</a>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <div>
            <?php foreach ($errors as $err): ?>
              <div>❌ <?= e($err) ?></div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Progress -->
      <?php
        $total  = count($positions);
        $done   = count($alreadyVotedPositions);
        $pct    = $total > 0 ? round(($done/$total)*100) : 0;
      ?>
      <div class="card mb-3">
        <div class="card-body" style="padding:1rem 1.5rem;">
          <div class="d-flex justify-between align-center mb-1">
            <span class="fw-600 fs-sm">Voting Progress</span>
            <span class="fs-sm text-muted"><?= $done ?> of <?= $total ?> positions completed</span>
          </div>
          <div class="result-bar-bg">
            <div class="result-bar-fill <?= $done === $total ? 'winner' : '' ?>" style="width:<?= $pct ?>%"></div>
          </div>
        </div>
      </div>

      <!-- Security notice -->
      <div class="alert alert-info mb-3">
        🔒 <strong>Vote Security:</strong> Each selection is validated at both the application and database layer. Once submitted, votes cannot be changed.
      </div>

      <form method="POST" action="" id="voteForm">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <?php foreach ($pendingPositions as $pos):
          $icon = $posIcons[$iconIdx % count($posIcons)]; $iconIdx++;
        ?>
        <div class="position-section">
          <div class="position-header">
            <div class="position-icon"><?= $icon ?></div>
            <div>
              <div class="position-title"><?= e($pos['title']) ?></div>
              <?php if ($pos['description']): ?>
                <div style="font-size:0.78rem;color:var(--slate-light);margin-top:2px;"><?= e($pos['description']) ?></div>
              <?php endif; ?>
            </div>
          </div>

          <div class="candidates-grid">
            <?php foreach ($pos['candidates'] as $cand):
              $initials = implode('', array_map(fn($w) => strtoupper($w[0]), array_slice(explode(' ', $cand['full_name']), 0, 2)));
            ?>
            <label class="candidate-card" id="card-<?= $pos['id'] ?>-<?= $cand['id'] ?>"
                   onclick="selectCandidate(<?= $pos['id'] ?>, <?= $cand['id'] ?>)">
              <input type="radio"
                     name="candidate[<?= $pos['id'] ?>]"
                     value="<?= $cand['id'] ?>"
                     id="cand-<?= $cand['id'] ?>"
                     required>
              <div class="d-flex align-center gap-2">
                <div class="candidate-avatar"><?= e($initials) ?></div>
                <div class="candidate-info">
                  <div class="candidate-name"><?= e($cand['full_name']) ?></div>
                  <div class="candidate-bio"><?= e(substr($cand['bio'] ?? '', 0, 100)) ?>...</div>
                </div>
                <div class="candidate-check" id="check-<?= $pos['id'] ?>-<?= $cand['id'] ?>">✓</div>
              </div>
            </label>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>

        <div style="text-align:center;padding:1.5rem 0 2rem;">
          <button type="submit" class="btn btn-gold btn-lg" id="submitBtn">
            🗳️ Submit My Votes
          </button>
          <p class="text-muted fs-sm mt-2">⚠️ Once submitted, your votes cannot be changed.</p>
        </div>
      </form>
    </div>
  </section>
</div>

<script>
function selectCandidate(posId, candId) {
  // Deselect all in this position
  document.querySelectorAll(`[id^="card-${posId}-"]`).forEach(card => {
    card.classList.remove('selected');
  });
  document.querySelectorAll(`[id^="check-${posId}-"]`).forEach(chk => {
    chk.style.background = '';
    chk.style.borderColor = '';
    chk.style.color = 'transparent';
  });

  // Select chosen
  const card  = document.getElementById(`card-${posId}-${candId}`);
  const check = document.getElementById(`check-${posId}-${candId}`);
  const radio = document.getElementById(`cand-${candId}`);
  if (card) card.classList.add('selected');
  if (radio) radio.checked = true;
  if (check) {
    check.style.background    = 'var(--gold)';
    check.style.borderColor   = 'var(--gold)';
    check.style.color         = 'var(--navy)';
  }
}

// Confirm before submit
document.getElementById('voteForm').addEventListener('submit', function(e) {
  if (!confirm('Are you sure you want to submit your votes? This action cannot be undone.')) {
    e.preventDefault();
  }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
