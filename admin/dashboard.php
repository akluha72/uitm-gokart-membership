<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// ---- Headline statistics ------------------------------------------------
$stats = $pdo->query(
    "SELECT
       (SELECT COUNT(*) FROM users WHERE role = 'member')                                       AS total_members,
       (SELECT COUNT(*) FROM users WHERE role = 'member' AND status = 'active'
             AND membership_expiry >= CURDATE())                                                AS active_members,
       (SELECT COALESCE(SUM(amount),0) FROM payments
             WHERE status = 'paid' AND YEAR(paid_at) = YEAR(CURDATE()))                          AS revenue_year,
       (SELECT COUNT(*) FROM bookings WHERE booking_date = CURDATE())                            AS bookings_today"
)->fetch();

// ---- Members by tier (doughnut chart) -----------------------------------
$byTier = $pdo->query(
    "SELECT t.name, COUNT(u.id) AS cnt
       FROM membership_tiers t
  LEFT JOIN users u ON u.tier_id = t.id AND u.role = 'member'
   GROUP BY t.id ORDER BY t.annual_fee"
)->fetchAll();

// ---- Monthly paid revenue for the current year (bar chart) --------------
$monthly = array_fill(1, 12, 0.0);
$stmt = $pdo->query(
    "SELECT MONTH(paid_at) AS m, SUM(amount) AS total
       FROM payments
      WHERE status = 'paid' AND YEAR(paid_at) = YEAR(CURDATE())
   GROUP BY MONTH(paid_at)"
);
foreach ($stmt->fetchAll() as $row) {
    $monthly[(int)$row['m']] = (float)$row['total'];
}

// ---- Payment status breakdown -------------------------------------------
$statusBreak = $pdo->query(
    "SELECT status, COUNT(*) AS cnt FROM payments GROUP BY status"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$page_title = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="fw-bold text-uppercase mb-1">Admin Dashboard</h1>
<div class="vkc-checker mb-4" style="max-width: 220px;"></div>

<!-- Stat cards -->
<div class="row g-3 mb-4">
  <div class="col-md-3 col-6">
    <div class="card vkc-stat-card h-100"><div class="card-body">
      <span class="text-secondary small text-uppercase">Total Members</span>
      <h3 class="fw-bold mb-0"><?= number_format($stats['total_members']) ?></h3>
    </div></div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card vkc-stat-card h-100"><div class="card-body">
      <span class="text-secondary small text-uppercase">Active Members</span>
      <h3 class="fw-bold mb-0 text-success"><?= number_format($stats['active_members']) ?></h3>
    </div></div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card vkc-stat-card h-100"><div class="card-body">
      <span class="text-secondary small text-uppercase">Revenue (<?= date('Y') ?>)</span>
      <h3 class="fw-bold mb-0"><?= e(money((float)$stats['revenue_year'])) ?></h3>
    </div></div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card vkc-stat-card h-100"><div class="card-body">
      <span class="text-secondary small text-uppercase">Bookings Today</span>
      <h3 class="fw-bold mb-0"><?= number_format($stats['bookings_today']) ?></h3>
    </div></div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card shadow-sm h-100">
      <div class="card-header fw-bold"><i class="bi bi-bar-chart me-1"></i>Monthly Revenue — <?= date('Y') ?></div>
      <div class="card-body"><canvas id="revenueChart" height="140"></canvas></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card shadow-sm h-100">
      <div class="card-header fw-bold"><i class="bi bi-pie-chart me-1"></i>Members by Tier</div>
      <div class="card-body"><canvas id="tierChart" height="140"></canvas></div>
    </div>
  </div>
</div>

<div class="row g-4 mt-1">
  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header fw-bold"><i class="bi bi-cash-stack me-1"></i>Payment Status</div>
      <ul class="list-group list-group-flush">
        <li class="list-group-item d-flex justify-content-between">Paid
          <span class="badge bg-success"><?= (int)($statusBreak['paid'] ?? 0) ?></span></li>
        <li class="list-group-item d-flex justify-content-between">Pending
          <span class="badge bg-warning text-dark"><?= (int)($statusBreak['pending'] ?? 0) ?></span></li>
        <li class="list-group-item d-flex justify-content-between">Failed
          <span class="badge bg-danger"><?= (int)($statusBreak['failed'] ?? 0) ?></span></li>
      </ul>
    </div>
  </div>
  <div class="col-lg-7 d-flex align-items-center">
    <div class="d-grid gap-2 d-md-flex">
      <a href="<?= BASE_URL ?>/admin/members.php" class="btn btn-outline-danger"><i class="bi bi-people me-1"></i>Manage Members</a>
      <a href="<?= BASE_URL ?>/admin/payments.php" class="btn btn-outline-danger"><i class="bi bi-search me-1"></i>Search Payments</a>
      <a href="<?= BASE_URL ?>/admin/laptimes.php" class="btn btn-outline-danger"><i class="bi bi-stopwatch me-1"></i>Record Lap Times</a>
    </div>
  </div>
</div>

<!-- Chart.js from CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const MONTHLY = <?= json_encode(array_values($monthly)) ?>;
const TIER_LABELS = <?= json_encode(array_column($byTier, 'name')) ?>;
const TIER_COUNTS = <?= json_encode(array_map('intval', array_column($byTier, 'cnt'))) ?>;

new Chart(document.getElementById("revenueChart"), {
  type: "bar",
  data: {
    labels: ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"],
    datasets: [{ label: "Revenue (RM)", data: MONTHLY, backgroundColor: "#d62828" }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

new Chart(document.getElementById("tierChart"), {
  type: "doughnut",
  data: {
    labels: TIER_LABELS,
    datasets: [{ data: TIER_COUNTS, backgroundColor: ["#6c757d", "#0dcaf0", "#d62828"] }]
  },
  options: { plugins: { legend: { position: "bottom" } } }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
