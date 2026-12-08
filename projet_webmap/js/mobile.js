/* Enveloppe les <table> dans un conteneur à défilement horizontal,
   sauf si elles sont déjà dans un .table-wrap / .table-wrapper / .table-scroll.
   Fonctionne aussi pour les tableaux créés après coup par JavaScript. */
(function () {
  var DEJA = '.table-wrap, .table-wrapper, .table-scroll, .no-scroll-wrap';

  function envelopper(t) {
    if (t.closest(DEJA) || t.dataset.mobWrap) return;
    t.dataset.mobWrap = '1';
    var w = document.createElement('div');
    w.className = 'table-scroll';
    t.parentNode.insertBefore(w, t);
    w.appendChild(t);
  }
  function balayer(racine) {
    (racine || document).querySelectorAll('table').forEach(envelopper);
  }

  function demarrer() {
    balayer();
    if (!('MutationObserver' in window)) return;
    var attente = false;
    new MutationObserver(function () {
      if (attente) return;
      attente = true;
      setTimeout(function () { attente = false; balayer(); }, 150);
    }).observe(document.body, { childList: true, subtree: true });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', demarrer);
  else demarrer();
})();
