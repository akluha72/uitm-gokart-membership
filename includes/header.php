<?php
/**
 * Shared page header + navigation bar.
 * Usage:  $page_title = 'Home'; require_once __DIR__ . '/includes/header.php';
 */

require_once __DIR__ . '/auth.php';

$page_title = $page_title ?? SITE_NAME;
$theme      = ($_COOKIE['vkc_theme'] ?? 'light') === 'dark' ? 'dark' : 'light';
$current    = basename($_SERVER['PHP_SELF']);

/** Echo 'active' when the given file is the current page (nav highlighting). */
function nav_active(string $file): string
{
    return basename($_SERVER['PHP_SELF']) === $file ? ' active' : '';
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= e($theme) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title) ?> | <?= e(SITE_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark vkc-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/index.php">
      <i class="bi bi-flag-fill text-danger"></i> VELOCITY <span class="text-danger">KARTING</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
            aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link<?= nav_active('index.php') ?>"  href="<?= BASE_URL ?>/index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link<?= nav_active('about.php') ?>"  href="<?= BASE_URL ?>/about.php">About</a></li>
        <li class="nav-item"><a class="nav-link<?= nav_active('staff.php') ?>"  href="<?= BASE_URL ?>/staff.php">Staff Directory</a></li>
        <li class="nav-item"><a class="nav-link<?= nav_active('policy.php') ?>" href="<?= BASE_URL ?>/policy.php">Site Policy</a></li>

        <?php if (is_logged_in() && !is_admin()): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Member Area</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/member/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/member/profile.php"><i class="bi bi-person me-2"></i>My Profile</a></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/member/payment.php"><i class="bi bi-credit-card me-2"></i>Pay Membership</a></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/member/bookings.php"><i class="bi bi-calendar-check me-2"></i>Track Bookings</a></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/member/leaderboard.php"><i class="bi bi-trophy me-2"></i>Leaderboard</a></li>
            </ul>
          </li>
        <?php endif; ?>

        <?php if (is_admin()): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Admin</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/dashboard.php"><i class="bi bi-graph-up me-2"></i>Dashboard</a></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/members.php"><i class="bi bi-people me-2"></i>Members</a></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/payments.php"><i class="bi bi-cash-stack me-2"></i>Payments</a></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/bookings.php"><i class="bi bi-calendar3 me-2"></i>Bookings</a></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/laptimes.php"><i class="bi bi-stopwatch me-2"></i>Lap Times</a></li>
            </ul>
          </li>
        <?php endif; ?>
      </ul>

      <ul class="navbar-nav align-items-lg-center">
        <li class="nav-item me-lg-2">
          <button id="themeToggle" class="btn btn-sm btn-outline-light" type="button" title="Toggle dark mode">
            <i class="bi <?= $theme === 'dark' ? 'bi-sun' : 'bi-moon-stars' ?>"></i>
          </button>
        </li>
        <?php if (is_logged_in()): ?>
          <li class="nav-item">
            <span class="navbar-text me-2 small">
              <i class="bi bi-person-circle"></i> <?= e($_SESSION['full_name']) ?>
            </span>
          </li>
          <li class="nav-item">
            <a class="btn btn-sm btn-danger" href="<?= BASE_URL ?>/logout.php">Logout</a>
          </li>
        <?php else: ?>
          <li class="nav-item me-lg-2">
            <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>/login.php">Login</a>
          </li>
          <li class="nav-item">
            <a class="btn btn-sm btn-danger" href="<?= BASE_URL ?>/register.php">Join Now</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<main class="py-4">
  <div class="container">
    <?php if ($flash = flash_get()): ?>
      <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show auto-dismiss" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>
