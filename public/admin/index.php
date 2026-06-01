<?php
require_once __DIR__ . '/../../includes/admin_layout.php';

$db = db();
$stats = [
    'contests' => $db->query('SELECT COUNT(*) FROM contests')->fetchColumn(),
    'active'   => $db->query("SELECT COUNT(*) FROM contests WHERE status='active'")->fetchColumn(),
    'acts'     => $db->query('SELECT COUNT(*) FROM acts')->fetchColumn(),
    'pending'  => $db->query("SELECT COUNT(*) FROM acts WHERE status='pending'")->fetchColumn(),
    'users'    => $db->query('SELECT COUNT(*) FROM users')->fetchColumn(),
];

$base_admin = BASE_URL . '/admin';

admin_head('Dashboard');
?>
<h2 class="mt-2 mb-4">Dashboard</h2>
<?php flash_alerts(); ?>

<div class="row g-3 mb-4">
  <?php
  $cards = [
    ['label'=>'Contests',       'value'=>$stats['contests'], 'icon'=>'bi-trophy',         'color'=>'primary',   'link'=>'contests.php?filter=all'],
    ['label'=>'Active Now',     'value'=>$stats['active'],   'icon'=>'bi-broadcast',       'color'=>'danger',    'link'=>'contests.php?filter=active'],
    ['label'=>'Total Acts',     'value'=>$stats['acts'],     'icon'=>'bi-music-note-list', 'color'=>'info',      'link'=>'acts.php'],
    ['label'=>'Pending Review', 'value'=>$stats['pending'],  'icon'=>'bi-hourglass-split', 'color'=>'warning',   'link'=>'acts.php?filter=pending'],
    ['label'=>'Users',          'value'=>$stats['users'],    'icon'=>'bi-people',          'color'=>'secondary', 'link'=>'users.php'],
  ];
  foreach ($cards as $c):
  ?>
  <div class="col-6 col-md-3">
    <a href="<?= $base_admin ?>/<?= $c['link'] ?>" class="text-decoration-none">
      <div class="card text-white bg-<?= $c['color'] ?> shadow-sm">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <div class="fs-2 fw-bold"><?= (int)$c['value'] ?></div>
            <div class="small"><?= h($c['label']) ?></div>
          </div>
          <i class="bi <?= $c['icon'] ?> fs-1 opacity-50"></i>
        </div>
      </div>
    </a>
  </div>
  <?php endforeach; ?>
</div>

<!-- Recent pending acts -->
<?php
$pending = $db->query(
    "SELECT a.id, a.contest_id, a.stage_name, u.name AS contestant, c.name AS contest, a.created_at
     FROM acts a JOIN users u ON u.id=a.contestant_id JOIN contests c ON c.id=a.contest_id
     WHERE a.status='pending' ORDER BY a.created_at LIMIT 10"
)->fetchAll();
?>
<?php if ($pending): ?>
<h5>Pending registrations</h5>
<table class="table table-sm table-hover">
  <thead><tr><th>Act</th><th>Contestant</th><th>Contest</th><th>Registered</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($pending as $p): ?>
    <tr>
      <td><?= h($p['stage_name']) ?></td>
      <td><?= h($p['contestant']) ?></td>
      <td><?= h($p['contest']) ?></td>
      <td><?= h(date('j M H:i', strtotime($p['created_at']))) ?></td>
      <td><a href="contest_detail.php?id=<?= (int)$p['contest_id'] ?>" class="btn btn-sm btn-outline-primary">Review</a></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php admin_foot(); ?>
