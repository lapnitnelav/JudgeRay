<?php
require_once __DIR__ . '/../includes/layout.php';

session_init();

$db = db();

// Load open contests
$open_contests = $db->query("SELECT id, name, start_datetime FROM contests WHERE status IN ('planned','active') ORDER BY start_datetime")->fetchAll();

$contest_id = (int)($_GET['contest_id'] ?? $_POST['contest_id'] ?? 0);
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contest_id  = (int)($_POST['contest_id'] ?? 0);
    $name        = trim($_POST['name'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $password    = $_POST['password'] ?? '';
    $stage_name  = trim($_POST['stage_name'] ?? '');
    $act_type    = trim($_POST['act_type'] ?? 'Other');
    if (!in_array($act_type, act_type_names())) $act_type = 'Other';
    $description = trim($_POST['description'] ?? '');
    $social      = [];
    foreach (array_keys(social_icons()) as $net) {
        $val = trim($_POST['social_' . $net] ?? '');
        if ($val) $social[$net] = $val;
    }

    if (!$name)       $errors[] = 'Your name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if (!$stage_name) $errors[] = 'Stage name is required.';
    if (!$contest_id) $errors[] = 'Please select a contest.';

    if (!$errors) {
        // Check contest exists and is open
        $co = $db->prepare("SELECT id FROM contests WHERE id = ? AND status IN ('planned','active')");
        $co->execute([$contest_id]);
        if (!$co->fetch()) $errors[] = 'Selected contest is not open for registration.';
    }

    if (!$errors) {
        // Get or create user
        $existing = $db->prepare('SELECT id FROM users WHERE email = ?');
        $existing->execute([$email]);
        $user_id = $existing->fetchColumn();

        if (!$user_id) {
            $ins = $db->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $ins->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $user_id = (int)$db->lastInsertId();
            // Assign contestant role
            $db->prepare('INSERT IGNORE INTO user_roles (user_id, role) VALUES (?, ?)')->execute([$user_id, 'contestant']);
        }

    }

    if (!$errors) {
        $token = bin2hex(random_bytes(32));
        $db->prepare(
            'INSERT INTO acts (contest_id, contestant_id, stage_name, act_type, description, social_links, confirmation_token) VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$contest_id, $user_id, $stage_name, $act_type, $description, json_encode($social), $token]);

        $success = true;
    }
}

layout_head('Register your act');
?>
<div class="container py-4" style="max-width:640px">
  <h2 class="mb-4">Register your act</h2>

  <?php if ($success): ?>
    <div class="alert alert-success">
      <h5 class="alert-heading">You're in the queue!</h5>
      <p>Your registration has been received. An admin will review it and you'll get a confirmation email once approved.</p>
    </div>
  <?php else: ?>

  <?php foreach ($errors as $e): ?>
    <div class="alert alert-danger py-2"><?= h($e) ?></div>
  <?php endforeach; ?>

  <form method="post">
    <h5 class="mb-3">Your account</h5>
    <div class="row g-3 mb-3">
      <div class="col-md-6">
        <label class="form-label">Full name</label>
        <input type="text" name="name" class="form-control" value="<?= h($_POST['name'] ?? '') ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= h($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="col-12">
        <label class="form-label">Password <small class="text-muted">(min 6 chars)</small></label>
        <input type="password" name="password" class="form-control" required>
      </div>
    </div>

    <h5 class="mb-3">Your act</h5>
    <div class="mb-3">
      <label class="form-label">Contest</label>
      <select name="contest_id" class="form-select" required>
        <option value="">— choose —</option>
        <?php foreach ($open_contests as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $contest_id == $c['id'] ? 'selected' : '' ?>>
            <?= h($c['name']) ?> (<?= h(date('j M Y', strtotime($c['start_datetime']))) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="row g-3 mb-3">
      <div class="col-md-7">
        <label class="form-label">Stage name</label>
        <input type="text" name="stage_name" class="form-control" value="<?= h($_POST['stage_name'] ?? '') ?>" required>
      </div>
      <div class="col-md-5">
        <label class="form-label">Type of act</label>
        <select name="act_type" class="form-select">
          <?php foreach (act_type_names() as $t): ?>
            <option value="<?= h($t) ?>" <?= ($_POST['act_type'] ?? 'Other') === $t ? 'selected' : '' ?>><?= h($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label">Description <span class="text-muted small">(optional)</span></label>
      <textarea name="description" class="form-control" rows="3"><?= h($_POST['description'] ?? '') ?></textarea>
    </div>

    <h5 class="mb-3">Social links <span class="text-muted small fw-normal">(optional)</span></h5>
    <div class="row g-2 mb-4">
      <?php foreach (social_icons() as $net => $info): ?>
      <div class="col-md-6">
        <label class="form-label mb-1"><i class="bi <?= h($info['icon']) ?> me-1"></i><?= h($info['label']) ?></label>
        <input type="url" name="social_<?= h($net) ?>" class="form-control form-control-sm"
               placeholder="https://…" value="<?= h($_POST['social_' . $net] ?? '') ?>">
      </div>
      <?php endforeach; ?>
    </div>

    <button class="btn btn-primary">Submit registration</button>
    <a href="index.php" class="btn btn-link">Cancel</a>
  </form>
  <?php endif; ?>
</div>
<?php layout_foot(); ?>
