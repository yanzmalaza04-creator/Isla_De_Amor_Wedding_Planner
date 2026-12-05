/* ============================================================
   ISLA DE AMOR — MY PROFILE JAVASCRIPT
   Complete • Consolidated • Responsive • LocalStorage Connected

FEATURES:
   1. Login protection
   2. Load and edit profile information
   3. Profile photo upload and persistence
   4. Wedding booking summary
   5. Latest booking details
   6. Booking countdown and reminder
   7. Recent bookings
   8. Booking history navigation
   9. Book Now navigation
   10. Profile completion progress
   11. Messages and admin reply counts
   12. Supports array/object booking storage

FIXED:
   - LOGIN_PAGE -> "Login.php" (dati "Login.php" = 404!)
   - Location fallback -> General Luna default, hindi "Not Provided"
============================================================ */

document.addEventListener("DOMContentLoaded", () => {
    "use strict";

/* ========================================================
       1. CONFIGURATION
    ======================================================== */

/* FIXED: My_profile.php ay nasa pages/ folder,
       kaya ../ para sa root files. Login.php ay lumang
       filename na hindi na umiiral. */
    const LOGIN_PAGE = "Login.php";
    const BOOK_NOW_PAGE = "Book_Now.php";
    const BOOKINGS_PAGE = "My_bookings.php";
    const SERVICES_PAGE = "Services.php";
    const CONTACT_PAGE = "Contact_Us.php";

/* FIXED: default location ng Isla De Amor, hindi "Not Provided" */
    const DEFAULT_LOCATION = "General Luna, Siargao Island, Philippines";

/* DATABASE: the profile is stored in MySQL. localStorage stays as an
   instant cache so the page paints immediately, but api/profile.php is
   the source of truth — an edit survives logout, refresh and another
   device. */
    const PROFILE_API = "../../api/profile.php";
    const BOOKINGS_API = "../../api/bookings.php";
    let profileCsrfToken = "";
    let profileLoadPromise = null;
    let databaseBookings = null;

    function syncProfileFromDatabase() {
        return fetch(PROFILE_API + "?load=1", {
            credentials: "same-origin",
            headers: { Accept: "application/json" }
        })
            .then(response => response.json())
            .then(data => {
                if (!data || !data.success || data.signed_in !== true || !data.profile) {
                    return;
                }

                profileCsrfToken = data.csrf_token || "";

                const profile = data.profile;

                localStorage.setItem("userName", profile.name || "");
                localStorage.setItem("userEmail", profile.email || "");
                localStorage.setItem("userPhone", profile.phone || "");
                localStorage.setItem("userLocation", profile.location || "");

                currentUser = {
                    name: profile.name || "",
                    email: profile.email || "",
                    phone: profile.phone || "",
                    location: profile.location || "",
                    photo: profile.photo || ""
                };
                loadSavedProfilePhoto();

                renderProfile();
                renderProfileCompletion();
            })
            .catch(error => {
                console.warn("Profile could not be synced from the database:", error);
            });
    }

    async function saveProfileToDatabase(updates) {
        if (!profileCsrfToken && profileLoadPromise) {
            await profileLoadPromise;
        }
        if (!profileCsrfToken) {
            throw new Error("Your secure session is unavailable. Refresh this page and try again.");
        }

        const body = new URLSearchParams();
        body.set("action", "update");
        body.set("name", updates.name !== undefined ? updates.name : currentUser.name);
        body.set("phone", updates.phone !== undefined ? updates.phone : currentUser.phone);
        body.set("location", updates.location !== undefined ? updates.location : currentUser.location);

        const response = await fetch(PROFILE_API, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded",
                "X-CSRF-Token": profileCsrfToken,
                Accept: "application/json"
            },
            body: body.toString()
        });
        const data = await response.json();
        if (!response.ok || !data || !data.success) {
            throw new Error((data && data.message) || "Your profile could not be saved.");
        }
        return data;
    }

const $ = (selector, parent = document) =>
        parent.querySelector(selector);

const $$ = (selector, parent = document) =>
        [...parent.querySelectorAll(selector)];

const getElement = id =>
        document.getElementById(id);

const readStorage = (key, fallback = null) => {
        try {
            const value = localStorage.getItem(key);

if (value === null) {
                return fallback;
            }

return JSON.parse(value);
        } catch (error) {
            console.warn(`Unable to read "${key}" from storage.`, error);
            return fallback;
        }
    };

const saveStorage = (key, value) => {
        try {
            localStorage.setItem(key, JSON.stringify(value));
            return true;
        } catch (error) {
            console.error(`Unable to save "${key}" to storage.`, error);
            return false;
        }
    };

const getText = (value, fallback = "Not Provided") => {
        if (value === null || value === undefined) {
            return fallback;
        }

const text = String(value).trim();
        return text || fallback;
    };

const setText = (id, value) => {
        const element = getElement(id);

if (element) {
            element.textContent = value ?? "";
        }
    };

const setValue = (id, value) => {
        const element = getElement(id);

if (element) {
            element.value = value ?? "";
        }
    };

const formatCurrency = amount => {
        const number = Number(amount);

return `₱${(Number.isFinite(number) ? number : 0)
            .toLocaleString("en-PH", {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            })}`;
    };

const normalizeStatus = status =>
        String(status || "Pending").trim().toLowerCase();

const isCancelled = booking =>
        normalizeStatus(booking.status) === "cancelled";

const getBookingDate = booking =>
        booking.weddingDate ||
        booking.eventDate ||
        booking.bookingDate ||
        booking.date ||
        "";

const getBookingVenue = booking =>
        booking.venue ||
        booking.venueName ||
        booking.location ||
        "";

const getBookingPackage = booking =>
        booking.packageName ||
        booking.package ||
        booking.weddingPackage ||
        booking.selectedPackage ||
        booking.title ||
        "";

const getBookingGuests = booking =>
        booking.guests ??
        booking.guestCount ??
        booking.numberOfGuests ??
        0;

const getBookingTotal = booking =>
        booking.total ??
        booking.totalPrice ??
        booking.totalAmount ??
        booking.amount ??
        booking.price ??
        0;

const getBookingId = booking =>
        String(
            booking.id ??
            booking.bookingId ??
            booking.referenceNumber ??
            ""
        );

/* ========================================================
       2. LOGIN CHECK
       (Backup lang ito — ang PHP guard sa My_profile.php
        ang pangunahing proteksyon. Pero kapag na-trigger,
        tama na ang redirect path ngayon.)
    ======================================================== */

if (localStorage.getItem("isLoggedIn") !== "true") {
        window.location.href = LOGIN_PAGE;
        return;
    }

