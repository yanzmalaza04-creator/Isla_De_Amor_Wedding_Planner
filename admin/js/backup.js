

/* Moved from Backup.php */
(() => {
            'use strict';
            const api = '../../api/admin_backup.php',
                csrf = window.ISLA_ADMIN_CSRF || '',
                body = document.getElementById('backupRows'),
                esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                } [c]));
            let backupHistoryRequestId = 0;
            async function call(url, opts = {}) {
                const r = await fetch(url, {
                    credentials: 'same-origin',
                    ...opts
                });
                if ((r.headers.get('content-type') || '').includes('application/json')) {
                    const d = await r.json();
                    if (!r.ok || !d.success) throw Error(d.message || 'Operation failed');
                    return d
                }
                if (!r.ok) throw Error('Download failed');
                return r.blob()
            }
            async function load() {
                const requestId = ++backupHistoryRequestId;
                try {
                    const d = await call(api + '?action=list');
                    if (requestId !== backupHistoryRequestId) return;
                    body.innerHTML = d.backups.length ? d.backups.map(b => `<tr><td><strong>${esc(b.filename)}</strong></td><td>${esc(b.created)}</td><td>${(b.size/1048576).toFixed(2)} MB</td><td><span class="text-muted">Not yet verified</span></td><td><button class="backup-action" data-action="verify" data-file="${esc(b.filename)}" title="Verify"><i class="fa fa-shield-check"></i></button><button class="backup-action" data-action="download" data-file="${esc(b.filename)}" title="Download"><i class="fa fa-download"></i></button><button class="backup-action" data-action="restore" data-file="${esc(b.filename)}" title="Restore"><i class="fa fa-rotate-left"></i></button><button class="backup-action" data-action="delete" data-file="${esc(b.filename)}" title="Delete"><i class="fa fa-trash"></i></button></td></tr>`).join('') : '<tr><td colspan="5" class="text-center text-muted py-4">No backups created yet.</td></tr>'
                } catch (error) {
                    if (requestId !== backupHistoryRequestId) return;
                    throw error;
                }
            }
            document.querySelectorAll('.backup-create').forEach(btn => btn.addEventListener('click', async () => {
                const backupKind = btn.dataset.type;
                const title = backupKind === 'database' ? 'Create Database Backup?' :
                    backupKind === 'files' ? 'Back Up Uploaded Files?' : 'Create Full Backup?';
                const confirmLabel = backupKind === 'files' ? 'Back Up Files' : 'Create Backup';
                const confirmed = await window.IslaDeleteConfirm.confirm({
                    title,
                    description: 'This will create a backup archive in the private backups folder. Continue?',
                    confirmLabel,
                    requireWord: false,
                    icon: '<span aria-hidden="true">ÃƒÂ¢Ã¢â‚¬â€œÃ‚Â£</span>'
                });
                if (!confirmed) return;
                btn.disabled = true;
                const old = btn.textContent;
                btn.textContent = 'CreatingÃ¢â‚¬Â¦';
                try {
                    const f = new FormData();
                    f.set('action', 'create');
                    f.set('type', btn.dataset.type);
                    const d = await call(api, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-Token': csrf
                        },
                        body: f
                    });
                    window.IslaUI.notice(d.message + ' (' + (d.size / 1048576).toFixed(2) + ' MB)');
                    try {
                        await load();
                    } catch (refreshError) {
                        window.IslaUI.notice('Backup created, but history could not be refreshed. Refresh the list instead of repeating the backup: ' + refreshError.message);
                    }
                } catch (e) {
                    window.IslaUI.notice(e.message)
                } finally {
                    btn.disabled = false;
                    btn.textContent = old
                }
            }));
            body.addEventListener('click', async e => {
                const b = e.target.closest('button[data-action]');
                if (!b) return;
                const action = b.dataset.action,
                    file = b.dataset.file;
                try {
                    if (action === 'download') {
                        const blob = await call(api + '?action=download&file=' + encodeURIComponent(file));
                        const a = document.createElement('a');
                        a.href = URL.createObjectURL(blob);
                        a.download = file;
                        a.click();
                        URL.revokeObjectURL(a.href)
                    } else if (action === 'verify') {
                        const d = await call(api + '?action=verify&file=' + encodeURIComponent(file));
                        window.IslaUI.notice(d.message)
                    } else if (action === 'restore') {
                        const scope = await window.IslaDeleteConfirm.chooseScope({
                            title: 'Restore Backup?',
                            description: 'Choose what to restore from this backup. Restoring can overwrite newer data.'
                        });
                        if (!scope) return;
                        const confirmed = await window.IslaDeleteConfirm.confirm({
                            title: 'Confirm Backup Restore?',
                            description: `Restoring ${scope} can overwrite current data. A safety backup will be created first. Type RESTORE to continue.`,
                            confirmLabel: 'Restore Backup',
                            word: 'RESTORE',
                            icon: '<span aria-hidden="true">Ã¢â€ Â¶</span>'
                        });
                        if (!confirmed) return;
                        const f = new FormData();
                        f.set('action', 'restore');
                        f.set('file', file);
                        f.set('scope', scope);
                        f.set('confirm', 'RESTORE');
                        f.set('csrf_token', csrf);
                        const d = await call(api, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-Token': csrf
                            },
                            body: f
                        });
                        window.IslaUI.notice(d.message);
                        try {
                            await load();
                        } catch (refreshError) {
                            window.IslaUI.notice('Backup restored, but history could not be refreshed. Refresh the list instead of repeating the restore: ' + refreshError.message);
                        }
                    } else {
                        await window.IslaDeleteConfirm.run({
                            title: 'Delete Backup File?',
                            description: 'This permanently deletes the selected backup file. Ensure you have another usable backup.',
                            confirmLabel: 'Delete Backup',
                            word: 'DELETE'
                        }, async () => {
                            const f = new FormData();
                            f.set('action', 'delete');
                            f.set('file', file);
                            f.set('confirm_word', 'DELETE');
                            const result = await call(api, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-Token': csrf
                                },
                                body: f
                            });
                            window.IslaUI.notice(result.message || 'Backup deleted.');
                            try {
                                await load();
                            } catch (refreshError) {
                                window.IslaUI.notice('Backup deleted, but backup history could not be refreshed: ' + refreshError.message);
                            }
                        })
                    }
                } catch (err) {
                    window.IslaUI.notice(err.message)
                }
            });
            const resetBtn = document.getElementById('backupResetData');
            if (resetBtn) {
                resetBtn.addEventListener('click', async () => {
                    if (!window.IslaDeleteConfirm) {
                        window.IslaUI.notice('The confirmation dialog is unavailable. Refresh the page and try again.');
                        return;
                    }
                    const firstConfirmed = await window.IslaDeleteConfirm.confirm({
                        title: 'Reset System Test Data?',
                        description: 'This clears customer accounts and transaction/test data. A full database and uploads backup will be created first. Type RESET ALL DATA to continue.',
                        confirmLabel: 'Continue to final confirmation',
                        word: 'RESET ALL DATA'
                    });
                    if (!firstConfirmed) return;
                    const finalConfirmed = await window.IslaDeleteConfirm.confirm({
                        title: 'Final Reset Confirmation',
                        description: 'Admin accounts, services, packages, gallery/catalog images, website content and testimonials will be preserved. This reset cannot be undone without restoring the safety backup. Type CLEAN SYSTEM to proceed.',
                        confirmLabel: 'Create Backup & Reset',
                        word: 'CLEAN SYSTEM'
                    });
                    if (!finalConfirmed) return;
                    resetBtn.disabled = true;
                    const old = resetBtn.innerHTML;
                    resetBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Backing up & resettingÃ¢â‚¬Â¦';
                    try {
                        const f = new FormData();
                        f.set('action', 'reset_data');
                        f.set('confirm_word', 'RESET ALL DATA');
                        f.set('confirm_phrase', 'CLEAN SYSTEM');
                        const d = await call(api, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-Token': csrf
                            },
                            body: f
                        });
                        window.IslaDeleteConfirm.success(d.message + ' Safety backup: ' + d.safety_backup);
                        try {
                            await load();
                        } catch (refreshError) {
                            window.IslaUI.notice('Reset completed, but backup history could not be refreshed: ' + refreshError.message);
                        }
                    } catch (e) {
                        window.IslaDeleteConfirm.error(e.message || 'Reset failed. No data was cleared unless the server reports a partial reset.');
                    } finally {
                        resetBtn.disabled = false;
                        resetBtn.innerHTML = old;
                    }
                });
            }
            document.getElementById('backupRefresh').onclick = () => load().catch(e => window.IslaUI.notice(e.message));
            load().catch(e => body.innerHTML = `<tr><td colspan="5">${esc(e.message)}</td></tr>`);
        })();
        /* Isla De Amor Ã¢â‚¬â€ smooth theme switch motion. Kept inside existing page JS. */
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
           MERGED: Isla_Motion.js Ã¢â‚¬â€ scroll choreography and micro-interactions
           ============================================================ */
        /* Isla De Amor Ã¢â‚¬â€ scroll choreography and micro-interactions */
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
        /* Shared admin theme controller + animated ocean topography for every admin page.
           One delegated click handler prevents pages from toggling the theme twice. */
        (function() {
            'use strict';
            if (window.__islaAdminSharedVisuals) return;
            window.__islaAdminSharedVisuals = true;
            const body = document.body,
                key = 'adminTheme';
            let activeTheme = 'light';
            try {
                activeTheme = localStorage.getItem(key) === 'dark' ? 'dark' : 'light';
            } catch {
                // Use the default theme when storage is unavailable.
            }
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function getButton() {
                return document.querySelector('.admin-page-header .theme-toggle, .logout-theme-toggle');
            }

            function applyTheme() {
                const dark = activeTheme === 'dark';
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
                activeTheme = body.classList.contains('dark-mode') ? 'light' : 'dark';
                try {
                    localStorage.setItem(key, activeTheme);
                } catch {
                    // The selected theme remains active for this page.
                }
                applyTheme();
                window.dispatchEvent(new Event('admin:themechange'));
            });
            window.addEventListener('storage', event => {
                if (event.key !== key) return;
                try {
                    activeTheme = localStorage.getItem(key) === 'dark' ? 'dark' : 'light';
                } catch {
                    activeTheme = event.newValue === 'dark' ? 'dark' : 'light';
                }
                applyTheme();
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
