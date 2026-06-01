<?php
require_once __DIR__ . '/../../includes/admin_layout.php';

$db         = db();
$admin_base = BASE_URL . '/admin';

$filter = $_GET['filter'] ?? 'all';
$where  = match($filter) {
    'pending'   => "WHERE a.status = 'pending'",
    'approved'  => "WHERE a.status = 'approved'",
    'confirmed' => "WHERE a.status = 'confirmed'",
    'rejected'  => "WHERE a.status = 'rejected'",
    default     => '',
};

$acts = $db->query(
    "SELECT a.id, a.contest_id, a.stage_name, a.act_type, a.status, a.created_at,
            u.name AS contestant, c.name AS contest
     FROM acts a
     JOIN users u ON u.id = a.contestant_id
     JOIN contests c ON c.id = a.contest_id
     $where
     ORDER BY a.created_at DESC"
)->fetchAll();

admin_head('Acts');
?>
<div class="d-flex justify-content-between align-items-center mt-2 mb-3">
  <h2 class="mb-0">Acts</h2>
</div>

<div class="mb-3">
  <?php foreach (['all'=>'All','pending'=>'Pending','approved'=>'Approved','confirmed'=>'Confirmed','rejected'=>'Rejected'] as $f => $label): ?>
    <a href="?filter=<?= $f ?>" class="btn btn-sm <?= $filter === $f ? 'btn-dark' : 'btn-outline-secondary' ?> me-1"><?= $label ?></a>
  <?php endforeach; ?>
</div>
<?php flash_alerts(); ?>

<?php if (!$acts): ?>
  <p class="text-muted">No acts found.</p>
<?php else: ?>
<table class="table table-sm table-hover align-middle">
  <thead>
    <tr>
      <th>Act</th>
      <th>Type</th>
      <th>Contestant</th>
      <th>Contest</th>
      <th>Status</th>
      <th>Registered</th>
      <th></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($acts as $a): ?>
    <tr>
      <td><?= h($a['stage_name']) ?></td>
      <td><?= act_type_badge($a['act_type'] ?? 'Other') ?></td>
      <td><?= h($a['contestant']) ?></td>
      <td><?= h($a['contest']) ?></td>
      <td><?= status_badge($a['status']) ?></td>
      <td class="text-muted small"><?= h(date('j M Y H:i', strtotime($a['created_at']))) ?></td>
      <td>
        <a href="contest_detail.php?id=<?= (int)$a['contest_id'] ?>" class="btn btn-sm btn-outline-primary">
          Review
        </a>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php admin_foot(); ?>
