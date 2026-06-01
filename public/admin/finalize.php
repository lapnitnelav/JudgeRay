<?php
require_once __DIR__ . '/../../includes/admin_layout.php';

$db = db();
$admin_base = BASE_URL . '/admin';

$cid = (int)($_GET['id'] ?? 0);
if (!$cid) redirect($admin_base . '/contests.php');

$contest = $db->prepare("SELECT * FROM contests WHERE id=? AND status='active'");
$contest->execute([$cid]);
$contest = $contest->fetch();
if (!$contest) {
    flash('danger', 'Contest not found or not active.');
    redirect($admin_base . '/contests.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db->prepare("UPDATE contests SET status='finished' WHERE id=?")->execute([$cid]);
    // Clear active act
    $db->prepare('DELETE FROM active_act WHERE contest_id=?')->execute([$cid]);
    flash('success', '"' . $contest['name'] . '" finalized. Mystery judges revealed!');
    redirect($admin_base . '/contest_detail.php?id=' . $cid);
}

// Summary for confirmation
$acts = $db->prepare(
    "SELECT a.stage_name,
            ahj_u.name AS hidden_judge,
            s.score AS mystery_score,
            AVG(CASE WHEN cj.id != ahj.contest_judge_id THEN s2.score END) AS visible_avg
     FROM acts a
     LEFT JOIN act_hidden_judge ahj ON ahj.act_id = a.id
     LEFT JOIN contest_judges cj_h ON cj_h.id = ahj.contest_judge_id
     LEFT JOIN users ahj_u ON ahj_u.id = cj_h.user_id
     LEFT JOIN scores s ON s.act_id = a.id AND s.contest_judge_id = ahj.contest_judge_id
     LEFT JOIN scores s2 ON s2.act_id = a.id
     LEFT JOIN contest_judges cj ON cj.id = s2.contest_judge_id
     WHERE a.contest_id = ? AND a.status = 'confirmed'
     GROUP BY a.id, ahj.contest_judge_id, ahj_u.name, s.score"
);
$acts->execute([$cid]);
$acts = $acts->fetchAll();

admin_head('Finalize: ' . h($contest['name']));
?>
<div class="container py-4" style="max-width:700px">
  <h2 class="mb-4"><i class="bi bi-flag-fill text-dark me-2"></i>Finalize contest</h2>

  <div class="alert alert-warning">
    <strong>This is irreversible.</strong> The contest will close, scores will be locked, and the Mystery Judge will be revealed publicly.
  </div>

  <h5 class="mb-3">Score preview</h5>
  <table class="table table-sm table-bordered mb-4">
    <thead><tr><th>Act</th><th>Visible avg</th><th>Mystery Judge</th><th>Mystery Score</th></tr></thead>
    <tbody>
      <?php foreach ($acts as $a): ?>
      <tr>
        <td><?= h($a['stage_name']) ?></td>
        <td><?= $a['visible_avg'] !== null ? round($a['visible_avg'], 1) : '<span class="text-muted">—</span>' ?></td>
        <td><?= h($a['hidden_judge'] ?? '—') ?></td>
        <td><?= $a['mystery_score'] !== null ? (int)$a['mystery_score'] : '<span class="text-muted">—</span>' ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <form method="post" class="d-flex gap-2">
    <button class="btn btn-dark">Finalize &amp; reveal</button>
    <a href="contest_detail.php?id=<?= $cid ?>" class="btn btn-outline-secondary">Cancel</a>
  </form>
</div>
<?php admin_foot(); ?>
