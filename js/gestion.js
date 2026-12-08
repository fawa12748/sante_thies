/* Page Gestion des structures : filtres, compteur et fenêtres */
(function () {
    'use strict';

    var lignes = Array.prototype.slice.call(document.querySelectorAll('#corps tr[data-recherche]'));
    var champs = {
        rech: document.getElementById('rech'),
        type: document.getElementById('f-type'),
        quartier: document.getElementById('f-quartier'),
        statut: document.getElementById('f-statut')
    };
    var compteur = document.getElementById('compteur');
    var vide = document.getElementById('vide');

    function filtrer() {
        var mot = champs.rech.value.trim().toLowerCase();
        var n = 0;
        lignes.forEach(function (tr) {
            var ok = (!mot || tr.dataset.recherche.indexOf(mot) !== -1)
                  && (!champs.type.value || tr.dataset.type === champs.type.value)
                  && (!champs.quartier.value || tr.dataset.quartier === champs.quartier.value)
                  && (!champs.statut.value || tr.dataset.statut === champs.statut.value);
            tr.hidden = !ok;
            if (ok) { n++; }
        });
        compteur.textContent = n + ' / ' + lignes.length + ' structure(s)';
        vide.hidden = n !== 0;
    }

    champs.rech.addEventListener('input', filtrer);
    [champs.type, champs.quartier, champs.statut].forEach(function (c) { c.addEventListener('change', filtrer); });
    document.getElementById('reset').addEventListener('click', function () {
        champs.rech.value = ''; champs.type.value = ''; champs.quartier.value = ''; champs.statut.value = '';
        filtrer();
    });
    filtrer();

    /* ----- Fenêtres (modales) ----- */
    function ouvrir(id) {
        var m = document.getElementById(id);
        if (!m) { return; }
        m.hidden = false;
        var premier = m.querySelector('input[type="text"], .js-fermer');
        if (premier) { premier.focus(); }
    }
    function fermerTout() {
        document.querySelectorAll('.modal').forEach(function (m) { m.hidden = true; });
    }

    document.querySelectorAll('.js-modifier').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('m-id').value = b.dataset.id;
            document.getElementById('m-nom').value = b.dataset.nom;
            document.getElementById('m-type').value = b.dataset.type;
            ouvrir('modal-modifier');
        });
    });
    document.querySelectorAll('.js-supprimer').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('s-id').value = b.dataset.id;
            document.getElementById('s-nom').textContent = b.dataset.nom;
            ouvrir('modal-supprimer');
        });
    });
    document.querySelectorAll('.js-fermer').forEach(function (b) { b.addEventListener('click', fermerTout); });
    document.querySelectorAll('.modal').forEach(function (m) {
        m.addEventListener('click', function (e) { if (e.target === m) { fermerTout(); } });
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { fermerTout(); } });
})();