<?php
require_once __DIR__ . '/../../includes/admin_layout.php';
require_once __DIR__ . '/../../includes/mail.php';

$db = db();
$admin_base = BASE_URL . '/admin';

$cid = (int)($_GET['id'] ?? 0);
if (!$cid) redirect($admin_base . '/contests.php');

$contest = $db->prepare('SELECT * FROM contests WHERE id=?');
$contest->execute([$cid]);
$contest = $contest->fetch();
if (!$contest) redirect($admin_base . '/contests.php');

// POST handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    // Approve / reject act
    if (in_array($act, ['approve', 'reject'])) {
        $aid   = (int)($_POST['act_id'] ?? 0);
        $status = $act === 'approve' ? 'approved' : 'rejected';
        $db->prepare('UPDATE acts SET status=? WHERE id=? AND contest_id=?')->execute([$status, $aid, $cid]);
        flash('success', 'Act ' . $status . '.');
        redirect($admin_base . '/contest_detail.php?id=' . $cid);
    }

    // Send confirmation email
    if ($act === 'notify') {
        $aid = (int)($_POST['act_id'] ?? 0);
        $a = $db->prepare("SELECT a.*, u.name AS uname, u.email AS uemail FROM acts a JOIN users u ON u.id=a.contestant_id WHERE a.id=? AND a.contest_id=? AND a.status='approved'");
        $a->execute([$aid, $cid]);
        $a = $a->fetch();
        if ($a) {
            mail_confirmation($a['uemail'], $a['uname'], $a['stage_name'], $contest['name'], $a['confirmation_token']);
            flash('success', 'Email sent to ' . $a['uemail']);
        } else {
            flash('danger', 'Act not found or not in approved state.');
        }
        redirect($admin_base . '/contest_detail.php?id=' . $cid);
    }

    // Add judge
    if ($act === 'add_judge') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid) {
            try {
                $db->prepare('INSERT INTO contest_judges (contest_id,user_id) VALUES (?,?)')->execute([$cid, $uid]);
                flash('success', 'Judge added.');
            } catch (PDOException $e) {
                flash('warning', 'Already assigned.');
            }
        }
        redirect($admin_base . '/contest_detail.php?id=' . $cid . '#judges');
    }

    // Remove judge
    if ($act === 'remove_judge') {
        $jid = (int)($_POST['judge_id'] ?? 0);
        $db->prepare('DELETE FROM contest_judges WHERE id=? AND contest_id=?')->execute([$jid, $cid]);
        flash('success', 'Judge removed.');
        redirect($admin_base . '/contest_detail.php?id=' . $cid . '#judges');
    }

    // Set active act (AJAX)
    if ($act === 'set_active') {
        $aid = (int)($_POST['act_id'] ?? 0);
        if ($aid && $contest['status'] === 'active') {
            // Upsert active act
            $db->prepare('INSERT INTO active_act (contest_id,act_id) VALUES (?,?) ON DUPLICATE KEY UPDATE act_id=VALUES(act_id),set_at=NOW()')
               ->execute([$cid, $aid]);

            // Pick a random hidden judge for this act (always re-randomise)
            $judges = $db->prepare('SELECT id FROM contest_judges WHERE contest_id=?');
            $judges->execute([$cid]);
            $judge_ids = $judges->fetchAll(PDO::FETCH_COLUMN);
            if ($judge_ids) {
                $hidden = $judge_ids[array_rand($judge_ids)];
                $db->prepare('INSERT INTO act_hidden_judge (act_id,contest_judge_id) VALUES (?,?) ON DUPLICATE KEY UPDATE contest_judge_id=VALUES(contest_judge_id)')
                   ->execute([$aid, $hidden]);
            }
            json_response(['ok' => true]);
        }
        json_response(['ok' => false], 400);
    }
}

// Load data
$acts = $db->prepare(
    "SELECT a.*, u.name AS contestant_name, u.email AS contestant_email
     FROM acts a JOIN users u ON u.id=a.contestant_id
     WHERE a.contest_id=? ORDER BY a.status, a.id"
);
$acts->execute([$cid]);
$acts = $acts->fetchAll();

