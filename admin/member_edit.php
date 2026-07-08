<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'member'");
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    flash_set('danger', 'Member not found.');
    redirect('/admin/members.php');
}

$tiers  = $pdo->query('SELECT * FROM membership_tiers ORDER BY annual_fee')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = clean_text($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = clean_text($_POST['phone'] ?? '');
    $tier_id   = (int)($_POST['tier_id'] ?? 0);
    $expiry    = trim($_POST['membership_expiry'] ?? '');
    $status    = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';

    if ($full_name === '')    { $errors['full_name'] = 'Full name is required.'; }
    if (!valid_email($email)) { $errors['email'] = 'Valid e-mail required.'; }
    if (!valid_phone($phone)) { $errors['phone'] = 'Valid phone required.'; }
    if ($expiry !== '' && !DateTime::createFromFormat('Y-m-d', $expiry)) {
        $errors['membership_expiry'] = 'Invalid date.';
    }

    if (!isset($errors['email'])) {
        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $chk->execute([$email, $id]);
        if ($chk->fetch()) { $errors['email'] = 'E-mail already used by another member.'; }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE users SET full_name = ?, email = ?, phone = ?, tier_id = ?, membership_expiry = ?, status = ? WHERE id = ?'
        );
        $stmt->execute([$full_name, $email, $phone, $tier_id ?: null, $expiry ?: null, $status, $id]);
        flash_set('success', 'Member updated successfully.');
        redirect('/admin/members.php');
    }
    $member = array_merge($member, compact('full_name', 'email', 'phone', 'tier_id', 'status') + ['membership_expiry' => $expiry]);
}

$page_title = 'Edit Member';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="vkc-form-card">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="fw-bold text-uppercase mb-0 h3">Edit Member</h1>
    <a href="<?= BASE_URL ?>/admin/members.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
  </div>

  <div class="card shadow-sm">
    <div class="card-body p-4">
      <form method="post" class="needs-validation" novalidate>
        <input type="hidden" name="id" value="<?= (int)$member['id'] ?>">

        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="full_name" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
                 value="<?= e($member['full_name']) ?>" required>
          <div class="invalid-feedback"><?= e($errors['full_name'] ?? 'Required.') ?></div>
        </div>

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">E-mail</label>
            <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                   value="<?= e($member['email']) ?>" required>
            <div class="invalid-feedback"><?= e($errors['email'] ?? 'Valid e-mail required.') ?></div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                   value="<?= e($member['phone']) ?>" required>
            <div class="invalid-feedback"><?= e($errors['phone'] ?? 'Valid phone required.') ?></div>
          </div>
        </div>

        <div class="row g-3 mt-0">
          <div class="col-md-4">
            <label class="form-label">Tier</label>
            <select name="tier_id" class="form-select">
              <option value="0">— None —</option>
              <?php foreach ($tiers as $t): ?>
                <option value="<?= (int)$t['id'] ?>" <?= (int)$member['tier_id'] === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Membership Expiry</label>
            <input type="date" name="membership_expiry" class="form-control" value="<?= e($member['membership_expiry']) ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="active"   <?= $member['status'] === 'active' ? 'selected' : '' ?>>Active</option>
              <option value="inactive" <?= $member['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
          </div>
        </div>

        <button type="submit" class="btn btn-danger w-100 mt-4"><i class="bi bi-save"></i> Update Member</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
