(() => {
    "use strict";

    const body = document.body;
    const mode = body.dataset.rsvpMode === "manage" ? "manage" : "guest";
    const apiUrl = "../../api/invitations.php";
    const params = new URLSearchParams(window.location.search);
    const invitationToken = params.get("token") || params.get("public") || "";
    const pageStatus = document.getElementById("rsvpPageStatus");
    const guestStatus = document.getElementById("guestRSVPStatus");
    const guestPanel = document.getElementById("guestRSVPPanel");
    const managerPanel = document.getElementById("organizerRSVPPanel");
    const guestForm = document.getElementById("guestRSVPForm");
    const responsesBody = document.getElementById("organizerRSVPBody");
    let csrfToken = "";
    let managerRefreshSequence = 0;
    let managerResponses = [];

    function setTheme(theme) {
        const isDark = theme === "dark";
        body.classList.toggle("dark-mode", isDark);
        body.classList.toggle("light-mode", !isDark);
        const toggle = document.getElementById("rsvpThemeToggle");
        toggle.setAttribute("aria-pressed", String(isDark));
        toggle.setAttribute("aria-label", isDark ? "Switch to light mode" : "Switch to dark mode");
        toggle.innerHTML = isDark
            ? '<i class="fa-regular fa-sun" aria-hidden="true"></i>'
            : '<i class="fa-regular fa-moon" aria-hidden="true"></i>';
    }

    const themeKey = mode === "manage"
        ? "islaTheme:user-" + (body.dataset.themeUserId || "guest")
        : "islaTheme:invitation-guest";
    try {
        setTheme(localStorage.getItem(themeKey) || "light");
    } catch (error) {
        setTheme("light");
    }
    document.getElementById("rsvpThemeToggle").addEventListener("click", () => {
        const next = body.classList.contains("dark-mode") ? "light" : "dark";
        setTheme(next);
        try {
            localStorage.setItem(themeKey, next);
        } catch (error) {
            showPageStatus("Theme preference could not be saved in this browser.", "error");
        }
    });
    window.addEventListener("storage", event => {
        if (event.key === themeKey) setTheme(event.newValue || "light");
    });

    function showPageStatus(message, type = "") {
        pageStatus.textContent = message;
        pageStatus.className = "rsvp-page-status" + (type ? " " + type : "");
        pageStatus.hidden = !message;
    }

    function showGuestStatus(message, type = "") {
        guestStatus.textContent = message;
        guestStatus.className = "rsvp-inline-status" + (type ? " " + type : "");
    }

    async function readJson(response) {
        let result;
        try {
            result = await response.json();
        } catch (error) {
            throw new Error("The RSVP service returned an invalid response. Please try again.");
        }
        if (!response.ok || !result || !result.success) {
            throw new Error(result?.message || "The RSVP request could not be completed.");
        }
        return result;
    }

    async function getInvitationData(query) {
        const response = await fetch(apiUrl + query, {
            credentials: "same-origin",
            cache: "no-store",
            headers: { Accept: "application/json" }
        });
        return readJson(response);
    }

    async function postInvitationData(values, csrf = "") {
        const headers = {
            "Content-Type": "application/x-www-form-urlencoded",
            Accept: "application/json"
        };
        if (csrf) headers["X-CSRF-Token"] = csrf;
        const response = await fetch(apiUrl, {
            method: "POST",
            credentials: "same-origin",
            headers,
            body: new URLSearchParams(values).toString()
        });
        return readJson(response);
    }

    function formatDate(value) {
        if (!value) return "—";
        const date = new Date(String(value).replace(" ", "T"));
        return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleString();
    }

    function setSummary(invitation) {
        const names = [invitation?.brideName, invitation?.groomName].filter(Boolean).join(" & ");
        document.getElementById("rsvpPageHeading").textContent = names ? `RSVP for ${names}` : "Wedding RSVP";
        document.getElementById("guestCoupleNames").textContent = names;
    }

    function csvCell(value) {
        let text = String(value ?? "");
        if (/^[=+\-@\t\r]/.test(text)) text = "'" + text;
        return '"' + text.replace(/"/g, '""') + '"';
    }

    function exportResponses() {
        if (!managerResponses.length) {
            showPageStatus("There are no RSVP responses to export yet.", "error");
            return;
        }
        const headings = ["Guest Name", "Email", "Response", "Guest Count", "Message", "Date Submitted"];
        const rows = managerResponses.map(response => [
            response.name,
            response.email,
            response.attendance,
            response.guests,
            response.message,
            response.createdAt
        ]);
        const csv = [headings, ...rows].map(row => row.map(csvCell).join(",")).join("\r\n");
        const objectUrl = URL.createObjectURL(new Blob(["\uFEFF" + csv], { type: "text/csv;charset=utf-8;" }));
        const link = document.createElement("a");
        link.href = objectUrl;
        link.download = "isla-de-amor-rsvp-responses.csv";
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(objectUrl), 1000);
        showPageStatus("RSVP responses exported.", "success");
    }

    function renderResponses(responses) {
        managerResponses = Array.isArray(responses) ? responses : [];
        const counts = { accepted: 0, declined: 0, maybe: 0 };
        managerResponses.forEach(response => {
            const attendance = String(response.attendance || "").toLowerCase();
            if (Object.prototype.hasOwnProperty.call(counts, attendance)) counts[attendance] += 1;
        });
        document.getElementById("acceptedCount").textContent = String(counts.accepted);
        document.getElementById("declinedCount").textContent = String(counts.declined);
        document.getElementById("maybeCount").textContent = String(counts.maybe);
        document.getElementById("totalRSVPCount").textContent = String(managerResponses.length);
        responsesBody.replaceChildren();

        if (!managerResponses.length) {
            const row = document.createElement("tr");
            const cell = document.createElement("td");
            cell.colSpan = 7;
            cell.className = "rsvp-empty-cell";
            cell.textContent = "No responses yet. New guest replies will appear here.";
            row.appendChild(cell);
            responsesBody.appendChild(row);
            return;
        }

        managerResponses.forEach(response => {
            const row = document.createElement("tr");
            [
                response.name,
                response.email,
                response.attendance,
                response.guests,
                response.message || "—",
                formatDate(response.createdAt)
            ].forEach(value => {
                const cell = document.createElement("td");
                cell.textContent = value == null ? "" : String(value);
                row.appendChild(cell);
            });
            const actions = document.createElement("td");
            const deleteButton = document.createElement("button");
            deleteButton.type = "button";
            deleteButton.className = "rsvp-delete-btn";
            deleteButton.dataset.rsvpId = String(response.id || "");
            deleteButton.innerHTML = '<i class="fa-regular fa-trash-can" aria-hidden="true"></i> Delete';
            deleteButton.setAttribute("aria-label", "Delete RSVP from " + String(response.name || "guest"));
            actions.appendChild(deleteButton);
            row.appendChild(actions);
            responsesBody.appendChild(row);
        });
    }

    async function loadManagerResponses({ quiet = false } = {}) {
        const requestSequence = ++managerRefreshSequence;
        try {
            const result = await getInvitationData("?load=1");
            if (requestSequence !== managerRefreshSequence) return false;
            if (!result.signed_in) throw new Error("Please sign in to manage invitation responses.");
            csrfToken = result.csrf_token || "";
            if (!csrfToken) throw new Error("Security token unavailable. Refresh this page and try again.");
            const invitation = result.invitation;
            if (!invitation) {
                managerResponses = [];
                renderResponses([]);
                document.getElementById("managerInvitationSummary").textContent =
                    "Create and save an invitation before guests can RSVP.";
                showPageStatus("No saved invitation was found in this account.", "error");
                return false;
            }
            const coupleNames = [invitation.brideName, invitation.groomName].filter(Boolean).join(" & ");
            document.getElementById("managerInvitationSummary").textContent =
                coupleNames ? `Responses for ${coupleNames}` : "Responses saved to your invitation.";
            renderResponses(invitation.rsvps);
            if (!quiet) showPageStatus("Your invitation responses are up to date.", "success");
            else if (pageStatus.classList.contains("error")) showPageStatus("");
            return true;
        } catch (error) {
            if (requestSequence !== managerRefreshSequence) return false;
            showPageStatus(error.message || "Could not load invitation responses.", "error");
            return false;
        }
    }

    async function initializeGuestPage() {
        const backLink = document.getElementById("backToInvitation");
        if (!invitationToken) {
            showPageStatus("This RSVP link is missing its invitation code. Please reopen the link sent by the couple.", "error");
            return;
        }
        backLink.href = "Wedding_Invitation.php?token=" + encodeURIComponent(invitationToken);
        backLink.hidden = false;
        try {
            const result = await getInvitationData("?public=" + encodeURIComponent(invitationToken));
            const invitation = result.invitation;
            if (!invitation) throw new Error("This invitation is not available.");
            setSummary(invitation);
            guestPanel.hidden = false;
            document.getElementById("rsvpPageSubheading").textContent =
                "Your response will be sent directly to the couple.";
        } catch (error) {
            showPageStatus(error.message || "This invitation could not be loaded. Please ask the couple for a current link.", "error");
        }
    }

    guestForm.addEventListener("submit", async event => {
        event.preventDefault();
        if (!invitationToken) {
            showGuestStatus("The invitation code is missing. Reopen the link sent by the couple.", "error");
            return;
        }
        if (!guestForm.reportValidity()) return;

        const submitButton = document.getElementById("submitRSVP");
        const values = {
            action: "rsvp",
            token: invitationToken,
            name: document.getElementById("guestName").value.trim(),
            email: document.getElementById("guestEmail").value.trim(),
            attendance: document.getElementById("guestAttendance").value,
            guests: document.getElementById("guestCount").value,
            message: document.getElementById("guestReplyMessage").value.trim()
        };
        submitButton.disabled = true;
        showGuestStatus("Sending your response…");
        try {
            await postInvitationData(values);
            guestForm.reset();
            document.getElementById("guestCount").value = "1";
            showGuestStatus("Thank you! Your response has been sent to the couple.", "success");
        } catch (error) {
            showGuestStatus(error.message || "Your response could not be sent. Please try again.", "error");
        } finally {
            submitButton.disabled = false;
        }
    });

    responsesBody.addEventListener("click", async event => {
        const button = event.target instanceof Element
            ? event.target.closest(".rsvp-delete-btn")
            : null;
        if (!button) return;
        const rsvpId = Number(button.dataset.rsvpId);
        if (!Number.isInteger(rsvpId) || rsvpId < 1) {
            showPageStatus("This response has no database ID and cannot be deleted.", "error");
            return;
        }
        if (!window.IslaDeleteConfirm) {
            showPageStatus("Delete confirmation is unavailable. Refresh the page and try again.", "error");
            return;
        }
        try {
            await window.IslaDeleteConfirm.run({
                title: "Delete RSVP response?",
                description: "This permanently removes the guest response from your invitation.",
                confirmLabel: "Delete RSVP",
                word: "DELETE"
            }, async () => {
                await postInvitationData({
                    action: "delete_rsvp",
                    rsvp_id: String(rsvpId),
                    confirm_word: "DELETE"
                }, csrfToken);
                if (!await loadManagerResponses({ quiet: true })) {
                    throw new Error("The response was deleted, but the updated list could not be loaded.");
                }
                showPageStatus("RSVP response deleted.", "success");
                return true;
            });
        } catch (error) {
            showPageStatus(error.message || "The RSVP could not be deleted.", "error");
        }
    });

    document.getElementById("exportRSVPs").addEventListener("click", exportResponses);

    if (mode === "manage") {
        document.getElementById("editInvitation").hidden = false;
        managerPanel.hidden = false;
        loadManagerResponses();
        window.setInterval(() => {
            if (document.visibilityState === "visible") loadManagerResponses({ quiet: true });
        }, 30000);
    } else {
        initializeGuestPage();
    }
})();
