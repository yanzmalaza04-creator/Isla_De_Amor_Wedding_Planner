(() => {
  "use strict";
  const printBtn = document.getElementById("reportsPrintBtn");
  if (printBtn) printBtn.addEventListener("click", () => window.print());

  const periodSelect = document.getElementById("reportPeriod");
  if (periodSelect) {
    const updatePeriodFields = () => {
      document.querySelectorAll("[data-period-field]").forEach((field) => {
        field.hidden = field.dataset.periodField !== periodSelect.value;
      });
    };
    periodSelect.addEventListener("change", updatePeriodFields);
    updatePeriodFields();
  }

  const bars = document.querySelectorAll(
    ".month-bar-fill, .service-rank-fill, .status-mix-fill",
  );
  bars.forEach((bar) => {
    const h = bar.style.height;
    const w = bar.style.width;
    if (h) { bar.style.height = "0"; requestAnimationFrame(() => { bar.style.height = h; }); }
    if (w) { bar.style.width = "0"; requestAnimationFrame(() => { bar.style.width = w; }); }
  });
})();
