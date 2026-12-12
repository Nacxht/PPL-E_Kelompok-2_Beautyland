/**
 * Beautyland UI Interactions
 * - Scroll progress indicator
 * - Safe staggered scroll reveal
 * - Mobile top navigation drawer
 */
(() => {
  'use strict';

  const prefersReduced =
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function ensureProgressBar() {
    if (!document.querySelector('.scroll-progress-bar')) {
      const bar = document.createElement('div');
      bar.className = 'scroll-progress-bar';
      bar.setAttribute('aria-hidden', 'true');
      document.body.prepend(bar);
    }
  }

  function initScrollProgress() {
    const bar = document.querySelector('.scroll-progress-bar');
    if (!bar) return;

    function updateProgress() {
      const doc = document.documentElement;
      const max = doc.scrollHeight - window.innerHeight;
      const ratio = max > 0 ? Math.max(0, Math.min(1, window.scrollY / max)) : 0;
      bar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
    }

    window.addEventListener('scroll', updateProgress, { passive: true });
    window.addEventListener('resize', updateProgress, { passive: true });
    updateProgress();
  }

  function initScrollReveal() {
    const items = Array.from(document.querySelectorAll('.reveal-on-scroll'));
    if (items.length === 0) return;

    if (prefersReduced || typeof IntersectionObserver !== 'function') {
      items.forEach((el) => el.classList.add('is-visible'));
      return;
    }

    document.documentElement.classList.add('js-reveal-ready');

    const vh = window.innerHeight || document.documentElement.clientHeight || 800;
    const observer = new IntersectionObserver((entries) => {
      let stagger = 0;
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const el = entry.target;
        const delay = Math.min(stagger * 60, 240);
        stagger++;
        el.style.transitionDelay = delay + 'ms';
        el.classList.add('is-visible');
        observer.unobserve(el);
      });
    }, { threshold: 0.05 });

    items.forEach((el) => {
      const rect = el.getBoundingClientRect();
      if (rect.top < vh * 0.96) {
        el.classList.add('is-visible');
      } else {
        observer.observe(el);
      }
    });

    setTimeout(() => {
      items.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top < (window.innerHeight || 900) * 1.2) {
          el.classList.add('is-visible');
        }
      });
    }, 800);
  }

  function initMobileNav() {
    const toggle = document.getElementById('mobileNavToggle');
    const drawer = document.getElementById('mobileNavDrawer');
    const backdrop = document.getElementById('mobileNavBackdrop');
    if (!toggle || !drawer || !backdrop) return;

    function setOpen(open) {
      drawer.classList.toggle('is-open', open);
      backdrop.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.textContent = open ? 'Tutup' : 'Menu';
    }

    toggle.addEventListener('click', () => {
      setOpen(!drawer.classList.contains('is-open'));
    });

    backdrop.addEventListener('click', () => setOpen(false));

    drawer.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
        setOpen(false);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    ensureProgressBar();
    initScrollProgress();
    initScrollReveal();
    initMobileNav();
  });
})();
