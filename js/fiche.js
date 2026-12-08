/* Fiche territoriale d'un quartier : s'affiche dans le popup au clic sur un quartier.
   Utilisation : layer.bindPopup(function () { return ficheTerritoriale(feature.properties, layer); }, { minWidth: 300, maxWidth: 340 });
   Données : php/api_analyses.php?action=fiche&id=... (ST_Within + COUNT + GROUP BY) */
(function () {
    var COULEURS = { hopital: '#ef4444', centre: '#3b82f6', poste: '#22c55e', clinique: '#a855f7', pharmacie: '#f97316' };
    var LIBELLES = { hopital: 'Hôpitaux', centre: 'Centres de santé', poste: 'Postes de santé', clinique: 'Cliniques', pharmacie: 'Pharmacies' };

    function famille(type) {
        var t = String(type || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        if (t.indexOf('hopital') > -1) return 'hopital';
        if (t.indexOf('clinique') > -1) return 'clinique';
        if (t.indexOf('centre') > -1) return 'centre';
        if (t.indexOf('poste') > -1) return 'poste';
        if (t.indexOf('pharmacie') > -1) return 'pharmacie';
        return '';
    }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function fmtDist(m) { return m >= 1000 ? (m / 1000).toFixed(1).replace('.', ',') + ' km' : Math.round(m) + ' m'; }

    if (!document.getElementById('fiche-css')) {
        var st = document.createElement('style'); st.id = 'fiche-css';
        st.textContent = [
            '.fiche { font-family: Inter, system-ui, sans-serif; width: 290px; color: #111827; }',
            '.fiche.f-large { width: 100%; }',
            '.fiche .f-kicker { font-size: .68rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #047857; }',
            '.fiche h3 { margin: 2px 0 2px; font-size: 1.15rem; font-weight: 700; letter-spacing: -.2px; }',
            '.fiche .f-sous { color: #5b6675; font-size: .8rem; margin-bottom: 12px; }',
            '.fiche .f-grille { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px; }',
            '.fiche .f-stat { background: #f4f6f8; border-radius: 10px; padding: 9px 11px; }',
            '.fiche .f-stat b { display: block; font-size: 1.5rem; line-height: 1.1; font-weight: 700; letter-spacing: -.5px; }',
            '.fiche .f-stat span { font-size: .74rem; color: #5b6675; line-height: 1.25; display: block; margin-top: 2px; }',
            '.fiche .f-titre { font-size: .76rem; font-weight: 700; color: #5b6675; text-transform: uppercase; letter-spacing: .06em; margin: 0 0 6px; }',
            '.fiche .f-ligne { display: grid; grid-template-columns: 10px 1fr auto; gap: 8px; align-items: center; padding: 4px 0; font-size: .86rem; }',
            '.fiche .f-ligne i { width: 10px; height: 10px; border-radius: 50%; display: block; }',
            '.fiche .f-ligne b { font-variant-numeric: tabular-nums; }',
            '.fiche .f-barre { grid-column: 2 / 4; height: 4px; border-radius: 4px; background: #e5e9ee; margin-top: -2px; overflow: hidden; }',
            '.fiche .f-barre u { display: block; height: 100%; border-radius: 4px; }',
            '.fiche .f-alerte { background: #fef3f2; color: #b42318; border-radius: 10px; padding: 9px 11px; font-size: .82rem; line-height: 1.4; }',
            '.fiche .f-extra { background: #ecfdf3; color: #067647; border-radius: 10px; padding: 8px 11px; font-size: .8rem; margin-bottom: 12px; }',
            '.fiche .f-attente { color: #5b6675; padding: 18px 0; text-align: center; font-size: .85rem; }'
        ].join('\n');
        document.head.appendChild(st);
    }

    window.ficheTerritoriale = function (props, layer, extraHtml, opts) {
        var el = document.createElement('div');
        el.className = 'fiche' + (opts && opts.large ? ' f-large' : '');
        el.innerHTML = '<div class="f-kicker">Fiche territoriale</div><h3>' + esc(props.quartier) + '</h3><div class="f-sous">' + esc(props.commune || '') + '</div><div class="f-attente">Chargement…</div>';
        function maj() { if (layer && layer.getPopup && layer.getPopup()) { layer.getPopup().update(); } }

        fetch('php/api_analyses.php?action=fiche&id=' + encodeURIComponent(props.id))
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
            .then(function (d) {
                var sous = [d.commune, d.milieu, d.surface_km2 != null ? String(d.surface_km2).replace('.', ',') + ' km²' : ''].filter(Boolean).map(esc).join(' · ');
                var h = '<div class="f-kicker">Fiche territoriale</div><h3>' + esc(d.quartier) + '</h3><div class="f-sous">' + sous + '</div>';
                if (extraHtml) { h += '<div class="f-extra">' + extraHtml + '</div>'; }
                h += '<div class="f-grille">' +
                    '<div class="f-stat"><b>' + d.total + '</b><span>Structures sanitaires</span></div>' +
                    '<div class="f-stat"><b>' + d.nb_types + '</b><span>Types de structures</span></div>' +
                    '<div class="f-stat"><b>' + d.postes_centres + '</b><span>Postes de santé et centres</span></div>' +
                    '<div class="f-stat"><b>' + d.cliniques_hopitaux + '</b><span>Cliniques et hôpitaux</span></div></div>';
                if (d.total > 0) {
                    var max = Math.max.apply(null, d.repartition.map(function (r) { return r.nb; }));
                    h += '<div class="f-titre">Répartition des équipements</div>';
                    d.repartition.forEach(function (r) {
                        var f = famille(r.type), c = COULEURS[f] || '#64748b', lib = LIBELLES[f] || r.type;
                        h += '<div class="f-ligne"><i style="background:' + c + '"></i><span>' + esc(lib) + '</span><b>' + r.nb + '</b>' +
                             '<div class="f-barre"><u style="width:' + Math.round(r.nb * 100 / max) + '%;background:' + c + '"></u></div></div>';
                    });
                } else {
                    h += '<div class="f-alerte"><b>Quartier sans structure sanitaire.</b>' +
                         (d.plus_proche ? '<br>La plus proche : ' + esc(d.plus_proche.nom) + ' (' + esc(d.plus_proche.type) + '), à ' + fmtDist(d.plus_proche.distance_m) + '.' : '') + '</div>';
                }
                el.innerHTML = h; maj();
            })
            .catch(function () { el.querySelector('.f-attente').textContent = 'Impossible de charger la fiche de ce quartier.'; maj(); });
        return el;
    };
})();


/* ================================================================
   Intégration dans la page « Analyse spatiale » d'accueil.html
   (ajoute l'entrée « Fiche territoriale » au menu des analyses).
   Ce fichier doit être chargé APRÈS le script principal de la page.
   ================================================================ */
(function integrerAnalyse() {
    try { if (typeof ANALYSES === 'undefined' || typeof choisirAnalyse !== 'function' || typeof lancerAnalyse !== 'function') { return; } } catch (e) { return; }
    if (ANALYSES.fiche) { return; }

    // Entrée du menu (placée avant « Zones prioritaires »)
    var prio = ANALYSES.priorites; delete ANALYSES.priorites;
    ANALYSES.fiche = { nom: 'Fiche territoriale', fn: 'ST_Within · COUNT · GROUP BY',
        desc: "Cliquez sur un quartier (ou choisissez-le dans la liste) : sa fiche affiche le nombre de structures, les types et la répartition des équipements." };
    if (prio) { ANALYSES.priorites = prio; }

    var _choisir = choisirAnalyse, _lancer = lancerAnalyse, _poly = polygoneAn;
    var items = {};
    var styleBase = function (ft) { return { color: '#1e293b', weight: 1.2, fillColor: couleurNb(+ft.properties.nb_structures), fillOpacity: .55 }; };

    function ouvrir(id) {
        var props = items[id], cible = anCouches[id];
        if (!props || !cible) { return; }
        Object.keys(anCouches).forEach(function (k) { anCouches[k].setStyle(styleBase(anCouches[k].feature)); });
        cible.setStyle({ color: '#047857', weight: 3.5, fillOpacity: .75 }); cible.bringToFront();
        mapAn.fitBounds(cible.getBounds(), { maxZoom: 16, padding: [30, 30] });
        var sel = document.getElementById('an-quartier'); if (sel) { sel.value = props.quartier; }
        resumerAn('Fiche territoriale · ' + props.quartier, '');
        document.getElementById('an-resultats').appendChild(ficheTerritoriale(props, null, null, { large: true }));
    }

    function lancerFiche() {
        var jeton = ++anReq, etat = document.getElementById('an-etat');
        etat.textContent = 'Analyse en cours…';
        fetch('php/api_analyses.php?action=comptage', { cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (jeton !== anReq || anMode !== 'fiche') { return; }
                if (d.erreur) { throw new Error(d.erreur); }
                calqueAn.clearLayers(); anCouches = {}; items = {}; setLegendeAn('');
                L.geoJSON(d, { style: styleBase, onEachFeature: function (ft, l) {
                    items[ft.properties.id] = ft.properties; anCouches[ft.properties.id] = l;
                    l.bindTooltip(esc(ft.properties.quartier), { sticky: true });
                    l.on('click', function () { ouvrir(ft.properties.id); });
                } }).addTo(calqueAn);
                cadrer();
                setLegendeAn(swatch('#f0f0f0', '0 structure') + swatch('#bdd7e7', '1-2') + swatch('#6baed6', '3-4') + swatch('#3182bd', '5-7') + swatch('#08519c', '8 et +'));
                var sel = document.getElementById('an-quartier'), q = sel ? sel.value : '*';
                var cible = q !== '*' ? d.features.map(function (x) { return x.properties; }).find(function (p) { return p.quartier === q; }) : null;
                if (cible) { ouvrir(cible.id); }
                else { resumerAn(fmt(d.features.length) + ' quartiers · cliquez sur l\'un d\'eux',
                    '<div class="g-vide"><b>Aucun quartier sélectionné</b>Cliquez sur un quartier de la carte ou choisissez-le dans la liste : sa fiche territoriale s\'affichera ici.</div>'); }
                etat.textContent = 'Terminé';
            })
            .catch(function (e) { console.error(e); etat.textContent = 'Erreur'; resumerAn('Analyse impossible : ' + (e.message || 'serveur indisponible') + '.', ''); });
    }

    choisirAnalyse = function (mode) {
        if (mode !== 'fiche') { return _choisir(mode); }
        anMode = mode;
        document.querySelectorAll('#an-pills .pill').forEach(function (b) { b.classList.toggle('actif', b.dataset.an === mode); });
        var a = ANALYSES[mode];
        document.getElementById('an-desc').innerHTML = '<b>' + esc(a.nom) + '</b><span>' + esc(a.desc) + '</span>';
        document.getElementById('an-params').innerHTML =
            '<div class="filter-item"><label for="an-quartier">Quartier</label><select id="an-quartier"><option value="*">Choisir un quartier…</option>' + optQuartiers() + '</select></div>';
        document.getElementById('an-quartier').addEventListener('change', lancerFiche);
        calqueAn.clearLayers(); anCouches = {}; setLegendeAn(''); afficherPoint();
        lancerFiche();
    };
    lancerAnalyse = function () { return anMode === 'fiche' ? lancerFiche() : _lancer(); };

    // Sur les autres analyses, le clic sur un quartier ouvre aussi la fiche dans le popup
    polygoneAn = function (d, style, popup) {
        return L.geoJSON(d, { style: style, onEachFeature: function (ft, l) {
            l.bindPopup(function () { return ficheTerritoriale(ft.properties, l, popup(ft.properties)); }, { minWidth: 300, maxWidth: 340 });
            l.bindTooltip(esc(ft.properties.quartier), { sticky: true }); anCouches[ft.properties.id] = l;
        } }).addTo(calqueAn);
    };
})();