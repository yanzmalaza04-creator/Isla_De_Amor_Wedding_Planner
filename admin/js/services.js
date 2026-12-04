/* ============================================================
   ISLA DE AMOR — ADMIN SERVICES MANAGER
   File: ADMIN/js/js.Services.js

   jQuery 3.7 + Bootstrap 5
   PHP + MySQL AJAX integration

   FEATURES:
   - Load admin/public service catalog
   - Role-based management permissions
   - Add and edit services
   - Publish and unpublish services
   - Delete services
   - Upload up to five images
   - Image preview and removal
   - CSRF protection
   - Loading and empty states
   - Safe HTML rendering
   - Bootstrap modal integration
   - Duplicate submission protection
============================================================ */

(function ($, window, document) {
  "use strict";

  $(function () {
    /* ====================================================
           1. CONFIGURATION
        ==================================================== */

    const apiUrl = "Services_admin.php";

    const csrfToken = $('meta[name="csrf-token"]').attr("content") || "";

    const $grid = $("#servicesGrid");
    const $notice = $("#servicesNotice");
    const $modalElement = $("#serviceModal");
    const $imageInput = $("#serviceImages");
    const $preview = $("#serviceImagePreview");
    const $saveButton = $("#saveService");
    const $addButton = $(".add-btn");

    const modalElement = $modalElement[0];

    const modal =
      modalElement && window.bootstrap && window.bootstrap.Modal
        ? window.bootstrap.Modal.getOrCreateInstance(modalElement)
        : null;

    let services = [];
    let canManageServices = false;
    let editingId = null;

    let retainedImages = [];
    let selectedFiles = [];
    let objectUrls = [];

    let isSaving = false;

    /* ====================================================
           2. CATEGORY LABELS AND FALLBACK IMAGES
        ==================================================== */

    const labels = {
      packages: "Wedding Packages",
      venues: "Venues",
      gowns: "Wedding Gowns",
      suits: "Wedding Suits",
      food: "Food Packages",
      services: "Other Services",
    };

    const fallbackImages = {
      packages: "../../images/beach_bless_wedding.jpg",
      venues: "../../images/garden_estate.jpg",
      gowns: "../../images/classic_bridal_gown.jpg",
      suits: "../../images/classic_black_suit.jpg",
      food: "../../images/premium_buffet.jpg",
      services: "../../images/services.jpg",
    };

    /* ====================================================
           3. DOM HELPERS
        ==================================================== */

    function getField(id) {
      return $("#" + id);
    }

    function fieldValue(id) {
      return String(getField(id).val() ?? "").trim();
    }

    function showNotice(message, type = "info") {
      $notice
        .removeClass("alert-success alert-danger alert-warning alert-info")
        .addClass("alert alert-" + type)
        .text(String(message || ""))
        .prop("hidden", false);
    }

    function clearNotice() {
      $notice
        .removeClass("alert-success alert-danger alert-warning alert-info")
        .text("")
        .prop("hidden", true);
    }

    function setManagementAccess(allowed) {
      canManageServices = Boolean(allowed);

      $addButton
        .prop("disabled", !canManageServices)
        .prop("hidden", !canManageServices);
    }

    function formatPrice(value) {
      const amount = Number(value);

      if (!Number.isFinite(amount)) {
        return "₱0";
      }

      return (
        "₱" +
        amount.toLocaleString("en-PH", {
          minimumFractionDigits: 0,
          maximumFractionDigits: 2,
        })
      );
    }

    function getServiceById(id) {
      return services.find(function (service) {
        return String(service.id) === String(id);
      });
    }

    function serviceImagePath(path, category) {
      const value = String(path || "").replace(/^\/+/, "");

      if (
        value &&
        !value.split("/").includes("..") &&
        value.startsWith("images/")
      ) {
        return "../../" + value;
      }

      return fallbackImages[category] || fallbackImages.services;
    }

    function isValidImageFile(file) {
      const acceptedTypes = [
        "image/jpeg",
        "image/png",
        "image/gif",
        "image/webp",
      ];

      return acceptedTypes.includes(file.type);
    }

    /* ====================================================
           4. AJAX REQUEST HANDLER
        ==================================================== */

    function request(url, options = {}) {
      const settings = $.extend(
        true,
        {
          url: url,
          method: "GET",
          dataType: "json",
          cache: false,
          headers: {},
        },
        options,
      );

      return $.ajax(settings).then(
        function (result) {
          if (!result || result.success !== true) {
            const error = new Error(
              result?.message || "The server returned an invalid response.",
            );

            error.status = result?.status || 500;
            error.response = result || {};

            throw error;
          }

          return result;
        },

        function (xhr) {
          const response = xhr.responseJSON || {};

          const error = new Error(
            response.message ||
              (xhr.status === 0
                ? "Unable to connect to the server. Check your XAMPP connection."
                : "Request failed (" + xhr.status + ")."),
          );

          error.status = xhr.status;
          error.response = response;

          throw error;
        },
      );
    }

    /* ====================================================
           5. ERROR HANDLING
        ==================================================== */

    function handleActionError(error) {
      const status = Number(error.status || 0);

      if (status === 401 || status === 403 || status === 419) {
        setManagementAccess(false);
        render();

        showNotice(
          error.message ||
            "Your administrator session or security token expired. Reload the page and sign in again.",
          "danger",
        );

        return;
      }

      showNotice(
        error.message || "An unexpected error occurred. Please try again.",
        "danger",
      );
    }

    /* ====================================================
           6. LOADING STATE
        ==================================================== */

    function renderLoading() {
      $grid.empty();

      const $loading = $("<div>", {
        class: "services-loading",
        role: "status",
        "aria-live": "polite",
      });

      $("<div>", {
        class: "services-loading-spinner",
        "aria-hidden": "true",
      }).appendTo($loading);

      $("<p>", {
        text: "Loading wedding services...",
      }).appendTo($loading);

      $grid.append($loading);
    }

    /* ====================================================
           7. EMPTY STATE
        ==================================================== */

    function renderEmpty() {
      $grid.empty();

      const $empty = $("<div>", {
        class: "services-empty",
      });

      const $icon = $("<div>", {
        class: "services-empty-icon",
      });

      $("<i>", {
        class: "fas fa-heart",
        "aria-hidden": "true",
      }).appendTo($icon);

      $("<h3>", {
        text: canManageServices
          ? "Your service catalog is waiting"
          : "No services available yet",
      }).appendTo($empty);

      $("<p>", {
        text: canManageServices
          ? "Start building your wedding catalog by adding your first service."
          : "There are currently no published services available.",
      }).appendTo($empty);

      $empty.prepend($icon);

      if (canManageServices) {
        $("<button>", {
          type: "button",
          class: "add-btn mt-3",
          text: "Add Your First Service",
        })
          .prepend(
            $("<i>", {
              class: "fas fa-plus",
              "aria-hidden": "true",
            }),
          )
          .on("click", function () {
            openEditor();
          })
          .appendTo($empty);
      }

      $grid.append($empty);
    }

    /* ====================================================
           8. ACTION BUTTON CREATOR
        ==================================================== */

    function createAction(label, action, className = "") {
      return $("<button>", {
        type: "button",
        class: className,
        "data-action": action,
        text: label,
      });
    }

    /* ====================================================
           9. RENDER SERVICE CARDS
        ==================================================== */

    function render() {
      $grid.empty();

      if (!services.length) {
        renderEmpty();
        return;
      }

      services.forEach(function (service, index) {
        const category = service.category || "services";

        const $card = $("<article>", {
          class: "service-card",
          "data-id": String(service.id),
        }).css({
          animationDelay: Math.min(index * 0.055, 0.4) + "s",
        });

        /* Service image */

        const imageSource =
          Array.isArray(service.images) && service.images.length
            ? service.images[0]
            : service.image_path;

        const imagePath = serviceImagePath(imageSource, category);

        const $image = $("<img>", {
          class: "service-card-image",
          src: imagePath,
          alt: service.name || "Wedding service image",
          loading: "lazy",
        });

        $image.on("error", function () {
          $(this)
            .off("error")
            .attr("src", fallbackImages[category] || fallbackImages.services);
        });

        $card.append($image);

        /* Category and status badges */

        const $badges = $("<div>", {
          class: "d-flex justify-content-between align-items-center mb-2",
        });

        $("<span>", {
          class: "badge text-bg-light",
          text: labels[category] || category,
        }).appendTo($badges);

        let statusClass = "text-bg-secondary";
        let statusText = "Draft";

        if (service.status === "published") {
          if (Number(service.is_available) === 1) {
            statusClass = "text-bg-success";
            statusText = "Published";
          } else {
            statusClass = "text-bg-warning";
            statusText = "Published · unavailable";
          }
        } else if (service.status === "unpublished") {
          statusClass = "text-bg-secondary";
          statusText = "Unpublished";
        } else if (service.status === "draft") {
          statusClass = "text-bg-warning";
          statusText = "Draft";
        }

        $("<span>", {
          class: "badge " + statusClass,
          text: statusText,
        }).appendTo($badges);

        $card.append($badges);

        /* Service name */

        $("<h3>", {
          text: service.name || "Untitled Service",
        }).appendTo($card);

        /* Description */

        $("<p>", {
          text: service.description || "No description provided.",
        }).appendTo($card);

        /* Inclusions */

        if (service.freebies) {
          $("<p>", {
            text:
              "Inclusions: " +
              String(service.freebies).replace(/[|\r\n]+/g, ", "),
          }).appendTo($card);
        }

        /* Price */

        $("<strong>", {
          class: "price",
          text: formatPrice(service.price),
        }).appendTo($card);

        /* Management actions */

        if (canManageServices) {
          const $actions = $("<div>", {
            class: "service-actions",
          });

          $actions.append(createAction("Edit", "edit"));

          $actions.append(
            createAction(
              service.status === "published" ? "Unpublish" : "Publish",
              service.status === "published" ? "unpublish" : "publish",
            ),
          );

          const $delete = createAction("Delete", "delete", "delete-btn");

          $delete.attr("aria-label", "Delete " + (service.name || "service"));

          $actions.append($delete);

          $card.append($actions);
        }

        $grid.append($card);
      });
    }

    /* ====================================================
           10. LOAD SERVICES
        ==================================================== */

    async function loadServices() {
      clearNotice();
      renderLoading();

      try {
        const result = await request(apiUrl + "?catalog=admin");

        services = Array.isArray(result.services) ? result.services : [];

        setManagementAccess(
          result.can_manage === true ||
            result.can_manage === 1 ||
            result.can_manage === "1",
        );

        render();

        if (!canManageServices) {
          showNotice(
            "You are viewing the admin catalog in read-only mode. Your current role cannot manage services.",
            "warning",
          );
        }

        window.dispatchEvent(
          new CustomEvent("admin:servicesUpdated", {
            detail: result.stats || {},
          }),
        );

        return true;
      } catch (error) {
        /* Fallback to public catalog when admin access is denied */

        if (error.status === 401 || error.status === 403) {
          try {
            const publicResult = await request(apiUrl + "?catalog=public");

            services = Array.isArray(publicResult.services)
              ? publicResult.services
              : [];

            setManagementAccess(false);

            render();

            showNotice(
              "Viewing the published customer catalog. Sign in with an authorized administrator account to manage services.",
              "warning",
            );

            return true;
          } catch (publicError) {
            services = [];
            setManagementAccess(false);

            render();

            showNotice(
              publicError.message ||
                "Unable to load the public service catalog.",
              "danger",
            );

            return false;
          }
        }

        services = [];
        setManagementAccess(false);

        render();

        showNotice(error.message || "Unable to load services.", "danger");

        return false;
      }
    }

    /* ====================================================
           11. IMAGE PREVIEW CLEANUP
        ==================================================== */

    function revokeObjectUrls() {
      objectUrls.forEach(function (url) {
        URL.revokeObjectURL(url);
      });

      objectUrls = [];
    }

    /* ====================================================
           12. RENDER IMAGE PREVIEW
        ==================================================== */

    function renderPreview() {
      revokeObjectUrls();
      $preview.empty();

      const entries = [];

      /* Previously uploaded images */

      retainedImages.forEach(function (path, index) {
        entries.push({
          kind: "saved",
          value: serviceImagePath(path, "services"),
          index: index,
        });
      });

      /* Newly selected images */

      selectedFiles.forEach(function (file, index) {
        const url = URL.createObjectURL(file);

        objectUrls.push(url);

        entries.push({
          kind: "file",
          value: url,
          file: file,
          index: index,
        });
      });

      /* Display preview cards */

      entries.forEach(function (entry) {
        const $item = $("<div>", {
          class: "service-preview-item",
        });

        const $image = $("<img>", {
          src: entry.value,
          alt:
            entry.kind === "file" ? entry.file.name : "Current service image",
          loading: "lazy",
        });

        const $remove = $("<button>", {
          type: "button",
          class: "btn btn-sm btn-outline-danger",
          "data-remove-image": entry.kind,
          "data-index": String(entry.index),
          text: "Remove",
        });

        $item.append($image, $remove);

        $preview.append($item);
      });
    }

    /* ====================================================
           13. RESET FORM
        ==================================================== */

    function resetForm() {
      editingId = null;

      retainedImages = [];
      selectedFiles = [];

      revokeObjectUrls();

      getField("serviceName").val("");
      getField("serviceDesc").val("");
      getField("serviceCategory").val("");
      getField("servicePrice").val("");
      getField("serviceFreebies").val("");
      getField("serviceIcon").val("");
      getField("serviceSortOrder").val("");

      getField("serviceStatus").val("draft");

      getField("serviceAvailable").prop("checked", true);

      $imageInput.val("");

      $preview.empty();

      getField("modalTitle").text("Add Service");

      $saveButton.text("Save Service").prop("disabled", false);
    }

    /* ====================================================
           14. OPEN ADD / EDIT MODAL
        ==================================================== */

    function openEditor(service = null) {
      if (!canManageServices || isSaving) {
        return;
      }

      if (!modal) {
        showNotice(
          "Bootstrap Modal could not be initialized. Check the Bootstrap JavaScript bundle.",
          "danger",
        );

        return;
      }

      clearNotice();
      resetForm();

      if (service) {
        editingId = service.id;

        getField("serviceName").val(service.name || "");

        getField("serviceDesc").val(service.description || "");

        getField("serviceCategory").val(service.category || "");

        getField("servicePrice").val(String(service.price ?? ""));

        getField("serviceFreebies").val(
          Array.isArray(service.freebies)
            ? service.freebies.join("\n")
            : service.freebies || "",
        );

        getField("serviceIcon").val(service.icon || "");

        getField("serviceSortOrder").val(String(service.sort_order ?? 0));

        getField("serviceStatus").val(service.status || "draft");

        getField("serviceAvailable").prop(
          "checked",
          Number(service.is_available) === 1,
        );

        retainedImages = Array.isArray(service.images)
          ? service.images.slice(0, 5)
          : [];

        if (!retainedImages.length && service.image_path) {
          retainedImages = [service.image_path];
        }

        getField("modalTitle").text("Edit Service");

        $saveButton.text("Save Changes");

        renderPreview();
      }

      modal.show();
    }

    /* ====================================================
           15. SAVE SERVICE
        ==================================================== */

    async function saveService() {
      if (!canManageServices || isSaving) {
        return;
      }

      const name = fieldValue("serviceName");
      const category = fieldValue("serviceCategory");
      const price = fieldValue("servicePrice");

      /* Validate required fields */

      if (
        !name ||
        !category ||
        price === "" ||
        !Number.isFinite(Number(price)) ||
        Number(price) < 0
      ) {
        showNotice(
          "Enter a service name, category, and valid price before saving.",
          "warning",
        );

        return;
      }

      /* Validate image count */

      if (retainedImages.length + selectedFiles.length > 5) {
        showNotice("A service can have up to five images.", "warning");

        return;
      }

      /* Validate CSRF */

      if (!csrfToken) {
        showNotice(
          "The security token is missing. Reload the page and try again.",
          "danger",
        );

        return;
      }

      /* Store the correct button label before the request */

      const saveButtonLabel =
        editingId !== null ? "Save Changes" : "Save Service";

      /* Prepare FormData */

      const data = new FormData();

      data.set("action", "save");

      if (editingId !== null) {
        data.set("id", String(editingId));
      }

      data.set("name", name);
      data.set("description", fieldValue("serviceDesc"));
      data.set("category", category);
      data.set("price", price);
      data.set("freebies", fieldValue("serviceFreebies"));
      data.set("icon", fieldValue("serviceIcon"));

      data.set("sort_order", fieldValue("serviceSortOrder") || "0");

      data.set("status", fieldValue("serviceStatus") || "draft");

      // serviceAvailable is a <select>, not a checkbox.
      // Reading :checked always returned false and saved every new
      // service as unavailable, so the frontend catalog filtered it out.
      data.set(
        "is_available",
        String(getField("serviceAvailable").val() || "1") === "1" ? "1" : "0",
      );

      data.set("existing_images", JSON.stringify(retainedImages));

      selectedFiles.forEach(function (file) {
        data.append("images[]", file);
      });

      /* Prevent multiple submissions */

      isSaving = true;

      $saveButton.prop("disabled", true).text("Saving...");

      try {
        const result = await request(apiUrl, {
          method: "POST",

          headers: {
            "X-CSRF-Token": csrfToken,
          },

          data: data,
          processData: false,
          contentType: false,
        });

        /* Close modal after successful save */

        if (modal) {
          modal.hide();
        }

        resetForm();

        /* Refresh service catalog */

        await loadServices();

        showNotice(result.message || "Service saved successfully.", "success");
      } catch (error) {
        handleActionError(error);
      } finally {
        isSaving = false;

        /*
         * resetForm() may have cleared editingId.
         * Use its current value to restore the correct
         * button label after saving or closing.
         */

        $saveButton
          .prop("disabled", false)
          .text(editingId !== null ? "Save Changes" : "Save Service");
      }
    }

    /* ====================================================
           16. PUBLISH / UNPUBLISH
        ==================================================== */

    async function changeStatus(service, action) {
      if (!canManageServices) {
        return;
      }

      if (!csrfToken) {
        showNotice(
          "The security token is missing. Reload the page and try again.",
          "danger",
        );

        return;
      }

      const data = new FormData();

      data.set("action", action);
      data.set("id", String(service.id));
      data.set("confirm_word", "DELETE");

      const result = await request(apiUrl, {
        method: "POST",

        headers: {
          "X-CSRF-Token": csrfToken,
        },

        data: data,
        processData: false,
        contentType: false,
      });

      await loadServices();

      showNotice(
        result.message || "Service status updated successfully.",
        "success",
      );
    }

    /* ====================================================
           17. DELETE SERVICE
        ==================================================== */

    async function deleteService(service) {
      if (!canManageServices) {
        return;
      }

      if (!csrfToken) {
        showNotice(
          "The security token is missing. Reload the page and try again.",
          "danger",
        );

        return;
      }

      await window.IslaDeleteConfirm.run(
        {
          title: "Delete Service?",
          description:
            "This permanently removes the service and any dependent package configuration. Review linked bookings before proceeding.",
          confirmLabel: "Delete Service",
          word: "DELETE",
        },
        async () => {
          const data = new FormData();
          data.set("action", "delete");
          data.set("id", String(service.id));
          data.set("confirm_word", "DELETE");
          const result = await request(apiUrl, {
            method: "POST",
            headers: { "X-CSRF-Token": csrfToken },
            data,
            processData: false,
            contentType: false,
          });
          await loadServices();
          showNotice(
            result.message || "Service deleted successfully.",
            "success",
          );
        },
      ).catch((error) =>
        showNotice(error.message || "Service could not be deleted.", "danger"),
      );
    }

    /* ====================================================
           18. ADD SERVICE BUTTON
        ==================================================== */

    $addButton.on("click", function (event) {
      event.preventDefault();

      if (canManageServices) {
        openEditor();
      }
    });

    /* ====================================================
           19. SAVE BUTTON
        ==================================================== */

    $saveButton.on("click", function (event) {
      event.preventDefault();

      saveService();
    });

    /* ====================================================
           20. SERVICE CARD ACTIONS
        ==================================================== */

    $grid.on("click", "button[data-action]", async function () {
      if (!canManageServices) {
        return;
      }

      const $button = $(this);

      const action = $button.attr("data-action");

      const $card = $button.closest("[data-id]");

      const serviceId = String($card.attr("data-id"));

      const service = getServiceById(serviceId);

      if (!service) {
        return;
      }

      try {
        if (action === "edit") {
          openEditor(service);
        } else if (action === "delete") {
          await deleteService(service);
        } else if (action === "publish" || action === "unpublish") {
          await changeStatus(service, action);
        }
      } catch (error) {
        handleActionError(error);
      }
    });

    /* ====================================================
           21. IMAGE INPUT
        ==================================================== */

    $imageInput.on("change", function () {
      const candidates = Array.from(this.files || []);

      /*
       * Clear the input so the same file can be
       * selected again after removal.
       */

      $(this).val("");

      for (const file of candidates) {
        if (!isValidImageFile(file)) {
          showNotice(
            file.name + " is not a supported image format.",
            "warning",
          );

          continue;
        }

        if (file.size > 2 * 1024 * 1024) {
          showNotice(file.name + " is larger than 2 MB.", "warning");

          continue;
        }

        if (retainedImages.length + selectedFiles.length >= 5) {
          showNotice("A service can have up to five images.", "warning");

          break;
        }

        selectedFiles.push(file);
      }

      renderPreview();
    });

    /* ====================================================
           22. REMOVE IMAGE FROM PREVIEW
        ==================================================== */

    $preview.on("click", "button[data-remove-image]", function () {
      const kind = $(this).attr("data-remove-image");

      const index = Number($(this).attr("data-index"));

      if (!Number.isInteger(index) || index < 0) {
        return;
      }

      if (kind === "saved") {
        retainedImages.splice(index, 1);
      } else if (kind === "file") {
        selectedFiles.splice(index, 1);
      } else {
        return;
      }

      renderPreview();
    });

    /* ====================================================
           23. MODAL CLEANUP
        ==================================================== */

    if (modalElement) {
      $modalElement.on("hidden.bs.modal", function () {
        if (!isSaving) {
          resetForm();
        }
      });
    }

    /* ====================================================
           24. INITIALIZATION
        ==================================================== */

    setManagementAccess(false);

    if (!$grid.length || !$notice.length) {
      console.error(
        "Isla De Amor Services: Required HTML elements were not found.",
      );

      return;
    }

    if (!modal) {
      showNotice(
        "Bootstrap Modal is unavailable. Check the Bootstrap bundle script.",
        "danger",
      );
    }

    loadServices();
  });
})(jQuery, window, document);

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

/* ============================================================
   END OF ADMIN SERVICES.JS (with Isla_Motion.js merged)
   ============================================================
*/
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
