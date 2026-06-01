<?php
require_once __DIR__ . '/../../includes/layout.php';

require_role('judge');
$user = current_user();
$db   = db();

// Find this judge's contest_judge rows for active contests
$my_contests = $db->prepare(
    "SELECT cj.id AS cj_id, cj.contest_id, c.name AS contest_name
     FROM contest_judges cj
     JOIN contests c ON c.id = cj.contest_id
     WHERE cj.user_id = ? AND c.status = 'active'
     ORDER BY c.start_datetime"
);
$my_contests->execute([$user['id']]);
$my_contests = $my_contests->fetchAll();

layout_head('Judge Panel');
?>
<div class="container py-4">
  <h2 class="mb-4"><i class="bi bi-star-fill text-warning me-2"></i>Judge Panel</h2>

  <?php if (!$my_contests): ?>
    <div class="alert alert-info">You are not assigned to any active contest right now.</div>
  <?php endif; ?>

  <?php foreach ($my_contests as $mc): ?>
  <?php
    $cid   = $mc['contest_id'];
    $cj_id = $mc['cj_id'];

    // Active act
    $aa = $db->prepare('SELECT act_id FROM active_act WHERE contest_id = ?');
    $aa->execute([$cid]);
    $active_act_id = $aa->fetchColumn();

    // All confirmed acts for this contest + my score if any
    $acts_stmt = $db->prepare(
        "SELECT a.id, a.stage_name, a.act_type, a.description,
                s.score AS my_score
         FROM acts a
         LEFT JOIN scores s ON s.act_id = a.id AND s.contest_judge_id = ?
         WHERE a.contest_id = ? AND a.status = 'confirmed'
         ORDER BY a.id"
    );
    $acts_stmt->execute([$cj_id, $cid]);
    $acts = $acts_stmt->fetchAll();
  ?>
  <div class="card mb-4 shadow-sm">
    <div class="card-header fw-bold d-flex justify-content-between align-items-center">
      <?= h($mc['contest_name']) ?>
      <a href="<?= BASE_URL ?>/contest.php?id=<?= (int)$cid ?>" class="btn btn-sm btn-outline-light" target="_blank">
        <i class="bi bi-eye me-1"></i>Contest page
      </a>
    </div>
    <div class="card-body p-0">
      <?php if (!$acts): ?>
        <p class="p-3 text-muted mb-0">No confirmed acts yet.</p>
      <?php endif; ?>
      <ul class="list-group list-group-flush">
        <?php foreach ($acts as $act): ?>
        <li class="list-group-item <?= $active_act_id == $act['id'] ? 'list-group-item-danger' : '' ?>">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
              <?php if ($active_act_id == $act['id']): ?>
                <span class="badge bg-danger me-1"><i class="bi bi-broadcast"></i> LIVE</span>
              <?php endif; ?>
              <strong><?= h($act['stage_name']) ?></strong> <?= act_type_badge($act['act_type'] ?? 'Other') ?>
              <?php if ($act['description']): ?>
                <span class="text-muted small ms-2"><?= h(mb_strimwidth($act['description'], 0, 80, '…')) ?></span>
              <?php endif; ?>
            </div>
            <div>
              <?php if ($act['my_score'] !== null): ?>
                <span class="badge bg-success fs-6"><?= (int)$act['my_score'] ?>/10 <i class="bi bi-check"></i></span>
                <button class="btn btn-sm btn-outline-secondary ms-1"
                        onclick="openScore(<?= $act['id'] ?>, <?= $cj_id ?>, <?= (int)$act['my_score'] ?>)">Edit</button>
              <?php else: ?>
                <button class="btn btn-sm btn-primary"
                        onclick="openScore(<?= $act['id'] ?>, <?= $cj_id ?>, null)">Score</button>
              <?php endif; ?>
            </div>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Score modal -->
<div class="modal fade" id="scoreModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <form id="scoreForm" method="post" action="score.php">
      <input type="hidden" name="act_id" id="modal_act_id">
      <input type="hidden" name="cj_id" id="modal_cj_id">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Submit Score</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body text-center">
          <label class="form-label fw-bold">Score (0 – 10)</label>
          <input type="number" name="score" id="modal_score" class="form-control form-control-lg text-center"
                 min="0" max="10" required>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary w-100">Submit</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
function openScore(actId, cjId, current) {
  document.getElementById('modal_act_id').value = actId;
  document.getElementById('modal_cj_id').value  = cjId;
  document.getElementById('modal_score').value  = current ?? '';
  new bootstrap.Modal(document.getElementById('scoreModal')).show();
}
</script>
<?php layout_foot(); ?>
