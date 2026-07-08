<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
if (is_admin()) {
    redirect('/admin/dashboard.php');
}

$user   = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = clean_text($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = clean_text($_POST['phone'] ?? '');
    $dob       = trim($_POST['dob'] ?? '');
    $address   = clean_text($_POST['address'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if ($full_name === '')          { $errors['full_name'] = 'Full name is required.'; }
    if (!valid_email($email))       { $errors['email'] = 'Valid e-mail required.'; }
    if (!valid_phone($phone))       { $errors['phone'] = 'Valid Malaysian phone required.'; }
    if ($password !== '' && !valid_password($password)) {
        $errors['password'] = 'Password must be at least 8 characters with a letter and a digit.';
    }
    if ($password !== '' && $password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // e-mail uniqueness (excluding self)
    if (!isset($errors['email'])) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $user['id']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'That e-mail is already in use by another member.';
        }
    }

    if (!$errors) {
        if ($password !== '') {
            $stmt = $pdo->prepare(
                'UPDATE users SET full_name = ?, email = ?, phone = ?, dob = ?, address = ?, password = ? WHERE id = ?'
            );
            $stmt->execute([$full_name, $email, $phone, $dob ?: null, $address ?: null,
                            password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE users SET full_name = ?, email = ?, phone = ?, dob = ?, address = ? WHERE id = ?'
            );
            $stmt->execute([$full_name, $email, $phone, $dob ?: null, $address ?: null, $user['id']]);
        }
        $_SESSION['full_name'] = $full_name;
        flash_set('success', 'Your profile has been updated.');
        redirect('/member/profile.php');
    }

    // keep edited values on error
    $user = array_merge($user, compact('full_name', 'email', 'phone', 'dob', 'address'));
}

$page_title = 'My Profile';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="vkc-form-card">
  <h1 class="fw-bold text-uppercase mb-1 text-center">My Profile</h1>
  <div class="vkc-checker mb-4 mx-auto" style="max-width: 160px;"></div>

  <div class="card shadow-sm">
    <div class="card-body p-4">

      <!-- Read-only account facts -->
      <div class="row mb-3 small">
        <div class="col-6"><span class="text-secondary">Username:</span> <strong><?= e($user['username']) ?></strong></div>
        <div class="col-6"><span class="text-secondary">IC Number:</span> <strong><?= e($user['ic_no']) ?></strong></div>
        <div class="col-6"><span class="text-secondary">Plan:</span> <strong><?= e($user['tier_name'] ?? '—') ?></strong></div>
        <div class="col-6"><span class="text-secondary">Expiry:</span>
          <strong><?= $user['membership_expiry'] ? e((new DateTime($user['membership_expiry']))->format('d M Y')) : '—' ?></strong>
        </div>
      </div>
      <hr>

      <form method="post" action="" class="needs-validation" novalidate>
        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="full_name" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                 value="<?= e($user['full_name']) ?>" required>
          <div class="invalid-feedback"><?= e($errors['full_name'] ?? 'Full name is required.') ?></div>
        </div>

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">E-mail</label>
            <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                   value="<?= e($user['email']) ?>" required>
            <div class="invalid-feedback"><?= e($errors['email'] ?? 'Valid e-mail required.') ?></div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                   value="<?= e($user['phone']) ?>" required>
            <div class="invalid-feedback"><?= e($errors['phone'] ?? 'Valid phone required.') ?></div>
          </div>
        </div>

        <div class="row g-3 mt-0">
          <div class="col-md-6">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-control" value="<?= e($user['dob']) ?>" max="<?= date('Y-m-d') ?>">
          </div>
        </div>

        <div class="mb-3 mt-3">
          <label class="form-label">Address</label>
          <textarea name="address" class="form-control" rows="2"><?= e($user['address']) ?></textarea>
        </div>

        <hr>
        <p class="small text-secondary">Leave the password fields blank to keep your current password.</p>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">New Password</label>
            <div class="input-group">
              <input type="password" name="password" id="password"
                     class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>">
              <button class="btn btn-outline-secondary" type="button" data-toggle-password="password"><i class="bi bi-eye"></i></button>
              <div class="invalid-feedback"><?= e($errors['password'] ?? 'Min 8 chars, a letter and a digit.') ?></div>
            </div>
            <div class="password-strength mt-2" id="passwordStrength"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" id="confirm_password"
                   class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>">
            <div class="invalid-feedback"><?= e($errors['confirm_password'] ?? 'Passwords must match.') ?></div>
          </div>
        </div>

        <button type="submit" class="btn btn-danger w-100 mt-4"><i class="bi bi-save"></i> Save Changes</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
