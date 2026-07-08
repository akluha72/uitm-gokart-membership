<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$user = current_user();

// Best lap per member, ranked (fastest first). Limit to top 50.
$rows = $pdo->query(
    "SELECT u.id, u.full_name, t.name AS tier_name,
            MIN(l.lap_time_ms) AS best_ms,
            MAX(l.session_date) AS last_date,
            COUNT(l.id) AS laps
       FROM lap_times l
       JOIN users u ON u.id = l.user_id
  LEFT JOIN membership_tiers t ON t.id = u.tier_id
   GROUP BY u.id
   ORDER BY best_ms ASC
      LIMIT 50"
)->fetchAll();

// This member's own best (may be outside top 50)
$myBest = null;
foreach ($rows as $i => $r) {
    if ((int)$r['id'] === (int)$user['id']) { $myBest = ['rank' => $i + 1, 'ms' => $r['best_ms']]; break; }
}
if ($myBest === null) {
    $stmt = $pdo->prepare('SELECT MIN(lap_time_ms) AS ms FROM lap_times WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $ms = $stmt->fetch()['ms'];
    if ($ms) { $myBest = ['rank' => null, 'ms' => $ms]; }
}

$page_title = 'Leaderboard';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="fw-bold text-uppercase mb-1"><i class="bi bi-trophy-fill text-warning"></i> Club Leaderboard</h1>
<div class="vkc-checker mb-4" style="max-width: 220px;"></div>

<?php if ($myBest): ?>
  <div class="alert alert-secondary d-flex justify-content-between align-items-center">
    <span>Your personal best lap</span>
    <span>
      <strong class="lap-ms" data-ms="<?= (int)$myBest['ms'] ?>"><?= e(lap_time((int)$myBest['ms'])) ?></strong>
      <?php if ($myBest['rank']): ?><span class="badge bg-danger ms-2">Rank #<?= (int)$myBest['rank'] ?></span><?php endif; ?>
    </span>
  </div>
<?php endif; ?>

<div class="table-responsive">
  <table class="table table-hover align-middle" id="leaderboardTable">
    <thead class="table-dark">
      <tr>
        <th style="width:70px">Rank</th>
        <th class="sortable">Driver</th>
        <th class="sortable">Tier</th>
        <th class="sortable">Best Lap</th>
        <th class="sortable">Total Laps</th>
        <th class="sortable">Last Session</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="6" class="text-center text-secondary py-4">No lap times recorded yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $i => $r):
        $rank = $i + 1;
        $podium = $rank <= 3 ? " podium-$rank" : '';
        $isMe = (int)$r['id'] === (int)$user['id']; ?>
        <tr class="<?= $podium ?> <?= $isMe ? 'table-active fw-semibold' : '' ?>">
          <td>
            <?php if ($rank === 1): ?><i class="bi bi-trophy-fill text-warning"></i>
            <?php elseif ($rank === 2): ?><i class="bi bi-trophy-fill" style="color:#adb5bd"></i>
            <?php elseif ($rank === 3): ?><i class="bi bi-trophy-fill" style="color:#cd7f32"></i>
            <?php endif; ?>
            <?= $rank ?>
          </td>
          <td><?= e($r['full_name']) ?><?= $isMe ? ' <span class="badge bg-danger">You</span>' : '' ?></td>
          <td><?= e($r['tier_name'] ?? '—') ?></td>
          <td data-sort="<?= (int)$r['best_ms'] ?>" class="lap-ms" data-ms="<?= (int)$r['best_ms'] ?>"><?= e(lap_time((int)$r['best_ms'])) ?></td>
          <td data-sort="<?= (int)$r['laps'] ?>"><?= (int)$r['laps'] ?></td>
          <td data-sort="<?= e($r['last_date']) ?>"><?= e((new DateTime($r['last_date']))->format('d M Y')) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
// Re-format lap times client-side from milliseconds (demonstrates JS formatting).
document.querySelectorAll(".lap-ms").forEach((cell) => {
  const ms = parseInt(cell.dataset.ms, 10);
  if (!isNaN(ms)) cell.textContent = formatLapTime(ms);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
