<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
if (is_admin()) {
    redirect('/admin/bookings.php');
}

$user  = current_user();
$slots = ['10:00 - 11:00', '11:00 - 12:00', '12:00 - 13:00', '14:00 - 15:00',
          '15:00 - 16:00', '16:00 - 17:00', '19:00 - 20:00', '20:00 - 21:00'];

// ---- Handle create / cancel --------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'book') {
        $date = trim($_POST['booking_date'] ?? '');
        $slot = $_POST['time_slot'] ?? '';
        $kart = in_array($_POST['kart_type'] ?? '', ['standard', 'junior', 'pro'], true) ? $_POST['kart_type'] : 'standard';
        $d    = DateTime::createFromFormat('Y-m-d', $date);

        if (!$d || $d->format('Y-m-d') !== $date || $date < date('Y-m-d')) {
            flash_set('danger', 'Please choose a valid future date.');
        } elseif (!in_array($slot, $slots, true)) {
            flash_set('danger', 'Please choose a valid time slot.');
        } else {
            // Ensure the slot is still free (server-side race check).
            $chk = $pdo->prepare("SELECT id FROM bookings WHERE booking_date = ? AND time_slot = ? AND status = 'booked'");
            $chk->execute([$date, $slot]);
            if ($chk->fetch()) {
                flash_set('warning', 'Sorry, that slot was just taken. Please pick another.');
            } else {
                $ins = $pdo->prepare(
                    "INSERT INTO bookings (user_id, booking_date, time_slot, kart_type, status) VALUES (?, ?, ?, ?, 'booked')"
                );
                $ins->execute([$user['id'], $date, $slot, $kart]);
                flash_set('success', 'Track session booked for ' . $d->format('d M Y') . ' at ' . $slot . '.');
            }
        }
    } elseif ($action === 'cancel') {
        $bid = (int)($_POST['booking_id'] ?? 0);
        $upd = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'booked'");
        $upd->execute([$bid, $user['id']]);
        flash_set('success', 'Booking cancelled.');
    }
    redirect('/member/bookings.php');
}

// Upcoming + past bookings
$stmt = $pdo->prepare(
    "SELECT * FROM bookings WHERE user_id = ? ORDER BY booking_date DESC, time_slot DESC LIMIT 30"
);
$stmt->execute([$user['id']]);
$myBookings = $stmt->fetchAll();

$page_title = 'Track Bookings';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="fw-bold text-uppercase mb-1">Track Bookings</h1>
<div class="vkc-checker mb-4" style="max-width: 220px;"></div>

<div class="row g-4">
  <!-- Booking form -->
  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header fw-bold"><i class="bi bi-calendar-plus me-1"></i>Book a Session</div>
      <div class="card-body">
        <form method="post" class="needs-validation" novalidate>
          <input type="hidden" name="action" value="book">

          <div class="mb-3">
            <label class="form-label">Date</label>
            <input type="date" name="booking_date" id="bookingDate" class="form-control"
                   min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
            <div class="invalid-feedback">Choose a date within the next 30 days.</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Time Slot</label>
            <select name="time_slot" id="timeSlot" class="form-select" required disabled>
              <option value="">Select a date first…</option>
            </select>
            <div class="form-text" id="slotHelp">Available slots load once you pick a date.</div>
            <div class="invalid-feedback">Choose an available time slot.</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Kart Type</label>
            <select name="kart_type" class="form-select">
              <option value="standard">Standard (adult)</option>
              <option value="junior">Junior</option>
              <option value="pro">Pro (100 km/h)</option>
            </select>
          </div>

          <button type="submit" class="btn btn-danger w-100"><i class="bi bi-flag"></i> Confirm Booking</button>
        </form>
      </div>
    </div>
  </div>

  <!-- My bookings -->
  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-header fw-bold"><i class="bi bi-list-check me-1"></i>My Bookings</div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0 align-middle">
          <thead><tr><th>Date</th><th>Time</th><th>Kart</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php if (!$myBookings): ?>
              <tr><td colspan="5" class="text-center text-secondary py-4">No bookings yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($myBookings as $b):
              $past = $b['booking_date'] < date('Y-m-d'); ?>
              <tr>
                <td><?= e((new DateTime($b['booking_date']))->format('d M Y')) ?></td>
                <td><?= e($b['time_slot']) ?></td>
                <td class="text-capitalize"><?= e($b['kart_type']) ?></td>
                <td>
                  <span class="badge bg-<?= $b['status'] === 'booked' ? 'primary' : ($b['status'] === 'completed' ? 'success' : 'secondary') ?>">
                    <?= e($b['status']) ?>
                  </span>
                </td>
                <td class="text-end">
                  <?php if ($b['status'] === 'booked' && !$past): ?>
                    <form method="post" class="d-inline">
                      <input type="hidden" name="action" value="cancel">
                      <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger" data-confirm="Cancel this booking?">Cancel</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
// All possible slots (kept in sync with PHP $slots).
const ALL_SLOTS = <?= json_encode($slots) ?>;

document.addEventListener("DOMContentLoaded", () => {
  const dateInput = document.getElementById("bookingDate");
  const slotSelect = document.getElementById("timeSlot");
  const slotHelp = document.getElementById("slotHelp");

  dateInput.addEventListener("change", async () => {
    const date = dateInput.value;
    if (!date) return;
    slotSelect.disabled = true;
    slotHelp.textContent = "Checking availability…";

    try {
      // AJAX: ask the server which slots are already taken on this date.
      const res = await fetch(`<?= BASE_URL ?>/member/booking_slots.php?date=${encodeURIComponent(date)}`);
      const data = await res.json();
      const taken = data.taken || [];

      slotSelect.innerHTML = '<option value="">— Select a slot —</option>';
      ALL_SLOTS.forEach((slot) => {
        const opt = document.createElement("option");
        opt.value = slot;
        const isTaken = taken.includes(slot);
        opt.textContent = isTaken ? `${slot} (fully booked)` : slot;
        opt.disabled = isTaken;
        slotSelect.appendChild(opt);
      });
      slotSelect.disabled = false;
      const freeCount = ALL_SLOTS.length - taken.length;
      slotHelp.textContent = `${freeCount} of ${ALL_SLOTS.length} slots available on this date.`;
    } catch (e) {
      slotHelp.textContent = "Could not load slots. Please try again.";
    }
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
