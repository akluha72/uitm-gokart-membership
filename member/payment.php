<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
if (is_admin()) {
    redirect('/admin/dashboard.php');
}

$user  = current_user();
$tiers = $pdo->query('SELECT * FROM membership_tiers ORDER BY annual_fee')->fetchAll();

$page_title = 'Pay Membership';
require_once __DIR__ . '/../includes/header.php';

// Pass tier prices to JavaScript so the amount updates live.
$tier_prices = [];
foreach ($tiers as $t) {
    $tier_prices[$t['id']] = (float)$t['annual_fee'];
}
?>

<div class="vkc-form-card" style="max-width: 620px;">
  <h1 class="fw-bold text-uppercase mb-1 text-center">Membership Payment</h1>
  <div class="vkc-checker mb-4 mx-auto" style="max-width: 160px;"></div>

  <div class="card shadow-sm">
    <div class="card-body p-4">
      <form method="post" action="<?= BASE_URL ?>/member/payment_process.php" class="needs-validation" id="paymentForm" novalidate>

        <!-- Plan selection -->
        <div class="mb-3">
          <label class="form-label fw-semibold">Membership Plan</label>
          <select name="tier_id" id="tierSelect" class="form-select" required>
            <?php foreach ($tiers as $t): ?>
              <option value="<?= (int)$t['id'] ?>" <?= (int)$t['id'] === (int)$user['tier_id'] ? 'selected' : '' ?>>
                <?= e($t['name']) ?> — <?= e(money((float)$t['annual_fee'])) ?>/year
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Amount summary -->
        <div class="alert alert-secondary d-flex justify-content-between align-items-center">
          <span>Amount due (1 year):</span>
          <span class="fs-4 fw-bold" id="amountDisplay"></span>
        </div>

        <!-- Payment method tabs -->
        <label class="form-label fw-semibold">Payment Method</label>
        <div class="btn-group w-100 mb-3" role="group">
          <input type="radio" class="btn-check" name="method" id="mFpx" value="fpx" checked>
          <label class="btn btn-outline-danger" for="mFpx"><i class="bi bi-bank me-1"></i>FPX Online Banking</label>
          <input type="radio" class="btn-check" name="method" id="mCard" value="card">
          <label class="btn btn-outline-danger" for="mCard"><i class="bi bi-credit-card me-1"></i>Credit / Debit Card</label>
        </div>

        <!-- FPX fields -->
        <div id="fpxFields">
          <div class="mb-3">
            <label class="form-label">Select Bank</label>
            <select name="bank" id="bankSelect" class="form-select">
              <option value="Maybank2u">Maybank2u</option>
              <option value="CIMB Clicks">CIMB Clicks</option>
              <option value="Public Bank">Public Bank (PBe)</option>
              <option value="RHB Now">RHB Now</option>
              <option value="Bank Islam">Bank Islam</option>
              <option value="Hong Leong Connect">Hong Leong Connect</option>
            </select>
          </div>
        </div>

        <!-- Card fields -->
        <div id="cardFields" class="d-none">
          <div class="mb-3">
            <label class="form-label">Card Number</label>
            <input type="text" name="card_number" id="cardNumber" class="form-control"
                   inputmode="numeric" maxlength="23" placeholder="4111 1111 1111 1111" autocomplete="off">
            <div class="invalid-feedback" id="cardNumberError">Please enter a valid card number.</div>
          </div>
          <div class="row g-3">
            <div class="col-6">
              <label class="form-label">Expiry (MM/YY)</label>
              <input type="text" name="card_expiry" id="cardExpiry" class="form-control"
                     maxlength="5" placeholder="12/28" autocomplete="off">
              <div class="invalid-feedback">Enter a valid future expiry date.</div>
            </div>
            <div class="col-6">
              <label class="form-label">CVV</label>
              <input type="text" name="card_cvv" id="cardCvv" class="form-control"
                     inputmode="numeric" maxlength="4" placeholder="123" autocomplete="off">
              <div class="invalid-feedback">3-4 digit security code.</div>
            </div>
          </div>
          <p class="small text-secondary mt-2 mb-0">
            <i class="bi bi-info-circle"></i> This is a simulated gateway for the project — do not enter a real card.
            Try test card <code>4111 1111 1111 1111</code>.
          </p>
        </div>

        <button type="submit" class="btn btn-danger w-100 mt-4" id="payBtn">
          <span class="btn-label"><i class="bi bi-lock-fill"></i> Pay <span id="btnAmount"></span></span>
          <span class="btn-spinner d-none"><span class="spinner-border spinner-border-sm me-1"></span>Processing…</span>
        </button>
      </form>
    </div>
  </div>
