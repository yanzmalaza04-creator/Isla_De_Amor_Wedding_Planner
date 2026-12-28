/* Shared admin page logic for Bookings. */
$(function () {
  function profile() {
    try {
      return JSON.parse(localStorage.getItem("adminProfile") || "{}");
    } catch (e) {
      return {};
    }
  }
  function paintProfile() {
    const p = profile(),
      name = p.name || localStorage.getItem("adminName") || "Administrator",
      email =
        p.email ||
        localStorage.getItem("adminEmail") ||
        "admin@isla-de-amor.com",
      initial = (name.match(/[A-Za-z0-9]/) || ["A"])[0].toUpperCase();
    $(".admin-profile-name").text(name);
    $(".admin-profile-email").text(email);
    $(".admin-avatar").text(initial);
  }
  paintProfile();
  $(window).on("admin:profilechange storage", function (e) {
    if (
      e.type === "admin:profilechange" ||
      ["adminProfile", "adminName", "adminEmail"].includes(e.originalEvent?.key)
    )
      paintProfile();
  });
  function refreshBadge() {
    let msgs = [];
    try {
      msgs = JSON.parse(localStorage.getItem("isla_messages") || "[]");
    } catch (e) {}
    const n = msgs.filter(
      (m) => m.from === "user" && m.unread && !m.archived,
    ).length;
    $(".message-badge")
      .text(n > 99 ? "99+" : String(n))
      .toggle(n > 0);
  }
  refreshBadge();
  $(window).on("storage", refreshBadge);
});

