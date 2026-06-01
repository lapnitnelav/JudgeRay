<?php
require_once __DIR__ . '/../includes/layout.php';

$token = trim($_GET['token'] ?? '');
$status = 'invalid';

if ($token) {
    $db = db();
    $act = $db->prepare("SELECT a.*, c.name AS contest_name FROM acts a JOIN contests c ON c.id = a.contest_id WHERE a.confirmation_token = ? AND a.status = 'approved'");
    $act->execute([$token]);
    $act = $act->fetch();

    if ($act) {
        $db->prepare("UPDATE acts SET status = 'confirmed', confirmed_at = NOW(), confirmation_token = NULL WHERE id = ?")
           ->execute([$act['id']]);
        $status = 'confirmed';
    } elseif ($db->prepare("SELECT id FROM acts WHERE confirmation_token IS NULL AND confirmed_at IS NOT NULL LIMIT 1")->execute()) {
        // Token may have been used already — let's check directly
        $used = $db->prepare("SELECT id FROM acts WHERE confirmed_at IS NOT NULL AND confirmation_token IS NULL");
        $used->execute();
        $status = 'already';
    }
}

layout_head('Confirm participation');
?>
<div class="container py-5 text-center" style="max-width:500px">
  <?php if ($status === 'confirmed'): ?>
    <div class="mb-3 text-success fs-1"><i class="bi bi-check-circle-fill"></i></div>
    <h2>You're confirmed!</h2>
    <p class="lead">Your act <strong><?= h($act['stage_name']) ?></strong> is now confirmed for <strong><?= h($act['contest_name']) ?></strong>.</p>
    <p class="text-muted">See you on stage!</p>
    <a href="index.php" class="btn btn-primary mt-2">Back to home</a>
  <?php elseif ($status === 'already'): ?>
    <div class="mb-3 text-warning fs-1"><i class="bi bi-exclamation-circle-fill"></i></div>
    <h2>Already confirmed</h2>
    <p>This participation has already been confirmed.</p>
    <a href="index.php" class="btn btn-outline-secondary mt-2">Back to home</a>
  <?php else: ?>
    <div class="mb-3 text-danger fs-1"><i class="bi bi-x-circle-fill"></i></div>
    <h2>Invalid link</h2>
    <p>This confirmation link is invalid or has expired.</p>
    <a href="index.php" class="btn btn-outline-secondary mt-2">Back to home</a>
  <?php endif; ?>
</div>
<?php layout_foot(); ?>