/* ========================================================
       3. CURRENT USER INFORMATION
    ======================================================== */

let currentUser = {
        name: localStorage.getItem("userName") || "",
        email: localStorage.getItem("userEmail") || "",
        phone: localStorage.getItem("userPhone") || "",
        location: localStorage.getItem("userLocation") || ""
    };

const getCurrentUserEmail = () =>
        String(currentUser.email || "").trim().toLowerCase();

async function updateStoredUser(updates) {
        await saveProfileToDatabase(updates);

        currentUser = {
            ...currentUser,
            ...updates
        };

if (updates.name !== undefined) {
            localStorage.setItem("userName", updates.name);
        }

if (updates.email !== undefined) {
            localStorage.setItem("userEmail", updates.email);
        }

if (updates.phone !== undefined) {
            localStorage.setItem("userPhone", updates.phone);
        }

if (updates.location !== undefined) {
            localStorage.setItem("userLocation", updates.location);
        }

renderProfile();
        renderProfileCompletion();

    }

/* ========================================================
       4. PROFILE DISPLAY
    ======================================================== */

function renderProfile() {
        const name = getText(currentUser.name, "Guest User");
        const email = getText(currentUser.email, "Not Provided");
        const phone = getText(currentUser.phone, "Not Provided");

/* FIXED: General Luna default, hindi "Not Provided" */
        const location = getText(currentUser.location, DEFAULT_LOCATION);

// Profile heading
        const displayName = getElement("displayName");

if (displayName) {
            displayName.textContent = name;
        }

// Support both profile header structures.
        const profileHeader = $(".profile-header h2");

if (profileHeader && !displayName) {
            profileHeader.textContent = name;
        }

// Personal information
        setText("profileName", name);
        setText("profileEmail", email);
        setText("profilePhone", phone);
        setText("profileLocation", location);

// Support the original info-box layout.
        const infoBoxes = $$(".info-box p");

if (infoBoxes[0]) infoBoxes[0].textContent = name;
        if (infoBoxes[1]) infoBoxes[1].textContent = email;
        if (infoBoxes[2]) infoBoxes[2].textContent = phone;
        if (infoBoxes[3]) infoBoxes[3].textContent = location;

// Keep edit form values synchronized.
        setValue("editName", currentUser.name);
        setValue("editEmail", currentUser.email);
        setValue("editPhone", currentUser.phone);
        setValue("editLocation", currentUser.location);
    }

/* ========================================================
       5. BOOKING STORAGE NORMALIZATION
    ======================================================== */

function getAllStoredBookings() {
        const raw = readStorage("bookings", []);

if (Array.isArray(raw)) {
            return raw
                .filter(item => item && typeof item === "object")
                .map((booking, index) => ({
                    ...booking,
                    id: getBookingId(booking) || `booking-${index + 1}`
                }));
        }

if (raw && typeof raw === "object") {
            const normalized = [];

Object.entries(raw).forEach(([key, value]) => {
                if (Array.isArray(value)) {
                    value.forEach((booking, index) => {
                        if (booking && typeof booking === "object") {
                            normalized.push({
                                ...booking,
                                userEmail:
                                    booking.userEmail ||
                                    booking.email ||
                                    key,
                                id:
                                    getBookingId(booking) ||
                                    `${key}-booking-${index + 1}`
                            });
                        }
                    });

return;
                }

if (value && typeof value === "object") {
                    normalized.push({
                        ...value,
                        userEmail:
                            value.userEmail ||
                            value.email ||
                            key,
                        id: getBookingId(value) || key
                    });
                }
            });

return normalized;
        }

return [];
    }

function bookingBelongsToCurrentUser(booking) {
        const currentEmail = getCurrentUserEmail();

const bookingEmail = String(
            booking.userEmail ||
            booking.email ||
            booking.customerEmail ||
            ""
        ).trim().toLowerCase();

const currentUserId = String(
            localStorage.getItem("currentUserId") || ""
        ).trim();

const bookingUserId = String(
            booking.userId ||
            booking.customerId ||
            booking.ownerId ||
            ""
        ).trim();

// Prefer email matching when an email is available.
        if (currentEmail && bookingEmail) {
            return currentEmail === bookingEmail;
        }

// Otherwise, match a saved user ID.
        if (currentUserId && bookingUserId) {
            return currentUserId === bookingUserId;
        }

// Do not show unowned bookings to an unidentified user.
        return false;
    }

function getCurrentUserBookings() {
        const bookings = Array.isArray(databaseBookings)
            ? databaseBookings
            : getAllStoredBookings();

        return bookings
            .filter(bookingBelongsToCurrentUser)
            .filter(booking => !isCancelled(booking));
    }

    async function syncBookingsFromDatabase() {
        try {
            const response = await fetch(BOOKINGS_API + "?list=1", {
                credentials: "same-origin",
                headers: { Accept: "application/json" }
            });
            const data = await response.json();
            if (!response.ok || !data || !data.success) {
                throw new Error((data && data.message) || "Bookings could not be loaded.");
            }
            if (data.signed_in !== true) {
                databaseBookings = [];
                renderBookingSummary();
                return;
            }

            const currentUserId = localStorage.getItem("currentUserId") || "";
            databaseBookings = Array.isArray(data.bookings)
                ? data.bookings.map(booking => ({
                    ...booking,
                    userEmail: booking.email || booking.userEmail || "",
                    userId: String(booking.userId || currentUserId)
                }))
                : [];
            try {
                localStorage.setItem("bookings", JSON.stringify(databaseBookings));
            } catch (error) {
                console.warn("Bookings loaded, but the browser cache could not be updated.", error);
            }
            renderBookingSummary();
        } catch (error) {
            console.warn("Bookings could not be synced from the database:", error);
        }
    }

function sortBookingsByDate(bookings) {
        return [...bookings].sort((a, b) => {
            const dateA = new Date(getBookingDate(a) || 0).getTime();
            const dateB = new Date(getBookingDate(b) || 0).getTime();

const safeA = Number.isNaN(dateA) ? 0 : dateA;
            const safeB = Number.isNaN(dateB) ? 0 : dateB;

return safeB - safeA;
        });
    }

/* ========================================================
       6. WEDDING DATE COUNTDOWN
    ======================================================== */

function getDaysUntilWedding(dateValue) {
        if (!dateValue) {
            return null;
        }

const targetDate = new Date(dateValue);

if (Number.isNaN(targetDate.getTime())) {
            return null;
        }

const today = new Date();

today.setHours(0, 0, 0, 0);
        targetDate.setHours(0, 0, 0, 0);

return Math.ceil(
            (targetDate.getTime() - today.getTime()) /
            (1000 * 60 * 60 * 24)
        );
    }

