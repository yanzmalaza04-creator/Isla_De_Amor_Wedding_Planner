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
    let list = read(),
      q = ($search.val() || "").toLowerCase(),
      date = $("#bookingDateFilter").val() || "";
    if (filter !== "All")
      list = list.filter(
        (b) => (b.status || "Pending").toLowerCase() === filter.toLowerCase(),
      );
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
        $(
          '<button type="button" class="delete-btn" title="Delete"><i class="fa-solid fa-trash"></i></button>',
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
        const itemSummary = (b.items || [])
          .map((i) => {
            return `${i.name} × ${i.quantity || 1} (₱${Number(i.total ?? i.line_total ?? 0).toLocaleString("en-PH")})`;
          })
          .join("; ");
        const d = b.bookingDetails || {};
        const packageFreebies =
          b.packageFreebies || d.weddingPackage?.freebies || [];
        const fields = {
          "Client Information": `${b.clientName || "—"} | ${b.email || "—"} | ${b.phone || "—"}`,
          "Wedding Details": `${b.weddingDate || "—"} | ${b.weddingType || "—"} | ${b.eventTime || "—"} | ${b.guests || "—"} guests`,
          "Wedding Package": b.package || b.packageName || packageItem,
          "Wedding Venue": b.venue,
          "Wedding Gown Collection": b.gown,
          "Groom Suit Collection": b.suit,
          Guests: b.guests,
          "Selected package/services": itemSummary,
          Location: b.location || b.eventLocation,
          "Choose Your Wedding Theme": b.weddingTheme || b.theme,
          "Food Packages": Array.isArray(b.foodPackages)
            ? b.foodPackages.join(", ")
            : b.foodPackage,
          "Additional Wedding Services": Array.isArray(b.otherServices)
            ? b.otherServices.join(", ")
            : b.otherServices,
          "Honeymoon Experience": Array.isArray(b.honeymoonExperience)
            ? b.honeymoonExperience.join(", ")
            : "",
          "Special Romantic Extras": Array.isArray(b.romanticExtras)
            ? b.romanticExtras.join(", ")
            : "",
          "Your Love Story": b.loveStory || d.loveStory,
          "Your Love Meter": `${Number(b.loveMeter || d.yourLoveMeter || 0)}%`,
          "Estimated Wedding Investment": money(
            b.estimatedWeddingInvestment ?? b.total,
          ),
          "Preferred Payment Method": b.paymentMethod || "Not selected",
          Notes: b.notes,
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
        if (Array.isArray(packageFreebies) && packageFreebies.length)
          fields["Package Freebies"] = packageFreebies.join(" • ");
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
        Object.entries(fields).forEach(([label, value]) => {
          if (value !== undefined && value !== "" && value !== null)
            $("<p>")
              .append(
                $("<strong>").text(label + ": "),
                document.createTextNode(String(value)),
              )
              .appendTo($details.find(".booking-details-grid"));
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
          window.IslaUI.notice("Booking confirmed. The confirmation email is queued; check the email setup and scheduled email worker.", "warning");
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
    filter = $(this).text().trim();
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
            "This permanently removes the booking and its linked booking items. Payment history may be affected. Confirm only if this record should be erased.",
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
          if (!d || !d.success)
            throw new Error(
              (d && d.message) || "The booking could not be deleted.",
            );
          await loadBookings();
        },
      ).catch(() => {});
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
        return loadBookings();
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
/* Shared Isla De Amor confirmation dialog for irreversible actions. */
(function () {
  "use strict";
  if (window.IslaDeleteConfirm) return;
  const esc = (value) =>
    String(value ?? "").replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[c],
    );
  let modal = null,
    resolver = null,
    busy = false,
    runBusy = false;
  function toast(message, type) {
    let node = document.querySelector(".ida-global-toast");
    if (!node) {
      node = document.createElement("div");
      node.className = "ida-global-toast";
      node.setAttribute("role", "status");
      document.body.appendChild(node);
    }
    node.textContent = String(message || "");
    node.dataset.type = type || "success";
    node.classList.add("visible");
    clearTimeout(node._hideTimer);
    node._hideTimer = setTimeout(() => node.classList.remove("visible"), 3600);
  }
  function ensure() {
    if (modal) return;
    modal = document.createElement("div");
    modal.className = "ida-delete-overlay";
    modal.hidden = true;
    modal.innerHTML = `<section class="ida-delete-modal" role="dialog" aria-modal="true" aria-labelledby="ida-delete-title"><div class="ida-delete-icon"><span aria-hidden="true">⌫</span></div><h2 id="ida-delete-title">Delete Confirmation?</h2><p class="ida-delete-description"></p><div class="ida-delete-typed-wrap" hidden><label for="ida-delete-word">Type <strong class="ida-delete-required-word"></strong> to confirm</label><input id="ida-delete-word" type="text" autocomplete="off" spellcheck="false"><small class="ida-delete-validation">Enter the exact confirmation word.</small></div><div class="ida-delete-actions"><button type="button" class="ida-delete-cancel">Keep / Cancel</button><button type="button" class="ida-delete-confirm" disabled><span class="ida-delete-btn-text">Confirm Delete</span><span class="ida-delete-spinner" hidden></span></button></div></section>`;
    document.body.appendChild(modal);
    const input = modal.querySelector("#ida-delete-word"),
      button = modal.querySelector(".ida-delete-confirm");
    input.addEventListener("input", () => {
      const word = modal.dataset.required || "";
      const valid = input.value.trim() === word;
      button.disabled = !valid || busy;
      modal.querySelector(".ida-delete-validation").textContent = valid
        ? "Confirmation word accepted."
        : "The word must match exactly (case-sensitive).";
    });
    modal
      .querySelector(".ida-delete-cancel")
      .addEventListener("click", () => close(false));
    modal.addEventListener("click", (e) => {
      if (e.target === modal && !busy) close(false);
    });
    modal.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && !busy) close(false);
    });
    button.addEventListener("click", () => {
      if (busy) return;
      const word = modal.dataset.required || "";
      if (word && input.value.trim() !== word) return;
      busy = true;
      button.disabled = true;
      modal.querySelector(".ida-delete-cancel").disabled = true;
      button.querySelector(".ida-delete-btn-text").textContent = "Processing…";
      button.querySelector(".ida-delete-spinner").hidden = false;
      if (modal.dataset.keepOpen === "1") {
        const done = resolver;
        resolver = null;
        if (done) done(true);
        return;
      }
      close(true);
    });
  }
  function close(value) {
    if (!modal) return;
    const done = resolver;
    resolver = null;
    busy = false;
    modal.classList.remove("is-open");
    modal.querySelector(".ida-delete-confirm").disabled = true;
    modal.querySelector(".ida-delete-cancel").disabled = false;
    modal.querySelector(".ida-delete-spinner").hidden = true;
    modal.querySelector(".ida-delete-btn-text").textContent =
      modal.dataset.confirmLabel || "Confirm Delete";
    modal.querySelector("#ida-delete-word").value = "";
    setTimeout(() => {
      modal.hidden = true;
      document.body.classList.remove("ida-delete-modal-open");
      done(value);
    }, 180);
  }
  function confirm(options = {}) {
    ensure();
    if (resolver || runBusy) return Promise.resolve(false);
    const word = options.requireWord === false ? "" : options.word || "DELETE";
    modal.dataset.required = word;
    modal.dataset.confirmLabel = options.confirmLabel || "Confirm Delete";
    modal.dataset.keepOpen = options.keepOpen ? "1" : "0";
    modal.querySelector("#ida-delete-title").textContent =
      options.title || "Delete Confirmation?";
    modal.querySelector(".ida-delete-description").textContent =
      options.description ||
      "This action cannot be undone. Please review before continuing.";
    modal.querySelector(".ida-delete-icon").innerHTML =
      options.icon || '<span aria-hidden="true">⌫</span>';
    modal.querySelector(".ida-delete-confirm").className =
      "ida-delete-confirm " + (options.dangerClass || "");
    modal.querySelector(".ida-delete-btn-text").textContent =
      options.confirmLabel || "Confirm Delete";
    modal.querySelector(".ida-delete-typed-wrap").hidden = !word;
    modal.querySelector(".ida-delete-required-word").textContent = word;
    modal.querySelector("#ida-delete-word").value = "";
    modal.querySelector(".ida-delete-validation").textContent = word
      ? "Enter the exact confirmation word."
      : "";
    modal.querySelector(".ida-delete-confirm").disabled = !!word;
    modal.hidden = false;
    document.body.classList.add("ida-delete-modal-open");
    requestAnimationFrame(() => {
      modal.classList.add("is-open");
      if (word) modal.querySelector("#ida-delete-word").focus();
      else modal.querySelector(".ida-delete-cancel").focus();
    });
    return new Promise((resolve) => {
      resolver = resolve;
    });
  }
  async function run(options, action) {
    if (runBusy) return false;
    if (!(await confirm({ ...options, keepOpen: true }))) return false;
    runBusy = true;
    try {
      const result = await action();
      close(true);
      return result;
    } catch (error) {
      close(false);
      toast(error?.message || "The action failed.", "error");
      throw error;
    } finally {
      runBusy = false;
    }
  }
  window.IslaDeleteConfirm = {
    confirm,
    run,
    success: (message) => toast(message, "success"),
    error: (message) => toast(message, "error"),
  };
})();

