<?php
require_once __DIR__ . '/../../includes/admin_layout.php';

$db = db();
$admin_base = BASE_URL . '/admin';
$action = $_GET['action'] ?? 'list';
$cid    = (int)($_GET['id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'save') {
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $start       = trim($_POST['start_datetime'] ?? '');
        $end         = trim($_POST['end_datetime'] ?? '');
        $edit_id     = (int)($_POST['id'] ?? 0);

        if (!$name)  $errors[] = 'Contest name required.';
        if (!$start) $errors[] = 'Start date/time required.';
        if (!$end)   $errors[] = 'End date/time required.';

        if (!$errors) {
            if ($edit_id) {
                $db->prepare('UPDATE contests SET name=?,description=?,start_datetime=?,end_datetime=? WHERE id=?')
                   ->execute([$name, $description, $start, $end, $edit_id]);
                flash('success', 'Contest updated.');
            } else {
                $db->prepare('INSERT INTO contests (name,description,start_datetime,end_datetime) VALUES (?,?,?,?)')
                   ->execute([$name, $description, $start, $end]);
                flash('success', 'Contest created.');
            }
            redirect($admin_base . '/contests.php');
        }
    }

    if ($post_action === 'delete') {
        $del_id = (int)($_POST['id'] ?? 0);
        $db->prepare('DELETE FROM contests WHERE id=?')->execute([$del_id]);
        flash('success', 'Contest deleted.');
        redirect($admin_base . '/contests.php');
    }
}

$edit_contest = null;
if ($action === 'edit' && $cid) {
    $s = $db->prepare('SELECT * FROM contests WHERE id=?');
    $s->execute([$cid]);
    $edit_contest = $s->fetch();
}

$filter = $_GET['filter'] ?? 'all';
$where  = match($filter) {
    'active'   => "WHERE status = 'active'",
    'planned'  => "WHERE status = 'planned'",
    'finished' => "WHERE status = 'finished'",
    default    => '',
};
$contests = $db->query("SELECT * FROM contests $where ORDER BY start_datetime DESC")->fetchAll();

admin_head('Contests');
?>
<div class="d-flex justify-content-between align-items-center mt-2 mb-3">
  <h2 class="mb-0">Contests</h2>
  <a href="?action=new" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New contest</a>
</div>
<div class="mb-3">
  <?php foreach (['all'=>'All','active'=>'Active','planned'=>'Planned','finished'=>'Finished'] as $f => $label): ?>
    <a href="?filter=<?= $f ?>" class="btn btn-sm <?= $filter === $f ? 'btn-dark' : 'btn-outline-secondary' ?> me-1"><?= $label ?></a>
  <?php endforeach; ?>
</div>
<?php flash_alerts(); ?>

<?php if ($action === 'new' || $action === 'edit'): ?>
<div class="card mb-4 shadow-sm">
  <div class="card-header"><?= $action === 'edit' ? 'Edit contest' : 'New contest' ?></div>
  <div class="card-body">
    <?php foreach ($errors as $e): ?><div class="alert alert-danger py-2"><?= h($e) ?></div><?php endforeach; ?>
    <form method="post">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $cid ?>">
      <div class="row g-3">
        <div class="col-12">
          <label class="form-label">Name</label>
          <input type="text" name="name" class="form-control" value="<?= h($edit_contest['name'] ?? '') ?>" required>
        </div>
        <div class="col-12">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3"><?= h($edit_contest['description'] ?? '') ?></textarea>
        </div>
        <div class="col-md-6">
          <label class="form-label">Start</label>
          <input type="datetime-local" name="start_datetime" class="form-control"
                 value="<?= h(isset($edit_contest['start_datetime']) ? date('Y-m-d\TH:i', strtotime($edit_contest['start_datetime'])) : '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">End</label>
          <input type="datetime-local" name="end_datetime" class="form-control"
                 value="<?= h(isset($edit_contest['end_datetime']) ? date('Y-m-d\TH:i', strtotime($edit_contest['end_datetime'])) : '') ?>" required>
        </div>
      </div>
      <div class="mt-3">
        <button class="btn btn-primary">Save</button>
        <a href="contests.php" class="btn btn-link">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<table class="table table-hover align-middle">
  <thead><tr><th>Name</th><th>Status</th><th>Start</th><th>End</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($contests as $c): ?>
    <tr>
      <td><a href="contest_detail.php?id=<?= (int)$c['id'] ?>"><?= h($c['name']) ?></a></td>
      <td><?= status_badge($c['status']) ?></td>
      <td class="small"><?= h(format_datetime($c['start_datetime'])) ?></td>
      <td class="small"><?= h(format_datetime($c['end_datetime'])) ?></td>
      <td>
        <a href="contest_detail.php?id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary">Manage</a>
        <a href="?action=edit&id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
        <?php if ($c['status'] === 'planned'): ?>
        <form method="post" class="d-inline" onsubmit="return confirm('Delete this contest?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <button class="btn btn-sm btn-outline-danger">Del</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php admin_foot(); ?>