function showWeddingReminder(booking, daysLeft) {
        if (
            daysLeft === null ||
            daysLeft <= 0 ||
            daysLeft > 30
        ) {
            return;
        }

const bookingId = getBookingId(booking);

if (!bookingId) {
            return;
        }

const reminderKey =
            `weddingReminder_${getCurrentUserEmail()}_${bookingId}`;

if (localStorage.getItem(reminderKey)) {
            return;
        }

window.IslaUI.notice(
            `💍 Your wedding is ${daysLeft} day${daysLeft === 1 ? "" : "s"} away!`
        );

localStorage.setItem(reminderKey, "shown");
    }

/* ========================================================
       7. LATEST BOOKING SUMMARY
    ======================================================== */

function renderBookingSummary() {
        const bookings = getCurrentUserBookings();
        const sortedBookings = sortBookingsByDate(bookings);

// Total active bookings
        setText("totalBookings", String(bookings.length));

const latestBooking = sortedBookings[0];

if (!latestBooking) {
            setText("profileWeddingDate", "Not Booked Yet");
            setText("profileVenue", "Not Booked Yet");
            setText("profileGuests", "0 Guests");
            setText("profilePackage", "No Package Selected");
            setText("profileBookingStatus", "No Active Booking");
            setText("daysLeft", "0");

renderRecentBookings(bookings);
            renderProfileCompletion();

return;
        }

const weddingDate = getBookingDate(latestBooking);
        const venue = getBookingVenue(latestBooking);
        const packageName = getBookingPackage(latestBooking);
        const guests = getBookingGuests(latestBooking);
        const status = getText(latestBooking.status, "Pending");

setText(
            "profileWeddingDate",
            weddingDate ? formatDisplayDate(weddingDate) : "Not Set"
        );

setText(
            "profileVenue",
            getText(venue, "Not Selected")
        );

setText(
            "profileGuests",
            `${Number(guests) || 0} Guests`
        );

setText(
            "profilePackage",
            getText(packageName, "No Package Selected")
        );

setText("profileBookingStatus", status);

const daysLeft = getDaysUntilWedding(weddingDate);

setText(
            "daysLeft",
            daysLeft === null ? "0" : String(Math.max(daysLeft, 0))
        );

showWeddingReminder(latestBooking, daysLeft);

renderRecentBookings(bookings);
        renderProfileCompletion();
    }

function formatDisplayDate(dateValue) {
        const date = new Date(dateValue);

if (Number.isNaN(date.getTime())) {
            return String(dateValue);
        }

return date.toLocaleDateString("en-PH", {
            year: "numeric",
            month: "long",
            day: "numeric"
        });
    }

/* ========================================================
       8. RECENT BOOKINGS LIST
    ======================================================== */

function renderRecentBookings(bookings) {
        const bookingList = getElement("bookingList");

if (!bookingList) {
            return;
        }

bookingList.replaceChildren();

const recentBookings = sortBookingsByDate(bookings).slice(0, 5);

if (recentBookings.length === 0) {
            const emptyItem = document.createElement("li");
            emptyItem.className = "empty-booking-message";
            emptyItem.textContent = "No bookings yet.";

bookingList.appendChild(emptyItem);
            return;
        }

recentBookings.forEach(booking => {
            const item = document.createElement("li");
            item.className = "recent-booking-item";

const details = document.createElement("div");
            details.className = "recent-booking-details";

const title = document.createElement("strong");
            title.textContent = getText(
                getBookingVenue(booking) ||
                getBookingPackage(booking),
                "Wedding Booking"
            );

const date = document.createElement("small");
            const weddingDate = getBookingDate(booking);

date.textContent = weddingDate
                ? formatDisplayDate(weddingDate)
                : getText(booking.status, "Pending");

const amount = document.createElement("span");
            amount.className = "recent-booking-total";
            amount.textContent = formatCurrency(getBookingTotal(booking));

details.append(title, date);
            item.append(details, amount);

bookingList.appendChild(item);
        });
    }

/* ========================================================
       9. PROFILE COMPLETION
    ======================================================== */

function renderProfileCompletion() {
        let completion = 0;

if (String(currentUser.name || "").trim()) {
            completion += 25;
        }

if (String(currentUser.email || "").trim()) {
            completion += 25;
        }

if (String(currentUser.phone || "").trim()) {
            completion += 25;
        }

if (getCurrentUserBookings().length > 0) {
            completion += 25;
        }

setText("completionPercent", `${completion}%`);
        setText("progressText", `${completion}% Complete`);

const progressFill = getElement("progressFill");

if (progressFill) {
            progressFill.style.width = `${completion}%`;
            progressFill.setAttribute("aria-valuenow", String(completion));
        }
    }

/* ========================================================
       10. EDIT PROFILE PANEL
    ======================================================== */

const editProfileBtn = getElement("editProfileBtn");
    const editPanel = getElement("editProfilePanel");
    const editForm = getElement("profileEditForm");
    const cancelEditBtn = getElement("cancelEditBtn");

function openEditPanel() {
        if (!editPanel) {
            return;
        }

setValue("editName", currentUser.name);
        setValue("editEmail", currentUser.email);
        setValue("editPhone", currentUser.phone);
        setValue("editLocation", currentUser.location);

editPanel.hidden = false;
        editPanel.classList.add("active");

if (editProfileBtn) {
            editProfileBtn.setAttribute("aria-expanded", "true");
        }

const firstInput = getElement("editName");

if (firstInput) {
            firstInput.focus();
        }
    }

function closeEditPanel() {
        if (!editPanel) {
            return;
        }

editPanel.classList.remove("active");
        editPanel.hidden = true;

if (editProfileBtn) {
            editProfileBtn.setAttribute("aria-expanded", "false");
        }
    }

if (editProfileBtn) {
        editProfileBtn.addEventListener("click", event => {
            event.preventDefault();

if (editPanel && !editPanel.hidden) {
                closeEditPanel();
            } else {
                openEditPanel();
            }
        });
    }

if (cancelEditBtn) {
        cancelEditBtn.addEventListener("click", event => {
            event.preventDefault();
            closeEditPanel();
        });
    }