/* Admin notification center. Migrated from the former shared admin notifications file. */
(() => {
  "use strict";
  if (window.IslaAdminNotifications) return;
  const api = "../../api/admin_notifications.php";
  let csrf = "",
    baseline = true,
    lastIds = new Set(),
    busy = false;
  const esc = (v) =>
    String(v ?? "").replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[c],
    );
  const style = document.createElement("style");
  style.textContent = `.ida-notif-bell{position:fixed;right:20px;top:20px;z-index:1080;border:0;border-radius:50%;width:54px;height:54px;background:#d94f7d;color:#fff;box-shadow:0 8px 24px #b53a6240;font-size:20px;cursor:pointer}.ida-notif-count{position:absolute;top:-4px;right:-3px;background:#7b263f;color:#fff;border-radius:20px;min-width:20px;height:20px;padding:0 5px;font:700 11px/20px system-ui}.ida-notif-panel{position:fixed;right:20px;top:84px;width:min(380px,calc(100vw - 28px));max-height:65vh;overflow:auto;z-index:1080;background:#fffaf8;color:#513642;border:1px solid #f1c9d6;border-radius:18px;box-shadow:0 18px 48px #4c23302b;padding:14px;display:none}.ida-notif-panel.open{display:block}.ida-notif-head{display:flex;justify-content:space-between;align-items:center;gap:8px;font-weight:700;margin-bottom:8px}.ida-notif-head button{border:0;background:transparent;color:#a64a69;cursor:pointer}.ida-notif-item{display:block;text-align:left;width:100%;border:1px solid #f2dce2;background:#fff;border-radius:12px;padding:10px;margin:7px 0;color:inherit;cursor:pointer}.ida-notif-item.unread{border-color:#e9a7bd;background:#fff3f7}.ida-notif-item strong{display:block;font-size:13px}.ida-notif-item span{display:block;font-size:12px;opacity:.8;margin-top:3px}.ida-notif-empty{padding:20px;text-align:center;color:#927783;font-size:13px}.ida-notif-toast{position:fixed;top:84px;right:20px;z-index:1090;width:min(390px,calc(100vw - 28px));border:1px solid #f0c4d3;border-left:5px solid #d94f7d;border-radius:15px;background:#fffaf8;color:#513642;padding:14px 16px;box-shadow:0 14px 36px #5a2d3929;opacity:0;transform:translateY(-14px);transition:.25s;cursor:pointer}.ida-notif-toast.show{transform:translateY(0);opacity:1}@media(max-width:575px){.ida-notif-bell{right:14px;top:12px}.ida-notif-panel,.ida-notif-toast{right:14px;top:76px}}`;
  style.textContent +=
    '.ida-notif-bell{top:auto!important;right:24px!important;bottom:84px!important}.ida-notif-panel{top:auto!important;right:24px!important;bottom:146px!important}.ida-notif-toast{top:auto!important;right:24px!important;bottom:146px!important}.ida-notif-item[data-tone="danger"],.ida-notif-toast[data-tone="danger"]{background:#fff0f0!important;border-color:#dc3545!important;color:#842029!important}.ida-notif-item[data-tone="success"],.ida-notif-toast[data-tone="success"]{background:#edfff3!important;border-color:#198754!important;color:#146c43!important}.ida-notif-item[data-tone="message"],.ida-notif-toast[data-tone="message"]{background:#eef7ff!important;border-color:#0d6efd!important;color:#084298!important}@media(max-width:575px){.ida-notif-bell{right:14px!important;bottom:84px!important}.ida-notif-panel,.ida-notif-toast{right:14px!important;bottom:146px!important}}';
  const notificationToneObserver = new MutationObserver(() => {
    document
      .querySelectorAll(".ida-notif-item,.ida-notif-toast")
      .forEach((node) => {
        const text = (
          (node.dataset.type || "") +
          " " +
          node.textContent
        ).toLowerCase();
        node.dataset.tone = /cancel|declin|reject|failed|refund|delet/.test(
          text,
        )
          ? "danger"
          : /accept|confirm|approv|paid|complete|success/.test(text)
            ? "success"
            : /message|reply|inquiry|contact/.test(text)
              ? "message"
              : "general";
      });
  });
  notificationToneObserver.observe(document.body, {
    childList: true,
    subtree: true,
  });
  document.head.appendChild(style);
  const bell = document.createElement("button");
  bell.className = "ida-notif-bell";
  bell.type = "button";
  bell.title = "Notifications";
  bell.setAttribute("aria-label", "Notifications");
  bell.innerHTML = '♡<span class="ida-notif-count" hidden>0</span>';
  const panel = document.createElement("section");
  panel.className = "ida-notif-panel";
  panel.setAttribute("aria-label", "Notification center");
  panel.innerHTML =
    '<div class="ida-notif-head"><span>Notifications</span><button type="button" class="ida-notif-read">Mark all read</button></div><div class="ida-notif-list"></div>';
  document.body.append(bell, panel);
  const count = bell.querySelector(".ida-notif-count"),
    list = panel.querySelector(".ida-notif-list");
  function go(n) {
    panel.classList.remove("open");
    if (n.link) location.href = n.link;
    else if (n.booking_id || n.booking_code)
      location.href = "../pages/Bookings_admin.php";
  }
  function toast(n) {
    const t = document.createElement("div");
    t.className = "ida-notif-toast";
    t.innerHTML = `<b>${esc(n.title)}</b><small>${esc(n.body || "")}</small>`;
    document.body.appendChild(t);
    requestAnimationFrame(() => t.classList.add("show"));
    t.onclick = () => go(n);
    setTimeout(() => {
      t.classList.remove("show");
      setTimeout(() => t.remove(), 300);
    }, 7000);
  }
  function render(rows) {
    list.innerHTML = "";
    if (!rows.length) {
      list.innerHTML =
        '<div class="ida-notif-empty">No notifications yet.</div>';
      return;
    }
    rows.forEach((n) => {
      const b = document.createElement("button");
      b.type = "button";
      b.className = "ida-notif-item" + (!Number(n.is_read) ? " unread" : "");
      b.innerHTML = `<strong>${esc(n.title)}</strong><span>${esc(n.body || "")} · ${esc(n.created_at || "")}</span>`;
      b.onclick = () => {
        if (!Number(n.is_read)) markRead(n.id);
        go(n);
      };
      list.appendChild(b);
    });
  }
  async function markRead(id) {
    const fd = new FormData();
    fd.set("action", "read");
    fd.set("id", id);
    fetch(api, {
      method: "POST",
      credentials: "same-origin",
      headers: { "X-CSRF-Token": csrf },
      body: fd,
    }).catch(() => {});
  }
  async function poll() {
    if (busy || document.hidden) return;
    busy = true;
    try {
      const r = await fetch(api, {
        credentials: "same-origin",
        headers: { Accept: "application/json" },
      });
      if (r.status === 401) {
        bell.hidden = true;
        panel.hidden = true;
        return;
      }
      if (!r.ok) return;
      const d = await r.json();
      if (!d.success) return;
      csrf = d.csrf_token || csrf;
      count.textContent = d.unread > 99 ? "99+" : String(d.unread || 0);
      count.hidden = Number(d.unread || 0) === 0;
      const rows = Array.isArray(d.notifications) ? d.notifications : [];
      render(rows);
      if (baseline) {
        lastIds = new Set(rows.map((x) => String(x.id)));
        baseline = false;
      } else {
        rows
          .slice()
          .reverse()
          .forEach((n) => {
            const id = String(n.id);
            if (!lastIds.has(id)) {
              lastIds.add(id);
              toast(n);
            }
          });
        if (lastIds.size > 100)
          lastIds = new Set(rows.map((x) => String(x.id)));
      }
    } catch (_) {
    } finally {
      busy = false;
    }
  }
  bell.onclick = () => panel.classList.toggle("open");
  panel.querySelector(".ida-notif-read").onclick = () => {
    const fd = new FormData();
    fd.set("action", "read_all");
    fetch(api, {
      method: "POST",
      credentials: "same-origin",
      headers: { "X-CSRF-Token": csrf },
      body: fd,
    }).then(poll);
  };
  document.addEventListener("click", (e) => {
    if (!panel.contains(e.target) && !bell.contains(e.target))
      panel.classList.remove("open");
  });
  poll();
  setInterval(poll, 15000);
  document.addEventListener("visibilitychange", () => {
    if (!document.hidden) poll();
  });
  window.IslaAdminNotifications = { refresh: poll };
})();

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
      { threshold: 0.12, rootMargin: "0px 0px -45px 0px" },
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
