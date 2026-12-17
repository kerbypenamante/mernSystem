// Mobile sidebar toggle
document
  .getElementById("sidebarToggle")
  ?.addEventListener("click", () =>
    document.getElementById("sidebar").classList.toggle("open"),
  );

// Confirmation dialog: any form with data-confirm="message" asks first
(function () {
  const modalEl = document.getElementById("confirmModal");
  if (!modalEl) return;
  const modal = new bootstrap.Modal(modalEl);
  let pending = null;
  document.addEventListener("submit", function (ev) {
    const form = ev.target;
    if (form.dataset.confirm && !form.dataset.confirmed) {
      ev.preventDefault();
      pending = form;
      document.getElementById("confirmText").textContent = form.dataset.confirm;
      modal.show();
    }
  });
  document.getElementById("confirmOk").addEventListener("click", function () {
    if (pending) {
      pending.dataset.confirmed = "1";
      modal.hide();
      pending.submit();
    }
  });
})();

// Print buttons
document
  .querySelectorAll("[data-print]")
  .forEach((b) => b.addEventListener("click", () => window.print()));

// Live password rule hints on forms with #pw
const pw = document.getElementById("pw"),
  hint = document.getElementById("pwHint");
if (pw && hint) {
  pw.addEventListener("input", () => {
    const v = pw.value,
      ok =
        Array.from(v).length >= 12 &&
        /[A-Z]/.test(v) &&
        /[a-z]/.test(v) &&
        /\d/.test(v) &&
        /[^\p{L}\p{N}\s]/u.test(v);
    hint.textContent = ok
      ? "Password meets the requirements."
      : "Use 12+ characters with upper case, lower case, a number, and a special character.";
    hint.className = "form-text " + (ok ? "text-success" : "text-muted");
  });
}
