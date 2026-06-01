<?php
require_once __DIR__ . '/../../includes/admin_layout.php';

require_role('admin');
$db = db();
$admin_base = BASE_URL . '/admin';

$bs_colors = ['primary','secondary','success','danger','warning','info','dark','light'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'save') {
        $id    = (int)($_POST['id'] ?? 0);
        $name  = trim($_POST['name'] ?? '');
        $color = $_POST['color'] ?? 'secondary';
        $order = (int)($_POST['sort_order'] ?? 0);

        if (!$name) $errors[] = 'Name is required.';
        if (!in_array($color, $bs_colors)) $color = 'secondary';

        if (!$errors) {
            if ($id) {
                $db->prepare('UPDATE act_types SET name=?, color=?, sort_order=? WHERE id=?')
                   ->execute([$name, $color, $order, $id]);
                flash('success', 'Type updated.');
            } else {
                $db->prepare('INSERT INTO act_types (name, color, sort_order) VALUES (?,?,?)')
                   ->execute([$name, $color, $order]);
                flash('success', 'Type created.');
            }
            redirect($admin_base . '/act_types.php');
        }
    }

    if ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        // Reassign acts using this type to 'Other' before deleting
        $type_name = $db->prepare('SELECT name FROM act_types WHERE id=?');
        $type_name->execute([$id]);
        $type_name = $type_name->fetchColumn();
        if ($type_name && $type_name !== 'Other') {
            $db->prepare("UPDATE acts SET act_type='Other' WHERE act_type=?")->execute([$type_name]);
            $db->prepare('DELETE FROM act_types WHERE id=?')->execute([$id]);
            flash('success', 'Type deleted. Affected acts moved to "Other".');
        } else {
            flash('warning', 'Cannot delete the "Other" fallback type.');
        }
        redirect($admin_base . '/act_types.php');
    }
}

$action  = $_GET['action'] ?? 'list';
$edit_id = (int)($_GET['id'] ?? 0);
$editing = null;
if ($action === 'edit' && $edit_id) {
    $s = $db->prepare('SELECT * FROM act_types WHERE id=?');
    $s->execute([$edit_id]);
    $editing = $s->fetch();
}

$types = $db->query('SELECT *, (SELECT COUNT(*) FROM acts WHERE acts.act_type = act_types.name) AS usage_count FROM act_types ORDER BY sort_order, name')->fetchAll();

admin_head('Act Types');
?>
<div class="d-flex justify-content-between align-items-center mt-2 mb-3">
  <h2 class="mb-0">Act Types</h2>
  <a href="?action=new" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New type</a>
</div>
<?php flash_alerts(); ?>

<?php if ($action === 'new' || $action === 'edit'): ?>
<div class="card mb-4 shadow-sm" style="max-width:480px">
  <div class="card-header"><?= $action === 'edit' ? 'Edit type' : 'New type' ?></div>
  <div class="card-body">
    <?php foreach ($errors as $e): ?><div class="alert alert-danger py-2"><?= h($e) ?></div><?php endforeach; ?>
    <form method="post">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $edit_id ?>">
      <div class="mb-3">
        <label class="form-label">Name</label>
        <input type="text" name="name" class="form-control" value="<?= h($editing['name'] ?? '') ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Badge colour</label>
        <div class="d-flex flex-wrap gap-2 mt-1">
          <?php foreach ($bs_colors as $c): ?>
          <?php $checked = ($editing['color'] ?? 'secondary') === $c ? 'checked' : ''; ?>
          <label class="d-flex align-items-center gap-1" style="cursor:pointer">
            <input type="radio" name="color" value="<?= $c ?>" <?= $checked ?> class="d-none color-radio" id="col_<?= $c ?>">
            <span class="badge bg-<?= $c ?> <?= $c === 'light' ? 'text-dark' : 'text-white' ?> px-3 py-2 border border-2 <?= $checked ? 'border-dark' : 'border-transparent' ?>"
                  style="cursor:pointer" onclick="pickColor('<?= $c ?>')">
              <?= ucfirst($c) ?>
            </span>
          </label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="mb-3" style="max-width:120px">
        <label class="form-label">Sort order</label>
        <input type="number" name="sort_order" class="form-control" value="<?= (int)($editing['sort_order'] ?? 0) ?>" min="0">
      </div>
      <button class="btn btn-primary">Save</button>
      <a href="act_types.php" class="btn btn-link">Cancel</a>
    </form>
  </div>
</div>
<?php endif; ?>

<table class="table table-hover align-middle">
  <thead><tr><th>Type</th><th>Colour</th><th>Order</th><th>Acts using</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($types as $t): ?>
    <tr>
      <td><?= act_type_badge($t['name']) ?></td>
      <td><code><?= h($t['color']) ?></code></td>
      <td><?= (int)$t['sort_order'] ?></td>
      <td><?= (int)$t['usage_count'] ?></td>
      <td>
        <a href="?action=edit&id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
        <?php if ($t['name'] !== 'Other'): ?>
        <form method="post" class="d-inline" onsubmit="return confirm('Delete &quot;<?= h($t['name']) ?>&quot;? Acts will move to Other.')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
          <button class="btn btn-sm btn-outline-danger">Del</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<script>
function pickColor(c) {
  document.querySelectorAll('.color-radio').forEach(r => {
    const lbl = r.nextElementSibling;
    r.checked = r.value === c;
    lbl.classList.toggle('border-dark', r.value === c);
    lbl.classList.toggle('border-transparent', r.value !== c);
  });
}
</script>
<?php admin_foot(); ?>
