(() => {
  "use strict";
  const $ = (selector) => document.querySelector(selector);
  const days = $("#days"),
    monthTitle = $("#month"),
    dayInfo = $("#calendarDayInfo");
  const detail = $("#detail"),
    actionBox = $("#calendarDayAction");
  const nameList = $("#calendarBookingNames"),
    blockedList = $("#calendarBlockedNames");
  const holidayList = $("#calendarHolidays");
  const selectionToggle = $("#toggleDateSelection"),
    selectedCount = $("#selectedDateCount");
  const blockSelectedButton = $("#blockSelectedDates"),
    makeSelectedAvailableButton = $("#makeSelectedAvailable");
  const clearSelectedButton = $("#clearSelectedDates");
  const actionModal = $("#calendarActionModal"),
    actionTitle = $("#calendarActionTitle");
  const actionDescription = $("#calendarActionDescription"),
    actionDates = $("#calendarActionDates");
  const actionReason = $("#calendarActionReason"),
    actionReasonWrap = $("#calendarActionReasonWrap");
  const actionError = $("#calendarActionError"),
    actionConfirm = $("#calendarActionConfirm");
  const actionToast = $("#calendarActionToast");
  const calendarBookingBadge = $("[data-calendar-booking-count]");
  if (!days || !monthTitle || !dayInfo || !detail || !actionBox) return;

  const holidays = {
    "2026-01-01": ["New Yearâ€™s Day", "Regular holiday"],
    "2026-02-17": ["Chinese New Year", "Special non-working"],
    "2026-02-25": [
      "EDSA People Power Revolution Anniversary",
      "Special working",
    ],
    "2026-03-20": ["Eidâ€™l Fitr", "Regular holiday"],
    "2026-04-02": ["Maundy Thursday", "Regular holiday"],
    "2026-04-03": ["Good Friday", "Regular holiday"],
    "2026-04-04": ["Black Saturday", "Special non-working"],
    "2026-04-09": ["Araw ng Kagitingan", "Regular holiday"],
    "2026-05-01": ["Labor Day", "Regular holiday"],
    "2026-05-27": ["Eidâ€™l Adha", "Regular holiday"],
    "2026-06-12": ["Independence Day", "Regular holiday"],
    "2026-08-21": ["Ninoy Aquino Day", "Special non-working"],
    "2026-08-31": ["National Heroes Day", "Regular holiday"],
    "2026-11-01": ["All Saintsâ€™ Day", "Special non-working"],
    "2026-11-02": ["All Soulsâ€™ Day", "Special non-working"],
    "2026-11-30": ["Bonifacio Day", "Regular holiday"],
    "2026-12-08": ["Feast of the Immaculate Conception", "Special non-working"],
    "2026-12-24": ["Christmas Eve", "Special non-working"],
    "2026-12-25": ["Christmas Day", "Regular holiday"],
    "2026-12-30": ["Rizal Day", "Regular holiday"],
    "2026-12-31": ["Last Day of the Year", "Special non-working"],
    "2027-01-01": ["New Yearâ€™s Day", "Regular holiday"],
    "2027-02-06": ["Chinese New Year", "Special non-working"],
    "2027-02-25": [
      "EDSA People Power Revolution Anniversary",
      "Special working",
    ],
    "2027-03-25": ["Maundy Thursday", "Regular holiday"],
    "2027-03-26": ["Good Friday", "Regular holiday"],
    "2027-03-27": ["Black Saturday", "Special non-working"],
    "2027-04-09": ["Araw ng Kagitingan", "Regular holiday"],
    "2027-05-01": ["Labor Day", "Regular holiday"],
    "2027-06-12": ["Independence Day", "Regular holiday"],
    "2027-08-21": ["Ninoy Aquino Day", "Special non-working"],
    "2027-08-30": ["National Heroes Day", "Regular holiday"],
    "2027-11-01": ["All Saintsâ€™ Day", "Special non-working"],
    "2027-11-02": ["All Soulsâ€™ Day", "Special non-working"],
    "2027-11-30": ["Bonifacio Day", "Regular holiday"],
    "2027-12-08": ["Feast of the Immaculate Conception", "Special non-working"],
    "2027-12-24": ["Christmas Eve", "Special non-working"],
    "2027-12-25": ["Christmas Day", "Regular holiday"],
    "2027-12-30": ["Rizal Day", "Regular holiday"],
    "2027-12-31": ["Last Day of the Year", "Special non-working"],
  };
  let view = new Date();
  view.setDate(1);
  let bookings = [],
    byDate = new Map(),
    blockedDates = new Map(),
    selectedDate = "";
  let calendarRequestSequence = 0;
  let selectionMode = false;
  const selectedDates = new Set();
  const keyFor = (year, month, day) =>
    `${year}-${String(month + 1).padStart(2, "0")}-${String(day).padStart(2, "0")}`;
  const monthItems = (items) =>
    items.filter((item) => {
      const d = new Date(`${item.date}T12:00:00`);
      return (
        d.getFullYear() === view.getFullYear() &&
        d.getMonth() === view.getMonth()
      );
    });
  const addListMessage = (list, message) => {
    list.replaceChildren();
    const li = document.createElement("li");
    li.textContent = message;
    list.append(li);
  };

  function updateSelectionControls() {
    const count = selectedDates.size;
    const selectedBlockedCount = [...selectedDates].filter((date) =>
      blockedDates.has(date),
    ).length;
    const selectedOpenCount = [...selectedDates].filter(
      (date) => !blockedDates.has(date),
    ).length;
    if (selectedCount)
      selectedCount.textContent = `${count} date${count === 1 ? "" : "s"} selected`;
    if (blockSelectedButton)
      blockSelectedButton.disabled = selectedOpenCount === 0;
    if (makeSelectedAvailableButton)
      makeSelectedAvailableButton.disabled = selectedBlockedCount === 0;
    if (clearSelectedButton) clearSelectedButton.disabled = count === 0;
  }

  function toggleDate(key) {
    if (byDate.has(key)) {
      dayInfo.textContent =
        "This date already has a booking, so its availability cannot be changed here.";
      return;
    }
    if (selectedDates.has(key)) selectedDates.delete(key);
    else if (selectedDates.size < 62) selectedDates.add(key);
    else {
      dayInfo.textContent = "You can select up to 62 dates at a time.";
      return;
    }
    updateSelectionControls();
    draw();
  }

  function showDetail(key) {
    selectedDate = key;
    actionBox.replaceChildren();
    const title = document.createElement("strong");
    title.textContent = new Date(`${key}T12:00:00`).toLocaleDateString(
      undefined,
      { dateStyle: "full" },
    );
    const names = byDate.get(key) || [],
      blocked = blockedDates.get(key);
    const status = document.createElement("span");
    status.className = "calendar-selected-status";
    status.textContent = names.length
      ? ` â€” Booked by ${names.join(", ")}`
      : blocked
        ? ` â€” Admin marked unavailable${blocked.reason ? `: ${blocked.reason}` : ""}`
        : " â€” No booking recorded";
    dayInfo.replaceChildren(title, status);
    if (holidays[key]) {
      const holiday = document.createElement("span");
      holiday.className = "calendar-detail-holiday";
      holiday.textContent = ` Â· ${holidays[key][0]} (${holidays[key][1]})`;
      dayInfo.append(holiday);
    }
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    if (!names.length && (blocked || new Date(`${key}T12:00:00`) >= today)) {
      const button = document.createElement("button");
      button.type = "button";
      button.className = "calendar-block-action";
      button.textContent = blocked ? "Make date available" : "Mark unavailable";
      button.addEventListener("click", () =>
        openAvailabilityDialog([key], blocked ? "unblock" : "block"),
      );
      actionBox.append(button);
    }
  }

  function drawLists() {
    const monthBookings = monthItems(bookings);
    nameList.replaceChildren();
    if (!monthBookings.length)
      addListMessage(nameList, "No bookings for this month.");
    monthBookings.forEach((item) => {
      const li = document.createElement("li"),
        date = document.createElement("time"),
        name = document.createElement("strong");
      date.dateTime = item.date;
      date.textContent = new Date(`${item.date}T12:00:00`).toLocaleDateString(
        undefined,
        { month: "short", day: "numeric", year: "numeric" },
      );
      name.textContent = item.name;
      li.append(date, name);
      nameList.append(li);
    });
    const monthBlocks = monthItems([...blockedDates.values()]);
    blockedList.replaceChildren();
    if (!monthBlocks.length)
      addListMessage(blockedList, "No admin blocked dates this month.");
    monthBlocks.forEach((item) => {
      const li = document.createElement("li"),
        date = document.createElement("time"),
        reason = document.createElement("strong");
      date.dateTime = item.date;
      date.textContent = new Date(`${item.date}T12:00:00`).toLocaleDateString(
        undefined,
        { month: "short", day: "numeric", year: "numeric" },
      );
      reason.textContent = item.reason || "Unavailable";
      li.append(date, reason);
      blockedList.append(li);
    });
    const monthHolidays = Object.entries(holidays).filter(([key]) => {
      const d = new Date(`${key}T12:00:00`);
      return (
        d.getFullYear() === view.getFullYear() &&
        d.getMonth() === view.getMonth()
      );
    });
    holidayList.replaceChildren();
    if (!monthHolidays.length)
      addListMessage(holidayList, "No listed national holidays this month.");
    monthHolidays.forEach(([key, info]) => {
      const li = document.createElement("li"),
        date = document.createElement("time"),
        label = document.createElement("strong");
      date.dateTime = key;
      date.textContent = new Date(`${key}T12:00:00`).toLocaleDateString(
        undefined,
        { month: "short", day: "numeric" },
      );
      label.textContent = `${info[0]} Â· ${info[1]}`;
      li.append(date, label);
      holidayList.append(li);
    });
  }

  function draw() {
    const year = view.getFullYear(),
      month = view.getMonth();
    monthTitle.textContent = view.toLocaleDateString(undefined, {
      month: "long",
      year: "numeric",
    });
    days.replaceChildren();
    for (let i = 0; i < new Date(year, month, 1).getDay(); i++) {
      const blank = document.createElement("span");
      blank.className = "empty";
      days.append(blank);
    }
    const now = new Date();
    for (let day = 1; day <= new Date(year, month + 1, 0).getDate(); day++) {
      const key = keyFor(year, month, day),
        booked = byDate.has(key),
        blocked = blockedDates.has(key),
        holiday = holidays[key];
      const button = document.createElement("button");
      button.type = "button";
      button.className = `day${booked ? " booked" : ""}${blocked ? " blocked" : ""}${holiday ? " holiday" : ""}${selectedDate === key ? " selected" : ""}${selectedDates.has(key) ? " multi-selected" : ""}`;
      if (key === keyFor(now.getFullYear(), now.getMonth(), now.getDate()))
        button.classList.add("today");
      const numeral = document.createElement("span");
      numeral.className = "calendar-day-number";
      numeral.textContent = String(day);
      button.append(numeral);
      const labels = [];
      if (booked) labels.push("Booked");
      else if (blocked) labels.push("Unavailable");
      if (holiday) labels.push(holiday[0]);
      if (labels.length) {
        const marker = document.createElement("small");
        marker.className = "calendar-day-marker";
        marker.textContent = labels.join(" Â· ");
        button.append(marker);
      }
      button.title = [
        booked
          ? `Booked: ${(byDate.get(key) || []).join(", ")}`
          : blocked
            ? `Unavailable${blocked.reason ? `: ${blocked.reason}` : ""}`
            : "",
        holiday ? `${holiday[0]} â€” ${holiday[1]}` : "",
      ]
        .filter(Boolean)
        .join(" | ");
      button.setAttribute(
        "aria-label",
        `${key}${button.title ? `, ${button.title}` : ""}`,
      );
      button.setAttribute("aria-pressed", String(selectedDates.has(key)));
      button.addEventListener("click", () => {
        if (selectionMode) toggleDate(key);
        else {
          showDetail(key);
          draw();
        }
      });
      days.append(button);
    }
    drawLists();
  }

  let pendingAvailability = null;
  function openAvailabilityDialog(dates, action, bulk = false) {
    pendingAvailability = { dates, action, bulk };
    const blocking = action === "block";
    const count = dates.length;
    actionTitle.textContent = blocking
      ? count > 1
        ? `Mark ${count} dates unavailable?`
        : "Mark this date unavailable?"
      : count > 1
        ? `Make ${count} dates available again?`
        : "Make this date available again?";
    actionDescription.textContent = blocking
      ? "Customers will not be able to book the selected date" +
        (count > 1 ? "s." : ".")
      : "Customers will be able to book the selected date" +
        (count > 1 ? "s again." : " again.");
    actionDates.textContent = dates
      .map((date) =>
        new Date(`${date}T12:00:00`).toLocaleDateString(undefined, {
          dateStyle: "medium",
        }),
      )
      .join(" Â· ");
    actionReasonWrap.hidden = !blocking;
    actionReason.value = "";
    actionError.textContent = "";
    actionConfirm.textContent = blocking
      ? "Mark unavailable"
      : "Make available";
    actionConfirm.disabled = false;
    actionModal.showModal();
    if (blocking) actionReason.focus();
    else actionConfirm.focus();
  }

  function closeAvailabilityDialog() {
    pendingAvailability = null;
    actionModal.close();
  }

  function showActionToast(message, isError = false) {
    actionToast.textContent = message;
    actionToast.classList.toggle("is-error", isError);
    actionToast.classList.add("is-visible");
    window.clearTimeout(showActionToast.timer);
    showActionToast.timer = window.setTimeout(
      () => actionToast.classList.remove("is-visible"),
      4000,
    );
  }

  async function changeAvailability() {
    if (!pendingAvailability) return;
    const { dates, action, bulk } = pendingAvailability;
    const reason = action === "block" ? actionReason.value.trim() : "";
    actionConfirm.disabled = true;
    actionConfirm.textContent = "Savingâ€¦";
    try {
      const response = await fetch("../../api/admin_calendar_blocks.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": window.calendarCsrfToken || "",
        },
        body: JSON.stringify({
          action,
          ...(bulk ? { dates } : { date: dates[0] }),
          reason,
        }),
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        actionError.textContent =
          result.message || "Could not update the selected date.";
        actionConfirm.disabled = false;
        actionConfirm.textContent =
          action === "block" ? "Mark unavailable" : "Make available";
        return;
      }
      const message = result.message || "Calendar availability updated.";
      if (bulk) {
        selectedDates.clear();
        updateSelectionControls();
      }
      closeAvailabilityDialog();
      await loadCalendar();
      if (!bulk) showDetail(dates[0]);
      showActionToast(message);
    } catch (_) {
      actionError.textContent = "Calendar update failed. Please try again.";
      actionConfirm.disabled = false;
      actionConfirm.textContent =
        action === "block" ? "Mark unavailable" : "Make available";
    }
  }

  async function loadCalendar() {
    const requestId = ++calendarRequestSequence;
    try {
      const response = await fetch("../../api/admin_booking_calendar.php", {
        cache: "no-store",
      });
      const data = await response.json();
      if (!response.ok || !data.success)
        throw new Error(data.message || "Calendar data could not be loaded.");
      if (requestId !== calendarRequestSequence) return;
      bookings = (data.bookings || []).sort(
        (a, b) => a.date.localeCompare(b.date) || a.name.localeCompare(b.name),
      );
      if (calendarBookingBadge) {
        const count = bookings.length;
        calendarBookingBadge.textContent = count > 99 ? "99+" : String(count);
        calendarBookingBadge.hidden = count < 1;
        calendarBookingBadge.title = `${count} active booking${count === 1 ? "" : "s"}`;
      }
      byDate = new Map();
      bookings.forEach((item) => {
        if (!byDate.has(item.date)) byDate.set(item.date, []);
        byDate.get(item.date).push(item.name);
      });
      blockedDates = new Map(
        (data.blockedDates || []).map((item) => [item.date, item]),
      );
      draw();
      if (selectedDate) showDetail(selectedDate);
    } catch (error) {
      if (requestId !== calendarRequestSequence) return;
      addListMessage(
        nameList,
        "Could not load bookings. Refresh the page or check admin access.",
      );
      addListMessage(blockedList, "Unavailable dates could not be loaded.");
      dayInfo.textContent = error.message || "Could not load calendar data.";
      draw();
    }
  }

  $("#prev").addEventListener("click", () => {
    view.setMonth(view.getMonth() - 1);
    draw();
  });
  $("#next").addEventListener("click", () => {
    view.setMonth(view.getMonth() + 1);
    draw();
  });
  if (selectionToggle)
    selectionToggle.addEventListener("click", () => {
      selectionMode = !selectionMode;
      selectionToggle.setAttribute("aria-pressed", String(selectionMode));
      selectionToggle.innerHTML = selectionMode
        ? '<i class="fa-solid fa-check" aria-hidden="true"></i> Done selecting'
        : '<i class="fa-regular fa-square-check" aria-hidden="true"></i> Select multiple dates';
      if (!selectionMode && !selectedDates.size) draw();
    });
  if (clearSelectedButton)
    clearSelectedButton.addEventListener("click", () => {
      selectedDates.clear();
      updateSelectionControls();
      draw();
    });
  if (blockSelectedButton)
    blockSelectedButton.addEventListener("click", () => {
      const dates = [...selectedDates]
        .filter((date) => !blockedDates.has(date))
        .sort();
      if (dates.length) openAvailabilityDialog(dates, "block", true);
    });
  if (makeSelectedAvailableButton)
    makeSelectedAvailableButton.addEventListener("click", () => {
      const dates = [...selectedDates]
        .filter((date) => blockedDates.has(date))
        .sort();
      if (dates.length) openAvailabilityDialog(dates, "unblock", true);
    });
  actionConfirm.addEventListener("click", changeAvailability);
  $("#calendarActionCancel").addEventListener("click", closeAvailabilityDialog);
  $("#calendarActionClose").addEventListener("click", closeAvailabilityDialog);
  actionModal.addEventListener("cancel", () => {
    pendingAvailability = null;
  });
  actionModal.addEventListener("click", (event) => {
    if (event.target === actionModal) closeAvailabilityDialog();
  });
  updateSelectionControls();
  loadCalendar();
  draw();
  window.setInterval(loadCalendar, 20000);
  document.addEventListener("visibilitychange", () => {
    if (!document.hidden) loadCalendar();
  });

  const themeToggle = $("#calendarThemeToggle");
  const themeKey = "adminTheme";
  const setTheme = (dark, persist = false) => {
    document.body.classList.toggle("dark-mode", dark);
    document.body.classList.toggle("light-mode", !dark);
    themeToggle.querySelector("i").className = dark
      ? "fa-solid fa-sun"
      : "fa-solid fa-moon";
    themeToggle.querySelector("span").textContent = dark
      ? "Light mode"
      : "Dark mode";
    themeToggle.setAttribute("aria-pressed", String(dark));
    themeToggle.title = dark ? "Switch to light mode" : "Switch to dark mode";
    if (persist) {
      try {
        localStorage.setItem(themeKey, dark ? "dark" : "light");
      } catch (_) {}
    }
  };
  try {
    setTheme(localStorage.getItem(themeKey) === "dark");
  } catch (_) {
    setTheme(false);
  }
  themeToggle.addEventListener("click", () => {
    setTheme(!document.body.classList.contains("dark-mode"), true);
    window.dispatchEvent(new Event("admin:themechange"));
  });
  window.addEventListener("storage", (event) => {
    if (event.key === themeKey) setTheme(event.newValue === "dark");
  });

  const open = $(".sidebar-toggle"),
    backdrop = $(".sidebar-backdrop");
  const closeSidebar = () => {
    document.body.classList.remove("sidebar-open");
    open.setAttribute("aria-expanded", "false");
    backdrop.hidden = true;
  };
  open.addEventListener("click", () => {
    document.body.classList.add("sidebar-open");
    open.setAttribute("aria-expanded", "true");
    backdrop.hidden = false;
  });
  backdrop.addEventListener("click", closeSidebar);
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") closeSidebar();
  });

  window.ISLA_ADMIN_NOTIFICATION_HOOKS = {
    bellSelector: "#calendarNotifBell",
    panelSelector: "#calendarNotifPanel",
    listSelector: "#calendarNotifItems",
    toastRegionSelector: "#calendarNotifLive",
    onInboxNotification(notification) {
      if (notification.type === "booking" || notification.booking_id) {
        loadCalendar();
      }
    },
  };
})();