if (editForm) {
        editForm.addEventListener("submit", async event => {
            event.preventDefault();

const name = (getElement("editName")?.value || "").trim();
            const email = (getElement("editEmail")?.value || "")
                .trim()
                .toLowerCase();
            const phone = (getElement("editPhone")?.value || "").trim();
            const location = (getElement("editLocation")?.value || "").trim();

if (!name) {
                window.IslaUI.notice("Please enter your full name.");
                getElement("editName")?.focus();
                return;
            }

if (!email) {
                window.IslaUI.notice("Please enter your email address.");
                getElement("editEmail")?.focus();
                return;
            }

const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

if (!emailPattern.test(email)) {
                window.IslaUI.notice("Please enter a valid email address.");
                getElement("editEmail")?.focus();
                return;
            }

const oldEmail = getCurrentUserEmail();

            if (oldEmail && oldEmail !== email) {
    window.IslaUI.notice("Your account email cannot be changed from My Profile.");
    getElement("editEmail")?.focus();
    return;
            }

const saveButton = editForm.querySelector('[type="submit"]');
if (saveButton) saveButton.disabled = true;
try {
    await updateStoredUser({ name, email, phone, location });
    closeEditPanel();
    window.IslaUI.notice("Your profile has been updated successfully.", "success");
} catch (error) {
    console.error("Unable to update profile.", error);
    window.IslaUI.notice(error.message || "Your profile could not be saved. Please try again.");
} finally {
    if (saveButton) saveButton.disabled = false;
}
        });
    }

/*
     * Support the older .edit-btn button if the HTML still uses it.
     */
    const legacyEditBtn = $(".edit-btn");

if (
        legacyEditBtn &&
        legacyEditBtn !== editProfileBtn
    ) {
        legacyEditBtn.addEventListener("click", async event => {
            event.preventDefault();

if (editPanel) {
                openEditPanel();
                return;
            }

const name = await window.IslaUI.input(
                "Enter your full name:",
                currentUser.name
            );

if (name === null) {
                return;
            }

const phone = await window.IslaUI.input(
                "Enter your phone number:",
                currentUser.phone
            );

if (phone === null) {
                return;
            }

if (!name.trim()) {
                window.IslaUI.notice("Name cannot be empty.");
                return;
            }

try {
    await updateStoredUser({
        name: name.trim(),
        phone: phone.trim()
    });
} catch (error) {
    console.error("Unable to update profile.", error);
    window.IslaUI.notice(error.message || "Your profile could not be saved. Please try again.");
}
        });
    }

/* ========================================================
       11. PROFILE PHOTO UPLOAD
    ======================================================== */

const profileImage =
        getElement("profileImage") ||
        $(".profile-img");

const profileUpload = getElement("profileUpload");
    const changePhotoBtn = getElement("changePhotoBtn");

/* Profile photos are stored in the users.profile_image column. The server
   derives the account ID from the authenticated session, not client input. */
function loadSavedProfilePhoto() {
    if (profileImage) profileImage.src = currentUser.photo || profileImage.src;
}

if (changePhotoBtn && profileUpload) {
    changePhotoBtn.addEventListener("click", event => { event.preventDefault(); profileUpload.click(); });
    profileUpload.addEventListener("change", async event => {
        const file = event.target.files?.[0];
        if (!file) return;
        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { window.IslaUI.notice("Please choose a JPG, PNG, or WEBP image."); profileUpload.value=""; return; }
        if (file.size > 3 * 1024 * 1024) { window.IslaUI.notice("Please choose an image smaller than 3 MB."); profileUpload.value=""; return; }
        const body = new FormData(); body.append("action", "photo"); body.append("photo", file);
        try {
            const response = await fetch(PROFILE_API, { method:"POST", credentials:"same-origin", headers:{"X-CSRF-Token":profileCsrfToken}, body });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || "Photo upload failed.");
            currentUser.photo = result.photo;
            if (profileImage) profileImage.src = result.photo;
            window.IslaUI.notice("Profile photo updated successfully.", "success");
        } catch (error) { console.error(error); window.IslaUI.notice(error.message || "Unable to update profile photo."); }
        finally { profileUpload.value=""; }
    });
}
loadSavedProfilePhoto();

/* ========================================================
       12. MESSAGES AND ADMIN REPLIES
    ======================================================== */

function getUserOwnedItems(storageKey) {
        const raw = readStorage(storageKey, []);

if (Array.isArray(raw)) {
            return raw.filter(item => {
                if (!item || typeof item !== "object") {
                    return false;
                }

const ownerEmail = String(
                    item.userEmail ||
                    item.email ||
                    item.customerEmail ||
                    ""
                ).trim().toLowerCase();

const ownerId = String(
                    item.userId ||
                    item.customerId ||
                    ""
                ).trim();

const currentUserId = String(
                    localStorage.getItem("currentUserId") || ""
                ).trim();

// If an owner is recorded, only count this user's items.
                if (ownerEmail) {
                    return ownerEmail === getCurrentUserEmail();
                }

if (ownerId) {
                    return Boolean(currentUserId) &&
                        ownerId === currentUserId;
                }

// Legacy records without ownership can only be counted
                // when the entire stored collection belongs to one user.
                return false;
            });
        }

if (raw && typeof raw === "object") {
            return Object.entries(raw).flatMap(([key, value]) => {
                const items = Array.isArray(value)
                    ? value
                    : value && typeof value === "object"
                        ? [value]
                        : [];

const keyMatches = key.toLowerCase() ===
                    getCurrentUserEmail();

return items.filter(item => {
                    if (!item || typeof item !== "object") {
                        return false;
                    }

const ownerEmail = String(
                        item.userEmail ||
                        item.email ||
                        item.customerEmail ||
                        ""
                    ).trim().toLowerCase();

if (ownerEmail) {
                        return ownerEmail === getCurrentUserEmail();
                    }

return keyMatches;
                });
            });
        }

return [];
    }

function renderMessageCounts() {
        const messages = getUserOwnedItems("messages");
        const replies = getUserOwnedItems("adminReplies");

setText("messageCount", String(messages.length));
        setText("replyCount", String(replies.length));
    }

/* ========================================================
       13. NAVIGATION — BOOK NOW / MY BOOKINGS / SERVICES
    ======================================================== */

function navigateTo(url) {
        window.location.href = url;
    }

// Explicit Book Now button/link, if present in the profile HTML.
    const bookNowBtn = getElement("bookNowBtn");

if (bookNowBtn) {
        bookNowBtn.addEventListener("click", event => {
            event.preventDefault();
            navigateTo(BOOK_NOW_PAGE);
        });
    }

// Explicit booking-history button/link, if present.
    const viewBookingsBtn = getElement("viewBookingsBtn");

if (viewBookingsBtn) {
        viewBookingsBtn.addEventListener("click", event => {
            event.preventDefault();
            navigateTo(BOOKINGS_PAGE);
        });
    }

