<?php
require_once __DIR__ . '/../includes/layout.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(BASE_URL . '/index.php');

$db = db();
$contest = $db->prepare('SELECT * FROM contests WHERE id = ?');
$contest->execute([$id]);
$contest = $contest->fetch();
if (!$contest) redirect(BASE_URL . '/index.php');

$is_finished = $contest['status'] === 'finished';
$is_active   = $contest['status'] === 'active';

// Active act
$active_act_row = $db->prepare('SELECT act_id FROM active_act WHERE contest_id = ?');
$active_act_row->execute([$id]);
$active_act_id = $active_act_row->fetchColumn();

// Judges
$judges_stmt = $db->prepare('SELECT cj.id AS cj_id, u.name FROM contest_judges cj JOIN users u ON u.id = cj.user_id WHERE cj.contest_id = ?');
$judges_stmt->execute([$id]);
$judges = $judges_stmt->fetchAll();

// Is the current user a judge for this contest?
$is_my_contest = false;
if (is_logged_in() && has_role('judge')) {
    $jcheck = $db->prepare('SELECT id FROM contest_judges WHERE contest_id = ? AND user_id = ?');
    $jcheck->execute([$id, current_user()['id']]);
    $is_my_contest = (bool)$jcheck->fetchColumn();
}

// Acts (confirmed only for public)
$acts_stmt = $db->prepare("SELECT a.*, u.name AS contestant_name FROM acts a JOIN users u ON u.id = a.contestant_id WHERE a.contest_id = ? AND a.status = 'confirmed' ORDER BY a.id");
$acts_stmt->execute([$id]);
$acts = $acts_stmt->fetchAll();

// For each act: hidden judge, scores
$acts_data = [];
foreach ($acts as $act) {
    $act_id = $act['id'];

    // Hidden judge for this act
    $hj = $db->prepare('SELECT contest_judge_id FROM act_hidden_judge WHERE act_id = ?');
    $hj->execute([$act_id]);
    $hidden_cj_id = $hj->fetchColumn();

    // Scores
    $sc = $db->prepare('SELECT s.contest_judge_id, s.score FROM scores s WHERE s.act_id = ?');
    $sc->execute([$act_id]);
    $scores_raw = $sc->fetchAll();
    $scores_by_cj = [];
    foreach ($scores_raw as $sr) {
        $scores_by_cj[$sr['contest_judge_id']] = $sr['score'];
    }

    // Compute visible average (excluding hidden judge unless finished)
    $visible_scores = [];
    foreach ($judges as $j) {
        if (!$is_finished && $j['cj_id'] == $hidden_cj_id) continue;
        if (isset($scores_by_cj[$j['cj_id']])) {
            $visible_scores[] = $scores_by_cj[$j['cj_id']];
        }
    }
    $avg = $visible_scores ? round(array_sum($visible_scores) / count($visible_scores), 1) : null;

    // Public vote count
    $vc = $db->prepare('SELECT SUM(vote) as total, COUNT(*) as count FROM public_votes WHERE act_id = ?');
    $vc->execute([$act_id]);
    $vote_data = $vc->fetch();

    // Social links
    $social = json_decode($act['social_links'] ?? '{}', true) ?: [];

    $acts_data[$act_id] = [
        'act'          => $act,
        'hidden_cj_id' => $hidden_cj_id,
        'scores_by_cj' => $scores_by_cj,
        'avg'          => $avg,
        'vote_total'   => $vote_data['total'] ?? 0,
        'vote_count'   => $vote_data['count'] ?? 0,
        'social'       => $social,
    ];
}

// Current user's existing votes
$my_votes = [];
$fp = voter_fingerprint();
if ($acts) {
    $ids = implode(',', array_column($acts, 'id'));
    $mv = $db->query("SELECT act_id, vote FROM public_votes WHERE act_id IN ($ids) AND voter_fingerprint = " . $db->quote($fp));
    foreach ($mv->fetchAll() as $v) {
        $my_votes[$v['act_id']] = $v['vote'];
    }
}

$icons = social_icons();

// Leaderboard (finished contests only)
$leaderboard = [];
if ($is_finished) {
    foreach ($acts_data as $aid => $d) {
        $mystery_score = $d['hidden_cj_id'] ? ($d['scores_by_cj'][$d['hidden_cj_id']] ?? null) : null;
        $leaderboard[] = [
            'stage_name'    => $d['act']['stage_name'],
            'avg'           => $d['avg'],
            'mystery_score' => $mystery_score,
        ];
    }
    usort($leaderboard, fn($a, $b) =>
        $b['avg'] <=> $a['avg'] ?: ($b['mystery_score'] ?? 0) <=> ($a['mystery_score'] ?? 0)
    );
    $leaderboard = array_slice($leaderboard, 0, 3);
}