$(function () {
  /* DATABASE: bookings come from MySQL via api/admin_bookings.php.
    localStorage used to be the only store, so a booking a customer
    actually placed never reached this page. `bookingCache` is just the
    last server response held in memory for filtering and rendering. */
  let bookingCache = [],
    bookingCsrf = "";
  const read = () => (Array.isArray(bookingCache) ? bookingCache : []);
  const save = () => {};
  const money = (x) =>
    "₱" +
    Number(String(x || 0).replace(/[^0-9.]/g, "") || 0).toLocaleString(
      "en-PH",
      { minimumFractionDigits: 2 },
    );
  const escapeHtml = (value) =>
    String(value ?? "").replace(/[&<>"']/g, (character) => ({
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#39;",
    })[character]);
  function bookingImageUrl(value) {
    const path = String(value || "").trim();
    if (!path) return "";
    try {
      const projectBase = new URL("../../", window.location.href);
      const isAbsoluteUrl = /^[a-z][a-z0-9+.-]*:/i.test(path) || path.startsWith("//");
      const image = isAbsoluteUrl
        ? new URL(path, window.location.href)
        : path.startsWith(projectBase.pathname)
          ? new URL(path, window.location.origin)
          : new URL(path.replace(/^\/+/, ""), projectBase);
      return image.origin === window.location.origin ? image.href : "";
    } catch (error) {
      return "";
    }
  }
  function makeBookingImagePreviewable($image, label) {
    const description = String(label || "booking photo");
    $image
      .addClass("booking-image-preview-trigger")
      .attr({
        tabindex: "0",
        role: "button",
        title: "Double-click to view full-size",
        "aria-label": `Double-click or press Enter to view full-size: ${description}`,
      });
    return $image;
  }
  const imagePreview = document.createElement("div");
  imagePreview.className = "booking-image-preview";
  imagePreview.hidden = true;
  imagePreview.setAttribute("aria-hidden", "true");
  imagePreview.innerHTML =
    '<div class="booking-image-preview-backdrop"></div><section class="booking-image-preview-dialog" role="dialog" aria-modal="true" aria-label="Booking photo preview"><button type="button" class="booking-image-preview-close" aria-label="Close photo preview"><span aria-hidden="true">&times;</span></button><img class="booking-image-preview-full" alt=""><p class="booking-image-preview-caption"></p></section>';
  document.body.appendChild(imagePreview);
  const previewImage = imagePreview.querySelector(".booking-image-preview-full");
  const previewCaption = imagePreview.querySelector(".booking-image-preview-caption");
  const previewCloseButton = imagePreview.querySelector(".booking-image-preview-close");
  let previewReturnFocus = null;
  let previewCloseTimer = 0;
  function closeBookingImagePreview() {
    if (imagePreview.hidden) return;
    imagePreview.classList.remove("is-open");
    imagePreview.setAttribute("aria-hidden", "true");
    document.body.classList.remove("booking-image-preview-open");
    window.clearTimeout(previewCloseTimer);
    previewCloseTimer = window.setTimeout(() => {
      imagePreview.hidden = true;
      if (previewReturnFocus?.isConnected) previewReturnFocus.focus();
      previewReturnFocus = null;
    }, 180);
  }
  function openBookingImagePreview(image) {
    const source = image.currentSrc || image.src;
    if (!source) return;
    window.clearTimeout(previewCloseTimer);
    previewReturnFocus = image;
    previewImage.src = source;
    previewImage.alt = image.alt || "Booking photo";
    previewCaption.textContent = image.alt || "Booking photo";
    imagePreview.hidden = false;
    imagePreview.setAttribute("aria-hidden", "false");
    document.body.classList.add("booking-image-preview-open");
    window.requestAnimationFrame(() => imagePreview.classList.add("is-open"));
    previewCloseButton.focus();
  }
  imagePreview.addEventListener("click", (event) => {
    if (!(event.target instanceof Element)) return;
    if (
      event.target === imagePreview ||
      event.target.classList.contains("booking-image-preview-backdrop") ||
      event.target.closest(".booking-image-preview-close")
    ) {
      closeBookingImagePreview();
    }
  });
  document.addEventListener("keydown", (event) => {
    if (!imagePreview.hidden && event.key === "Escape") {
      closeBookingImagePreview();
      return;
    }
    if (
      (event.key === "Enter" || event.key === " ") &&
      event.target instanceof Element
    ) {
      const image = event.target.closest(
        ".booking-details-grid .booking-image-preview-trigger",
      );
      if (image) {
        event.preventDefault();
        openBookingImagePreview(image);
      }
    }
  });
  document.addEventListener("dblclick", (event) => {
    if (!(event.target instanceof Element)) return;
    const image = event.target.closest(
      ".booking-details-grid .booking-image-preview-trigger",
    );
    if (!image) return;
    event.preventDefault();
    openBookingImagePreview(image);
  });
  function printBooking(id) {
    const booking = read().find((item) => String(item.id ?? item.bookingId) === String(id));
    if (!booking) {
      window.IslaUI.notice("This booking could not be found.");
      return;
    }
    const details = booking.bookingDetails || {};
    const fitLabel = (fit) => {
      if (!fit || typeof fit !== "object") return "Not provided";
      return [
        fit.size ? (fit.size === "custom" ? "Custom / not sure" : `Size ${fit.size}`) : "",
        fit.heightCm ? `${fit.heightCm} cm` : "",
        fit.weightKg ? `${fit.weightKg} kg` : "",
      ].filter(Boolean).join(" · ") || "Not provided";
    };
    const rows = [
      ["Client", booking.clientName || booking.email],
      ["Email", booking.email],
      ["Phone", booking.phone],
      ["Package", booking.package],
      ["Wedding date", booking.weddingDate],
      ["Guests", booking.guests],
      ["Venue", booking.venue],
      ["Preferred location", booking.location || booking.bookingDetails?.weddingDetails?.location],
      ["Gown", booking.gown],
      ["Gown size / measurements", fitLabel(details.weddingGownFit)],
      ["Suit", booking.suit],
      ["Suit size / measurements", fitLabel(details.groomSuitFit)],
      ["Love story", booking.loveStory || details.loveStory],
      ["Food packages", (booking.foodPackages || []).join(", ")],
      ["Other services", (booking.otherServices || []).join(", ")],
      ["Package freebies", (booking.packageFreebies || []).join(", ")],
      ["Exclusive freebies", (booking.exclusiveFreebies || []).join(", ")],
      ["Payment method", booking.paymentMethod],
      ["Payment status", booking.paymentStatus],
      ["Total", money(booking.total)],
      ["Booking status", booking.status],
    ].filter(([, value]) => value !== undefined && value !== null && value !== "");
    const items = [
      ...(Array.isArray(details.selectedServices) ? details.selectedServices : []),
      ...(Array.isArray(booking.items) ? booking.items : []),
    ];
    const selectedItems = [];
    const selectedItemsByKey = new Map();
    items.forEach((item) => {
      const key = `${String(item.category || "").toLowerCase()}|${String(item.name || "").toLowerCase()}`;
      const existing = selectedItemsByKey.get(key);
      if (!existing) {
        const copy = { ...item };
        selectedItemsByKey.set(key, copy);
        selectedItems.push(copy);
      } else {
        if (!existing.image && item.image) existing.image = item.image;
        if (!existing.image_path && item.image_path) existing.image_path = item.image_path;
      }
    });
    const itemForCategory = (category) =>
      selectedItems.find((item) => String(item.category || "").toLowerCase() === category);
    const packageItem = itemForCategory("packages");
    const gownItem = itemForCategory("gowns");
    const suitItem = itemForCategory("suits");
    const packageFreebiePhotos = Array.isArray(booking.packageFreebieItems)
      ? booking.packageFreebieItems
      : [];
    const seenPhotos = new Set();
    const photoMarkup = [];
    const addPrintPhoto = (name, imagePath) => {
      const source = bookingImageUrl(imagePath);
      if (!source) return;
      const photoKey = `${source}|${name}`;
      if (seenPhotos.has(photoKey)) return;
      seenPhotos.add(photoKey);
      photoMarkup.push(
        `<figure><img src="${escapeHtml(source)}" alt="${escapeHtml(name)}"><figcaption>${escapeHtml(name)}</figcaption></figure>`,
      );
    };
    addPrintPhoto(
      booking.package || packageItem?.name || "Wedding package",
      booking.packageImage || packageItem?.image || packageItem?.image_path,
    );
    addPrintPhoto(
      booking.gown || gownItem?.name || "Wedding gown",
      gownItem?.image || gownItem?.image_path,
    );
    addPrintPhoto(
      booking.suit || suitItem?.name || "Groom suit",
      suitItem?.image || suitItem?.image_path,
    );
    selectedItems.forEach((item) => {
      if (["packages", "gowns", "suits"].includes(String(item.category || "").toLowerCase())) return;
      addPrintPhoto(item.name || "Selected wedding service", item.image || item.image_path);
    });
    packageFreebiePhotos.forEach((item) => {
      addPrintPhoto(item.name || "Package inclusion", item.image || item.image_path);
    });
    const photos = photoMarkup.join("");
    const siteName = document.body.dataset.printSiteName || "Wedding Planner";
    const displayedLogo = document.querySelector(".brand-lockup img");
    const siteLogo =
      bookingImageUrl(displayedLogo?.currentSrc || "") ||
      bookingImageUrl(document.body.dataset.printSiteLogo || "");
    const printedAt = new Intl.DateTimeFormat("en-PH", {
      dateStyle: "long",
      timeStyle: "short",
    }).format(new Date());
    const printDocumentHtml = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${escapeHtml(siteName)} · Booking ${escapeHtml(booking.code || booking.id)}</title><style>
      *{box-sizing:border-box}body{font:14px/1.5 "DM Sans",Arial,sans-serif;color:#302828;margin:32px auto;max-width:980px}
      .brand{display:flex;align-items:center;gap:14px;padding-bottom:18px;border-bottom:2px solid #b78a58}
      .brand img{width:64px;height:64px;object-fit:contain}.brand-name{font:600 23px/1.2 Georgia,serif;color:#583b49}
      .brand small{display:block;margin-top:5px;color:#78686d;letter-spacing:.11em;text-transform:uppercase;font:600 10px Arial,sans-serif}
      .heading{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-top:24px}
      h1{font:600 25px/1.2 Georgia,serif;margin:0 0 5px}.heading p,.printed-at{margin:0;color:#665b58}
      .printed-at{text-align:right;font-size:12px}
      table{border-collapse:collapse;width:100%;margin-top:22px}th,td{border:1px solid #e4d9d5;padding:9px 11px;text-align:left;vertical-align:top}
      th{width:30%;background:#faf4f1;color:#583b49}section{margin-top:24px}figure{display:inline-block;width:180px;margin:8px;vertical-align:top;break-inside:avoid}
      figure img{width:100%;height:160px;object-fit:cover;border:1px solid #eee3df;border-radius:8px;background:#fff}figcaption{margin-top:6px}
      footer{margin-top:30px;padding-top:12px;border-top:1px solid #e4d9d5;color:#78686d;font-size:11px}
      @media print{body{margin:12mm auto}.heading{break-inside:avoid}h1{margin-top:0}}
      @media(max-width:600px){body{margin:16px}.heading{display:block}.printed-at{text-align:left;margin-top:8px}}
    </style></head><body><header class="brand">${siteLogo ? `<img src="${escapeHtml(siteLogo)}" alt="${escapeHtml(siteName)} logo">` : ""}<span class="brand-name">${escapeHtml(siteName)}<small>Wedding Planner · Siargao Island</small></span></header>
      <div class="heading"><div><h1>Wedding Booking Details</h1><p>Reservation reference: <strong>${escapeHtml(booking.code || booking.id || "—")}</strong></p></div><p class="printed-at">Printed ${escapeHtml(printedAt)}</p></div>
      <table><tbody>${rows.map(([label, value]) => `<tr><th>${escapeHtml(label)}</th><td>${escapeHtml(value)}</td></tr>`).join("")}</tbody></table>
      ${photos ? `<section><h2>Selected service and package inclusion photos</h2>${photos}</section>` : ""}
      <footer>${escapeHtml(siteName)} · Wedding Planner · Siargao Island</footer>
      </body></html>`;
    const printFrame = document.createElement("iframe");
    printFrame.title = "Booking print view";
    printFrame.setAttribute("aria-hidden", "true");
    printFrame.tabIndex = -1;
    printFrame.style.cssText = "position:fixed;right:0;bottom:0;width:0;height:0;border:0;";
    printFrame.addEventListener("load", async () => {
      const printWindow = printFrame.contentWindow;
      const printDocument = printFrame.contentDocument;
      if (!printWindow || !printDocument) {
        printFrame.remove();
        window.IslaUI.notice("The booking print view could not be prepared.");
        return;
      }

      try {
        await Promise.all(
          Array.from(printDocument.images).map((image) =>
            image.decode().catch(() => undefined),
          ),
        );
        printWindow.addEventListener("afterprint", () => printFrame.remove(), { once: true });
        printWindow.focus();
        printWindow.print();
        window.setTimeout(() => printFrame.remove(), 60000);
      } catch (error) {
        printFrame.remove();
        window.IslaUI.notice(error.message || "The booking print view could not be prepared.");
      }
    }, { once: true });
    document.body.appendChild(printFrame);
    printFrame.srcdoc = printDocumentHtml;
  }
  let filter = "All";
  let openBookingDetailsId = "";
  const $body = $("#adminBookingsTable"),
    $search = $(".booking-search input");
  $(document).on("click", ".details-btn", function () {
    const $r = $(this).closest("tr").next(".details-row");
    const opening = !$r.is(":visible");
    $body.find(".details-row:visible").not($r).hide();
    $body.find(".details-btn").not(this).attr("aria-expanded", "false");
    $r.toggle(opening);
    $(this).attr("aria-expanded", String(opening));
    openBookingDetailsId = opening ? String($r.attr("data-booking-id") || "") : "";
  });
  const bookingCreateForm = document.getElementById("bookingCreateForm");
  const bookingCreateModalElement =
    document.getElementById("bookingCreateModal");
  // Bootstrap appends the backdrop to <body>. Keep the modal at the same
  // stacking level so page-level stacking contexts cannot cover its controls.
  if (
    bookingCreateModalElement &&
    bookingCreateModalElement.parentElement !== document.body
  ) {
    document.body.appendChild(bookingCreateModalElement);
  }
  const bookingCreateModal =
    bookingCreateModalElement && window.bootstrap
      ? bootstrap.Modal.getOrCreateInstance(bookingCreateModalElement)
      : null;
  if ($(".booking-search").length && !$("#bookingDateFilter").length)
    $(".booking-search").append(
      `<div class="booking-date-filter">
        <input type="date" id="bookingDateFilter" class="form-control" aria-label="Filter by wedding date">
        <button type="button" class="booking-date-toggle" aria-label="Open booking date calendar" aria-expanded="false" aria-controls="bookingDateCalendar"><i class="fa-regular fa-calendar" aria-hidden="true"></i></button>
        <section class="booking-date-calendar" id="bookingDateCalendar" role="dialog" aria-label="Choose a booking date" hidden>
          <div class="booking-date-calendar-head"><button type="button" class="booking-date-prev" aria-label="Previous month">‹</button><strong class="booking-date-month" aria-live="polite"></strong><button type="button" class="booking-date-next" aria-label="Next month">›</button></div>
          <div class="booking-date-weekdays" aria-hidden="true"><span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span></div>
          <div class="booking-date-days" aria-label="Dates"></div>
          <div class="booking-date-legend"><span><i class="booked"></i>Booked</span><span><i class="blocked"></i>Unavailable</span><span><i class="no-booking"></i>No active booking</span></div>
          <p class="booking-date-status" role="status" aria-live="polite"></p><button type="button" class="booking-date-clear">Clear date filter</button>
        </section>
      </div><button class="btn btn-outline-secondary" id="exportBookings" type="button"><i class="fa-solid fa-download"></i> Export CSV</button>`,
    );

  // Use the same active bookings and admin blocks as the Booking Calendar.
  const dateFilter = document.getElementById("bookingDateFilter");
  const dateFilterWrap = document.querySelector(".booking-date-filter");
  const dateCalendar = document.getElementById("bookingDateCalendar");
  if (dateFilter && dateFilterWrap && dateCalendar) {
    const toggle = dateFilterWrap.querySelector(".booking-date-toggle");
    const monthLabel = dateCalendar.querySelector(".booking-date-month");
    const days = dateCalendar.querySelector(".booking-date-days");
    const calendarStatus = dateCalendar.querySelector(".booking-date-status");
    let month = new Date();
    month.setDate(1);
    let booked = new Set(), blocked = new Set(), state = "loading", requestId = 0;
    const dateKey = (year, monthIndex, day) => `${String(year).padStart(4, "0")}-${String(monthIndex + 1).padStart(2, "0")}-${String(day).padStart(2, "0")}`;
    const setMonthFromInput = () => {
      const parts = /^(\d{4})-(\d{2})-\d{2}$/.exec(dateFilter.value);
      if (!parts) return;
      month.setFullYear(Number(parts[1]), Number(parts[2]) - 1, 1);
    };
    function drawDateCalendar() {
      const year = month.getFullYear(), monthIndex = month.getMonth();
      const focusedDate = days.contains(document.activeElement) ? document.activeElement.dataset.date : null;
      monthLabel.textContent = month.toLocaleDateString(undefined, { month: "long", year: "numeric" });
      days.replaceChildren();
      for (let i = 0; i < month.getDay(); i++) days.appendChild(document.createElement("span"));
      const lastDate = new Date(month);
      lastDate.setMonth(monthIndex + 1, 0);
      const lastDay = lastDate.getDate();
      for (let day = 1; day <= lastDay; day++) {
        const key = dateKey(year, monthIndex, day), isBooked = state === "ready" && booked.has(key), isBlocked = state === "ready" && blocked.has(key);
        const button = document.createElement("button");
        button.type = "button"; button.className = "booking-date-day";
        button.dataset.date = key;
        button.textContent = String(day);
        button.classList.toggle("is-booked", isBooked);
        button.classList.toggle("is-blocked", isBlocked && !isBooked);
        button.classList.toggle("is-selected", key === dateFilter.value);
        const label = state !== "ready" ? "Status unavailable" : isBooked && isBlocked ? "Booked and unavailable" : isBooked ? "Booked" : isBlocked ? "Unavailable" : "No active booking";
        button.setAttribute("aria-label", `${key}, ${label}`);
        button.setAttribute("aria-pressed", String(key === dateFilter.value));
        button.title = label;
        button.addEventListener("click", () => {
          dateFilter.value = key;
          dateFilter.dispatchEvent(new Event("change", { bubbles: true }));
          setDateCalendarOpen(false);
          dateFilter.focus();
        });
        days.appendChild(button);
      }
      if (focusedDate) days.querySelector(`[data-date="${focusedDate}"]`)?.focus({ preventScroll: true });
      calendarStatus.textContent = state === "loading" ? "Loading booking dates…" : state === "error" ? "Booking status could not be loaded. You can still filter by date." : "Select any date to filter the booking list.";
    }
    async function refreshDateCalendar() {
      const request = ++requestId;
      state = "loading"; drawDateCalendar();
      try {
        const response = await fetch("../../api/admin_booking_calendar.php", { credentials: "same-origin", cache: "no-store", headers: { Accept: "application/json" } });
        const data = await response.json();
        if (!response.ok || !data.success || !Array.isArray(data.bookings) || !Array.isArray(data.blockedDates)) throw new Error("Calendar unavailable");
        if (request !== requestId) return;
        booked = new Set(data.bookings.map((item) => item.date));
        blocked = new Set(data.blockedDates.map((item) => item.date));
        state = "ready";
      } catch (_) {
        if (request !== requestId) return;
        booked = new Set(); blocked = new Set(); state = "error";
      }
      drawDateCalendar();
    }
    function setDateCalendarOpen(open) {
      dateCalendar.hidden = !open;
      toggle.setAttribute("aria-expanded", String(open));
      if (open) { setMonthFromInput(); refreshDateCalendar(); }
    }
    toggle.addEventListener("click", () => setDateCalendarOpen(dateCalendar.hidden));
    dateFilter.addEventListener("click", () => { if (dateCalendar.hidden) setDateCalendarOpen(true); });
    dateFilter.addEventListener("change", () => { setMonthFromInput(); drawDateCalendar(); });
    dateCalendar.querySelector(".booking-date-prev").addEventListener("click", () => { month.setMonth(month.getMonth() - 1); drawDateCalendar(); });
    dateCalendar.querySelector(".booking-date-next").addEventListener("click", () => { month.setMonth(month.getMonth() + 1); drawDateCalendar(); });
    dateCalendar.querySelector(".booking-date-clear").addEventListener("click", () => {
      dateFilter.value = ""; dateFilter.dispatchEvent(new Event("change", { bubbles: true })); setDateCalendarOpen(false); dateFilter.focus();
    });
    document.addEventListener("click", (event) => { if (!dateFilterWrap.contains(event.target)) setDateCalendarOpen(false); });
    document.addEventListener("keydown", (event) => { if (event.key === "Escape" && !dateCalendar.hidden) { setDateCalendarOpen(false); toggle.focus(); } });
    window.setInterval(() => { if (!dateCalendar.hidden && !document.hidden) refreshDateCalendar(); }, 15000);
  }
  function render() {
    const allBookings = read();
    const statusCounts = {
      all: allBookings.length,
      confirmed: allBookings.filter((b) => (b.status || "").toLowerCase() === "confirmed").length,
      pending: allBookings.filter((b) => (b.status || "").toLowerCase() === "pending").length,
      cancelled: allBookings.filter((b) => ["cancelled", "rejected"].includes((b.status || "").toLowerCase())).length,
      completed: allBookings.filter((b) => (b.status || "").toLowerCase() === "completed").length,
    };
    Object.entries(statusCounts).forEach(([status, count]) => {
      $(`[data-booking-count="${status}"]`).text(count);
    });
    let list = allBookings,
      q = ($search.val() || "").toLowerCase(),
      date = $("#bookingDateFilter").val() || "";
    if (filter !== "All") {
      const statuses = filter === "Cancelled" ? ["cancelled", "rejected"] : [filter.toLowerCase()];
      list = list.filter((b) => statuses.includes((b.status || "Pending").toLowerCase()));
    }
    if (date)
      list = list.filter(
        (b) =>
          (b.weddingDate || b.eventDate || b.date || "").slice(0, 10) === date,
      );
    if (q)
      list = list.filter((b) =>
        Object.values(b).join(" ").toLowerCase().includes(q),
      );
    $body.empty();
    if (!list.length) {
      $body.append(
        '<tr><td colspan="7" class="text-center text-secondary py-4">No bookings match your search.</td></tr>',
      );
      return;
    }
    list
      .slice()
      .reverse()
      .forEach((b) => {
        const id = b.id ?? b.bookingId,
          status = b.status || "Pending",
          name = b.clientName || b.name || b.email || b.userEmail || "Guest";
        const $row = $("<tr>");
        [
          $("<td>").text(name),
          $("<td>").text(
            b.title ||
              b.package ||
              b.packageName ||
              (
                (b.items || []).find(
                  (i) => (i.category || "").toLowerCase() === "packages",
                ) || {}
              ).name ||
              "Wedding Booking",
          ),
          $("<td>").text(b.weddingDate || b.eventDate || b.date || "—"),
          $("<td>").text(b.guests || "—"),
          $("<td>").text(money(b.total)),
          $("<td>").append(
            $('<span class="status">')
              .addClass(status.toLowerCase())
              .text(status),
          ),
        ].forEach(($x) => $row.append($x));
        const $actions = $('<td class="action-buttons">');
        $(
          '<button class="details-btn" type="button" title="View details" aria-expanded="false"><i class="fa-solid fa-circle-info"></i></button>',
        ).appendTo($actions);
        if (status.toLowerCase() !== "completed") {
          $(
            '<button type="button" class="approve-btn" title="Confirm"><i class="fa-solid fa-check"></i></button>',
          )
            .attr("data-id", id)
            .appendTo($actions);
          $(
            '<button type="button" class="cancel-btn" title="Cancel"><i class="fa-solid fa-xmark"></i></button>',
          )
            .attr("data-id", id)
            .appendTo($actions);
        }
        $(
          '<button type="button" class="delete-btn" title="Delete"><i class="fa-solid fa-trash"></i></button>',
        )
          .attr("data-id", id)
          .appendTo($actions);
        $(
          '<button type="button" class="print-booking-btn" title="Print booking" aria-label="Print booking"><i class="fa-solid fa-print"></i></button>',
        )
          .attr("data-id", id)
          .appendTo($actions);
        $row.append($actions);
        const $details = $(
          '<tr class="details-row" style="display:none"><td colspan="7"><div class="booking-details-grid"></div></td></tr>',
        ).attr("data-booking-id", String(id));
        const packageItem = (b.items || [])
          .filter((i) => (i.category || "").toLowerCase() === "packages")
          .map((i) => i.name)
          .join(", ");
        const d = b.bookingDetails || {};
        const packageFreebiesSource = Array.isArray(b.packageFreebies)
          ? b.packageFreebies
          : d.weddingPackage?.freebies || [];
        const packageFreebies = Array.isArray(packageFreebiesSource)
          ? packageFreebiesSource
          : [];
        const packageFreebieNames = new Set(
          packageFreebies.map((name) => String(name || "").trim().toLowerCase()),
        );
        const withoutPackageFreebies = (items) =>
          (Array.isArray(items) ? items : items ? [items] : []).filter(
            (item) =>
              !packageFreebieNames.has(
                String(item || "").trim().toLowerCase(),
              ),
          );
        const formatFitDetails = (fit) => {
          if (!fit || typeof fit !== "object") return "";
          const parts = [];
          if (fit.size) {
            parts.push(
              fit.size === "custom" ? "Custom / not sure" : `Size ${fit.size}`,
            );
          }
          if (fit.heightCm != null && fit.heightCm !== "")
            parts.push(`${fit.heightCm} cm`);
          if (fit.weightKg != null && fit.weightKg !== "")
            parts.push(`${fit.weightKg} kg`);
          return parts.join(" · ");
        };
        const selectedItems = [];
        const selectedItemsByKey = new Map();
        [
          ...(Array.isArray(d.selectedServices) ? d.selectedServices : []),
          ...(Array.isArray(b.items) ? b.items : []),
        ].forEach((item) => {
          const key = `${String(item.category || "").toLowerCase()}|${String(
            item.name || "",
          ).toLowerCase()}`;
          const existingItem = selectedItemsByKey.get(key);
          if (!existingItem) {
            const copy = { ...item };
            selectedItemsByKey.set(key, copy);
            selectedItems.push(copy);
          } else {
            if (!existingItem.image && item.image) existingItem.image = item.image;
            if (!existingItem.image_path && item.image_path) {
              existingItem.image_path = item.image_path;
            }
          }
        });
        const selectedItemFor = (category) =>
          selectedItems.find(
            (item) => String(item.category || "").toLowerCase() === category,
          );
        const packageFreebieItems = packageFreebies.map((freebie) => {
          const name = String(freebie ?? "").trim();
          const normalizedName = name.toLowerCase();
          const selectedItem = selectedItems.find(
            (item) => String(item.name || "").trim().toLowerCase() === normalizedName,
          );
          const catalogFreebie = (b.packageFreebieItems || []).find(
            (item) => String(item.name || "").trim().toLowerCase() === normalizedName,
          );
          return {
            name,
            image: bookingImageUrl(
              catalogFreebie?.image ||
                selectedItem?.image ||
                selectedItem?.image_path,
            ),
          };
        });
        const packageName = b.package || b.packageName || packageItem;
        const packageServiceItem = selectedItemFor("packages");
        const gownServiceItem = selectedItemFor("gowns");
        const suitServiceItem = selectedItemFor("suits");
        const venueServiceItem = selectedItemFor("venues");
        const venueImage = bookingImageUrl(
          venueServiceItem?.image || venueServiceItem?.image_path,
        );
        const fields = {
          "Client Information": `${b.clientName || "—"} | ${b.email || "—"} | ${b.phone || "—"}`,
          "Wedding Details": `${b.weddingDate || "—"} | ${b.weddingType || "—"} | ${b.eventTime || "—"} | ${b.guests || "—"} guests`,
          ...(!venueImage && b.venue ? { "Wedding Venue": b.venue } : {}),
          Guests: b.guests,
          "Preferred Location": b.location || d.weddingDetails?.location || b.eventLocation,
          "Choose Your Wedding Theme": b.weddingTheme || b.theme,
          "Food Packages": withoutPackageFreebies(
            b.foodPackages || b.foodPackage,
          ).join(", "),
          "Additional Wedding Services": withoutPackageFreebies(
            b.otherServices,
          ).join(", "),
          "Honeymoon Experience": withoutPackageFreebies(
            b.honeymoonExperience,
          ).join(", "),
          "Special Romantic Extras": withoutPackageFreebies(
            b.romanticExtras,
          ).join(", "),
          "Your Love Story": b.loveStory || d.loveStory,
          "Your Love Meter": `${Number(b.loveMeter || d.yourLoveMeter || 0)}%`,
          "Estimated Wedding Investment": money(
            b.estimatedWeddingInvestment ?? b.total,
          ),
          "Preferred Payment Method": b.paymentMethod || "Not selected",
          "Wedding date": b.weddingDate || b.eventDate,
          Email: b.email || b.userEmail,
          Phone: b.phone,
          Total: money(b.total),
          "Latest payment record status": b.paymentStatus || "not recorded",
          "Payment reference": b.paymentReference || "—",
          "Confirmation email": b.confirmationEmailStatus || "not queued",
        };
        const reservedBookingCategories = new Set([
          "venues",
          "gowns",
          "suits",
          "food",
          "packages",
          "services",
          "add_ons",
          "additional_services",
          "honeymoon_experience",
          "romantic_extras",
        ]);
        (Array.isArray(d.selectedServices) ? d.selectedServices : []).forEach(
          (item) => {
            const category = String(item.category || "").toLowerCase();
            if (!category || reservedBookingCategories.has(category)) return;
            const label = category
              .replace(/[_-]+/g, " ")
              .replace(/\b\w/g, (c) => c.toUpperCase());
            const itemText = String(item.name || "Service");
            fields[label] = fields[label]
              ? `${fields[label]} | ${itemText}`
              : itemText;
          },
        );
        (Array.isArray(b.items) ? b.items : [])
          .filter(
            (i) =>
              (i.category || "").toLowerCase() !== "packages" &&
              Array.isArray(i.freebies) &&
              i.freebies.length,
          )
          .forEach((i) => {
            fields[`Service Freebies — ${i.name}`] = i.freebies.join(" • ");
          });
        if (Array.isArray(b.exclusiveFreebies) && b.exclusiveFreebies.length)
          fields["Exclusive Wedding Freebies"] =
            b.exclusiveFreebies.join(" • ");
        if (b.adminNotes) fields["Admin notes"] = b.adminNotes;
        const $detailsGrid = $details.find(".booking-details-grid");
        const appendDetailCard = ({
          label,
          name,
          image,
          imageAlt,
          extraLabel,
          extraValue,
          freebies,
          cardClass = "",
          hideNameWithImage = false,
        }) => {
          if (!name && !image && !extraValue && !freebies?.length) return;
          const $card = $("<section>")
            .addClass(`booking-detail-card ${cardClass}`.trim());
          const $heading = $("<div>").addClass("booking-detail-card-heading");
          $("<strong>").text(label).appendTo($heading);
          if (name && (!hideNameWithImage || !image)) {
            $("<span>").text(name).appendTo($heading);
          }
          $card.append($heading);
          if (image) {
            const $image = $("<img>")
              .attr({ src: image, alt: imageAlt || label, loading: "lazy" })
              .on("error", function () {
                $(this).remove();
              });
            makeBookingImagePreviewable($image, imageAlt || label).appendTo($card);
          }
          if (extraValue) {
            $("<p>")
              .addClass("booking-detail-card-extra")
              .append(
                $("<strong>").text(`${extraLabel}: `),
                document.createTextNode(extraValue),
              )
              .appendTo($card);
          }
          if (freebies?.length) {
            const $freebies = $("<div>").addClass("booking-package-freebies");
            if (extraLabel) {
              $("<strong>")
                .addClass("booking-package-freebies-title")
                .text(extraLabel)
                .appendTo($freebies);
            }
            const $freebieItems = $("<div>")
              .addClass("booking-package-freebie-items")
              .appendTo($freebies);
            freebies.forEach((freebie) => {
              const $freebie = $("<div>").addClass("booking-package-freebie");
              if (freebie.image) {
                const $image = $("<img>")
                  .attr({
                    src: freebie.image,
                    alt: freebie.name,
                    loading: "lazy",
                  })
                  .on("error", function () {
                    $(this).remove();
                  });
                makeBookingImagePreviewable($image, freebie.name).appendTo($freebie);
              }
              $("<span>").text(freebie.name).appendTo($freebie);
              $freebieItems.append($freebie);
            });
            $card.append($freebies);
          }
          $detailsGrid.append($card);
        };
        appendDetailCard({
          label: "Wedding Package",
          name: packageName,
          image: bookingImageUrl(
            b.packageImage ||
              packageServiceItem?.image ||
              packageServiceItem?.image_path,
          ),
          imageAlt: packageName
            ? `Wedding package: ${packageName}`
            : "Wedding package photo",
          extraLabel: "Package Freebies",
          freebies: packageFreebieItems,
          cardClass: "booking-detail-card--package",
        });
        appendDetailCard({
          label: "Wedding Gown Collection",
          name: b.gown || gownServiceItem?.name || "",
          image: bookingImageUrl(gownServiceItem?.image || gownServiceItem?.image_path),
          imageAlt: `Wedding gown: ${
            b.gown || gownServiceItem?.name || "selected gown"
          }`,
          extraLabel: "Gown Size / Measurements",
          extraValue: formatFitDetails(d.weddingGownFit),
          cardClass: "booking-detail-card--outfit",
          hideNameWithImage: true,
        });
        appendDetailCard({
          label: "Groom Suit Collection",
          name: b.suit || suitServiceItem?.name || "",
          image: bookingImageUrl(suitServiceItem?.image || suitServiceItem?.image_path),
          imageAlt: `Groom suit: ${
            b.suit || suitServiceItem?.name || "selected suit"
          }`,
          extraLabel: "Suit Size / Measurements",
          extraValue: formatFitDetails(d.groomSuitFit),
          cardClass: "booking-detail-card--outfit",
          hideNameWithImage: true,
        });
        selectedItems.forEach((item) => {
          const category = String(item.category || "").toLowerCase();
          if (["packages", "gowns", "suits"].includes(category)) return;
          if (
            packageFreebieItems.some(
              (freebie) =>
                freebie.name.toLowerCase() ===
                String(item.name || "").trim().toLowerCase(),
            )
          ) {
            return;
          }
          const imageUrl = bookingImageUrl(item.image || item.image_path);
          if (!imageUrl) return;
          const categoryLabel = ({
            packages: "Package",
            venues: "Venue",
            gowns: "Gown",
            suits: "Suit",
            food: "Food",
            honeymoon_experience: "Honeymoon",
            romantic_extras: "Romantic extra",
          })[category] || category.replace(/[_-]+/g, " ").replace(/\b\w/g, (c) => c.toUpperCase()) || "Service";
          const $photo = $("<figure>").addClass("booking-service-photo");
          const $image = $("<img>")
            .attr({ src: imageUrl, alt: `${categoryLabel}: ${item.name || "selected item"}`, loading: "lazy" })
            .on("error", function () { $(this).remove(); });
          makeBookingImagePreviewable(
            $image,
            `${categoryLabel}: ${item.name || "selected item"}`,
          ).appendTo($photo);
          $("<figcaption>").text(`${categoryLabel}: ${item.name || "Selected item"}`).appendTo($photo);
          $detailsGrid.append($photo);
        });
        Object.entries(fields).forEach(([label, value]) => {
          if (value !== undefined && value !== "" && value !== null)
            $("<p>")
              .addClass(label === "Your Love Story" ? "booking-details-love-story" : "")
              .append(
                $("<strong>").text(label + ": "),
                document.createTextNode(String(value)),
              )
              .appendTo($detailsGrid);
        });
        const $paymentControls = $(
          '<div class="booking-payment-controls mt-3 d-flex flex-wrap gap-2 align-items-center">',
        );
        $paymentControls.append(
          '<label class="visually-hidden" for="payment-status-' +
            id +
            '">Payment status</label>',
        );
        const $paymentSelect = $(
          '<select class="form-select form-select-sm payment-status-select" style="max-width:180px">',
        ).attr("id", "payment-status-" + id);
        ["pending", "paid", "partially_paid", "failed", "refunded"].forEach((st) =>
          $paymentSelect.append(
            $("<option>")
              .val(st)
              .text(st === "partially_paid" ? "Partially paid (see Payments)" : st === "refunded" ? "Refunded (see Payments)" : st.charAt(0).toUpperCase() + st.slice(1))
              .prop("disabled", st === "partially_paid" || st === "refunded")
              .prop(
                "selected",
                st === (b.paymentStatus || "pending").toLowerCase(),
              ),
          ),
        );
        $paymentControls.append($paymentSelect);
        $(
          '<button type="button" class="btn btn-sm btn-outline-primary update-payment-btn">Update payment</button>',
        )
          .attr("data-id", id)
          .appendTo($paymentControls);
        $details.find(".booking-details-grid").after($paymentControls);
        $body.append($row, $details);
        const isOpen = openBookingDetailsId === String(id);
        $details.toggle(isOpen);
        $row.find(".details-btn").attr("aria-expanded", String(isOpen));
      });
  }
  /* DATABASE: load every booking from MySQL */
  function loadBookings() {
    return fetch("../../api/admin_bookings.php?list=1", {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    })
      .then((r) => r.json())
      .then((d) => {
        if (!d || !d.success) {
          throw new Error((d && d.message) || "Bookings could not be loaded.");
        }
        bookingCache = Array.isArray(d.bookings) ? d.bookings : [];
        bookingCsrf = d.csrf_token || "";
        render();
      })
      .catch((err) => {
        console.warn("Bookings could not be loaded from the database:", err);
        $body
          .empty()
          .append(
            '<tr><td colspan="7" class="text-center text-secondary py-4">Bookings could not be loaded. Please refresh the page.</td></tr>',
          );
      });
  }

  /* DATABASE: persist a status change, then reload from the server */
  function update(id, status) {
    const body = new URLSearchParams();
    body.set("action", "status");
    body.set("id", String(id));
    body.set("status", String(status).toLowerCase());
    if (String(status).toLowerCase() === "cancelled")
      body.set("confirm_word", "CANCEL");
    return fetch("../../api/admin_bookings.php", {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
        "X-CSRF-Token": bookingCsrf,
        Accept: "application/json",
      },
      body: body.toString(),
    })
      .then((r) => r.json())
      .then((d) => {
        if (!d || !d.success) {
          throw new Error(
            (d && d.message) || "The booking could not be updated.",
          );
        }
        if (d.emailStatus === "queued") {
          window.IslaUI.notice(
            `Booking ${String(status).toLowerCase()} was saved. The customer email is queued; check the mail setup and scheduled email worker.`,
            "warning",
          );
        } else if (
          ["not_configured", "mail_not_configured", "failed"].includes(
            d.emailStatus,
          )
        ) {
          window.IslaUI.notice(
            d.message || "Booking status was saved, but its customer email could not be sent.",
            "warning",
          );
        }
        window.IslaAdminNotifications?.refresh();
        return loadBookings();
      })
      .catch((err) => {
        window.IslaUI.notice(err.message || "The booking could not be updated.");
      });
  }
  $(".booking-nav-btn").on("click", function () {
    $(".booking-nav-btn").removeClass("active");
    $(this).addClass("active");
    filter = $(this).data("booking-filter") || $(this).text().trim();
    render();
  });
  $search.on("input", render);
  $(document).on("change", "#bookingDateFilter", render);
  $(document)
    .on("click", ".approve-btn", function () {
      update($(this).data("id"), "Confirmed");
    })
    .on("click", ".cancel-btn", async function () {
      const id = $(this).data("id");
      await window.IslaDeleteConfirm.run(
        {
          title: "Cancel Booking?",
          description:
            "The booking status will be changed to Cancelled and retained for admin history. Type CANCEL to confirm.",
          confirmLabel: "Cancel Booking",
          word: "CANCEL",
        },
        () => update(id, "Cancelled"),
      ).catch(() => {});
    })
    .on("click", ".delete-btn", async function () {
      const id = $(this).data("id");
      await window.IslaDeleteConfirm.run(
        {
          title: "Delete Booking Record?",
          description:
            "This permanently removes the booking and its linked booking items. Bookings with paid, partially paid, or refunded payments, recorded refunds, or pending payment receipts must be cancelled instead.",
          confirmLabel: "Delete Booking",
          word: "DELETE",
        },
        async () => {
          const body = new URLSearchParams();
          body.set("action", "delete");
          body.set("id", String(id));
          body.set("confirm_word", "DELETE");
          const response = await fetch("../../api/admin_bookings.php", {
            method: "POST",
            credentials: "same-origin",
            headers: {
              "Content-Type": "application/x-www-form-urlencoded",
              "X-CSRF-Token": bookingCsrf,
              Accept: "application/json",
            },
            body: body.toString(),
          });
          const d = await response.json();
          if (!d || !d.success) {
            const message =
              d && typeof d.message === "string" && d.message.trim()
                ? d.message
                : "The booking could not be deleted.";
            throw new Error(message);
          }
          await loadBookings();
        },
      ).catch(() => {});
    })
    .on("click", ".print-booking-btn", function () {
      printBooking($(this).data("id"));
    });
  $(document).on("click", ".update-payment-btn", async function () {
    const id = $(this).data("id"),
      status = $("#payment-status-" + id).val(),
      body = new URLSearchParams();
    if (status === "paid" && !await window.IslaUI.confirm("Confirm the full amount of the latest payment record was received and verified?", { confirmLabel: "Confirm", cancelLabel: "Cancel" })) return;
    body.set("action", "payment_status");
    body.set("id", String(id));
    body.set("payment_status", status);
    fetch("../../api/admin_bookings.php", {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
        "X-CSRF-Token": bookingCsrf,
        Accept: "application/json",
      },
      body: body.toString(),
    })
      .then((r) => r.json())
      .then((d) => {
        if (!d || !d.success)
          throw new Error(
            (d && d.message) || "Payment status could not be updated.",
          );
        window.IslaUI.notice(d.message || "Payment status updated.", "success");
        return loadBookings().catch(() => {
          window.IslaUI.notice(
            "Payment status was updated, but the booking list could not refresh. Refresh the page to see the latest status.",
            "error",
          );
        });
      })
      .catch((err) =>
        window.IslaUI.notice(err.message || "Payment status could not be updated."),
      );
  });
  $(".add-booking-btn").on("click", () => {
    if (!bookingCreateForm || !bookingCreateModal) return;
    bookingCreateForm.reset();
    $("#bookingCreateError").text("").prop("hidden", true);
    bookingCreateModal.show();
  });
  $(bookingCreateForm).on("submit", async function (event) {
    event.preventDefault();
    if (!bookingCreateForm.reportValidity()) return;
    const error = $("#bookingCreateError"),
      submit = $("#bookingCreateSubmit");
    error.text("").prop("hidden", true);
    submit.prop("disabled", true);
    try {
      if (!bookingCsrf)
        throw new Error(
          "Your session token is unavailable. Refresh the page and try again.",
        );
      const body = new URLSearchParams(new FormData(bookingCreateForm));
      body.set("action", "create");
      const response = await fetch("../../api/admin_bookings.php", {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
          "X-CSRF-Token": bookingCsrf,
          Accept: "application/json",
        },
        body: body.toString(),
      });
      const data = await response.json();
      if (!response.ok || !data.success)
        throw new Error(data.message || "The booking could not be added.");
      bookingCreateModal.hide();
      bookingCreateForm.reset();
      await loadBookings();
      window.IslaAdminNotifications?.refresh();
      window.IslaDeleteConfirm?.success(
        data.message || "Booking added successfully.",
      );
    } catch (errorValue) {
      error
        .text(errorValue.message || "The booking could not be added.")
        .prop("hidden", false);
    } finally {
      submit.prop("disabled", false);
    }
  });
  $("#exportBookings").on("click", function () {
    const query = String($search.val() || "").toLowerCase();
    const selectedDate = $("#bookingDateFilter").val() || "";
    let bookings = read();
    if (filter !== "All")
      bookings = bookings.filter(
        (b) => (b.status || "Pending").toLowerCase() === filter.toLowerCase(),
      );
    if (selectedDate)
      bookings = bookings.filter(
        (b) =>
          (b.weddingDate || b.eventDate || b.date || "").slice(0, 10) ===
          selectedDate,
      );
    if (query)
      bookings = bookings.filter((b) =>
        Object.values(b).join(" ").toLowerCase().includes(query),
      );
    const rows = [
      [
        "Client",
        "Package",
        "Wedding date",
        "Guests",
        "Total",
        "Booking status",
        "Payment method",
        "Payment status",
      ],
      ...bookings.map((b) => [
        b.clientName || b.email || b.userEmail || "Guest",
        b.title ||
          b.package ||
          b.packageName ||
          (
            (b.items || []).find(
              (i) => (i.category || "").toLowerCase() === "packages",
            ) || {}
          ).name ||
          "Wedding Booking",
        b.weddingDate || b.eventDate || b.date || "",
        b.guests || "",
        b.total ?? 0,
        b.status || "Pending",
        b.paymentMethod || "",
        b.paymentStatus || "",
      ]),
    ];
    const csvCell = (value) => {
      let text = String(value ?? "");
      if (/^[=+\-@\t\r]/.test(text)) text = "'" + text;
      return '"' + text.replace(/"/g, '""') + '"';
    };
    const csv =
      "\uFEFF" + rows.map((row) => row.map(csvCell).join(",")).join("\r\n");
    const objectUrl = URL.createObjectURL(
      new Blob([csv], { type: "text/csv;charset=utf-8;" }),
    );
    const link = document.createElement("a");
    link.href = objectUrl;
    link.download = "isla-bookings.csv";
    link.style.display = "none";
    document.body.appendChild(link);
    link.click();
    window.setTimeout(() => {
      URL.revokeObjectURL(objectUrl);
      link.remove();
    }, 1000);
  });
  loadBookings();
  // Keep the admin table synchronized with customer-side changes (including cancellation).
  setInterval(() => {
    if (!document.hidden) loadBookings().catch(() => {});
  }, 15000);
});

/* Isla De Amor — smooth theme switch motion. Kept inside existing page JS. */
(function () {
  if (window.__idaSmoothThemeMotionInstalled) return;
  window.__idaSmoothThemeMotionInstalled = true;
  var timer = 0;
  document.addEventListener(
    "click",
    function (event) {
      var toggle =
        event.target &&
        event.target.closest &&
        event.target.closest(
          "#themeToggle, #pageThemeToggle, #guestThemeToggle, .theme-toggle, [data-theme-toggle]",
        );
      if (!toggle) return;
      if (
        window.matchMedia &&
        window.matchMedia("(prefers-reduced-motion: reduce)").matches
      )
        return;
      document.body.classList.add("theme-transitioning");
      if (timer) window.clearTimeout(timer);
      timer = window.setTimeout(function () {
        document.body.classList.remove("theme-transitioning");
        timer = 0;
      }, 760);
    },
    true,
  );
  window.addEventListener("storage", function (event) {
    if (event.key !== "islaTheme" && event.key !== "adminTheme") return;
    if (
      window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches
    )
      return;
    document.body.classList.add("theme-transitioning");
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function () {
      document.body.classList.remove("theme-transitioning");
      timer = 0;
    }, 760);
  });
})();

/* Isla De Amor delete-confirmation helper embedded in existing page JS */



(() => {
  "use strict";

  const sidebar = document.getElementById("adminSidebar");
  const toggle = document.querySelector(".sidebar-toggle");
  const backdrop = document.querySelector(".sidebar-backdrop");

  if (!sidebar || !toggle || !backdrop) {
    return;
  }

  // Keep the unread-message badge consistent across every admin page.
  function refreshAdminMessageBadge() {
    fetch("../../api/contact.php?action=list_threads", {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    })
      .then((response) => response.json())
      .then((result) => {
        if (!result || !result.success || !Array.isArray(result.threads))
          return;
        const unread = result.threads.reduce(
          (total, thread) =>
            total +
            (thread.status === "archived"
              ? 0
              : Number(thread.unread_count || 0)),
          0,
        );
        document.querySelectorAll(".message-badge").forEach((badge) => {
          badge.textContent = unread > 99 ? "99+" : String(unread);
          badge.hidden = unread < 1;
        });
      })
      .catch(() => {});
  }

  refreshAdminMessageBadge();

  // Refresh when returning to the tab and when the message nav is used.
  document.addEventListener("visibilitychange", () => {
    if (!document.hidden) refreshAdminMessageBadge();
  });

  document
    .querySelectorAll('.sidebar-menu a[href*="Message.php"]')
    .forEach((link) => {
      link.addEventListener("click", refreshAdminMessageBadge);
    });

  window.setInterval(() => {
    if (!document.hidden) refreshAdminMessageBadge();
  }, 30000);

  const mobileBreakpoint = 1023.98;

  const isMobile = () => {
    return window.innerWidth <= mobileBreakpoint;
  };

  const setOpen = (open) => {
    const shouldOpen = Boolean(open) && isMobile();

    document.body.classList.toggle("sidebar-open", shouldOpen);

    document.body.style.overflow = shouldOpen ? "hidden" : "";

    toggle.setAttribute("aria-expanded", String(shouldOpen));

    toggle.setAttribute(
      "aria-label",
      shouldOpen ? "Close admin navigation" : "Open admin navigation",
    );

    backdrop.hidden = !shouldOpen;
  };

  toggle.addEventListener("click", () => {
    const currentlyOpen = toggle.getAttribute("aria-expanded") === "true";

    setOpen(!currentlyOpen);
  });

  backdrop.addEventListener("click", () => {
    setOpen(false);
  });

  sidebar.addEventListener("click", (event) => {
    const link = event.target.closest("a");

    if (link) {
      setOpen(false);
    }
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      setOpen(false);
    }
  });

  window.addEventListener("resize", () => {
    if (!isMobile()) {
      setOpen(false);
    }
  });

  // Initial state.
  setOpen(false);
})();

/* ============================================================
   MERGED: Isla_Motion.js — scroll choreography and micro-interactions
   ============================================================ */
/* Isla De Amor — scroll choreography and micro-interactions */
(() => {
  "use strict";
  if (window.__idaMotionReady) return;
  window.__idaMotionReady = true;
  const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  // Electric logo glow: activate only while the original logo is in view.
  // CSS provides the animation; this observer pauses off-screen logos and
  // respects reduced-motion and tab visibility without touching navigation.
  const electricLogos = [
    ...document.querySelectorAll(
      "[data-electric-logo], [data-electric-logo-lockup], [data-electric-logo-text]",
    ),
  ];
  if (electricLogos.length && !reduced) {
    const setLogoMotion = (element, active) => {
      element.classList.toggle(
        "ida-electric-ready",
        active && !document.hidden,
      );
    };
    if ("IntersectionObserver" in window) {
      const logoObserver = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) =>
            setLogoMotion(entry.target, entry.isIntersecting),
          );
        },
        { threshold: 0.08 },
      );
      electricLogos.forEach((element) => logoObserver.observe(element));
      document.addEventListener(
        "visibilitychange",
        () => {
          if (document.hidden) {
            electricLogos.forEach((element) =>
              element.classList.remove("ida-electric-ready"),
            );
            return;
          }
          electricLogos.forEach((element) => {
            const rect = element.getBoundingClientRect();
            setLogoMotion(
              element,
              rect.bottom > 0 && rect.top < window.innerHeight,
            );
          });
        },
        { passive: true },
      );
    } else {
      electricLogos.forEach((element) => setLogoMotion(element, true));
    }
  }

  const progress = document.createElement("div");
  progress.className = "ida-scroll-progress";
  progress.setAttribute("aria-hidden", "true");
  document.body.appendChild(progress);

  const updateProgress = () => {
    const max = document.documentElement.scrollHeight - window.innerHeight;
    const ratio = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
    progress.style.width = `${ratio * 100}%`;
  };
  window.addEventListener("scroll", updateProgress, { passive: true });
  window.addEventListener("resize", updateProgress, { passive: true });
  updateProgress();

  const revealSelectors = [
    "main > section",
    ".service-section",
    ".section-heading",
    ".card",
    ".package-card",
    ".stat-card",
    ".extra-service-card",
    ".benefit-item",
    ".contact-grid > *",
    ".contact-intro",
    ".map-section",
    ".contact-cta",
    ".footer-container > *",
    ".details-card",
    ".details-hero .hero-content",
    ".admin-card",
    ".dashboard-card",
    ".message-card",
    ".service-item",
    ".booking-card",
    ".gallery-item",
    ".table-responsive",
    ".page-header",
  ].join(",");
  const candidates = [...document.querySelectorAll(revealSelectors)].filter(
    (el) =>
      !el.closest(".ida-no-reveal") && !el.classList.contains("ida-reveal"),
  );
  candidates.forEach((el, i) => {
    el.classList.add("ida-reveal");
    if (
      el.matches(
        ".contact-grid > :first-child, .footer-container > :nth-child(odd)",
      )
    )
      el.classList.add("ida-reveal-left");
    else if (
      el.matches(
        ".contact-grid > :last-child, .footer-container > :nth-child(even)",
      )
    )
      el.classList.add("ida-reveal-right");
    else if (el.matches(".card, .package-card, .stat-card, .admin-card"))
      el.classList.add("ida-reveal-scale");
    el.style.setProperty("--ida-reveal-delay", `${Math.min(i % 5, 4) * 65}ms`);
  });

  if (reduced || !("IntersectionObserver" in window)) {
    candidates.forEach((el) => el.classList.add("ida-visible"));
  } else {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add("ida-visible");
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0, rootMargin: "0px 0px -45px 0px" },
    );
    candidates.forEach((el) => observer.observe(el));
  }

  // Reveal content inserted later by filters, search, or admin-side rendering.
  if ("MutationObserver" in window && !reduced) {
    const liveObserver = new MutationObserver((records) => {
      records.forEach((record) =>
        record.addedNodes.forEach((node) => {
          if (!(node instanceof HTMLElement)) return;
          const targets = [];
          if (node.matches?.(revealSelectors)) targets.push(node);
          targets.push(...(node.querySelectorAll?.(revealSelectors) || []));
          targets.forEach((el) => {
            if (el.classList.contains("ida-reveal")) return;
            el.classList.add("ida-reveal");
            el.style.setProperty("--ida-reveal-delay", "0ms");
            requestAnimationFrame(() => el.classList.add("ida-visible"));
          });
        }),
      );
    });
    liveObserver.observe(document.body, { childList: true, subtree: true });
  }

  document.querySelectorAll('a[href^="#"]').forEach((link) => {
    link.addEventListener("click", (event) => {
      const id = link.getAttribute("href");
      if (!id || id === "#") return;
      const target = document.querySelector(id);
      if (!target) return;
      event.preventDefault();
      target.scrollIntoView({
        behavior: reduced ? "auto" : "smooth",
        block: "start",
      });
      if (history.replaceState) history.replaceState(null, "", id);
    });
  });

  document.querySelectorAll(".back-to-top, #backToTop").forEach((button) => {
    button.addEventListener("click", () =>
      window.scrollTo({ top: 0, behavior: reduced ? "auto" : "smooth" }),
    );
  });
})();
/* Isla De Amor — smooth theme switch motion. Kept inside existing page JS. */
(function () {
  if (window.__idaSmoothThemeMotionInstalled) return;
  window.__idaSmoothThemeMotionInstalled = true;
  var timer = 0;
  document.addEventListener(
    "click",
    function (event) {
      var toggle =
        event.target &&
        event.target.closest &&
        event.target.closest(
          "#themeToggle, #pageThemeToggle, #guestThemeToggle, .theme-toggle, [data-theme-toggle]",
        );
      if (!toggle) return;
      if (
        window.matchMedia &&
        window.matchMedia("(prefers-reduced-motion: reduce)").matches
      )
        return;
      document.body.classList.add("theme-transitioning");
      if (timer) window.clearTimeout(timer);
      timer = window.setTimeout(function () {
        document.body.classList.remove("theme-transitioning");
        timer = 0;
      }, 760);
    },
    true,
  );
  window.addEventListener("storage", function (event) {
    if (event.key !== "islaTheme" && event.key !== "adminTheme") return;
    if (
      window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches
    )
      return;
    document.body.classList.add("theme-transitioning");
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function () {
      document.body.classList.remove("theme-transitioning");
      timer = 0;
    }, 760);
  });
})();

/* Shared admin theme controller + animated ocean topography for every admin page.
   One delegated click handler prevents pages from toggling the theme twice. */
(function () {
  "use strict";
  if (window.__islaAdminSharedVisuals) return;
  window.__islaAdminSharedVisuals = true;
  const body = document.body,
    key = "adminTheme";
  const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  function getButton() {
    return document.querySelector(
      ".admin-page-header .theme-toggle, .logout-theme-toggle",
    );
  }
  function applyTheme() {
    const dark = localStorage.getItem(key) === "dark";
    body.classList.toggle("dark-mode", dark);
    body.classList.toggle("light-mode", !dark);
    const btn = getButton();
    if (btn) {
      btn.innerHTML =
        '<i class="fa-solid ' +
        (dark ? "fa-sun" : "fa-moon") +
        '" aria-hidden="true"></i><span>' +
        (dark ? "Light mode" : "Dark mode") +
        "</span>";
      btn.setAttribute("aria-pressed", String(dark));
      btn.setAttribute(
        "title",
        dark ? "Switch to light mode" : "Switch to dark mode",
      );
    }
  }
  function ensureToggle() {
    const header = document.querySelector(".admin-page-header");
    if (!header) return;
    const existing = header.querySelectorAll(".theme-toggle");
    existing.forEach((btn, index) => {
      if (index > 0) btn.remove();
    });
    if (header.querySelector(".theme-toggle")) return;
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "theme-toggle";
    btn.setAttribute("aria-label", "Toggle light and dark mode");
    header.appendChild(btn);
  }
  ensureToggle();
  applyTheme();
  document.addEventListener("click", function (event) {
    const btn = event.target.closest(
      ".admin-page-header .theme-toggle, .logout-theme-toggle",
    );
    if (!btn) return;
    localStorage.setItem(
      key,
      body.classList.contains("dark-mode") ? "light" : "dark",
    );
    applyTheme();
    window.dispatchEvent(new Event("admin:themechange"));
  });
  window.addEventListener("storage", (event) => {
    if (event.key === key) applyTheme();
  });
  window.addEventListener("admin:themechange", applyTheme);
  const canvas = document.createElement("canvas");
  canvas.className = "admin-topography-bg";
  canvas.setAttribute("aria-hidden", "true");
  canvas.id = "admin-topography-bg";
  body.prepend(canvas);
  const ctx = canvas.getContext("2d", { alpha: true });
  if (!ctx) return;
  let w = 0,
    h = 0,
    raf = 0,
    t = 0,
    last = 0,
    visible = !document.hidden;
  function resize() {
    const d = Math.min(window.devicePixelRatio || 1, 1.5);
    w = innerWidth;
    h = innerHeight;
    canvas.width = Math.round(w * d);
    canvas.height = Math.round(h * d);
    canvas.style.width = w + "px";
    canvas.style.height = h + "px";
    ctx.setTransform(d, 0, 0, d, 0, 0);
  }
  function draw(now) {
    raf = 0;
    if (!visible) return;
    if (!reduced && now - last < 45) {
      raf = requestAnimationFrame(draw);
      return;
    }
    last = now;
    t += reduced ? 0 : 0.006;
    ctx.clearRect(0, 0, w, h);
    const dark = body.classList.contains("dark-mode");
    const line = dark ? "101,184,203" : "199,166,120",
      accent = dark ? "101,184,203" : "184,92,120";
    const spacing = Math.max(32, Math.min(46, w / 28));
    for (let k = -5; k < Math.ceil(h / spacing) + 6; k++) {
      ctx.beginPath();
      for (let x = -20; x <= w + 20; x += 8) {
        const y =
          k * spacing +
          Math.sin(x * 0.006 + t * 1.7 + k * 0.45) * 22 +
          Math.cos(x * 0.003 - t + k * 0.2) * 13;
        if (x === -20) ctx.moveTo(x, y);
        else ctx.lineTo(x, y);
      }
      ctx.strokeStyle =
        "rgba(" +
        (k % 4 === 0 ? accent : line) +
        "," +
        (dark ? 0.2 : 0.17) +
        ")";
      ctx.lineWidth = k % 4 === 0 ? 1.2 : 0.8;
      ctx.stroke();
    }
    if (!reduced) raf = requestAnimationFrame(draw);
  }
  function wake() {
    if (!raf && visible) raf = requestAnimationFrame(draw);
  }
  resize();
  wake();
  window.addEventListener(
    "resize",
    () => {
      resize();
      wake();
    },
    { passive: true },
  );
  window.addEventListener("admin:themechange", () => {
    if (!reduced) {
      t += 0.2;
      wake();
    }
  });
  window.addEventListener("storage", (e) => {
    if (e.key === key) wake();
  });
  document.addEventListener("visibilitychange", () => {
    visible = !document.hidden;
    if (visible) wake();
    else if (raf) {
      cancelAnimationFrame(raf);
      raf = 0;
    }
  });
})();