</div>

<script>
const TIER_PRICES = <?= json_encode($tier_prices) ?>;

document.addEventListener("DOMContentLoaded", () => {
  const tierSelect   = document.getElementById("tierSelect");
  const amountDisplay= document.getElementById("amountDisplay");
  const btnAmount    = document.getElementById("btnAmount");
  const fpxFields    = document.getElementById("fpxFields");
  const cardFields   = document.getElementById("cardFields");
  const cardNumber   = document.getElementById("cardNumber");
  const cardExpiry   = document.getElementById("cardExpiry");
  const cardCvv      = document.getElementById("cardCvv");
  const bankSelect   = document.getElementById("bankSelect");
  const form         = document.getElementById("paymentForm");
  const payBtn       = document.getElementById("payBtn");

  // Live amount update when the plan changes
  function updateAmount() {
    const price = TIER_PRICES[tierSelect.value] || 0;
    const text  = "RM " + price.toFixed(2);
    amountDisplay.textContent = text;
    btnAmount.textContent = text;
  }
  tierSelect.addEventListener("change", updateAmount);
  updateAmount();

  // Toggle FPX / card fields
  document.querySelectorAll('input[name="method"]').forEach((radio) => {
    radio.addEventListener("change", () => {
      const isCard = document.getElementById("mCard").checked;
      cardFields.classList.toggle("d-none", !isCard);
      fpxFields.classList.toggle("d-none", isCard);
      // toggle required attributes so validation matches the visible method
      [cardNumber, cardExpiry, cardCvv].forEach((f) => f.required = isCard);
      bankSelect.required = !isCard;
    });
  });
  bankSelect.required = true;

  // Auto-format card number in groups of 4
  cardNumber.addEventListener("input", () => {
    let digits = cardNumber.value.replace(/\D/g, "").slice(0, 19);
    cardNumber.value = digits.replace(/(.{4})/g, "$1 ").trim();
  });
  // Auto-format expiry MM/YY
  cardExpiry.addEventListener("input", () => {
    let d = cardExpiry.value.replace(/\D/g, "").slice(0, 4);
    cardExpiry.value = d.length >= 3 ? d.slice(0, 2) + "/" + d.slice(2) : d;
  });
  cardCvv.addEventListener("input", () => {
    cardCvv.value = cardCvv.value.replace(/\D/g, "").slice(0, 4);
  });

  // Validate card details (Luhn + expiry) only when card method is active
  function validateCard() {
    const isCard = document.getElementById("mCard").checked;
    if (!isCard) return true;
    let ok = true;

    if (!luhnValid(cardNumber.value)) {
      cardNumber.setCustomValidity("invalid");
      document.getElementById("cardNumberError").textContent = "Invalid card number (failed Luhn check).";
      ok = false;
    } else {
      cardNumber.setCustomValidity("");
    }

    const m = cardExpiry.value.match(/^(\d{2})\/(\d{2})$/);
    if (!m || +m[1] < 1 || +m[1] > 12) {
      cardExpiry.setCustomValidity("invalid");
      ok = false;
    } else {
      const exp = new Date(2000 + +m[2], +m[1], 0, 23, 59, 59);
      cardExpiry.setCustomValidity(exp < new Date() ? "invalid" : "");
      if (exp < new Date()) ok = false;
    }

    cardCvv.setCustomValidity(/^\d{3,4}$/.test(cardCvv.value) ? "" : "invalid");
    if (!/^\d{3,4}$/.test(cardCvv.value)) ok = false;
    return ok;
  }
  [cardNumber, cardExpiry, cardCvv].forEach((f) =>
    f.addEventListener("input", validateCard));

  // On submit: validate, then show a realistic "processing" spinner before posting
  form.addEventListener("submit", (event) => {
    validateCard();
    if (!form.checkValidity()) {
      event.preventDefault();
      event.stopPropagation();
      form.classList.add("was-validated");
      return;
    }
    if (!payBtn.dataset.processing) {
      event.preventDefault();
      payBtn.dataset.processing = "1";
      payBtn.disabled = true;
      payBtn.querySelector(".btn-label").classList.add("d-none");
      payBtn.querySelector(".btn-spinner").classList.remove("d-none");
      setTimeout(() => form.submit(), 1600); // simulate gateway round-trip
    }
  }, true);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