$judges = $db->prepare(
    'SELECT cj.id AS cj_id, u.id AS uid, u.name FROM contest_judges cj JOIN users u ON u.id=cj.user_id WHERE cj.contest_id=? ORDER BY u.name'
);
$judges->execute([$cid]);
$judges = $judges->fetchAll();

// All judge-role users not already assigned
$assigned_uids = array_column($judges, 'uid');
$available_judges = $db->prepare(
    "SELECT u.id, u.name FROM users u JOIN user_roles ur ON ur.user_id=u.id WHERE ur.role='judge' ORDER BY u.name"
);
$available_judges->execute();
$available_judges = array_filter($available_judges->fetchAll(), fn($u) => !in_array($u['id'], $assigned_uids));

// Active act
$aa = $db->prepare('SELECT act_id FROM active_act WHERE contest_id=?');
$aa->execute([$cid]);
$active_act_id = $aa->fetchColumn();

// Hidden judge per act (admin can see)
$hidden_map = [];
$hj = $db->prepare('SELECT ahj.act_id, cj.id, u.name FROM act_hidden_judge ahj JOIN contest_judges cj ON cj.id=ahj.contest_judge_id JOIN users u ON u.id=cj.user_id WHERE cj.contest_id=?');
$hj->execute([$cid]);
foreach ($hj->fetchAll() as $row) {
    $hidden_map[$row['act_id']] = $row['name'];
}

admin_head(h($contest['name']));
?>
<div class="d-flex justify-content-between align-items-center mt-2 mb-3 flex-wrap gap-2">
  <div>
    <h2 class="mb-0"><?= h($contest['name']) ?></h2>
    <small class="text-muted"><?= h(format_datetime($contest['start_datetime'])) ?></small>
    <?= status_badge($contest['status']) ?>
  </div>
  <div class="d-flex gap-2">
    <?php if ($contest['status'] === 'planned'): ?>
      <a href="contest_activate.php?id=<?= $cid ?>" class="btn btn-success btn-sm">Activate contest</a>
    <?php elseif ($contest['status'] === 'active'): ?>
      <a href="finalize.php?id=<?= $cid ?>" class="btn btn-dark btn-sm" onclick="return confirm('Finalize and reveal results?')">Finalize</a>
    <?php endif; ?>
    <a href="contests.php" class="btn btn-outline-secondary btn-sm">← Back</a>
  </div>
</div>
<?php flash_alerts(); ?>

<ul class="nav nav-tabs mb-3" id="tabs">
  <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#acts">Acts</a></li>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#judges" id="judges-tab">Judges</a></li>
  <?php if ($contest['status'] === 'active'): ?>
  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#live">Live Control</a></li>
  <?php endif; ?>
</ul>

