<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// Mark a booking completed / cancelled
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bid    = (int)($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'complete') {
        $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE id = ?")->execute([$bid]);
        flash_set('success', 'Booking marked completed.');
    } elseif ($action === 'cancel') {
        $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$bid]);
        flash_set('success', 'Booking cancelled.');
    }
    redirect('/admin/bookings.php?' . http_build_query($_GET));
}

$filter = $_GET['date'] ?? date('Y-m-d');
$d = DateTime::createFromFormat('Y-m-d', $filter);
if (!$d || $d->format('Y-m-d') !== $filter) {
    $filter = date('Y-m-d');
}

$stmt = $pdo->prepare(
    "SELECT b.*, u.full_name, u.username
       FROM bookings b JOIN users u ON u.id = b.user_id
      WHERE b.booking_date = ?
      ORDER BY b.time_slot"
);
$stmt->execute([$filter]);
$bookings = $stmt->fetchAll();

$page_title = 'Manage Bookings';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="fw-bold text-uppercase mb-1">Manage Bookings</h1>
<div class="vkc-checker mb-4" style="max-width: 220px;"></div>

<form method="get" class="row g-2 mb-3">
  <div class="col-auto">
    <label class="col-form-label">Show bookings for date:</label>
  </div>
  <div class="col-auto">
    <input type="date" name="date" class="form-control" value="<?= e($filter) ?>" onchange="this.form.submit()">
  </div>
</form>

<div class="table-responsive">
  <table class="table table-striped align-middle">
    <thead class="table-dark">
      <tr><th>Time Slot</th><th>Member</th><th>Kart</th><th>Status</th><th class="text-end">Actions</th></tr>
    </thead>
    <tbody>
      <?php if (!$bookings): ?>
        <tr><td colspan="5" class="text-center text-secondary py-4">No bookings on <?= e((new DateTime($filter))->format('d M Y')) ?>.</td></tr>
      <?php endif; ?>
      <?php foreach ($bookings as $b): ?>
        <tr>
          <td><?= e($b['time_slot']) ?></td>
          <td><?= e($b['full_name']) ?> <span class="text-secondary small">(<?= e($b['username']) ?>)</span></td>
          <td class="text-capitalize"><?= e($b['kart_type']) ?></td>
          <td><span class="badge bg-<?= $b['status'] === 'booked' ? 'primary' : ($b['status'] === 'completed' ? 'success' : 'secondary') ?>"><?= e($b['status']) ?></span></td>
          <td class="text-end">
            <?php if ($b['status'] === 'booked'): ?>
              <form method="post" class="d-inline">
                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                <button name="action" value="complete" class="btn btn-sm btn-outline-success">Complete</button>
                <button name="action" value="cancel" class="btn btn-sm btn-outline-danger" data-confirm="Cancel this booking?">Cancel</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
