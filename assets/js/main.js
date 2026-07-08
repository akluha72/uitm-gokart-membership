/* =====================================================================
   Velocity Karting Club - shared client-side JavaScript
   Covers: theme cookie toggle, flash auto-dismiss, back-to-top,
           live form validation, password strength/toggle,
           client-side table filter, sortable tables, confirm dialogs.
   Page-specific scripts (payment gateway, AJAX booking, charts) live
   inline on their pages.
   ===================================================================== */

"use strict";

/* ---------- Cookie helpers (client-side cookie persistence) ---------- */
function setCookie(name, value, days) {
  const expires = new Date(Date.now() + days * 864e5).toUTCString();
  document.cookie = `${name}=${encodeURIComponent(value)}; expires=${expires}; path=/; SameSite=Lax`;
}

function getCookie(name) {
  const match = document.cookie.match(new RegExp("(?:^|; )" + name + "=([^;]*)"));
  return match ? decodeURIComponent(match[1]) : null;
}

/* ---------- Dark / light theme toggle (stored in cookie) ---------- */
document.addEventListener("DOMContentLoaded", () => {
  const toggle = document.getElementById("themeToggle");
  if (toggle) {
    toggle.addEventListener("click", () => {
      const html = document.documentElement;
      const next = html.getAttribute("data-bs-theme") === "dark" ? "light" : "dark";
      html.setAttribute("data-bs-theme", next);
      setCookie("vkc_theme", next, 365);
      toggle.querySelector("i").className = next === "dark" ? "bi bi-sun" : "bi bi-moon-stars";
    });
  }

  /* ---------- Auto-dismiss flash alerts after 5 seconds ---------- */
  document.querySelectorAll(".alert.auto-dismiss").forEach((alert) => {
    setTimeout(() => bootstrap.Alert.getOrCreateInstance(alert).close(), 5000);
  });

  /* ---------- Back to top button ---------- */
  const topBtn = document.getElementById("backToTop");
  if (topBtn) {
    window.addEventListener("scroll", () => {
      topBtn.style.display = window.scrollY > 400 ? "block" : "none";
    });
    topBtn.addEventListener("click", () => window.scrollTo({ top: 0, behavior: "smooth" }));
  }

  /* ---------- Live Bootstrap validation on any form.needs-validation ---------- */
  document.querySelectorAll("form.needs-validation").forEach((form) => {
    form.addEventListener("submit", (event) => {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add("was-validated");
    });
    // validate fields as the user types (after first blur)
    form.querySelectorAll("input, select, textarea").forEach((field) => {
      field.addEventListener("blur", () => field.classList.add("touched"), { once: true });
      field.addEventListener("input", () => {
        if (field.classList.contains("touched")) {
          field.classList.toggle("is-invalid", !field.checkValidity());
          field.classList.toggle("is-valid", field.checkValidity());
        }
      });
    });
  });

  /* ---------- Confirm-password matching (register / profile) ---------- */
  const password = document.getElementById("password");
  const confirm = document.getElementById("confirm_password");
  if (password && confirm) {
    const checkMatch = () => {
      confirm.setCustomValidity(confirm.value && confirm.value !== password.value ? "Passwords do not match" : "");
    };
    password.addEventListener("input", checkMatch);
    confirm.addEventListener("input", checkMatch);
  }

  /* ---------- Password strength meter ---------- */
  const strengthBar = document.getElementById("passwordStrength");
  if (password && strengthBar) {
    password.addEventListener("input", () => {
      const v = password.value;
      let score = 0;
      if (v.length >= 8) score++;
      if (/[A-Z]/.test(v)) score++;
      if (/[0-9]/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      const levels = [
        { w: "10%", c: "#dc3545" }, { w: "35%", c: "#dc3545" },
        { w: "60%", c: "#ffc107" }, { w: "80%", c: "#0dcaf0" }, { w: "100%", c: "#198754" },
      ];
      strengthBar.style.width = levels[score].w;
      strengthBar.style.backgroundColor = levels[score].c;
    });
  }

  /* ---------- Show / hide password toggles ---------- */
  document.querySelectorAll("[data-toggle-password]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const input = document.getElementById(btn.dataset.togglePassword);
      if (!input) return;
      input.type = input.type === "password" ? "text" : "password";
      btn.querySelector("i").className = input.type === "password" ? "bi bi-eye" : "bi bi-eye-slash";
    });
  });

  /* ---------- Instant client-side table filter ---------- */
  document.querySelectorAll("[data-table-filter]").forEach((input) => {
    const table = document.getElementById(input.dataset.tableFilter);
    if (!table) return;
    input.addEventListener("input", () => {
      const term = input.value.toLowerCase();
      table.querySelectorAll("tbody tr").forEach((row) => {
        row.style.display = row.textContent.toLowerCase().includes(term) ? "" : "none";
      });
    });
  });

  /* ---------- Sortable table columns (click header) ---------- */
  document.querySelectorAll("th.sortable").forEach((th) => {
    th.addEventListener("click", () => {
      const table = th.closest("table");
      const tbody = table.querySelector("tbody");
      const index = Array.from(th.parentNode.children).indexOf(th);
      const asc = th.dataset.sorted !== "asc";
      const rows = Array.from(tbody.querySelectorAll("tr"));
      rows.sort((a, b) => {
        const av = a.children[index].dataset.sort ?? a.children[index].textContent.trim();
        const bv = b.children[index].dataset.sort ?? b.children[index].textContent.trim();
        const an = parseFloat(av), bn = parseFloat(bv);
        const cmp = !isNaN(an) && !isNaN(bn) ? an - bn : av.localeCompare(bv);
        return asc ? cmp : -cmp;
      });
      rows.forEach((r) => tbody.appendChild(r));
      table.querySelectorAll("th.sortable").forEach((h) => delete h.dataset.sorted);
      th.dataset.sorted = asc ? "asc" : "desc";
    });
  });

  /* ---------- Confirmation dialogs on destructive actions ---------- */
  document.querySelectorAll("[data-confirm]").forEach((el) => {
    el.addEventListener("click", (event) => {
      if (!window.confirm(el.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });
});

/* ---------- Shared formatting helpers used by page scripts ---------- */
function formatLapTime(ms) {
  const minutes = Math.floor(ms / 60000);
  const seconds = Math.floor((ms % 60000) / 1000);
  const millis = ms % 1000;
  return `${minutes}:${String(seconds).padStart(2, "0")}.${String(millis).padStart(3, "0")}`;
}

/* Luhn algorithm - used by the payment page to validate card numbers */
function luhnValid(cardNumber) {
  const digits = cardNumber.replace(/\D/g, "");
  if (digits.length < 13 || digits.length > 19) return false;
  let sum = 0;
  let double = false;
  for (let i = digits.length - 1; i >= 0; i--) {
    let d = parseInt(digits[i], 10);
    if (double) {
      d *= 2;
      if (d > 9) d -= 9;
    }
    sum += d;
    double = !double;
  }
  return sum % 10 === 0;
}
