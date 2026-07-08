<?php
$page_title = 'Login';
require_once __DIR__ . '/includes/header.php';

if (is_logged_in()) {
    redirect(is_admin() ? '/admin/dashboard.php' : '/member/dashboard.php');
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_text($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = !empty($_POST['remember']);

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        // Allow login with either username or e-mail.
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'active') {
                $error = 'Your account is inactive. Please contact the club.';
            } else {
                auth_login($user, $remember);
                flash_set('success', 'Welcome back, ' . $user['full_name'] . '!');
                redirect($user['role'] === 'admin' ? '/admin/dashboard.php' : '/member/dashboard.php');
            }
        } else {
            $error = 'Incorrect username or password.';
        }
    }
}
?>

<div class="vkc-form-card">
  <h1 class="fw-bold text-uppercase mb-1 text-center">Member Login</h1>
  <div class="vkc-checker mb-4 mx-auto" style="max-width: 160px;"></div>

  <div class="card shadow-sm">
    <div class="card-body p-4">
      <?php if ($error): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="" class="needs-validation" novalidate>
        <div class="mb-3">
          <label class="form-label">Username or E-mail</label>
          <input type="text" name="username" class="form-control" value="<?= e($username) ?>" required autofocus>
          <div class="invalid-feedback">Please enter your username or e-mail.</div>
        </div>

        <div class="mb-3">
          <label class="form-label">Password</label>
          <div class="input-group">
            <input type="password" name="password" id="password" class="form-control" required>
            <button class="btn btn-outline-secondary" type="button" data-toggle-password="password"><i class="bi bi-eye"></i></button>
            <div class="invalid-feedback">Please enter your password.</div>
          </div>
        </div>

        <div class="form-check mb-3">
          <input type="checkbox" name="remember" id="remember" class="form-check-input" value="1">
          <label class="form-check-label" for="remember">Remember me for 30 days</label>
        </div>

        <button type="submit" class="btn btn-danger w-100">
          <i class="bi bi-box-arrow-in-right"></i> Login
        </button>
        <p class="text-center small mt-3 mb-0">New here?
          <a href="<?= BASE_URL ?>/register.php">Create an account</a>.</p>
      </form>

      <hr>
      <p class="small text-secondary mb-0 text-center">
        Demo accounts — Admin: <code>admin / Admin@123</code> &middot; Member: <code>demo / Demo@123</code>
      </p>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