// Connect profile links without overriding their existing href.
    $$('a[href*="Book_Now.php"]').forEach(link => {
        link.addEventListener("click", event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey) {
                return;
            }

// Allow normal anchor navigation.
            if (!link.getAttribute("href")) {
                event.preventDefault();
                navigateTo(BOOK_NOW_PAGE);
            }
        });
    });

/*
     * Use these optional data attributes in your HTML when you want
     * a button to navigate directly to a specific service/package:
     *
     * <a href="Book_Now.php" data-book-package="Gold Package">
     *     Book Gold Package
     * </a>
     *
     * The selected package is passed as a URL query parameter.
     */
    $$("[data-book-package]").forEach(link => {
        link.addEventListener("click", event => {
            event.preventDefault();

const packageName =
                link.getAttribute("data-book-package") || "";

const url = new URL(
                BOOK_NOW_PAGE,
                window.location.href
            );

if (packageName) {
                url.searchParams.set("package", packageName);
            }

navigateTo(url.href);
        });
    });

// Service links
    $$('a[href*="Services.php"]').forEach(link => {
        if (!link.getAttribute("href")) {
            link.href = SERVICES_PAGE;
        }
    });

// Contact links
    $$('a[href*="Contact_Us.php"]').forEach(link => {
        if (!link.getAttribute("href")) {
            link.href = CONTACT_PAGE;
        }
    });

/* ========================================================
       14. INITIALIZE PROFILE PAGE
    ======================================================== */

renderProfile();
    renderBookingSummary();
    renderMessageCounts();
    renderProfileCompletion();
    loadSavedProfilePhoto();

/* ========================================================
       15. OPTIONAL LIVE REFRESH
       Refresh when another tab changes the stored bookings/profile.
    ======================================================== */

window.addEventListener("storage", event => {
        if (
            event.key === "bookings" ||
            event.key === "userName" ||
            event.key === "userEmail" ||
            event.key === "userPhone" ||
            event.key === "userLocation" ||
            event.key === "messages" ||
            event.key === "adminReplies" ||
            event.key === "userProfilePhoto"
        ) {
            if (event.key === "bookings") {
                syncBookingsFromDatabase();
            }
            currentUser = {
                name: localStorage.getItem("userName") || "",
                email: localStorage.getItem("userEmail") || "",
                phone: localStorage.getItem("userPhone") || "",
                location: localStorage.getItem("userLocation") || "",
                photo: currentUser.photo || ""
            };

renderProfile();
            renderBookingSummary();
            renderMessageCounts();
            renderProfileCompletion();
            loadSavedProfilePhoto();
        }
    });

    /* pull the authoritative profile from MySQL on load */
    profileLoadPromise = syncProfileFromDatabase();
    syncBookingsFromDatabase();
});

/* jQuery theme switch shared through the islaTheme preference key. */
(function($,window){
  "use strict";
  $(function(){
  const key="islaTheme:user-"+(localStorage.getItem("currentUserId")||"guest"),$body=$("body"),$toggle=$("#pageThemeToggle");
  function getTheme(){try{return window.localStorage.getItem(key)==="dark"?"dark":"light"}catch(error){return "light"}}
  function applyTheme(theme,save){
   const dark=theme==="dark";
   $body.toggleClass("dark-mode",dark).toggleClass("light-mode",!dark);
   $toggle.attr("aria-pressed",String(dark)).attr("aria-label",dark?"Switch to light mode":"Switch to dark mode");
   $toggle.find(".page-theme-icon").html(dark?'<i class="fa-regular fa-sun" aria-hidden="true"></i>':'<i class="fa-regular fa-moon" aria-hidden="true"></i>');
   $("meta[name=theme-color]").attr("content",dark?"#071c2b":"#fffaf7");
   if(save){try{window.localStorage.setItem(key,dark?"dark":"light")}catch(error){}}
  }
  applyTheme(getTheme(),false);
  $toggle.off("click.islaThemeSwitch").on("click.islaThemeSwitch",function(){applyTheme($body.hasClass("dark-mode")?"light":"dark",true)});
  $(window).off("storage.islaThemeSwitch").on("storage.islaThemeSwitch",function(event){if(event.originalEvent.key===key)applyTheme(getTheme(),false)});
 });
})(window.jQuery,window);

/* ============================================================
   MERGED: Frontend_Polish.js — jQuery scroll reveals
   ============================================================ */
/* Shared jQuery scroll reveals and interactive polish for customer pages. */
(function ($, window, document) {
  'use strict';
  if (window.__idaFrontendPolishReady) return;
  window.__idaFrontendPolishReady = true;
  $(function () {
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion) return;
    var selectors = [
      'main > section', 'main > .container > section',
      '.quick-tool-card', '.feature-card', '.package-card', '.experience-card',
      '.contact-info.card', '.contact-form.card', '.profile-card', '.settings-card',
      '.stat-card', '.details-card', '.related-card', '.rsvp-card', '.form-card',
      '.logout-card', '.favorites-bottom-cta', '.package-promotion', '.booking-assistance'
    ].join(',');
    var seen = new WeakSet();
    var observer = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('ida-visible');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0, rootMargin: '0px 0px -24px 0px' }) : null;

    function register(root) {
      if (!root || !root.querySelectorAll) return;
      var nodes = [];
      if (root.matches && root.matches(selectors)) nodes.push(root);
      nodes = nodes.concat(Array.prototype.slice.call(root.querySelectorAll(selectors)));
      nodes.forEach(function (node, index) {
        if (seen.has(node) || node.classList.contains('ida-reveal') || node.hidden || node.classList.contains('d-none') || node.getClientRects().length === 0) return;
        seen.add(node);
        node.classList.add('ida-scroll-reveal');
        node.style.setProperty('--ida-delay', Math.min(index % 4, 3) * 65 + 'ms');
        if (observer) observer.observe(node); else node.classList.add('ida-visible');
      });
      Array.prototype.forEach.call(root.querySelectorAll('main img:not([class*="icon"]):not([class*="logo"])'), function (image) {
        if (seen.has(image) || image.classList.contains('ida-reveal') || image.hidden || image.getClientRects().length === 0) return;
        seen.add(image);
        image.classList.add('ida-media-reveal');
        if (observer) observer.observe(image); else image.classList.add('ida-visible');
      });
    }

    document.documentElement.classList.add('ida-motion-ready');
    register(document);
    if ('MutationObserver' in window) {
      var mutations = new MutationObserver(function (records) {
        records.forEach(function (record) {
          Array.prototype.forEach.call(record.addedNodes, function (node) {
            if (node.nodeType === 1) register(node);
          });
        });
      });
      mutations.observe(document.body, { childList: true, subtree: true });
    }
    if (!window.__idaMotionReady) $(document).on('click', 'a[href^="#"]', function (event) {
      var target = $(this).attr('href');
      if (!target || target === '#') return;
      var section;
      try { section = document.getElementById(decodeURIComponent(target.slice(1))); }
      catch (error) { return; }
      if (!section) return;
      event.preventDefault();
      section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });
})(jQuery, window, document);

