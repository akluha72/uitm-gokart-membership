<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$errors = [];

// ---- Record a new lap time ---------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_text($_POST['username'] ?? '');
    $date     = trim($_POST['session_date'] ?? '');
    $minutes  = (int)($_POST['minutes'] ?? 0);
    $seconds  = (int)($_POST['seconds'] ?? 0);
    $millis   = (int)($_POST['millis'] ?? 0);
    $notes    = clean_text($_POST['notes'] ?? '');

    // Resolve the member by username or e-mail.
    $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND role = 'member'");
    $stmt->execute([$username, $username]);
    $member = $stmt->fetch();

    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$member) {
        $errors['username'] = 'No member found with that username or e-mail.';
    }
    if (!$d || $d->format('Y-m-d') !== $date) {
        $errors['session_date'] = 'Invalid session date.';
    }
    if ($seconds < 0 || $seconds > 59 || $millis < 0 || $millis > 999 || ($minutes === 0 && $seconds === 0 && $millis === 0)) {
        $errors['time'] = 'Enter a valid lap time (seconds 0-59, milliseconds 0-999).';
    }

    if (!$errors) {
        $total_ms = ($minutes * 60000) + ($seconds * 1000) + $millis;
        $ins = $pdo->prepare(
            'INSERT INTO lap_times (user_id, session_date, lap_time_ms, recorded_by, notes) VALUES (?, ?, ?, ?, ?)'
        );
        $ins->execute([$member['id'], $date, $total_ms, $_SESSION['user_id'], $notes ?: null]);
        flash_set('success', 'Lap time recorded: ' . lap_time($total_ms) . '.');
        redirect('/admin/laptimes.php');
    }
}

// Recent lap times
$recent = $pdo->query(
    "SELECT l.*, u.full_name, u.username
       FROM lap_times l JOIN users u ON u.id = l.user_id
      ORDER BY l.id DESC LIMIT 25"
)->fetchAll();

$page_title = 'Record Lap Times';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="fw-bold text-uppercase mb-1">Record Lap Times</h1>
<div class="vkc-checker mb-4" style="max-width: 220px;"></div>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header fw-bold"><i class="bi bi-stopwatch me-1"></i>New Lap Time</div>
      <div class="card-body">
        <form method="post" class="needs-validation" novalidate>
          <div class="mb-3">
            <label class="form-label">Member (username or e-mail)</label>
            <input type="text" name="username" class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
                   value="<?= e($_POST['username'] ?? '') ?>" required>
            <div class="invalid-feedback"><?= e($errors['username'] ?? 'Required.') ?></div>
          </div>

          <div class="mb-3">
            <label class="form-label">Session Date</label>
            <input type="date" name="session_date" class="form-control <?= isset($errors['session_date']) ? 'is-invalid' : '' ?>"
                   value="<?= e($_POST['session_date'] ?? date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>" required>
            <div class="invalid-feedback"><?= e($errors['session_date'] ?? 'Required.') ?></div>
          </div>

          <label class="form-label">Lap Time</label>
          <div class="row g-2 <?= isset($errors['time']) ? 'mb-1' : 'mb-3' ?>">
            <div class="col-4">
              <div class="input-group"><input type="number" name="minutes" class="form-control" min="0" max="10" value="<?= e($_POST['minutes'] ?? '0') ?>"><span class="input-group-text">m</span></div>
            </div>
            <div class="col-4">
              <div class="input-group"><input type="number" name="seconds" class="form-control" min="0" max="59" value="<?= e($_POST['seconds'] ?? '') ?>"><span class="input-group-text">s</span></div>
            </div>
            <div class="col-4">
              <div class="input-group"><input type="number" name="millis" class="form-control" min="0" max="999" value="<?= e($_POST['millis'] ?? '') ?>"><span class="input-group-text">ms</span></div>
            </div>
          </div>
          <?php if (isset($errors['time'])): ?><p class="text-danger small mb-3"><?= e($errors['time']) ?></p><?php endif; ?>

          <div class="mb-3">
            <label class="form-label">Notes (optional)</label>
            <input type="text" name="notes" class="form-control" maxlength="150" value="<?= e($_POST['notes'] ?? '') ?>">
          </div>

          <button type="submit" class="btn btn-danger w-100"><i class="bi bi-plus-circle"></i> Record Lap Time</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-header fw-bold d-flex justify-content-between">
        <span><i class="bi bi-clock-history me-1"></i>Recently Recorded</span>
        <a href="<?= BASE_URL ?>/member/leaderboard.php" class="small">View leaderboard</a>
      </div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0 align-middle">
          <thead><tr><th>Member</th><th>Session</th><th>Lap Time</th><th>Notes</th></tr></thead>
          <tbody>
            <?php if (!$recent): ?>
              <tr><td colspan="4" class="text-center text-secondary py-4">No lap times recorded yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($recent as $r): ?>
              <tr>
                <td><?= e($r['full_name']) ?></td>
                <td><?= e((new DateTime($r['session_date']))->format('d M Y')) ?></td>
                <td class="fw-semibold"><?= e(lap_time((int)$r['lap_time_ms'])) ?></td>
                <td class="small text-secondary"><?= e($r['notes'] ?? '') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
