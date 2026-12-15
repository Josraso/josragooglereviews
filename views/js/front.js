/* Reseñas de Google - josragooglereviews */
(function () {
  'use strict';

  function ready(fn) {
    if (document.readyState !== 'loading') { fn(); } else { document.addEventListener('DOMContentLoaded', fn); }
  }

  ready(function () {
    // Insignia ocultada por el cliente en esta visita
    var badge = document.getElementById('jgr-badge');
    try {
      if (badge && window.sessionStorage && sessionStorage.getItem('jgrBadgeHidden') === '1') {
        badge.style.display = 'none';
      }
    } catch (e) {}

    document.addEventListener('click', function (e) {
      var t = e.target;
      var open = t.closest ? t.closest('[data-jgr-open]') : null;
      if (open) {
        var modal = document.getElementById(open.getAttribute('data-jgr-open'));
        if (modal) {
          e.preventDefault();
          modal.hidden = false;
          document.body.classList.add('jgr-noscroll');
          clampTexts(modal);
          var x = modal.querySelector('.jgr-modal__x');
          if (x) { x.focus(); }
        }
        return;
      }
      if (t.closest && t.closest('[data-jgr-close]')) {
        closeModals();
        return;
      }
      if (t.closest && t.closest('[data-jgr-close-badge]')) {
        if (badge) { badge.style.display = 'none'; }
        try { sessionStorage.setItem('jgrBadgeHidden', '1'); } catch (err) {}
        return;
      }
      var more = t.closest ? t.closest('[data-jgr-more]') : null;
      if (more) {
        var text = more.previousElementSibling;
        if (text) { text.classList.remove('is-clamped'); }
        more.hidden = true;
        return;
      }
      var nav = t.closest ? t.closest('[data-jgr-prev],[data-jgr-next]') : null;
      if (nav) {
        var track = nav.parentNode.querySelector('[data-jgr-track]');
        if (track) {
          var dir = nav.hasAttribute('data-jgr-prev') ? -1 : 1;
          track.scrollBy({ left: dir * Math.max(track.clientWidth * 0.8, 200), behavior: 'smooth' });
        }
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { closeModals(); }
    });

    function closeModals() {
      var list = document.querySelectorAll('.jgr-modal');
      for (var i = 0; i < list.length; i++) { list[i].hidden = true; }
      document.body.classList.remove('jgr-noscroll');
    }

    // Textos largos: se recortan con "Leer más"
    function clampTexts(root) {
      var texts = root.querySelectorAll('[data-jgr-text]:not(.jgr-done)');
      for (var i = 0; i < texts.length; i++) {
        var el = texts[i];
        el.classList.add('jgr-done', 'is-clamped');
        if (el.scrollHeight > el.clientHeight + 4) {
          var btn = el.nextElementSibling;
          if (btn && btn.hasAttribute('data-jgr-more')) { btn.hidden = false; }
        } else {
          el.classList.remove('is-clamped');
        }
      }
    }

    // Flechas del bloque: se ocultan en los extremos
    var tracks = document.querySelectorAll('[data-jgr-track]');
    for (var i = 0; i < tracks.length; i++) {
      (function (track) {
        var prev = track.parentNode.querySelector('[data-jgr-prev]');
        var next = track.parentNode.querySelector('[data-jgr-next]');
        function upd() {
          if (prev) { prev.disabled = track.scrollLeft <= 2; }
          if (next) { next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2; }
        }
        track.addEventListener('scroll', upd, { passive: true });
        window.addEventListener('resize', upd);
        upd();
        clampTexts(track);
      })(tracks[i]);
    }
  });
})();