/* ============================================================
   MERGED: Isla_Motion.js — scroll choreography and micro-interactions
   ============================================================ */
/* Isla De Amor — scroll choreography and micro-interactions */
(() => {
  'use strict';
  if (window.__idaMotionReady) return;
  window.__idaMotionReady = true;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Electric logo glow: activate only while the original logo is in view.
  // CSS provides the animation; this observer pauses off-screen logos and
  // respects reduced-motion and tab visibility without touching navigation.
  const electricLogos = [...document.querySelectorAll(
    '[data-electric-logo], [data-electric-logo-lockup], [data-electric-logo-text]'
  )];
  if (electricLogos.length && !reduced) {
    const setLogoMotion = (element, active) => {
      element.classList.toggle('ida-electric-ready', active && !document.hidden);
    };
    if ('IntersectionObserver' in window) {
      const logoObserver = new IntersectionObserver(entries => {
        entries.forEach(entry => setLogoMotion(entry.target, entry.isIntersecting));
      }, { threshold: 0.08 });
      electricLogos.forEach(element => logoObserver.observe(element));
      document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
          electricLogos.forEach(element => element.classList.remove('ida-electric-ready'));
          return;
        }
        electricLogos.forEach(element => {
          const rect = element.getBoundingClientRect();
          setLogoMotion(element, rect.bottom > 0 && rect.top < window.innerHeight);
        });
      }, { passive: true });
    } else {
      electricLogos.forEach(element => setLogoMotion(element, true));
    }
  }

  const progress = document.createElement('div');
  progress.className = 'ida-scroll-progress';
  progress.setAttribute('aria-hidden', 'true');
  document.body.appendChild(progress);

  const updateProgress = () => {
    const max = document.documentElement.scrollHeight - window.innerHeight;
    const ratio = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
    progress.style.width = `${ratio * 100}%`;
  };
  window.addEventListener('scroll', updateProgress, { passive: true });
  window.addEventListener('resize', updateProgress, { passive: true });
  updateProgress();

  const revealSelectors = [
    'main > section', '.service-section', '.section-heading', '.card',
    '.package-card', '.stat-card', '.extra-service-card', '.benefit-item',
    '.contact-grid > *', '.contact-intro', '.map-section', '.contact-cta',
    '.footer-container > *', '.details-card', '.details-hero .hero-content',
    '.admin-card', '.dashboard-card', '.message-card', '.service-item',
    '.booking-card', '.gallery-item', '.table-responsive', '.page-header'
  ].join(',');
  const candidates = [...document.querySelectorAll(revealSelectors)]
    .filter(el => !el.closest('.ida-no-reveal') && !el.classList.contains('ida-reveal'));
  candidates.forEach((el, i) => {
    el.classList.add('ida-reveal');
    if (el.matches('.contact-grid > :first-child, .footer-container > :nth-child(odd)')) el.classList.add('ida-reveal-left');
    else if (el.matches('.contact-grid > :last-child, .footer-container > :nth-child(even)')) el.classList.add('ida-reveal-right');
    else if (el.matches('.card, .package-card, .stat-card, .admin-card')) el.classList.add('ida-reveal-scale');
    el.style.setProperty('--ida-reveal-delay', `${Math.min(i % 5, 4) * 65}ms`);
  });

  if (reduced || !('IntersectionObserver' in window)) {
    candidates.forEach(el => el.classList.add('ida-visible'));
  } else {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('ida-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -45px 0px' });
    candidates.forEach(el => observer.observe(el));
  }

  // Reveal content inserted later by filters, search, or admin-side rendering.
  if ('MutationObserver' in window && !reduced) {
    const liveObserver = new MutationObserver(records => {
      records.forEach(record => record.addedNodes.forEach(node => {
        if (!(node instanceof HTMLElement)) return;
        const targets = [];
        if (node.matches?.(revealSelectors)) targets.push(node);
        targets.push(...(node.querySelectorAll?.(revealSelectors) || []));
        targets.forEach(el => {
          if (el.classList.contains('ida-reveal')) return;
          el.classList.add('ida-reveal');
          el.style.setProperty('--ida-reveal-delay', '0ms');
          requestAnimationFrame(() => el.classList.add('ida-visible'));
        });
      }));
    });
    liveObserver.observe(document.body, { childList: true, subtree: true });
  }

  document.querySelectorAll('a[href^="#"]').forEach(link => {
    link.addEventListener('click', event => {
      const id = link.getAttribute('href');
      if (!id || id === '#') return;
      const target = document.querySelector(id);
      if (!target) return;
      event.preventDefault();
      target.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
      if (history.replaceState) history.replaceState(null, '', id);
    });
  });

  document.querySelectorAll('.back-to-top, #backToTop').forEach(button => {
    button.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' }));
  });
})();
/* Isla De Amor — customer notification center (kept in this page script). */
(() => {
  if (window.IslaGlobalNotifications) return;

  const api = '../../api/notifications.php';
  let csrf = '';
  let currentView = 'inbox';
  let baseline = true;
  let lastIds = new Set();
  let busy = false;

  const style = document.createElement('style');
  style.textContent = `
    .ida-notif-bell{position:fixed;right:24px;bottom:84px;z-index:1080;width:54px;height:54px;border:0;border-radius:50%;background:#d94f7d;color:#fff;box-shadow:0 8px 24px #b53a6240;font-size:20px;cursor:pointer}
    .ida-notif-count{position:absolute;top:-4px;right:-3px;min-width:20px;height:20px;padding:0 5px;border-radius:20px;background:#7b263f;color:#fff;font:700 11px/20px system-ui}
    .ida-notif-panel{position:fixed;right:24px;bottom:146px;z-index:1080;display:none;width:min(390px,calc(100vw - 28px));max-height:min(65vh,620px);overflow:auto;padding:16px;border:1px solid #f1c9d6;border-radius:18px;background:#fffaf8;color:#513642;box-shadow:0 18px 48px #4c23302b}
    .ida-notif-panel.open{display:block}.ida-notif-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px}.ida-notif-head strong{font-size:16px}.ida-notif-head button,.ida-notif-tabs button,.ida-notif-actions button{border:0;border-radius:8px;padding:7px 10px;background:#f8e8ed;color:#8f3655;font:600 12px system-ui;cursor:pointer}
    .ida-notif-tabs{display:flex;gap:8px;margin-bottom:10px}.ida-notif-tabs button[aria-selected="true"]{background:#d94f7d;color:#fff}
    .ida-notif-status{margin:8px 0;color:#a12635;font-size:12px}.ida-notif-card{margin:8px 0;padding:11px;border:1px solid #f2dce2;border-radius:12px;background:#fff}.ida-notif-card.unread{border-color:#e9a7bd;background:#fff3f7}
    .ida-notif-card[data-tone="danger"],.ida-notif-toast[data-tone="danger"]{border-color:#dc3545;background:#fff0f0;color:#842029}.ida-notif-card[data-tone="success"],.ida-notif-toast[data-tone="success"]{border-color:#198754;background:#edfff3;color:#146c43}.ida-notif-card[data-tone="message"],.ida-notif-toast[data-tone="message"]{border-color:#0d6efd;background:#eef7ff;color:#084298}
    .ida-notif-open{display:block;width:100%;padding:0;border:0;background:transparent;color:inherit;text-align:left;cursor:pointer}.ida-notif-open strong{display:block;font-size:13px}.ida-notif-open span{display:block;margin-top:4px;font-size:12px;line-height:1.45;opacity:.82}
    .ida-notif-actions{display:flex;justify-content:flex-end;gap:7px;margin-top:9px}.ida-notif-actions button{padding:6px 9px}.ida-notif-actions .delete{background:#fde7e7;color:#a12635}
    .ida-notif-empty{padding:22px;text-align:center;color:#927783;font-size:13px}.ida-notif-toast{position:fixed;right:24px;bottom:146px;z-index:1090;width:min(390px,calc(100vw - 28px));padding:14px 16px;border:1px solid #f0c4d3;border-left:5px solid #d94f7d;border-radius:15px;background:#fffaf8;color:#513642;box-shadow:0 14px 36px #5a2d3929;opacity:0;transform:translateY(14px);transition:.25s;cursor:pointer}.ida-notif-toast.show{transform:translateY(0);opacity:1}.ida-notif-toast strong{display:block;margin-bottom:4px}.ida-notif-toast small{display:block;line-height:1.45}
    @media(max-width:575px){.ida-notif-bell,.ida-notif-panel,.ida-notif-toast{right:14px}.ida-notif-bell{bottom:84px}.ida-notif-panel,.ida-notif-toast{bottom:146px}}
  `;
  document.head.appendChild(style);

  const bell = document.createElement('button');
  bell.className = 'ida-notif-bell';
  bell.type = 'button';
  bell.setAttribute('aria-label', 'Open notifications');
  bell.setAttribute('aria-expanded', 'false');
  bell.innerHTML = '♡<span class="ida-notif-count" hidden>0</span>';

  const panel = document.createElement('section');
  panel.className = 'ida-notif-panel';
  panel.setAttribute('aria-label', 'Notification center');
  panel.innerHTML = `
    <div class="ida-notif-head">
      <strong>Notifications</strong>
      <button type="button" class="ida-notif-read">Mark all read</button>
    </div>
    <div class="ida-notif-tabs" role="tablist" aria-label="Notification folders">
      <button type="button" data-view="inbox" role="tab" aria-selected="true">Inbox</button>
      <button type="button" data-view="archived" role="tab" aria-selected="false">Archived</button>
    </div>
    <p class="ida-notif-status" role="status" hidden></p>
    <div class="ida-notif-list"></div>`;
  document.body.append(bell, panel);

  const count = bell.querySelector('.ida-notif-count');
  const list = panel.querySelector('.ida-notif-list');
  const status = panel.querySelector('.ida-notif-status');

  function showError(message) {
    status.textContent = message;
    status.hidden = false;
  }

  function clearError() {
    status.textContent = '';
    status.hidden = true;
  }

  function toneFor(notification) {
    const text = `${notification.type || ''} ${notification.title || ''} ${notification.body || ''}`.toLowerCase();
    if (/cancel|declin|reject|failed|refund|delet/.test(text)) return 'danger';
    if (/accept|confirm|approv|paid|complete|success/.test(text)) return 'success';
    if (/message|reply|inquiry|contact/.test(text)) return 'message';
    return 'general';
  }

  function openNotification(notification) {
    if (notification.link) window.location.href = notification.link;
  }

  function showToast(notification) {
    if (!window.IslaWeddingNotificationSound) window.IslaWeddingNotificationSound = function () {
      const AudioContextClass = window.AudioContext || window.webkitAudioContext;
      if (!AudioContextClass) return;
      let context = window.__islaWeddingNoticeContext;
      try {
        if (!context) {
          context = window.__islaWeddingNoticeContext = new AudioContextClass();
          const unlock = () => { if (context.state === 'suspended') context.resume().catch(() => {}); };
          window.addEventListener('pointerdown', unlock, { once: true, passive: true });
          window.addEventListener('keydown', unlock, { once: true });
        }
        const play = () => [784, 988, 1175].forEach((frequency, index) => {
          const start = context.currentTime + index * 0.12;
          const oscillator = context.createOscillator(), volume = context.createGain();
          oscillator.type = 'sine'; oscillator.frequency.value = frequency;
          volume.gain.setValueAtTime(0.0001, start);
          volume.gain.exponentialRampToValueAtTime(0.045, start + 0.025);
          volume.gain.exponentialRampToValueAtTime(0.0001, start + 0.28);
          oscillator.connect(volume); volume.connect(context.destination);
          oscillator.start(start); oscillator.stop(start + 0.3);
        });
        if (context.state === 'running') play();
        else context.resume().then(play).catch(() => {});
      } catch (_) {}
    };
    if (notification && typeof notification === 'object' && (notification.id || notification.notification_id)) window.IslaWeddingNotificationSound();
    const toast = document.createElement('div');
    toast.className = 'ida-notif-toast';
    toast.dataset.tone = toneFor(notification);
    const title = document.createElement('strong');
    title.textContent = notification.title || 'Notification';
    const body = document.createElement('small');
    body.textContent = notification.body || '';
    toast.append(title, body);
    document.body.appendChild(toast);
    requestAnimationFrame(() => toast.classList.add('show'));
    toast.addEventListener('click', () => openNotification(notification), { once: true });
    window.setTimeout(() => {
      toast.classList.remove('show');
      window.setTimeout(() => toast.remove(), 300);
    }, 7000);
  }

  function render(rows) {
    list.innerHTML = '';
    if (!rows.length) {
      const empty = document.createElement('div');
      empty.className = 'ida-notif-empty';
      empty.textContent = currentView === 'archived' ? 'No archived notifications.' : 'No notifications yet.';
      list.appendChild(empty);
      return;
    }

    rows.forEach(notification => {
      const card = document.createElement('article');
      card.className = `ida-notif-card${Number(notification.is_read) ? '' : ' unread'}`;
      card.dataset.tone = toneFor(notification);

      const openButton = document.createElement('button');
      openButton.type = 'button';
      openButton.className = 'ida-notif-open';
      const title = document.createElement('strong');
      title.textContent = notification.title || 'Notification';
      const body = document.createElement('span');
      body.textContent = [notification.body || '', notification.created_at || ''].filter(Boolean).join(' · ');
      openButton.append(title, body);
      openButton.addEventListener('click', () => handleOpen(notification));

      const actions = document.createElement('div');
      actions.className = 'ida-notif-actions';
      const archiveButton = document.createElement('button');
      archiveButton.type = 'button';
      archiveButton.dataset.action = currentView === 'archived' ? 'restore' : 'archive';
      archiveButton.dataset.id = String(notification.id);
      archiveButton.textContent = currentView === 'archived' ? 'Restore' : 'Archive';
      const deleteButton = document.createElement('button');
      deleteButton.type = 'button';
      deleteButton.className = 'delete';
      deleteButton.dataset.action = 'delete';
      deleteButton.dataset.id = String(notification.id);
      deleteButton.textContent = 'Delete';
      actions.append(archiveButton, deleteButton);
      card.append(openButton, actions);
      list.appendChild(card);
    });
  }

  async function postAction(action, id) {
    const data = new FormData();
    data.append('action', action);
    if (id !== undefined) data.append('id', String(id));
    const response = await fetch(api, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' },
      body: data
    });
    const result = await response.json();
    if (!response.ok || !result.success) {
      throw new Error(result.message || 'The notification action could not be completed.');
    }
    return result;
  }

  async function handleOpen(notification) {
    try {
      clearError();
      if (!Number(notification.is_read)) {
        await postAction('read', notification.id);
        await refresh();
      }
      openNotification(notification);
    } catch (error) {
      showError(error.message);
    }
  }

  async function handleAction(button) {
    const action = button.dataset.action;
    try {
      if (action === 'delete' && !await window.IslaDeleteConfirm.confirm({
        title: 'Delete notification?',
        description: 'This notification will be permanently removed.',
        requireWord: false,
        confirmLabel: 'Delete permanently',
        dangerClass: 'danger'
      })) return;
      button.disabled = true;
      clearError();
      await postAction(action, button.dataset.id);
      await refresh();
    } catch (error) {
      showError(error.message);
      button.disabled = false;
    }
  }

  async function refresh() {
    if (busy || document.hidden) return;
    busy = true;
    try {
      const response = await fetch(`${api}?view=${encodeURIComponent(currentView)}`, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
      });
      const data = await response.json();
      if (!response.ok || !data.success) {
        throw new Error(data.message || 'Notifications could not be loaded.');
      }
      if (!data.signed_in) {
        bell.hidden = true;
        panel.hidden = true;
        return;
      }
      bell.hidden = false;
      panel.hidden = false;
      csrf = data.csrf_token || csrf;
      count.textContent = Number(data.unread) > 99 ? '99+' : String(Number(data.unread) || 0);
      count.hidden = Number(data.unread) === 0;
      const rows = Array.isArray(data.notifications) ? data.notifications : [];
      render(rows);
      clearError();
      if (currentView === 'inbox') {
        if (baseline) {
          lastIds = new Set(rows.map(item => String(item.id)));
          baseline = false;
        } else {
          rows.slice().reverse().forEach(notification => {
            const id = String(notification.id);
            if (!lastIds.has(id)) {
              lastIds.add(id);
              showToast(notification);
            }
          });
          if (lastIds.size > 100) lastIds = new Set(rows.map(item => String(item.id)));
        }
      }
    } catch (error) {
      showError(error.message);
    } finally {
      busy = false;
    }
  }

  bell.addEventListener('click', () => {
    const isOpen = panel.classList.toggle('open');
    bell.setAttribute('aria-expanded', String(isOpen));
    if (isOpen) refresh();
  });
  panel.querySelectorAll('.ida-notif-tabs [data-view]').forEach(button => {
    button.addEventListener('click', () => {
      currentView = button.dataset.view;
      panel.querySelectorAll('.ida-notif-tabs [data-view]').forEach(tab => {
        tab.setAttribute('aria-selected', String(tab === button));
      });
      panel.querySelector('.ida-notif-read').hidden = currentView !== 'inbox';
      refresh();
    });
  });
  panel.querySelector('.ida-notif-read').addEventListener('click', async () => {
    try {
      clearError();
      await postAction('read_all');
      await refresh();
    } catch (error) {
      showError(error.message);
    }
  });
  panel.addEventListener('click', event => {
    const button = event.target.closest('[data-action]');
    if (button && panel.contains(button)) handleAction(button);
  });
  document.addEventListener('click', event => {
    if (!panel.contains(event.target) && !bell.contains(event.target)) {
      panel.classList.remove('open');
      bell.setAttribute('aria-expanded', 'false');
    }
  });

  refresh();
  window.setInterval(refresh, 15000);
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) refresh();
  });
  window.IslaGlobalNotifications = { refresh };
})();

/* ============================================================
   END OF MY_PROFILE.JS (with Frontend_Polish.js + Isla_Motion.js merged)
   ============================================================
*/
/* Isla De Amor — smooth theme switch motion. Kept inside existing page JS. */
(function(){
  if (window.__idaSmoothThemeMotionInstalled) return;
  window.__idaSmoothThemeMotionInstalled = true;
  var timer = 0;
  document.addEventListener('click', function(event){
    var toggle = event.target && event.target.closest && event.target.closest('#themeToggle, #pageThemeToggle, #guestThemeToggle, .theme-toggle, [data-theme-toggle]');
    if (!toggle) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.body.classList.add('theme-transitioning');
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function(){ document.body.classList.remove('theme-transitioning'); timer = 0; }, 760);
  }, true);
  window.addEventListener('storage', function(event){
    if (event.key !== 'adminTheme' && !event.key?.startsWith('islaTheme:user-')) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.body.classList.add('theme-transitioning');
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function(){ document.body.classList.remove('theme-transitioning'); timer = 0; }, 760);
  });
})();