layout_head(h($contest['name']));
?>
<div class="container py-4">
  <?php flash_alerts(); ?>

  <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-2">
    <div>
      <h1 class="mb-1"><?= h($contest['name']) ?></h1>
      <p class="text-muted mb-1">
        <i class="bi bi-calendar-event me-1"></i><?= h(format_datetime($contest['start_datetime'])) ?>
        <?php if ($contest['end_datetime']): ?>— <?= h(format_datetime($contest['end_datetime'])) ?><?php endif; ?>
      </p>
      <?= status_badge($contest['status']) ?>
    </div>
    <div class="d-flex gap-2 align-self-start">
      <?php if ($is_my_contest): ?>
        <a href="<?= BASE_URL ?>/judge/index.php" class="btn btn-warning btn-sm">
          <i class="bi bi-star-fill me-1"></i>Judge Panel
        </a>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline-secondary btn-sm">← Back</a>
    </div>
  </div>

  <?php if ($contest['description']): ?>
  <p class="lead mb-4"><?= h($contest['description']) ?></p>
  <?php endif; ?>

  <!-- Judges -->
  <div class="mb-4">
    <h5><i class="bi bi-person-badge me-1"></i>Judges</h5>
    <div class="d-flex flex-wrap gap-2">
      <?php foreach ($judges as $j): ?>
        <span class="badge bg-secondary fs-6 fw-normal px-3 py-2">
          <?= h($j['name']) ?>
          <?php if ($is_active): ?>
            <span class="text-warning ms-1" title="One judge per act is hidden">★</span>
          <?php endif; ?>
        </span>
      <?php endforeach; ?>
      <?php if ($is_active): ?>
        <span class="badge bg-dark fs-6 fw-normal px-3 py-2">
          <i class="bi bi-question-circle me-1"></i>Mystery Judge
        </span>
      <?php endif; ?>
    </div>
  </div>

  <!-- Leaderboard -->
  <?php if ($is_finished && $leaderboard): ?>
  <div class="mb-4">
    <h5 class="mb-3"><i class="bi bi-trophy-fill text-warning me-2"></i>Results</h5>
    <div class="row g-3 justify-content-center align-items-end mb-2">
      <?php
        $medals  = [1 => ['🥇','warning','border-warning','fs-4'], 2 => ['🥈','secondary','border-secondary','fs-5'], 3 => ['🥉','danger','border-danger','fs-6']];
        // Reorder for podium display: 2nd, 1st, 3rd
        $podium_order = [1 => 1, 0 => 2, 2 => 3];
        $sorted_display = [];
        if (isset($leaderboard[1])) $sorted_display[] = [2, $leaderboard[1]];
        if (isset($leaderboard[0])) $sorted_display[] = [1, $leaderboard[0]];
        if (isset($leaderboard[2])) $sorted_display[] = [3, $leaderboard[2]];
        foreach ($sorted_display as [$rank, $entry]):
          [$medal, $color, $border, $size] = $medals[$rank];
          $height = $rank === 1 ? '90px' : ($rank === 2 ? '60px' : '45px');
      ?>
      <div class="col-4 text-center">
        <div class="<?= $size ?> fw-bold mb-1"><?= $medal ?> <?= h($entry['stage_name']) ?></div>
        <?php if ($entry['avg'] !== null): ?>
          <div class="text-muted small">Avg <strong><?= $entry['avg'] ?></strong>/10
            <?php if ($entry['mystery_score'] !== null): ?>
              + <i class="bi bi-stars text-warning"></i><strong><?= (int)$entry['mystery_score'] ?></strong>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <div class="border-bottom border-3 <?= $border ?> mt-2" style="height:<?= $height ?>; background: rgba(0,0,0,.03); border-radius:6px 6px 0 0"></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <hr class="mb-4">
  <?php endif; ?>

  <!-- Acts -->
  <h5><i class="bi bi-music-note-list me-1"></i>Acts</h5>
  <?php if (!$acts): ?>
    <p class="text-muted">No confirmed acts yet.</p>
  <?php endif; ?>

  <?php foreach ($acts as $act): ?>
  <?php $d = $acts_data[$act['id']]; $aid = $act['id']; ?>
  <div class="card mb-3 shadow-sm <?= $active_act_id == $aid ? 'border-danger' : '' ?>">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
          <h5 class="card-title mb-0">
            <?php if ($active_act_id == $aid): ?>
              <span class="badge bg-danger me-1"><i class="bi bi-broadcast"></i> LIVE</span>
            <?php endif; ?>
            <?= h($act['stage_name']) ?>
            <?= act_type_badge($act['act_type'] ?? 'Other') ?>
          </h5>
          <?php if ($act['description']): ?>
            <p class="text-muted small mt-1 mb-0"><?= h($act['description']) ?></p>
          <?php endif; ?>
          <!-- Social links -->
          <?php if ($d['social']): ?>
          <div class="mt-2">
            <?php foreach ($d['social'] as $net => $url): ?>
              <?php if (!empty($url) && isset($icons[$net])): ?>
              <a href="<?= h($url) ?>" target="_blank" rel="noopener" class="me-2 text-secondary fs-5" title="<?= h($icons[$net]['label']) ?>">
                <i class="bi <?= h($icons[$net]['icon']) ?>"></i>
              </a>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Scores -->
        <?php if ($is_active || $is_finished): ?>
        <?php
          $hidden_name  = '';
          $mystery_score = null;
          if ($d['hidden_cj_id']) {
              foreach ($judges as $j) {
                  if ($j['cj_id'] == $d['hidden_cj_id']) { $hidden_name = $j['name']; break; }
              }
              $mystery_score = $d['scores_by_cj'][$d['hidden_cj_id']] ?? null;
          }
        ?>
        <div style="min-width:200px">
          <table class="table table-sm mb-0 small" style="width:100%">
            <tbody>
            <?php foreach ($judges as $j): ?>
              <?php if (!$is_finished && $j['cj_id'] == $d['hidden_cj_id']) continue; ?>
              <?php $sc = $d['scores_by_cj'][$j['cj_id']] ?? null; ?>
              <?php if ($is_active && $sc === null) continue; ?>
              <tr>
                <td class="text-muted ps-0 pe-2 border-0" style="white-space:nowrap">
                  <?php if ($is_finished && $j['cj_id'] == $d['hidden_cj_id']): ?>
                    <i class="bi bi-stars text-warning me-1"></i><?= h($j['name']) ?> <span class="text-warning">(Mystery)</span>
                  <?php else: ?>
                    <?= h($j['name']) ?>
                  <?php endif; ?>
                </td>
                <td class="text-end border-0 pe-0">
                  <?php if ($sc !== null): ?>
                    <span class="badge fw-bold px-2 py-1" style="background:<?= score_color((int)$sc) ?>;min-width:2.4rem">
                      <?= (int)$sc ?>/10
                    </span>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if ($d['avg'] !== null): ?>
              <tr class="border-top">
                <td class="ps-0 pe-2 fw-semibold border-0">Average</td>
                <td class="text-end fw-bold border-0 pe-0">
                  <span class="badge fw-bold px-2 py-1" style="background:<?= score_color((int)round($d['avg'])) ?>;min-width:2.4rem">
                    <?= $d['avg'] ?>/10
                  </span>
                </td>
              </tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

      <!-- Public vote -->
      <?php if ($is_active): ?>
      <div class="mt-3 d-flex align-items-center gap-3">
        <span class="text-muted small">Your vote:</span>
        <div class="d-flex gap-1" id="vote-<?= $aid ?>">
          <?php foreach ([1 => '👍', 2 => '👍👍', 3 => '👍👍👍'] as $v => $label): ?>
          <button class="thumbs-btn <?= ($my_votes[$aid] ?? 0) == $v ? 'active' : '' ?>"
                  onclick="castVote(<?= $aid ?>, <?= $v ?>)"
                  title="<?= $v ?> thumbs up"><?= $label ?></button>
          <?php endforeach; ?>
        </div>
        <span class="small text-muted" id="vote-count-<?= $aid ?>">
          <?= (int)$d['vote_count'] ?> vote<?= $d['vote_count'] != 1 ? 's' : '' ?>
        </span>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<script>
async function castVote(actId, vote) {
  const res = await fetch('vote.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: `act_id=${actId}&vote=${vote}`
  });
  const data = await res.json();
  if (data.ok) {
    document.querySelectorAll(`#vote-${actId} .thumbs-btn`).forEach((b, i) => {
      b.classList.toggle('active', i + 1 === vote);
    });
    document.getElementById(`vote-count-${actId}`).textContent = data.count + (data.count === 1 ? ' vote' : ' votes');
  }
}
</script>
<?php layout_foot(); ?>
