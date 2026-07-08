<?php
$page_title = 'Home';
require_once __DIR__ . '/includes/header.php';

$tiers = $pdo->query('SELECT * FROM membership_tiers ORDER BY annual_fee')->fetchAll();

$stats = $pdo->query(
    "SELECT
       (SELECT COUNT(*) FROM users WHERE role = 'member')                    AS members,
       (SELECT COUNT(*) FROM bookings)                                       AS bookings,
       (SELECT MIN(lap_time_ms) FROM lap_times)                              AS best_lap"
)->fetch();
?>

<div class="vkc-hero text-center mb-3">
  <h1 class="display-4 fw-bold text-uppercase">Feel the <span class="text-danger">Speed</span></h1>
  <p class="lead mb-4">Join Malaysia's premier go-karting membership club.<br>
     Exclusive track time, discounted sessions, and a community of racers.</p>
  <a href="<?= BASE_URL ?>/register.php" class="btn btn-danger btn-lg px-4 me-2">
    <i class="bi bi-flag-fill"></i> Become a Member
  </a>
  <a href="<?= BASE_URL ?>/about.php" class="btn btn-outline-light btn-lg px-4">Learn More</a>
</div>
<div class="vkc-checker mb-5"></div>

<div class="row text-center g-3 mb-5">
  <div class="col-md-4">
    <div class="card vkc-stat-card h-100">
      <div class="card-body">
        <h2 class="fw-bold mb-0"><?= number_format($stats['members']) ?></h2>
        <span class="text-secondary">Registered Members</span>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card vkc-stat-card h-100">
      <div class="card-body">
        <h2 class="fw-bold mb-0"><?= number_format($stats['bookings']) ?></h2>
        <span class="text-secondary">Track Sessions Booked</span>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card vkc-stat-card h-100">
      <div class="card-body">
        <h2 class="fw-bold mb-0"><?= $stats['best_lap'] ? e(lap_time((int)$stats['best_lap'])) : '—' ?></h2>
        <span class="text-secondary">Club Best Lap</span>
      </div>
    </div>
  </div>
</div>

<h2 class="text-center fw-bold text-uppercase mb-4">Membership Plans</h2>
<div class="row g-4 mb-4">
  <?php foreach ($tiers as $tier): ?>
    <div class="col-md-4">
      <div class="card vkc-tier-card h-100 shadow-sm">
        <div class="card-body d-flex flex-column">
          <h4 class="card-title fw-bold"><?= e($tier['name']) ?></h4>
          <p class="display-6 fw-bold mb-1"><?= e(money((float)$tier['annual_fee'])) ?><small class="fs-6 text-secondary">/year</small></p>
          <p class="text-secondary"><?= e($tier['description']) ?></p>
          <ul class="list-unstyled small flex-grow-1">
            <?php foreach (explode(';', $tier['perks']) as $perk): ?>
              <li class="mb-1"><i class="bi bi-check-circle-fill text-danger me-1"></i><?= e(trim($perk)) ?></li>
            <?php endforeach; ?>
          </ul>
          <a href="<?= BASE_URL ?>/register.php?tier=<?= (int)$tier['id'] ?>" class="btn btn-outline-danger mt-2">
            Choose <?= e($tier['name']) ?>
          </a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
