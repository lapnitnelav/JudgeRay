<?php
require_once __DIR__ . '/../../includes/admin_layout.php';

require_role('admin');
$db = db();
$admin_base = BASE_URL . '/admin';

$action = $_GET['action'] ?? 'list';
$uid    = (int)($_GET['id'] ?? 0);
$errors = [];
$all_roles = ['admin', 'contest_manager', 'judge', 'contestant'];

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'save') {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $roles    = $_POST['roles'] ?? [];
        $edit_id  = (int)($_POST['id'] ?? 0);

        if (!$name)  $errors[] = 'Name required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
        if (!$edit_id && strlen($password) < 6) $errors[] = 'Password min 6 chars.';

        if (!$errors) {
            if ($edit_id) {
                $db->prepare('UPDATE users SET name=?, email=? WHERE id=?')->execute([$name, $email, $edit_id]);
                if ($password) {
                    $db->prepare('UPDATE users SET password_hash=? WHERE id=?')
                       ->execute([password_hash($password, PASSWORD_DEFAULT), $edit_id]);
                }
                $db->prepare('DELETE FROM user_roles WHERE user_id=?')->execute([$edit_id]);
                foreach ($roles as $r) {
                    if (in_array($r, $all_roles)) {
                        $db->prepare('INSERT IGNORE INTO user_roles (user_id,role) VALUES (?,?)')->execute([$edit_id, $r]);
                    }
                }
                flash('success', 'User updated.');
            } else {
                $db->prepare('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)')->execute([
                    $name, $email, password_hash($password, PASSWORD_DEFAULT)
                ]);
                $new_id = (int)$db->lastInsertId();
                foreach ($roles as $r) {
                    if (in_array($r, $all_roles)) {
                        $db->prepare('INSERT IGNORE INTO user_roles (user_id,role) VALUES (?,?)')->execute([$new_id, $r]);
                    }
                }
                flash('success', 'User created.');
            }
            redirect($admin_base . '/users.php');
        }
    }

    if ($post_action === 'delete') {
        $del_id = (int)($_POST['id'] ?? 0);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$del_id]);
        flash('success', 'User deleted.');
        redirect($admin_base . '/users.php');
    }
}

// Load for edit
$edit_user = null;
$edit_user_roles = [];
if ($action === 'edit' && $uid) {
    $edit_user = $db->prepare('SELECT * FROM users WHERE id=?');
    $edit_user->execute([$uid]);
    $edit_user = $edit_user->fetch();
    $r = $db->prepare('SELECT role FROM user_roles WHERE user_id=?');
    $r->execute([$uid]);
    $edit_user_roles = $r->fetchAll(PDO::FETCH_COLUMN);
}

$users = $db->query(
    'SELECT u.*, GROUP_CONCAT(ur.role ORDER BY ur.role SEPARATOR ",") AS roles
     FROM users u LEFT JOIN user_roles ur ON ur.user_id=u.id GROUP BY u.id ORDER BY u.name'
)->fetchAll();

admin_head('Users');
?>
<div class="d-flex justify-content-between align-items-center mt-2 mb-3">
  <h2 class="mb-0">Users</h2>
  <a href="?action=new" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New user</a>
</div>
<?php flash_alerts(); ?>

<?php if ($action === 'new' || $action === 'edit'): ?>
<div class="card mb-4 shadow-sm">
  <div class="card-header"><?= $action === 'edit' ? 'Edit user' : 'New user' ?></div>
  <div class="card-body">
    <?php foreach ($errors as $e): ?><div class="alert alert-danger py-2"><?= h($e) ?></div><?php endforeach; ?>
    <form method="post">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $uid ?>">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Name</label>
          <input type="text" name="name" class="form-control" value="<?= h($edit_user['name'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" value="<?= h($edit_user['email'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Password <?= $action === 'edit' ? '<small class="text-muted">(leave blank to keep)</small>' : '' ?></label>
          <input type="password" name="password" class="form-control" <?= $action === 'new' ? 'required' : '' ?>>
        </div>
        <div class="col-md-6">
          <label class="form-label">Roles</label>
          <div class="d-flex flex-wrap gap-3 mt-1">
            <?php foreach ($all_roles as $r): ?>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="roles[]" value="<?= $r ?>" id="role_<?= $r ?>"
                <?= in_array($r, $edit_user_roles) ? 'checked' : '' ?>>
              <label class="form-check-label" for="role_<?= $r ?>"><?= ucfirst(str_replace('_',' ',$r)) ?></label>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="mt-3">
        <button class="btn btn-primary">Save</button>
        <a href="users.php" class="btn btn-link">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<table class="table table-hover table-sm align-middle">
  <thead><tr><th>Name</th><th>Email</th><th>Roles</th><th>Since</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($users as $u): ?>
    <tr>
      <td><?= h($u['name']) ?></td>
      <td><?= h($u['email']) ?></td>
      <td>
        <?php foreach (explode(',', $u['roles'] ?? '') as $r): ?>
          <?php if (trim($r)): ?><span class="badge bg-secondary me-1"><?= h(trim($r)) ?></span><?php endif; ?>
        <?php endforeach; ?>
      </td>
      <td class="text-muted small"><?= h(date('j M Y', strtotime($u['created_at']))) ?></td>
      <td>
        <a href="?action=edit&id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
        <form method="post" class="d-inline" onsubmit="return confirm('Delete this user?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <button class="btn btn-sm btn-outline-danger">Del</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php admin_foot(); ?>
