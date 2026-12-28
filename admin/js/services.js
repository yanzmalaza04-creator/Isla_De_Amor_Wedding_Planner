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



/* Moved from Services_admin.php */
(() => {
            'use strict';
            const endpoint = window.location.pathname;
            let csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const $ = id => document.getElementById(id);
            let services = [];
            let retainedImages = [];
            let canManageServices = false;
            let isSaving = false;
            let catalogRequestId = 0;
            let categoryCounts = new Map();

            $('addBtn').disabled = true;
            $('addBtn').hidden = true;

            function notice(message, type = 'ok') {
                const el = $('notice');
                el.textContent = message;
                el.className = `notice show ${type}`;
                window.clearTimeout(notice.timer);
                notice.timer = window.setTimeout(() => el.className = 'notice', 4500);
            }

            function esc(value) {
                return String(value ?? '').replace(/[&<>"']/g, c => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                } [c]));
            }

            function money(value) {
                return Number(value || 0).toLocaleString('en-PH', {
                    style: 'currency',
                    currency: 'PHP',
                    maximumFractionDigits: 2
                });
            }

            function updateCategoryPickerSelection() {
                const filter = $('categoryFilter');
                const label = $('categoryFilterLabel');
                const count = $('categoryFilterCount');
                if (!filter || !label || !count) return;
                const selectedOption = filter.options[filter.selectedIndex];
                label.textContent = selectedOption?.textContent || 'All categories';
                count.textContent = String(filter.value
                    ? categoryCounts.get(filter.value) || 0
                    : services.length);
                $('categoryFilterMenu')?.querySelectorAll('[data-category-value]').forEach(option => {
                    const selected = option.dataset.categoryValue === filter.value;
                    option.setAttribute('aria-checked', String(selected));
                    option.classList.toggle('is-selected', selected);
                });
            }

            function renderCategoryPicker() {
                const filter = $('categoryFilter');
                const picker = $('categoryFilterPicker');
                const menu = $('categoryFilterMenu');
                const button = $('categoryFilterButton');
                if (!filter || !picker || !menu || !button) return;

                menu.replaceChildren();
                Array.from(filter.options).forEach(option => {
                    if (option.value === '__custom__') return;
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'category-filter-option';
                    item.setAttribute('role', 'menuitemradio');
                    item.setAttribute('aria-checked', String(option.value === filter.value));
                    item.tabIndex = -1;
                    item.dataset.categoryValue = option.value;

                    const label = document.createElement('span');
                    label.textContent = option.textContent;
                    const count = document.createElement('span');
                    count.className = 'catalog-filter-count category-filter-option-count';
                    count.textContent = String(option.value
                        ? categoryCounts.get(option.value) || 0
                        : services.length);
                    count.setAttribute('aria-label', `${count.textContent} services`);
                    item.append(label, count);
                    menu.appendChild(item);
                });

                picker.hidden = false;
                filter.hidden = true;
                filter.tabIndex = -1;
                filter.setAttribute('aria-hidden', 'true');
                updateCategoryPickerSelection();
            }

            function closeCategoryPicker(returnFocus = false) {
                const button = $('categoryFilterButton');
                const menu = $('categoryFilterMenu');
                if (!button || !menu) return;
                menu.hidden = true;
                button.setAttribute('aria-expanded', 'false');
                if (returnFocus) button.focus();
            }

            function imageUrl(path) {
                if (!path) return '';
                if (/^(https?:|\/\/|data:)/i.test(path)) return path;
                return new URL('../../' + String(path).replace(/^\/+/, ''), window.location.href).href;
            }
            async function request(url, options = {}) {
                const response = await fetch(url, options);
                let data;
                try {
                    data = await response.json();
                } catch (_) {
                    throw new Error('The server returned an invalid response.');
                }
                if (!response.ok || data.success === false) throw new Error(data.message || 'Request failed.');
                return data;
            }
            async function loadServices() {
                const requestId = ++catalogRequestId;
                $('servicesGrid').innerHTML = '<div class="empty">Loading services...</div>';
                try {
                    const data = await request(endpoint + '?catalog=admin', {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (requestId !== catalogRequestId) return;
                    if (data.csrf_token) csrf = data.csrf_token;
                    services = Array.isArray(data.services) ? data.services : [];
                    canManageServices = data.can_manage === true ||
                        data.can_manage === 1 ||
                        data.can_manage === '1';
                    $('addBtn').disabled = !canManageServices;
                    $('addBtn').hidden = !canManageServices;
                    const filter = $('categoryFilter');
                    const categorySelect = $('serviceCategory');
                    const selectedEditorCategory = categorySelect.value;
                    categorySelect.querySelectorAll('option[data-dynamic-category]').forEach(option => option.remove());
                    const known = new Map(Array.from(categorySelect.options).filter(o => o.value !== '__custom__').map(o => [o.value, o.textContent]));
                    const customLabels = new Map();
                    [...services].sort((a, b) => a.id - b.id).forEach(item => {
                        if (item.category && item.category_label && !customLabels.has(item.category)) customLabels.set(item.category, item.category_label);
                    });
                    services.forEach(item => {
                        if (item.category && !known.has(item.category)) {
                            const label = customLabels.get(item.category) || String(item.category).replace(/[_-]+/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                            known.set(item.category, label);
                            const option = document.createElement('option');
                            option.value = item.category;
                            option.textContent = label;
                            option.dataset.dynamicCategory = 'true';
                            categorySelect.insertBefore(option, categorySelect.querySelector('option[value="__custom__"]'));
                        }
                    });
                    categorySelect.value =
                        selectedEditorCategory === '__custom__' || known.has(selectedEditorCategory)
                            ? selectedEditorCategory
                            : '';
                    const selectedFilter = filter.value;
                    categoryCounts = services.reduce((counts, item) => {
                        const key = String(item.category || '');
                        if (key) counts.set(key, (counts.get(key) || 0) + 1);
                        return counts;
                    }, new Map());
                    filter.innerHTML = `<option value="">All categories</option>` + Array.from(known.entries()).filter(([value]) => value !== '').map(([value, label]) => `<option value="${esc(value)}">${esc(label)}</option>`).join('');
                    filter.value = selectedFilter;
                    renderCategoryPicker();
                    $('totalCount').textContent = data.stats?.total ?? services.length;
                    $('publishedCount').textContent = data.stats?.published ?? 0;
                    $('draftCount').textContent = data.stats?.draft ?? 0;
                    $('unpublishedCount').textContent = data.stats?.unpublished ?? 0;
                    renderServices();
                } catch (error) {
                    if (requestId !== catalogRequestId) return;
                    canManageServices = false;
                    $('addBtn').disabled = true;
                    $('addBtn').hidden = true;
                    $('servicesGrid').innerHTML = `<div class="empty">${esc(error.message)}</div>`;
                    notice(error.message, 'err');
                }
            }

            function renderServices() {
                const q = $('searchInput').value.trim().toLowerCase();
                const category = $('categoryFilter').value,
                    status = $('statusFilter').value;
                updateCategoryPickerSelection();
                const list = services.filter(s =>
                    (!q || `${s.name} ${s.description} ${s.category}`.toLowerCase().includes(q)) &&
                    (!category || s.category === category) && (!status || s.status === status)
                );
                if (!list.length) {
                    $('servicesGrid').innerHTML = `<div class="empty">${canManageServices ? 'No services found. Click Add Service to create your first item.' : 'No services found.'}</div>`;
                    return;
                }
                $('servicesGrid').innerHTML = list.map(s => {
                    const img = s.image_path ? `<img src="${esc(imageUrl(s.image_path))}" alt="${esc(s.name)}">` : `<span>${esc(s.icon || '♡')} No image uploaded</span>`;
                    const nextAction = s.status === 'published' ? 'unpublish' : 'publish';
                    const nextLabel = s.status === 'published' ? 'Unpublish' : 'Publish';
                    const categoryLabels = {
                        venues: 'Wedding Venue',
                        gowns: 'Wedding Gown Collection',
                        suits: 'Groom Suit Collection',
                        food: 'Food Packages',
                        services: 'Additional Wedding Services',
                        packages: 'Wedding Packages',
                        honeymoon_experience: 'Honeymoon Experience',
                        romantic_extras: 'Special Romantic Extras'
                    };
                    const categoryLabel = categoryLabels[s.category] || s.category_label || String(s.category || 'Other').replace(/[_-]+/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
                    const guestCapacity = Number(s.guest_capacity);
                    const capacitySummary = Number.isSafeInteger(guestCapacity) && guestCapacity > 0
                        ? `<p class="capacity-meta"><i class="fa-solid fa-users" aria-hidden="true"></i> Estimated for up to ${guestCapacity.toLocaleString()} guests / servings</p>`
                        : '';
                    const actions = canManageServices ? `<div class="card-actions">
            <button class="btn soft small" data-action="edit" data-id="${s.id}">Edit</button>
            <button class="btn soft small" data-action="${nextAction}" data-id="${s.id}">${nextLabel}</button>
            <button class="btn danger small" data-action="delete" data-id="${s.id}">Delete</button>
          </div>` : '';
                    return `<article class="service-card">
        <div class="photo">${img}</div>
        <div class="card-body">
          <div class="card-head"><div><h3>${esc(s.name)}</h3><div class="meta">${esc(categoryLabel)}</div></div><div class="price">${money(s.price)}</div></div>
          <p class="desc">${esc(s.description || 'No description provided.')}</p>
          ${capacitySummary}
          <span class="pill ${esc(s.status)}">${esc(s.status)}</span>
          <span class="pill">${Number(s.is_available) === 1 ? 'Available' : 'Unavailable'}</span>
          ${actions}
        </div></article>`;
                }).join('');
            }

            function openModal(service = null) {
                if (!canManageServices || isSaving) return;
                $('serviceForm').reset();
                retainedImages = service && Array.isArray(service.images) ? [...service.images] : [];
                $('modalTitle').textContent = service ? 'Edit Service' : 'Add Service';
                $('serviceId').value = service?.id ?? '';
                $('serviceName').value = service?.name ?? '';
                const categorySelect = $('serviceCategory');
                const customCategory = $('customServiceCategory');
                const knownCategory = Array.from(categorySelect.options).some(option => option.value === (service?.category ?? 'venues'));
                categorySelect.value = knownCategory ? (service?.category ?? 'venues') : '__custom__';
                customCategory.style.display = knownCategory ? 'none' : 'block';
                customCategory.value = knownCategory ? '' : (service?.category_label || String(service?.category ?? '').replace(/_/g, ' '));
                $('servicePrice').value = service?.price ?? 0;
                $('guestCapacity').value = service?.guest_capacity ?? '';
                $('serviceIcon').value = service?.icon ?? '';
                $('serviceDesc').value = service?.description ?? '';
                $('serviceBadge').value = service?.badge ?? '';
                $('serviceFreebies').value = Array.isArray(service?.freebies) ? service.freebies.join('\n') : '';
                $('serviceInclusions').value = Array.isArray(service?.inclusions) ? service.inclusions.join('\n') : '';
                renderInclusionPhotos(service?.inclusion_images, service);
                $('serviceFeatured').checked = Boolean(service?.featured);
                $('serviceStatus').value = service?.status ?? 'published';
                $('serviceAvailable').value = String(service?.is_available ?? 1);
                $('serviceShowOnIndex').checked = Boolean(service?.show_on_index);
                $('serviceShowOnHome').checked = Boolean(service?.show_on_home);
                $('serviceSort').value = service?.sort_order ?? 0;
                $('serviceImages').value = '';
                $('fittingSizes').value = Array.isArray(service?.fitting_sizes) ? service.fitting_sizes.join(', ') : '';
                $('fittingOverlay').value = '';
                $('fittingOverlayPreview').textContent = service?.fitting_overlay_path
                    ? 'Current fitting overlay is saved. Choose a new transparent PNG to replace it.'
                    : 'No fitting overlay uploaded yet.';
                syncFittingFields();
                syncImages();
                $('serviceModal').classList.add('open');
            }

            function syncFittingFields() {
                const isFittingCategory = ['gowns', 'suits'].includes($('serviceCategory').value);
                document.querySelectorAll('.fitting-inventory-field').forEach(field => {
                    field.hidden = !isFittingCategory;
                    field.style.display = isFittingCategory ? '' : 'none';
                });
            }

            function syncImages() {
                $('existingImages').value = JSON.stringify(retainedImages);
                $('imagePreview').innerHTML = retainedImages.map((path, i) => `<span style="position:relative"><img src="${esc(imageUrl(path))}" alt="Existing image ${i+1}"><button type="button" data-remove-image="${i}" title="Remove image" style="position:absolute;right:-5px;top:-5px;border:0;border-radius:50%;background:#9d3932;color:white;width:20px;height:20px;cursor:pointer">×</button></span>`).join('');
            }

            function updateInclusionPhotoPreview(row, file = null) {
                if (row.dataset.previewUrl) {
                    URL.revokeObjectURL(row.dataset.previewUrl);
                    delete row.dataset.previewUrl;
                }
                const preview = row.querySelector('.inclusion-photo-preview');
                preview.replaceChildren();
                let src = row.dataset.imagePath ? imageUrl(row.dataset.imagePath) : '';
                if (file) {
                    src = URL.createObjectURL(file);
                    row.dataset.previewUrl = src;
                }
                if (!src) return;
                const image = document.createElement('img');
                image.src = src;
                image.alt = 'Inclusion photo preview';
                preview.appendChild(image);
            }

            function addInclusionPhotoRow(name = '', imagePath = '') {
                const row = document.createElement('div');
                row.className = 'inclusion-photo-row';
                row.dataset.imagePath = imagePath;
                row.innerHTML = `
                    <label class="inclusion-photo-name">Included item name
                        <input type="text" maxlength="180" value="${esc(name)}" placeholder="e.g. Bridal Bouquet & Boutonniere">
                    </label>
                    <label class="inclusion-photo-file">Photo
                        <input type="file" accept="image/jpeg,image/png,image/gif,image/webp">
                    </label>
                    <div class="inclusion-photo-preview"></div>
                    <button class="btn btn-outline-danger btn-sm remove-inclusion-photo" type="button">Remove</button>
                `;
                $('inclusionPhotoList').appendChild(row);
                updateInclusionPhotoPreview(row);
                return row;
            }

            function normalizeInclusionName(name) {
                return String(name || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
            }

            function renderInclusionPhotos(imageMap, service) {
                const list = $('inclusionPhotoList');
                list.replaceChildren();
                const entries = imageMap && typeof imageMap === 'object' && !Array.isArray(imageMap)
                    ? Object.entries(imageMap).filter(([name, path]) => name && typeof path === 'string' && path.trim())
                    : [];
                const includedNames = service?.category === 'packages' ? service.freebies : service?.inclusions;
                const knownNames = new Set(entries.map(([name]) => normalizeInclusionName(name)));
                if (Array.isArray(includedNames)) {
                    includedNames.forEach(name => {
                        if (typeof name !== 'string' || !name.trim()) return;
                        const key = normalizeInclusionName(name);
                        if (knownNames.has(key)) return;
                        knownNames.add(key);
                        entries.push([name, '']);
                    });
                }
                entries.forEach(([name, path]) => addInclusionPhotoRow(name, path));
            }

            function prepareInclusionPhotos(mainFiles) {
                const rows = Array.from($('inclusionPhotoList').querySelectorAll('.inclusion-photo-row'));
                const items = [];
                const names = new Set();
                let uploadCount = 0;
                let uploadBytes = Array.from(mainFiles).reduce((total, file) => total + file.size, 0);
                for (const [index, row] of rows.entries()) {
                    const name = row.querySelector('.inclusion-photo-name input').value.trim();
                    const fileInput = row.querySelector('.inclusion-photo-file input');
                    const file = fileInput.files[0] || null;
                    const image = row.dataset.imagePath || '';
                    fileInput.name = `inclusion_image_uploads[${index}]`;
                    if (!name) {
                        if (file || image) {
                            notice('Enter the inclusion name for each photo.', 'err');
                            row.querySelector('.inclusion-photo-name input').focus();
                            return false;
                        }
                        items.push({ name: '', image: '' });
                        continue;
                    }
                    const nameKey = normalizeInclusionName(name);
                    if (names.has(nameKey)) {
                        notice('Each inclusion photo must use a unique inclusion name.', 'err');
                        row.querySelector('.inclusion-photo-name input').focus();
                        return false;
                    }
                    names.add(nameKey);
                    if (file) {
                        if (file.size > 4 * 1024 * 1024) {
                            notice('Each inclusion photo must be 4 MB or smaller.', 'err');
                            return false;
                        }
                        uploadCount++;
                        uploadBytes += file.size;
                    }
                    items.push({ name, image });
                }
                if (uploadCount > 15) {
                    notice('Upload no more than 15 inclusion photos at a time.', 'err');
                    return false;
                }
                if (uploadBytes > 35 * 1024 * 1024) {
                    notice('Keep the total new images under 35 MB per save.', 'err');
                    return false;
                }
                $('inclusionImageItems').value = JSON.stringify(items);
                return true;
            }

            function closeModal(force = false) {
                if (isSaving && !force) return;
                $('serviceModal').classList.remove('open');
            }
            async function saveService(event) {
                event.preventDefault();
                if (!canManageServices || isSaving) return;
                const files = $('serviceImages').files;
                if (retainedImages.length + files.length > 5) {
                    notice('You can keep or upload a maximum of 5 images.', 'err');
                    return;
                }
                for (const file of files) {
                    if (file.size > 4 * 1024 * 1024) {
                        notice('Each image must be 4 MB or smaller.', 'err');
                        return;
                    }
                }
                if (!prepareInclusionPhotos(files)) return;
                const form = new FormData($('serviceForm'));
                const selectedCategory = $('serviceCategory').value;
                const categoryValue = selectedCategory === '__custom__' ? $('customServiceCategory').value.trim() : selectedCategory;
                if (!categoryValue) {
                    notice(selectedCategory === '__custom__' ? 'Please enter the new category name.' : 'Please choose a category.', 'err');
                    return;
                }
                form.set('category', categoryValue);
                const selectedOption = $('serviceCategory').selectedOptions[0];
                if (selectedCategory === '__custom__' || selectedOption?.dataset.dynamicCategory) {
                    form.set('category_label', selectedCategory === '__custom__' ? categoryValue : selectedOption.textContent);
                }
                form.set('action', 'save');
                form.set('csrf_token', csrf);
                form.set('existing_images', JSON.stringify(retainedImages));
                form.set('show_on_index', $('serviceShowOnIndex').checked ? '1' : '0');
                form.set('show_on_home', $('serviceShowOnHome').checked ? '1' : '0');
                isSaving = true;
                $('saveBtn').disabled = true;
                $('saveBtn').textContent = 'Saving...';
                try {
                    const data = await request(endpoint, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-Token': csrf
                        },
                        body: form
                    });
                    closeModal(true);
                    notice(data.message || 'Service saved successfully.');
                    await loadServices();
                } catch (error) {
                    notice(error.message, 'err');
                } finally {
                    isSaving = false;
                    $('saveBtn').disabled = false;
                    $('saveBtn').textContent = 'Save Service';
                }
            }
            async function changeAction(action, id) {
                if (!canManageServices) return;
                if (action === 'delete' && !(await window.IslaDeleteConfirm.confirm({
                        title: 'Delete Service?',
                        description: 'This permanently deletes the service. Linked booking history will be retained where database relationships allow.',
                        confirmLabel: 'Delete Service',
                        word: 'DELETE'
                    }))) return;
                if (action === 'publish' || action === 'unpublish') {
                    const isPublish = action === 'publish';
                    const accepted = await window.IslaDeleteConfirm.confirm({
                        title: isPublish ? 'Publish Service?' : 'Unpublish Service?',
                        description: isPublish ? 'This service will become visible on the public website. Continue?' : 'This service will be hidden from the public website. Existing booking records will remain unchanged. Continue?',
                        confirmLabel: isPublish ? 'Publish Service' : 'Unpublish Service',
                        requireWord: false,
                        icon: isPublish ? '<span aria-hidden="true">✓</span>' : '<span aria-hidden="true">⊘</span>',
                        dangerClass: isPublish ? 'publish-confirm' : ''
                    });
                    if (!accepted) return;
                }
                const form = new FormData();
                form.set('action', action);
                form.set('id', id);
                form.set('csrf_token', csrf);
                if (action === 'delete') form.set('confirm_word', 'DELETE');
                try {
                    const data = await request(endpoint, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-Token': csrf
                        },
                        body: form
                    });
                    notice(data.message || 'Service updated.');
                    await loadServices();
                } catch (error) {
                    notice(error.message, 'err');
                }
            }
            $('addBtn').addEventListener('click', () => openModal());
            $('closeModal').addEventListener('click', () => closeModal());
            $('cancelBtn').addEventListener('click', () => closeModal());
            $('serviceCategory').addEventListener('change', () => {
                const custom = $('serviceCategory').value === '__custom__';
                $('customServiceCategory').style.display = custom ? 'block' : 'none';
                syncFittingFields();
                if (custom) $('customServiceCategory').focus();
            });
            $('serviceForm').addEventListener('submit', saveService);
            ['searchInput', 'categoryFilter', 'statusFilter'].forEach(id => $(id).addEventListener('input', renderServices));
            const categoryFilterPicker = $('categoryFilterPicker');
            const categoryFilterButton = $('categoryFilterButton');
            const categoryFilterMenu = $('categoryFilterMenu');
            categoryFilterButton.addEventListener('click', () => {
                const opening = categoryFilterMenu.hidden;
                categoryFilterMenu.hidden = !opening;
                categoryFilterButton.setAttribute('aria-expanded', String(opening));
                if (opening) {
                    const selectedOption = categoryFilterMenu.querySelector('[aria-checked="true"]');
                    (selectedOption || categoryFilterMenu.querySelector('[data-category-value]'))?.focus();
                }
            });
            categoryFilterMenu.addEventListener('click', event => {
                const option = event.target.closest('[data-category-value]');
                if (!option) return;
                $('categoryFilter').value = option.dataset.categoryValue;
                closeCategoryPicker(true);
                $('categoryFilter').dispatchEvent(new Event('input', { bubbles: true }));
            });
            categoryFilterButton.addEventListener('keydown', event => {
                if (event.key === 'ArrowDown' && categoryFilterMenu.hidden) {
                    event.preventDefault();
                    categoryFilterMenu.hidden = false;
                    categoryFilterButton.setAttribute('aria-expanded', 'true');
                    (categoryFilterMenu.querySelector('[aria-checked="true"]') || categoryFilterMenu.querySelector('[data-category-value]'))?.focus();
                }
            });
            categoryFilterMenu.addEventListener('keydown', event => {
                if (event.key === 'Tab') {
                    closeCategoryPicker();
                    return;
                }
                const options = Array.from(categoryFilterMenu.querySelectorAll('[data-category-value]'));
                const index = options.indexOf(document.activeElement);
                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeCategoryPicker(true);
                    return;
                }
                let nextIndex = index;
                if (event.key === 'ArrowDown') nextIndex = Math.min(index + 1, options.length - 1);
                else if (event.key === 'ArrowUp') nextIndex = Math.max(index - 1, 0);
                else if (event.key === 'Home') nextIndex = 0;
                else if (event.key === 'End') nextIndex = options.length - 1;
                else return;
                event.preventDefault();
                options[nextIndex]?.focus();
            });
            document.addEventListener('click', event => {
                if (!categoryFilterPicker.contains(event.target)) closeCategoryPicker();
            });
            $('servicesGrid').addEventListener('click', event => {
                if (!canManageServices) return;
                const button = event.target.closest('button[data-action]');
                if (!button) return;
                const id = Number(button.dataset.id),
                    action = button.dataset.action;
                const service = services.find(s => Number(s.id) === id);
                if (action === 'edit') {
                    if (service) openModal(service);
                } else {
                    changeAction(action, id);
                }
            });
            $('imagePreview').addEventListener('click', event => {
                const button = event.target.closest('[data-remove-image]');
                if (!button) return;
                retainedImages.splice(Number(button.dataset.removeImage), 1);
                syncImages();
            });
            $('addInclusionPhoto').addEventListener('click', () => {
                addInclusionPhotoRow().querySelector('.inclusion-photo-name input').focus();
            });
            $('inclusionPhotoList').addEventListener('click', event => {
                const button = event.target.closest('.remove-inclusion-photo');
                if (!button) return;
                const row = button.closest('.inclusion-photo-row');
                if (row.dataset.previewUrl) URL.revokeObjectURL(row.dataset.previewUrl);
                row.remove();
            });
            $('inclusionPhotoList').addEventListener('change', event => {
                const input = event.target.closest('.inclusion-photo-file input');
                if (!input) return;
                updateInclusionPhotoPreview(input.closest('.inclusion-photo-row'), input.files[0] || null);
            });
            $('serviceModal').addEventListener('click', event => {
                if (event.target === $('serviceModal')) closeModal();
            });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') closeModal();
            });
            loadServices();
        })();


        (() => {
            'use strict';

            const sidebar = document.getElementById('adminSidebar');
            const toggle = document.querySelector('.sidebar-toggle');
            const backdrop = document.querySelector('.sidebar-backdrop');

            if (!sidebar || !toggle || !backdrop) {
                return;
            }

            // Keep the unread-message badge consistent across every admin page.
            let messageBadgeRequest = 0;
            let lastAppliedMessageBadgeRequest = 0;
            function refreshAdminMessageBadge() {
                const requestId = ++messageBadgeRequest;
                fetch('../../api/contact.php?action=list_threads', {
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json'
                        }
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (!result || !result.success || !Array.isArray(result.threads)) return;
                        if (requestId < lastAppliedMessageBadgeRequest) return;
                        lastAppliedMessageBadgeRequest = requestId;
                        const unread = result.threads.reduce((total, thread) =>
                            total + (thread.status === 'archived' ? 0 : Number(thread.unread_count || 0)), 0);
                        document.querySelectorAll('.message-badge').forEach(badge => {
                            badge.textContent = unread > 99 ? '99+' : String(unread);
                            badge.hidden = unread < 1;
                        });
                    })
                    .catch(() => {});
            }

            refreshAdminMessageBadge();

            // Refresh when returning to the tab and when the message nav is used.
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) refreshAdminMessageBadge();
            });

            document.querySelectorAll('.sidebar-menu a[href*="Message.php"]').forEach(link => {
                link.addEventListener('click', refreshAdminMessageBadge);
            });

            window.setInterval(() => {
                if (!document.hidden) refreshAdminMessageBadge();
            }, 30000);

            const mobileBreakpoint = 1023.98;

            const isMobile = () => {
                return window.innerWidth <= mobileBreakpoint;
            };

            const setOpen = open => {
                const shouldOpen = Boolean(open) && isMobile();

                document.body.classList.toggle(
                    'sidebar-open',
                    shouldOpen
                );

                document.body.style.overflow = shouldOpen ? 'hidden' : '';

                toggle.setAttribute(
                    'aria-expanded',
                    String(shouldOpen)
                );

                toggle.setAttribute(
                    'aria-label',
                    shouldOpen ?
                    'Close admin navigation' :
                    'Open admin navigation'
                );

                backdrop.hidden = !shouldOpen;
            };

            toggle.addEventListener('click', () => {
                const currentlyOpen =
                    toggle.getAttribute('aria-expanded') === 'true';

                setOpen(!currentlyOpen);
            });

            backdrop.addEventListener('click', () => {
                setOpen(false);
            });

            sidebar.addEventListener('click', event => {
                const link = event.target.closest('a');

                if (link) {
                    setOpen(false);
                }
            });

            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    setOpen(false);
                }
            });

            window.addEventListener('resize', () => {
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
                    }, {
                        threshold: 0.08
                    });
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
                    }, {
                        passive: true
                    });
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
            window.addEventListener('scroll', updateProgress, {
                passive: true
            });
            window.addEventListener('resize', updateProgress, {
                passive: true
            });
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
                }, {
                    threshold: 0,
                    rootMargin: '0px 0px -45px 0px'
                });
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
                liveObserver.observe(document.body, {
                    childList: true,
                    subtree: true
                });
            }

            document.querySelectorAll('a[href^="#"]').forEach(link => {
                link.addEventListener('click', event => {
                    const id = link.getAttribute('href');
                    if (!id || id === '#') return;
                    const target = document.querySelector(id);
                    if (!target) return;
                    event.preventDefault();
                    target.scrollIntoView({
                        behavior: reduced ? 'auto' : 'smooth',
                        block: 'start'
                    });
                    if (history.replaceState) history.replaceState(null, '', id);
                });
            });

            document.querySelectorAll('.back-to-top, #backToTop').forEach(button => {
                button.addEventListener('click', () => window.scrollTo({
                    top: 0,
                    behavior: reduced ? 'auto' : 'smooth'
                }));
            });
        })();
        /* Isla De Amor — smooth theme switch motion. Kept inside existing page JS. */
        (function() {
            if (window.__idaSmoothThemeMotionInstalled) return;
            window.__idaSmoothThemeMotionInstalled = true;
            var timer = 0;
            document.addEventListener('click', function(event) {
                var toggle = event.target && event.target.closest && event.target.closest('#themeToggle, #pageThemeToggle, #guestThemeToggle, .theme-toggle, [data-theme-toggle]');
                if (!toggle) return;
                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                document.body.classList.add('theme-transitioning');
                if (timer) window.clearTimeout(timer);
                timer = window.setTimeout(function() {
                    document.body.classList.remove('theme-transitioning');
                    timer = 0;
                }, 760);
            }, true);
            window.addEventListener('storage', function(event) {
                if (event.key !== 'islaTheme' && event.key !== 'adminTheme') return;
                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                document.body.classList.add('theme-transitioning');
                if (timer) window.clearTimeout(timer);
                timer = window.setTimeout(function() {
                    document.body.classList.remove('theme-transitioning');
                    timer = 0;
                }, 760);
            });
        })();


        /* Shared admin theme controller + animated ocean topography for every admin page.
           One delegated click handler prevents pages from toggling the theme twice. */
        (function() {
            'use strict';
            if (window.__islaAdminSharedVisuals) return;
            window.__islaAdminSharedVisuals = true;
            const body = document.body,
                key = 'adminTheme';
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function getButton() {
                return document.querySelector('.admin-page-header .theme-toggle, .logout-theme-toggle');
            }

            function applyTheme() {
                const dark = localStorage.getItem(key) === 'dark';
                body.classList.toggle('dark-mode', dark);
                body.classList.toggle('light-mode', !dark);
                const btn = getButton();
                if (btn) {
                    btn.innerHTML = '<i class="fa-solid ' + (dark ? 'fa-sun' : 'fa-moon') + '" aria-hidden="true"></i><span>' + (dark ? 'Light mode' : 'Dark mode') + '</span>';
                    btn.setAttribute('aria-pressed', String(dark));
                    btn.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
                }
            }

            function ensureToggle() {
                const header = document.querySelector('.admin-page-header');
                if (!header) return;
                const existing = header.querySelectorAll('.theme-toggle');
                existing.forEach((btn, index) => {
                    if (index > 0) btn.remove();
                });
                if (header.querySelector('.theme-toggle')) return;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'theme-toggle';
                btn.setAttribute('aria-label', 'Toggle light and dark mode');
                header.appendChild(btn);
            }
            ensureToggle();
            applyTheme();
            document.addEventListener('click', function(event) {
                const btn = event.target.closest('.admin-page-header .theme-toggle, .logout-theme-toggle');
                if (!btn) return;
                localStorage.setItem(key, body.classList.contains('dark-mode') ? 'light' : 'dark');
                applyTheme();
                window.dispatchEvent(new Event('admin:themechange'));
            });
            window.addEventListener('storage', event => {
                if (event.key === key) applyTheme();
            });
            window.addEventListener('admin:themechange', applyTheme);
            const canvas = document.createElement('canvas');
            canvas.className = 'admin-topography-bg';
            canvas.setAttribute('aria-hidden', 'true');
            canvas.id = 'admin-topography-bg';
            body.prepend(canvas);
            const ctx = canvas.getContext('2d', {
                alpha: true
            });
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
                canvas.style.width = w + 'px';
                canvas.style.height = h + 'px';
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
                t += reduced ? 0 : .006;
                ctx.clearRect(0, 0, w, h);
                const dark = body.classList.contains('dark-mode');
                const line = dark ? '101,184,203' : '199,166,120',
                    accent = dark ? '101,184,203' : '184,92,120';
                const spacing = Math.max(32, Math.min(46, w / 28));
                for (let k = -5; k < Math.ceil(h / spacing) + 6; k++) {
                    ctx.beginPath();
                    for (let x = -20; x <= w + 20; x += 8) {
                        const y = k * spacing + Math.sin(x * .006 + t * 1.7 + k * .45) * 22 + Math.cos(x * .003 - t + k * .2) * 13;
                        if (x === -20) ctx.moveTo(x, y);
                        else ctx.lineTo(x, y);
                    }
                    ctx.strokeStyle = 'rgba(' + (k % 4 === 0 ? accent : line) + ',' + (dark ? .20 : .17) + ')';
                    ctx.lineWidth = k % 4 === 0 ? 1.2 : .8;
                    ctx.stroke();
                }
                if (!reduced) raf = requestAnimationFrame(draw);
            }

            function wake() {
                if (!raf && visible) raf = requestAnimationFrame(draw);
            }
            resize();
            wake();
            window.addEventListener('resize', () => {
                resize();
                wake();
            }, {
                passive: true
            });
            window.addEventListener('admin:themechange', () => {
                if (!reduced) t += .2;
                wake();
            });
            window.addEventListener('storage', e => {
                if (e.key === key) wake();
            });
            document.addEventListener('visibilitychange', () => {
                visible = !document.hidden;
                if (visible) wake();
                else if (raf) {
                    cancelAnimationFrame(raf);
                    raf = 0;
                }
            });
        })();
