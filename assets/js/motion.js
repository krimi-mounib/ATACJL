/* ATACJL motion layer (V18.10): coin-flip logo, scroll reveal that REPLAYS, count-up numbers, progress bar.
   Progressive enhancement only: if this file fails to load, nothing on the site breaks.
   Visitors who ask their device for reduced motion get none of it. */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce) return;
  var root = document.documentElement;
  root.classList.add('motion-ok');

  /* 1. Coin-flip logo: once per browser session on arrival, then on hover / focus / tap. */
  function flip(el) {
    if (el.classList.contains('coin-flip')) return;
    el.classList.add('coin-flip');
    el.addEventListener('animationend', function done() {
      el.classList.remove('coin-flip');
      el.removeEventListener('animationend', done);
    });
  }
  var logos = [].slice.call(document.querySelectorAll('.brand img, .footer-brand img'));
  logos.forEach(function (logo) {
    var host = logo.closest('a') || logo;
    ['mouseenter', 'focus', 'touchstart'].forEach(function (type) {
      host.addEventListener(type, function () { flip(logo); }, { passive: true });
    });
  });
  var seen = false;
  try { seen = window.sessionStorage.getItem('atacjl-coin') === '1'; window.sessionStorage.setItem('atacjl-coin', '1'); } catch (e) { /* storage blocked */ }
  if (!seen && logos[0]) window.setTimeout(function () { flip(logos[0]); }, 650);

  if (!('IntersectionObserver' in window)) return;

  /* 2. Scroll reveal that replays.
        enterObserver  fires a little before an element is comfortably on screen and plays the entrance;
        exitObserver   fires only once the element is completely off screen and re-arms it.
        Using two observers (with a gap between them) prevents flicker at the screen edge.
        Elements that are already visible on load stay visible until the first time they leave. */
  var revealSelector = [
    '.journal-section-heading', '.journal-intro-grid', '.journal-pillar', '.journal-project-feature', '.journal-project-row',
    '.journal-news-lead', '.journal-news-row', '.journal-agenda-item', '.journal-photo-tile', '.journal-invitation-panel',
    '.section-head', '.card', '.feature', '.form-shell',
    '.journal-hero-copy > *', '.yh-hero-copy > *'
  ].join(',');
  var handlers = new WeakMap();           // element -> { enter(), exit() }
  var enterObserver = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      var h = handlers.get(entry.target);
      if (entry.isIntersecting && h) h.enter();
    });
  }, { threshold: 0, rootMargin: '0px 0px -8% 0px' });
  var exitObserver = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      var h = handlers.get(entry.target);
      if (!entry.isIntersecting && h) h.exit();
    });
  }, { threshold: 0, rootMargin: '0px' });
  function track(el, enter, exit) {
    handlers.set(el, { enter: enter, exit: exit });
    enterObserver.observe(el);
    exitObserver.observe(el);
  }

  [].slice.call(document.querySelectorAll(revealSelector)).forEach(function (el) {
    if (el.closest('.admin-area, .app-shell')) return;                // keep the working areas calm
    if (el.parentElement && el.parentElement.closest(revealSelector)) return;   // never animate a block inside an animated block
    var index = [].indexOf.call(el.parentNode.children, el);
    el.style.setProperty('--reveal-delay', Math.min(index, 5) * 0.07 + 's');
    if (el.getBoundingClientRect().top > window.innerHeight * 0.92) el.classList.add('reveal');   // below the fold: start hidden
    track(el,
      function () { if (el.classList.contains('reveal')) el.classList.add('is-in'); },
      function () { el.classList.remove('is-in'); el.classList.add('reveal'); });
  });

  /* 3. Count-up for statistics: plays every time the numbers scroll back into view. */
  [].slice.call(document.querySelectorAll('.journal-stat strong, [data-count]')).forEach(function (el) {
    var match = /^(\d+)(.*)$/.exec((el.textContent || '').trim());
    if (!match) return;
    var target = parseInt(match[1], 10), suffix = match[2], frame = 0;
    if (!target || target > 100000) return;
    function stop() { if (frame) window.cancelAnimationFrame(frame); frame = 0; }
    track(el,
      function () {
        stop();
        var start = null;
        el.textContent = '0' + suffix;
        (function step(ts) {
          if (start === null) start = ts;
          var p = Math.min((ts - start) / 1100, 1), eased = 1 - Math.pow(1 - p, 3);
          el.textContent = Math.round(target * eased) + suffix;
          if (p < 1) frame = window.requestAnimationFrame(step); else { frame = 0; el.textContent = target + suffix; }
        })(performance.now());
      },
      function () { stop(); el.textContent = target + suffix; });
  });

  /* 4. Reading progress bar (public pages only). */
  if (document.body && /public-area/.test(document.body.className)) {
    var bar = document.createElement('div');
    bar.className = 'scroll-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);
    var ticking = false;
    var update = function () {
      var max = document.documentElement.scrollHeight - window.innerHeight;
      bar.style.transform = 'scaleX(' + (max > 0 ? Math.min(window.scrollY / max, 1) : 0) + ')';
      ticking = false;
    };
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; window.requestAnimationFrame(update); } }, { passive: true });
    update();
  }
})();
