<?php
$page_title = 'About Us';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="fw-bold text-uppercase mb-1">About the Club</h1>
<div class="vkc-checker mb-4" style="max-width: 220px;"></div>

<div class="row g-4 mb-5">
  <div class="col-lg-7">
    <p class="lead">Velocity Karting Club has been the home of grassroots motorsport in
      Shah Alam since 2015. Our 1.2 km CIK-approved circuit features 14 corners, a
      120-metre main straight, and full electronic lap timing.</p>
    <p>The club was founded by a group of racing enthusiasts who wanted to make karting
      affordable and accessible for everyone — from first-timers to national-level
      drivers. Today we serve thousands of members with a modern fleet of
      Sodi RT8 karts, junior karts for young racers, and high-performance
      pro karts capable of 100 km/h.</p>
    <p>Membership gives you discounted track sessions, priority booking, free gear
      rental, and access to our members-only race nights and championship series.
      Your lap times are recorded on every session, so you can climb the club
      leaderboard and track your progress.</p>
  </div>
  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header fw-bold vkc-navbar text-light">Track Facts</div>
      <ul class="list-group list-group-flush">
        <li class="list-group-item d-flex justify-content-between"><span>Circuit length</span><strong>1.2 km</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Corners</span><strong>14</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Main straight</span><strong>120 m</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Kart fleet</span><strong>40 karts</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Timing system</span><strong>Electronic (transponder)</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Opening hours</span><strong>10 AM – 10 PM daily</strong></li>
      </ul>
    </div>
  </div>
</div>

<h2 class="fw-bold text-uppercase mb-3">Our Mission</h2>
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card vkc-tier-card h-100">
      <div class="card-body">
        <h5><i class="bi bi-people-fill text-danger me-2"></i>Community</h5>
        <p class="small mb-0">Build a welcoming community of racers of all ages and skill levels.</p>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card vkc-tier-card h-100">
      <div class="card-body">
        <h5><i class="bi bi-shield-check text-danger me-2"></i>Safety</h5>
        <p class="small mb-0">World-class safety standards with certified marshals on every session.</p>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card vkc-tier-card h-100">
      <div class="card-body">
        <h5><i class="bi bi-trophy-fill text-danger me-2"></i>Competition</h5>
        <p class="small mb-0">A clear path from first lap to competitive racing through our club series.</p>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
