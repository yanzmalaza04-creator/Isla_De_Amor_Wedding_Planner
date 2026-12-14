/* Moved from Invitations_admin.php */
/* Isla De Amor delete-confirmation helper embedded in existing page JS */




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
       MERGED: Isla_Motion.js â€” scroll choreography and micro-interactions
       ============================================================ */
    /* Isla De Amor â€” scroll choreography and micro-interactions */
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
    /* Isla De Amor â€” smooth theme switch motion. Kept inside existing page JS. */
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
