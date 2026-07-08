<?php
$page_title = 'Register';
require_once __DIR__ . '/includes/header.php';

// Already logged in? send them to their dashboard.
if (is_logged_in()) {
    redirect(is_admin() ? '/admin/dashboard.php' : '/member/dashboard.php');
}

$tiers = $pdo->query('SELECT * FROM membership_tiers ORDER BY annual_fee')->fetchAll();

$errors = [];
$old    = [
    'username'   => '',
    'email'      => '',
    'full_name'  => '',
    'phone'      => '',
    'ic_no'      => '',
    'dob'        => '',
    'address'    => '',
    'tier_id'    => (int)($_GET['tier'] ?? 0),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ---- Collect + sanitize -------------------------------------------
    $old['username']  = clean_text($_POST['username']  ?? '');
    $old['email']     = trim($_POST['email']           ?? '');
    $old['full_name'] = clean_text($_POST['full_name'] ?? '');
    $old['phone']     = clean_text($_POST['phone']     ?? '');
    $old['ic_no']     = clean_text($_POST['ic_no']     ?? '');
    $old['dob']       = trim($_POST['dob']             ?? '');
    $old['address']   = clean_text($_POST['address']   ?? '');
    $old['tier_id']   = (int)($_POST['tier_id']        ?? 0);
    $password         = $_POST['password']             ?? '';
    $confirm          = $_POST['confirm_password']     ?? '';

    // ---- Validate -----------------------------------------------------
    if (!valid_username($old['username'])) {
        $errors['username'] = 'Username must be 4-20 letters, digits or underscore.';
    }
    if (!valid_email($old['email'])) {
        $errors['email'] = 'Please enter a valid e-mail address.';
    }
    if ($old['full_name'] === '') {
        $errors['full_name'] = 'Full name is required.';
    }
    if (!valid_phone($old['phone'])) {
        $errors['phone'] = 'Enter a valid Malaysian phone number, e.g. 012-3456789.';
    }
    if (!valid_ic($old['ic_no'])) {
        $errors['ic_no'] = 'Enter a valid IC number, e.g. 990101-14-5678.';
    }
    if (!valid_password($password)) {
        $errors['password'] = 'Password must be at least 8 characters with a letter and a digit.';
    }
    if ($password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }
    $valid_tier_ids = array_column($tiers, 'id');
    if (!in_array($old['tier_id'], array_map('intval', $valid_tier_ids), true)) {
        $errors['tier_id'] = 'Please choose a membership plan.';
    }

    // ---- Uniqueness check --------------------------------------------
    if (!isset($errors['username']) || !isset($errors['email'])) {
        $stmt = $pdo->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$old['username'], $old['email']]);
        foreach ($stmt->fetchAll() as $row) {
            if (strcasecmp($row['username'], $old['username']) === 0) {
                $errors['username'] = 'That username is already taken.';
            }
            if (strcasecmp($row['email'], $old['email']) === 0) {
                $errors['email'] = 'That e-mail is already registered.';
            }
        }
    }

    // ---- Insert -------------------------------------------------------
    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO users (username, email, password, full_name, phone, ic_no, dob, address, role, tier_id, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, "member", ?, "active")'
        );
        $stmt->execute([
            $old['username'],
            $old['email'],
            password_hash($password, PASSWORD_DEFAULT),
            $old['full_name'],
            $old['phone'],
            $old['ic_no'],
            $old['dob'] ?: null,
            $old['address'] ?: null,
            $old['tier_id'],
        ]);
        $newId = (int)$pdo->lastInsertId();

        // Log the new member straight in.
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$newId]);
        auth_login($stmt->fetch());

        flash_set('success', 'Welcome to Velocity Karting Club! Pay your membership fee to activate your benefits.');
        redirect('/member/payment.php');
    }
}
?>

<div class="vkc-form-card">
  <h1 class="fw-bold text-uppercase mb-1 text-center">Join the Grid</h1>
  <div class="vkc-checker mb-4 mx-auto" style="max-width: 160px;"></div>

  <div class="card shadow-sm">
    <div class="card-body p-4">
      <form method="post" action="" class="needs-validation" novalidate>
        <div class="row g-3">

          <div class="col-md-6">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
                   value="<?= e($old['username']) ?>" pattern="[A-Za-z0-9_]{4,20}" required>
            <div class="invalid-feedback"><?= e($errors['username'] ?? '4-20 letters, digits or underscore.') ?></div>
          </div>

          <div class="col-md-6">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                   value="<?= e($old['full_name']) ?>" required>
            <div class="invalid-feedback"><?= e($errors['full_name'] ?? 'Full name is required.') ?></div>
          </div>

          <div class="col-md-6">
            <label class="form-label">E-mail</label>
            <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                   value="<?= e($old['email']) ?>" required>
            <div class="invalid-feedback"><?= e($errors['email'] ?? 'Valid e-mail required.') ?></div>
          </div>

          <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                   value="<?= e($old['phone']) ?>" placeholder="012-3456789" required>
            <div class="invalid-feedback"><?= e($errors['phone'] ?? 'Valid phone required.') ?></div>
          </div>

          <div class="col-md-6">
            <label class="form-label">IC Number</label>
            <input type="text" name="ic_no" class="form-control <?= isset($errors['ic_no']) ? 'is-invalid' : '' ?>"
                   value="<?= e($old['ic_no']) ?>" placeholder="990101-14-5678" required>
            <div class="invalid-feedback"><?= e($errors['ic_no'] ?? 'Valid IC required.') ?></div>
          </div>

          <div class="col-md-6">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="dob" class="form-control" value="<?= e($old['dob']) ?>" max="<?= date('Y-m-d') ?>">
          </div>

          <div class="col-12">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2"><?= e($old['address']) ?></textarea>
          </div>

          <div class="col-12">
            <label class="form-label">Membership Plan</label>
            <select name="tier_id" class="form-select <?= isset($errors['tier_id']) ? 'is-invalid' : '' ?>" required>
              <option value="">— Choose a plan —</option>
              <?php foreach ($tiers as $tier): ?>
                <option value="<?= (int)$tier['id'] ?>" <?= $old['tier_id'] === (int)$tier['id'] ? 'selected' : '' ?>>
                  <?= e($tier['name']) ?> — <?= e(money((float)$tier['annual_fee'])) ?>/year
                </option>
              <?php endforeach; ?>
            </select>
            <div class="invalid-feedback"><?= e($errors['tier_id'] ?? 'Please choose a plan.') ?></div>
          </div>

          <div class="col-md-6">
            <label class="form-label">Password</label>
            <div class="input-group">
              <input type="password" name="password" id="password"
                     class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" required>
              <button class="btn btn-outline-secondary" type="button" data-toggle-password="password"><i class="bi bi-eye"></i></button>
              <div class="invalid-feedback"><?= e($errors['password'] ?? 'Min 8 chars, a letter and a digit.') ?></div>
            </div>
            <div class="password-strength mt-2" id="passwordStrength"></div>
          </div>

          <div class="col-md-6">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="confirm_password" id="confirm_password"
                   class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" required>
            <div class="invalid-feedback"><?= e($errors['confirm_password'] ?? 'Passwords must match.') ?></div>
          </div>

        </div>

        <button type="submit" class="btn btn-danger w-100 mt-4">
          <i class="bi bi-flag-fill"></i> Create Account
        </button>
        <p class="text-center small mt-3 mb-0">Already a member?
          <a href="<?= BASE_URL ?>/login.php">Log in here</a>.</p>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
