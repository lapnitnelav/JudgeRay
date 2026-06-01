<?php
require_once __DIR__ . '/../includes/layout.php';

$db = db();
$contests = $db->query(
    "SELECT * FROM contests ORDER BY FIELD(status,'active','planned','finished'), start_datetime DESC"
)->fetchAll();

$grouped = ['active' => [], 'planned' => [], 'finished' => []];
foreach ($contests as $c) {
    $grouped[$c['status']][] = $c;
}

layout_head('Home');
?>
<div class="container py-4">
  <?php flash_alerts(); ?>

  <?php if ($grouped['active']): ?>
  <h2 class="mb-3"><i class="bi bi-broadcast text-danger me-2"></i>Live Now</h2>
  <div class="row g-3 mb-5">
    <?php foreach ($grouped['active'] as $c): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card border-danger h-100 shadow-sm">
        <div class="card-body">
          <h5 class="card-title"><?= h($c['name']) ?></h5>
          <p class="card-text text-muted small"><?= h(mb_strimwidth($c['description'] ?? '', 0, 120, '…')) ?></p>
          <p class="small mb-1"><i class="bi bi-calendar-event me-1"></i><?= h(format_datetime($c['start_datetime'])) ?></p>
          <?= status_badge($c['status']) ?>
        </div>
        <div class="card-footer bg-transparent">
          <a href="<?= BASE_URL ?>/contest.php?id=<?= (int)$c['id'] ?>" class="btn btn-danger btn-sm">Watch &amp; Vote</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($grouped['planned']): ?>
  <h2 class="mb-3"><i class="bi bi-calendar3 text-primary me-2"></i>Upcoming</h2>
  <div class="row g-3 mb-5">
    <?php foreach ($grouped['planned'] as $c): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card h-100 shadow-sm">
        <div class="card-body">
          <h5 class="card-title"><?= h($c['name']) ?></h5>
          <p class="card-text text-muted small"><?= h(mb_strimwidth($c['description'] ?? '', 0, 120, '…')) ?></p>
          <p class="small mb-1"><i class="bi bi-calendar-event me-1"></i><?= h(format_datetime($c['start_datetime'])) ?></p>
          <?= status_badge($c['status']) ?>
        </div>
        <div class="card-footer bg-transparent">
          <a href="<?= BASE_URL ?>/register.php?contest_id=<?= (int)$c['id'] ?>" class="btn btn-outline-primary btn-sm">Register your act</a>
          <a href="<?= BASE_URL ?>/contest.php?id=<?= (int)$c['id'] ?>" class="btn btn-outline-secondary btn-sm">Preview</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($grouped['finished']): ?>
  <h2 class="mb-3"><i class="bi bi-archive me-2"></i>Past Competitions</h2>
  <div class="row g-3 mb-4">
    <?php foreach ($grouped['finished'] as $c): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card h-100 shadow-sm text-muted">
        <div class="card-body">
          <h5 class="card-title"><?= h($c['name']) ?></h5>
          <p class="card-text small"><?= h(mb_strimwidth($c['description'] ?? '', 0, 120, '…')) ?></p>
          <p class="small mb-1"><i class="bi bi-calendar-event me-1"></i><?= h(format_datetime($c['start_datetime'])) ?></p>
          <?= status_badge($c['status']) ?>
        </div>
        <div class="card-footer bg-transparent">
          <a href="<?= BASE_URL ?>/contest.php?id=<?= (int)$c['id'] ?>" class="btn btn-outline-secondary btn-sm">Results</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if (!$contests): ?>
  <div class="text-center text-muted py-5">
    <i class="bi bi-trophy fs-1"></i>
    <p class="mt-3">No competitions yet. Stay tuned!</p>
  </div>
  <?php endif; ?>
</div>
<?php layout_foot(); ?>
