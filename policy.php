<?php
$page_title = 'Web Site Policy';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="fw-bold text-uppercase mb-1">Web Site Policy</h1>
<div class="vkc-checker mb-4" style="max-width: 220px;"></div>

<div class="accordion" id="policyAccordion">

  <div class="accordion-item">
    <h2 class="accordion-header">
      <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#p1">
        1. Privacy Policy
      </button>
    </h2>
    <div id="p1" class="accordion-collapse collapse show" data-bs-parent="#policyAccordion">
      <div class="accordion-body small">
        <p>Velocity Karting Club collects personal information (name, IC number, e-mail,
        phone number, and address) solely for membership registration, fee management,
        and track session booking. Your information is stored securely in our database
        and is never sold or shared with third parties.</p>
        <p>In compliance with the Personal Data Protection Act 2010 (PDPA), members may
        view and update their personal data at any time through the My Profile page, and
        may request account deactivation by contacting the Membership Officer.</p>
      </div>
    </div>
  </div>

  <div class="accordion-item">
    <h2 class="accordion-header">
      <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#p2">
        2. Cookie &amp; Session Policy
      </button>
    </h2>
    <div id="p2" class="accordion-collapse collapse" data-bs-parent="#policyAccordion">
      <div class="accordion-body small">
        <p>This site uses cookies and sessions to operate:</p>
        <ul>
          <li><strong>Session cookie</strong> — keeps you logged in while you browse.</li>
          <li><strong>Remember-me cookie</strong> — optional; logs you in automatically for 30 days.</li>
          <li><strong>Theme cookie</strong> — remembers your dark/light display preference.</li>
          <li><strong>Last-visit cookie</strong> — records your previous visit time.</li>
        </ul>
        <p class="mb-0">By using this site you consent to these cookies. You may clear them
        at any time in your browser settings.</p>
      </div>
    </div>
  </div>

  <div class="accordion-item">
    <h2 class="accordion-header">
      <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#p3">
        3. Payment &amp; Refund Policy
      </button>
    </h2>
    <div id="p3" class="accordion-collapse collapse" data-bs-parent="#policyAccordion">
      <div class="accordion-body small">
        <p>Membership fees are payable annually through our online payment page (FPX or
        credit/debit card). A receipt is issued for every successful payment and can be
        reprinted from your dashboard.</p>
        <p class="mb-0">Membership fees are non-refundable once the membership period has begun,
        except where required by law. Failed or pending payments do not activate membership benefits.</p>
      </div>
    </div>
  </div>

  <div class="accordion-item">
    <h2 class="accordion-header">
      <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#p4">
        4. Track Rules &amp; Booking Policy
      </button>
    </h2>
    <div id="p4" class="accordion-collapse collapse" data-bs-parent="#policyAccordion">
      <div class="accordion-body small">
        <ul class="mb-0">
          <li>Bookings may be made up to 30 days in advance and cancelled up to 24 hours before the session.</li>
          <li>Helmets and suits must be worn at all times on track (free rental for members).</li>
          <li>Drivers must attend the safety briefing before their first session of the day.</li>
          <li>Marshals' instructions and flag signals must be obeyed at all times.</li>
          <li>Dangerous driving results in an immediate black flag and possible membership suspension.</li>
        </ul>
      </div>
    </div>
  </div>

  <div class="accordion-item">
    <h2 class="accordion-header">
      <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#p5">
        5. Terms of Use
      </button>
    </h2>
    <div id="p5" class="accordion-collapse collapse" data-bs-parent="#policyAccordion">
      <div class="accordion-body small">
        <p class="mb-0">Accounts are personal and must not be shared. Members are responsible
        for keeping their password confidential. The club reserves the right to suspend
        accounts involved in fraudulent payment, abusive behaviour, or misuse of the
        booking system. Content on this site may not be reproduced without permission.</p>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
