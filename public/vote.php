<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$act_id = (int)($_POST['act_id'] ?? 0);
$vote   = (int)($_POST['vote'] ?? 0);

if (!$act_id || $vote < 1 || $vote > 3) {
    json_response(['ok' => false, 'error' => 'Invalid input'], 400);
}

$db = db();

// Act must exist and contest must be active
$check = $db->prepare(
    "SELECT a.id FROM acts a JOIN contests c ON c.id = a.contest_id WHERE a.id = ? AND c.status = 'active' AND a.status = 'confirmed'"
);
$check->execute([$act_id]);
if (!$check->fetch()) {
    json_response(['ok' => false, 'error' => 'Voting not available'], 403);
}

$fp = voter_fingerprint();

// Upsert vote
$db->prepare(
    'INSERT INTO public_votes (act_id, voter_fingerprint, vote) VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE vote = VALUES(vote)'
)->execute([$act_id, $fp, $vote]);

$count = $db->prepare('SELECT COUNT(*) FROM public_votes WHERE act_id = ?');
$count->execute([$act_id]);

json_response(['ok' => true, 'count' => (int)$count->fetchColumn()]);
