/* ATACJL style switch (V18.10): classic <-> cartoon.
   The only thing this script changes on the page is html[data-style]; all visuals come from CSS.
   The first value is set earlier by the inline bootstrap in includes/header.php, so there is no flash. */
(function () {
  'use strict';
  var KEY = 'atacjl-style';
  var root = document.documentElement;
  var buttons = [].slice.call(document.querySelectorAll('[data-style-switch]'));
  if (!buttons.length) return;
  var reduceQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };

  function current() { return root.getAttribute('data-style') === 'cartoon' ? 'cartoon' : 'classic'; }
  function sync() {
    var on = current() === 'cartoon';
    buttons.forEach(function (button) {
      button.setAttribute('aria-checked', on ? 'true' : 'false');
      button.setAttribute('title', on ? 'Back to the classic look' : 'Try the new look');
    });
  }
  function set(style) { root.setAttribute('data-style', style); sync(); }
  function save(style) { try { window.localStorage.setItem(KEY, style); } catch (error) { /* the choice still applies to this page */ } }

  function burst(button) {
    button.classList.remove('is-bursting');
    void button.offsetWidth;                         // restart the animation
    button.classList.add('is-bursting');
    window.setTimeout(function () { button.classList.remove('is-bursting'); }, 800);
  }

  function change(style, button) {
    save(style);
    if (reduceQuery.matches) { set(style); return; }  // no motion for people who asked for none
    var rect = button.getBoundingClientRect();
    var x = rect.left + rect.width / 2, y = rect.top + rect.height / 2;
    if (style === 'cartoon') burst(button);
    if (typeof document.startViewTransition === 'function') {
      try {
        var maxRadius = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));
        var feather = Math.round(Math.min(200, Math.max(90, maxRadius * 0.12)));
        // The soft edge needs an animatable custom property and CSS masks; otherwise use a hard-edged circle.
        var soft = !!(window.CSS && typeof window.CSS.registerProperty === 'function' && window.CSS.supports && window.CSS.supports('mask-image', 'radial-gradient(#000, #000)'));
        root.style.setProperty('--vt-x', x + 'px');
        root.style.setProperty('--vt-y', y + 'px');
        root.style.setProperty('--vt-feather', feather + 'px');
        if (soft) root.classList.add('vt-soft');
        var timing = { duration: 1000, easing: 'cubic-bezier(.45,.05,.15,1)', fill: 'forwards', pseudoElement: '::view-transition-new(root)' };
        var cleanup = function () {
          root.classList.remove('vt-soft');
          ['--vt-x', '--vt-y', '--vt-feather'].forEach(function (name) { root.style.removeProperty(name); });
        };
        var transition = document.startViewTransition(function () { set(style); });
        transition.ready.then(function () {
          if (soft) root.animate({ '--vt-r': ['0px', (maxRadius + feather) + 'px'] }, timing);
          else root.animate({ clipPath: ['circle(0px at ' + x + 'px ' + y + 'px)', 'circle(' + maxRadius + 'px at ' + x + 'px ' + y + 'px)'] }, timing);
        }).catch(function () { /* the style is already applied */ });
        transition.finished.then(cleanup, cleanup);
        return;
      } catch (error) { /* fall back to the colour cross-fade below */ }
    }
    root.classList.add('style-switching');
    set(style);
    window.setTimeout(function () { root.classList.remove('style-switching'); }, 800);
  }

  buttons.forEach(function (button) {
    button.addEventListener('click', function () { change(current() === 'cartoon' ? 'classic' : 'cartoon', button); });
  });

  // Keep several open tabs, and pages restored from the back/forward cache, in agreement.
  window.addEventListener('storage', function (event) {
    if (event.key === KEY && (event.newValue === 'classic' || event.newValue === 'cartoon')) set(event.newValue);
  });
  window.addEventListener('pageshow', function (event) {
    if (!event.persisted) return;
    var saved = null;
    try { saved = window.localStorage.getItem(KEY); } catch (error) { /* ignore */ }
    if (saved === 'classic' || saved === 'cartoon') set(saved);
  });
  sync();
})();
