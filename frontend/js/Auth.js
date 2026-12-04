/* Isla De Amor — Auth.js
   Bridge ng Login.php papunta sa api/auth.php (DB).
   Login.js stays UI-only. */

(function () {
    'use strict';

var csrfToken =
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

function apiRequest(body) {
        return fetch('../../api/auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(Object.assign({ csrf_token: csrfToken }, body))
        }).then(function (res) {
            return res.json().then(function (data) {
                return { status: res.status, data: data };
            });
        });
    }

function showError(message) {
        alert(message); // simple muna; palitan ng toast kapag may toast system na
    }

function handleResult(result, button) {
        if (button) {
            button.disabled = false;
            button.style.opacity = '1';
        }
        if (!result.data) { showError('Unexpected server response.'); return; }
        if (result.data.ok && result.data.redirect) {
            window.location.href = result.data.redirect;
            return;
        }
        showError(result.data.message || 'Something went wrong.');
    }

function busy(button) {
        if (button) { button.disabled = true; button.style.opacity = '0.6'; }
    }

document.addEventListener('DOMContentLoaded', function () {

// ---- LOGIN ----
        var loginBtn = document.getElementById('loginBtn');
        if (loginBtn) {
            loginBtn.addEventListener('click', function () {
                var email = document.getElementById('loginEmail').value.trim();
                var password = document.getElementById('loginPassword').value;
                if (!email || !password) { showError('Please fill in both email and password.'); return; }

busy(loginBtn);
                apiRequest({ action: 'login', email: email, password: password })
                    .then(function (r) { handleResult(r, loginBtn); })
                    .catch(function () {
                        loginBtn.disabled = false; loginBtn.style.opacity = '1';
                        showError('Cannot reach the server. Is MySQL running?');
                    });
            });
        }

// ---- SIGNUP ----
        var signupBtn = document.getElementById('signupBtn');
        if (signupBtn) {
            signupBtn.addEventListener('click', function () {
                var name = document.getElementById('signupName').value.trim();
                var email = document.getElementById('signupEmail').value.trim();
                var password = document.getElementById('signupPassword').value;
                var confirm = document.getElementById('signupConfirmPassword').value;

if (!name || !email || !password) { showError('Please fill in all fields.'); return; }
                if (password.length < 8) { showError('Password must be at least 8 characters.'); return; }
                if (password !== confirm) { showError('Passwords do not match.'); return; }

busy(signupBtn);
                apiRequest({ action: 'signup', full_name: name, email: email, password: password })
                    .then(function (r) { handleResult(r, signupBtn); })
                    .catch(function () {
                        signupBtn.disabled = false; signupBtn.style.opacity = '1';
                        showError('Cannot reach the server. Is MySQL running?');
                    });
            });
        }

// ---- LOGOUT (para sa navbar buttons sa ibang pages) ----
        document.addEventListener('click', function (event) {
            var logoutBtn = event.target.closest('[data-logout]');
            if (!logoutBtn) return;
            event.preventDefault();
            apiRequest({ action: 'logout' }).then(function (r) {
                if (r.data && r.data.redirect) window.location.href = r.data.redirect;
            });
        });
    });
})();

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

/* ============================================================
   END OF AUTH.JS (with Frontend_Polish.js + Isla_Motion.js merged)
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
