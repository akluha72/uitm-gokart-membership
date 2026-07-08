<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$id   = (int)($_GET['id'] ?? 0);
$user = current_user();

// Fetch the payment. Members may only view their own; admins may view any.
$sql = 'SELECT p.*, t.name AS tier_name, u.full_name, u.email, u.username, u.id AS uid
          FROM payments p
          JOIN membership_tiers t ON t.id = p.tier_id
          JOIN users u ON u.id = p.user_id
         WHERE p.id = ?';
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment || (!is_admin() && (int)$payment['uid'] !== (int)$user['id'])) {
    flash_set('danger', 'Receipt not found.');
    redirect('/member/dashboard.php');
}

$page_title = 'Payment Receipt';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mx-auto" style="max-width: 640px;">
  <div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="<?= BASE_URL ?>/<?= is_admin() ? 'admin/payments.php' : 'member/dashboard.php' ?>" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-arrow-left"></i> Back
    </a>
    <button onclick="window.print()" class="btn btn-danger btn-sm"><i class="bi bi-printer"></i> Print Receipt</button>
  </div>

  <div class="card shadow-sm">
    <div class="card-body p-4">
      <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
        <div>
          <h4 class="fw-bold mb-0"><i class="bi bi-flag-fill text-danger"></i> Velocity Karting Club</h4>
          <small class="text-secondary">Lot 88, Jalan Litar, 40450 Shah Alam, Selangor</small>
        </div>
        <div class="text-end">
          <span class="badge bg-<?= $payment['status'] === 'paid' ? 'success' : ($payment['status'] === 'pending' ? 'warning' : 'danger') ?> fs-6 text-uppercase">
            <?= e($payment['status']) ?>
          </span>
        </div>
      </div>

      <h5 class="fw-bold mb-3">Official Payment Receipt</h5>

      <div class="row mb-2"><div class="col-5 text-secondary">Reference No.</div><div class="col-7 fw-semibold"><?= e($payment['reference_no']) ?></div></div>
      <div class="row mb-2"><div class="col-5 text-secondary">Date</div><div class="col-7"><?= e((new DateTime($payment['paid_at']))->format('d M Y, h:i A')) ?></div></div>
      <div class="row mb-2"><div class="col-5 text-secondary">Member</div><div class="col-7"><?= e($payment['full_name']) ?> (<?= e($payment['username']) ?>)</div></div>
      <div class="row mb-2"><div class="col-5 text-secondary">E-mail</div><div class="col-7"><?= e($payment['email']) ?></div></div>
      <div class="row mb-2"><div class="col-5 text-secondary">Payment Method</div><div class="col-7 text-uppercase"><?= e($payment['method']) ?></div></div>

      <table class="table mt-3">
        <thead><tr><th>Description</th><th class="text-end">Amount</th></tr></thead>
        <tbody>
          <tr>
            <td><?= e($payment['tier_name']) ?> Membership — 1 Year</td>
            <td class="text-end"><?= e(money((float)$payment['amount'])) ?></td>
          </tr>
        </tbody>
        <tfoot>
          <tr class="fw-bold border-top">
            <td class="text-end">Total Paid</td>
            <td class="text-end"><?= e(money((float)$payment['amount'])) ?></td>
          </tr>
        </tfoot>
      </table>

      <p class="text-center text-secondary small mt-4 mb-0">
        Thank you for your payment. This is a computer-generated receipt.
      </p>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
