<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

require_role('judge');
$user = current_user();
$db   = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . '/judge/index.php');

$act_id = (int)($_POST['act_id'] ?? 0);
$cj_id  = (int)($_POST['cj_id'] ?? 0);
$score  = (int)($_POST['score'] ?? -1);

$judge_base = BASE_URL . '/judge';

if ($score < 0 || $score > 10 || !$act_id || !$cj_id) {
    flash('danger', 'Invalid score.');
    redirect($judge_base . '/index.php');
}

// Verify this cj_id belongs to the current user
$check = $db->prepare(
    "SELECT cj.id FROM contest_judges cj
     JOIN contests c ON c.id = cj.contest_id
     WHERE cj.id = ? AND cj.user_id = ? AND c.status = 'active'"
);
$check->execute([$cj_id, $user['id']]);
if (!$check->fetch()) {
    flash('danger', 'Not authorised.');
    redirect($judge_base . '/index.php');
}

// Verify act belongs to the same contest and is confirmed
$act_check = $db->prepare(
    "SELECT a.id FROM acts a
     JOIN contest_judges cj ON cj.contest_id = a.contest_id
     WHERE a.id = ? AND cj.id = ? AND a.status = 'confirmed'"
);
$act_check->execute([$act_id, $cj_id]);
if (!$act_check->fetch()) {
    flash('danger', 'Act not found.');
    redirect($judge_base . '/index.php');
}

$db->prepare(
    'INSERT INTO scores (act_id, contest_judge_id, score) VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE score = VALUES(score), submitted_at = NOW()'
)->execute([$act_id, $cj_id, $score]);

flash('success', 'Score submitted.');
redirect($judge_base . '/index.php');
