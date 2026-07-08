<?php
$page_title = 'Member Dashboard';
require_once __DIR__ . '/../includes/header.php';
require_login();
if (is_admin()) {
    redirect('/admin/dashboard.php');
}

$user = current_user();

// Membership status
$expiry     = $user['membership_expiry'] ? new DateTime($user['membership_expiry']) : null;
$today      = new DateTime('today');
$is_active  = $expiry && $expiry >= $today;
$days_left  = $is_active ? (int)$today->diff($expiry)->format('%a') : 0;

// Recent payments
$stmt = $pdo->prepare(
    'SELECT p.*, t.name AS tier_name
       FROM payments p JOIN membership_tiers t ON t.id = p.tier_id
      WHERE p.user_id = ? ORDER BY p.paid_at DESC LIMIT 5'
);
$stmt->execute([$user['id']]);
$payments = $stmt->fetchAll();

// Upcoming bookings
$stmt = $pdo->prepare(
    "SELECT * FROM bookings
      WHERE user_id = ? AND booking_date >= CURDATE() AND status = 'booked'
      ORDER BY booking_date, time_slot LIMIT 5"
);
$stmt->execute([$user['id']]);
$bookings = $stmt->fetchAll();

// Personal best lap
$stmt = $pdo->prepare('SELECT MIN(lap_time_ms) AS best FROM lap_times WHERE user_id = ?');
$stmt->execute([$user['id']]);
$best = $stmt->fetch()['best'];

$last_visit = $_COOKIE['vkc_last_visit'] ?? null;
?>

<div class="d-flex justify-content-between align-items-center flex-wrap mb-1">
  <h1 class="fw-bold text-uppercase mb-0">Welcome, <?= e($user['full_name']) ?></h1>
  <?php if ($last_visit): ?>
    <span class="text-secondary small">Last visit: <?= e($last_visit) ?></span>
  <?php endif; ?>
</div>
<div class="vkc-checker mb-4" style="max-width: 220px;"></div>

<!-- Membership status banner -->
<div class="card shadow-sm mb-4 <?= $is_active ? 'border-success' : 'border-danger' ?>">
  <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
    <div>
      <h5 class="mb-1">
        <?= e($user['tier_name'] ?? 'No plan') ?> Membership
        <?php if ($is_active): ?>
          <span class="badge bg-success">Active</span>
        <?php else: ?>
          <span class="badge bg-danger">Inactive / Expired</span>
        <?php endif; ?>
      </h5>
      <?php if ($is_active): ?>
        <p class="mb-0 text-secondary">Expires on <strong><?= e($expiry->format('d M Y')) ?></strong>
          (<?= $days_left ?> days left)</p>
      <?php else: ?>
        <p class="mb-0 text-secondary">Pay your membership fee to unlock member benefits.</p>
      <?php endif; ?>
    </div>
    <a href="<?= BASE_URL ?>/member/payment.php" class="btn btn-danger">
      <i class="bi bi-credit-card"></i> <?= $is_active ? 'Renew' : 'Pay Now' ?>
    </a>
  </div>
</div>

<!-- Quick stat cards -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card vkc-stat-card h-100"><div class="card-body">
      <span class="text-secondary small text-uppercase">Personal Best Lap</span>
      <h3 class="fw-bold mb-0"><?= $best ? e(lap_time((int)$best)) : '—' ?></h3>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card vkc-stat-card h-100"><div class="card-body">
      <span class="text-secondary small text-uppercase">Upcoming Sessions</span>
      <h3 class="fw-bold mb-0"><?= count($bookings) ?></h3>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card vkc-stat-card h-100"><div class="card-body">
      <span class="text-secondary small text-uppercase">Member Since</span>
      <h3 class="fw-bold mb-0"><?= e((new DateTime($user['created_at']))->format('M Y')) ?></h3>
    </div></div>
  </div>
</div>

<div class="row g-4">
  <!-- Recent payments -->
  <div class="col-lg-6">
    <div class="card shadow-sm h-100">
      <div class="card-header fw-bold d-flex justify-content-between">
        <span><i class="bi bi-receipt me-1"></i>Recent Payments</span>
        <a href="<?= BASE_URL ?>/member/payment.php" class="small">Pay / Renew</a>
      </div>
      <div class="card-body p-0">
        <?php if ($payments): ?>
          <table class="table table-sm mb-0">
            <thead><tr><th>Date</th><th>Plan</th><th>Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($payments as $p): ?>
                <tr>
                  <td><?= e((new DateTime($p['paid_at']))->format('d M Y')) ?></td>
                  <td><?= e($p['tier_name']) ?></td>
                  <td><?= e(money((float)$p['amount'])) ?></td>
                  <td><span class="badge bg-<?= $p['status'] === 'paid' ? 'success' : ($p['status'] === 'pending' ? 'warning' : 'danger') ?>"><?= e($p['status']) ?></span></td>
                  <td><a href="<?= BASE_URL ?>/member/receipt.php?id=<?= (int)$p['id'] ?>" class="small">Receipt</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <p class="text-secondary p-3 mb-0">No payments yet.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Upcoming bookings -->
  <div class="col-lg-6">
    <div class="card shadow-sm h-100">
      <div class="card-header fw-bold d-flex justify-content-between">
        <span><i class="bi bi-calendar-check me-1"></i>Upcoming Bookings</span>
        <a href="<?= BASE_URL ?>/member/bookings.php" class="small">Book a session</a>
      </div>
      <div class="card-body p-0">
        <?php if ($bookings): ?>
          <table class="table table-sm mb-0">
            <thead><tr><th>Date</th><th>Time</th><th>Kart</th></tr></thead>
            <tbody>
              <?php foreach ($bookings as $b): ?>
                <tr>
                  <td><?= e((new DateTime($b['booking_date']))->format('d M Y')) ?></td>
                  <td><?= e($b['time_slot']) ?></td>
                  <td class="text-capitalize"><?= e($b['kart_type']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <p class="text-secondary p-3 mb-0">No upcoming bookings.
            <a href="<?= BASE_URL ?>/member/bookings.php">Book one now</a>.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