<div class="tab-content">

  <!-- Acts tab -->
  <div class="tab-pane fade show active" id="acts">
    <?php
    $grouped_acts = ['pending'=>[],'approved'=>[],'confirmed'=>[],'rejected'=>[]];
    foreach ($acts as $a) $grouped_acts[$a['status']][] = $a;
    $order = ['pending','approved','confirmed','rejected'];
    foreach ($order as $st):
      if (!$grouped_acts[$st]) continue;
    ?>
    <h6 class="text-uppercase text-muted mt-3"><?= $st ?></h6>
    <table class="table table-sm table-hover align-middle mb-4">
      <thead><tr><th>Stage Name</th><th>Type</th><th>Contestant</th><th>Email</th><th>Hidden Judge (admin)</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($grouped_acts[$st] as $a): ?>
        <tr>
          <td><?= h($a['stage_name']) ?></td>
          <td><?= act_type_badge($a['act_type'] ?? 'Other') ?></td>
          <td><?= h($a['contestant_name']) ?></td>
          <td><?= h($a['contestant_email']) ?></td>
          <td class="small text-muted">
            <?= isset($hidden_map[$a['id']]) ? '<i class="bi bi-eye-slash me-1"></i>' . h($hidden_map[$a['id']]) : '—' ?>
          </td>
          <td>
            <?php if ($st === 'pending'): ?>
              <form method="post" class="d-inline">
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="act_id" value="<?= (int)$a['id'] ?>">
                <button class="btn btn-sm btn-success">Approve</button>
              </form>
              <form method="post" class="d-inline">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="act_id" value="<?= (int)$a['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Reject</button>
              </form>
            <?php elseif ($st === 'approved'): ?>
              <form method="post" class="d-inline">
                <input type="hidden" name="action" value="notify">
                <input type="hidden" name="act_id" value="<?= (int)$a['id'] ?>">
                <button class="btn btn-sm btn-primary">
                  <i class="bi bi-envelope me-1"></i>Send confirmation email
                </button>
              </form>
              <?php if (!$a['confirmed_at']): ?>
                <span class="badge bg-warning ms-1">Awaiting</span>
              <?php endif; ?>
            <?php elseif ($st === 'confirmed'): ?>
              <span class="text-success small"><i class="bi bi-check-circle me-1"></i>Confirmed <?= $a['confirmed_at'] ? date('j M H:i', strtotime($a['confirmed_at'])) : '' ?></span>
            <?php elseif ($st === 'rejected'): ?>
              <span class="text-danger small">Rejected</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endforeach; ?>
    <?php if (!$acts): ?><p class="text-muted">No acts yet.</p><?php endif; ?>
  </div>

  <!-- Judges tab -->
  <div class="tab-pane fade" id="judges">
    <div class="row">
      <div class="col-md-6">
        <h6 class="mt-2">Assigned judges</h6>
        <ul class="list-group mb-3">
          <?php foreach ($judges as $j): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <?= h($j['name']) ?>
            <form method="post" class="d-inline">
              <input type="hidden" name="action" value="remove_judge">
              <input type="hidden" name="judge_id" value="<?= (int)$j['cj_id'] ?>">
              <button class="btn btn-sm btn-outline-danger">Remove</button>
            </form>
          </li>
          <?php endforeach; ?>
          <?php if (!$judges): ?><li class="list-group-item text-muted">No judges assigned.</li><?php endif; ?>
        </ul>
      </div>
      <div class="col-md-6">
        <h6 class="mt-2">Add a judge</h6>
        <?php if ($available_judges): ?>
        <form method="post">
          <input type="hidden" name="action" value="add_judge">
          <div class="input-group">
            <select name="user_id" class="form-select">
              <?php foreach ($available_judges as $u): ?>
                <option value="<?= (int)$u['id'] ?>"><?= h($u['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-primary">Add</button>
          </div>
        </form>
        <?php else: ?>
          <p class="text-muted small">No more judges available. Create a user with the judge role first.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Live control tab -->
  <?php if ($contest['status'] === 'active'): ?>
  <div class="tab-pane fade" id="live">
    <h6 class="mt-2">Set active act</h6>
    <p class="text-muted small">Clicking an act makes it LIVE and assigns a random hidden judge to it.</p>
    <div class="list-group">
      <?php foreach ($acts as $a): if ($a['status'] !== 'confirmed') continue; ?>
      <button class="list-group-item list-group-item-action d-flex justify-content-between align-items-center
                     <?= $active_act_id == $a['id'] ? 'list-group-item-danger active' : '' ?>"
              onclick="setActive(<?= (int)$a['id'] ?>)" id="act-btn-<?= (int)$a['id'] ?>">
        <span>
          <?= $active_act_id == $a['id'] ? '<i class="bi bi-broadcast me-2"></i>' : '' ?>
          <?= h($a['stage_name']) ?>
        </span>
        <?php if ($active_act_id == $a['id']): ?>
          <span class="badge bg-white text-danger">LIVE</span>
        <?php endif; ?>
      </button>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php if ($contest['status'] === 'active'): ?>
<script>
async function setActive(actId) {
  const res = await fetch('', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=set_active&act_id=' + actId
  });
  if ((await res.json()).ok) location.reload();
}
</script>
<?php endif; ?>

<?php admin_foot(); ?>
