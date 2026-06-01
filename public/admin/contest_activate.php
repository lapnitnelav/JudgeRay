<?php
require_once __DIR__ . '/../../includes/admin_layout.php';

$db = db();
$admin_base = BASE_URL . '/admin';

$cid = (int)($_GET['id'] ?? 0);
if (!$cid) redirect($admin_base . '/contests.php');

$contest = $db->prepare("SELECT * FROM contests WHERE id=? AND status='planned'");
$contest->execute([$cid]);
$contest = $contest->fetch();
if (!$contest) {
    flash('danger', 'Contest not found or already activated.');
    redirect($admin_base . '/contests.php');
}

// Confirm button pressed
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db->prepare("UPDATE contests SET status='active' WHERE id=?")->execute([$cid]);
    flash('success', '"' . $contest['name'] . '" is now LIVE.');
    redirect($admin_base . '/contest_detail.php?id=' . $cid);
}

// Pre-flight checks
$confirmed_count = $db->prepare("SELECT COUNT(*) FROM acts WHERE contest_id=? AND status='confirmed'");
$confirmed_count->execute([$cid]);
$confirmed_count = (int)$confirmed_count->fetchColumn();

$judge_count = $db->prepare('SELECT COUNT(*) FROM contest_judges WHERE contest_id=?');
$judge_count->execute([$cid]);
$judge_count = (int)$judge_count->fetchColumn();

admin_head('Activate: ' . h($contest['name']));
?>
<div class="container py-4" style="max-width:600px">
  <h2 class="mb-4">Activate contest</h2>
  <div class="card border-success shadow-sm mb-4">
    <div class="card-header bg-success text-white fw-bold"><?= h($contest['name']) ?></div>
    <div class="card-body">
      <ul class="mb-0">
        <li>
          <?= $confirmed_count > 0 ? '<i class="bi bi-check-circle text-success me-1"></i>' : '<i class="bi bi-exclamation-triangle text-warning me-1"></i>' ?>
          <strong><?= $confirmed_count ?></strong> confirmed act<?= $confirmed_count != 1 ? 's' : '' ?>
        </li>
        <li>
          <?= $judge_count > 0 ? '<i class="bi bi-check-circle text-success me-1"></i>' : '<i class="bi bi-exclamation-triangle text-warning me-1"></i>' ?>
          <strong><?= $judge_count ?></strong> judge<?= $judge_count != 1 ? 's' : '' ?> assigned
        </li>
      </ul>
      <?php if ($judge_count < 2): ?>
        <div class="alert alert-warning mt-3 mb-0">
          The hidden judge mechanic needs at least 2 judges to be meaningful.
        </div>
      <?php endif; ?>
    </div>
  </div>

  <p>Once activated, the contest status will switch to <strong>Active</strong>. A hidden judge will be picked randomly for each act when you set it live.</p>

  <form method="post" class="d-flex gap-2">
    <button class="btn btn-success">Go live!</button>
    <a href="contest_detail.php?id=<?= $cid ?>" class="btn btn-outline-secondary">Cancel</a>
  </form>
</div>
<?php admin_foot(); ?>
