<?php
$page_title = 'Staff Directory';
require_once __DIR__ . '/includes/header.php';

$staff = $pdo->query('SELECT * FROM staff ORDER BY id')->fetchAll();
?>

<h1 class="fw-bold text-uppercase mb-1">Staff Directory</h1>
<div class="vkc-checker mb-4" style="max-width: 220px;"></div>
<p class="text-secondary mb-4">Meet the team that keeps Velocity Karting Club running. Contact any of us during opening hours (10 AM – 10 PM daily).</p>

<div class="row g-4">
  <?php foreach ($staff as $person): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card vkc-tier-card h-100 shadow-sm">
        <div class="card-body text-center">
          <i class="bi bi-person-circle display-3 text-secondary"></i>
          <h5 class="fw-bold mt-2 mb-0"><?= e($person['name']) ?></h5>
          <p class="text-danger fw-semibold mb-2"><?= e($person['position']) ?></p>
          <p class="small mb-1"><i class="bi bi-envelope me-1"></i><?= e($person['email']) ?></p>
          <p class="small mb-0"><i class="bi bi-telephone me-1"></i><?= e($person['phone']) ?></p>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
