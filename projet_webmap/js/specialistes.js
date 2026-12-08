/*
 * Recherche par spécialité médicale + horaires d'ouverture (carte interactive).
 * À charger dans index.html APRÈS le script principal, juste avant </body> :
 *     <script src="js/specialites.js"></script>
 * Dépend de : php/api_horaires.php (+ horaires.sql) et des variables de la carte
 * (map, analyse, routeLayer, styleStructureAnalyse, popupAnalyse, boutonSignaler, esc, jQuery).
 */
(function () {
    'use strict';
    var tab = document.getElementById('tab-filtres');
    if (!tab || typeof map === 'undefined' || typeof $ === 'undefined') { return; }

    /* ---------- Style et icône ---------- */
    var css = document.createElement('style');
    css.textContent =
        '.chips-spec{display:flex;flex-wrap:wrap;gap:6px}' +
        '.chip-spec{border:1.5px solid var(--border);background:var(--white);color:var(--ink);border-radius:20px;padding:6px 12px;font:600 .76rem var(--corps);cursor:pointer;transition:.2s}' +
        '.chip-spec small{color:var(--muted);font-weight:600;margin-left:4px}' +
        '.chip-spec:hover{border-color:var(--teal);color:#047857}' +
        '.chip-spec.actif{background:var(--navy);border-color:var(--navy);color:#fff}.chip-spec.actif small{color:#a7c4cf}' +
        '.badge-ouv{display:inline-block;padding:2px 9px;border-radius:20px;font-size:.72rem;font-weight:800}' +
        '.badge-ouv.ok{background:#d1fae5;color:#065f46}.badge-ouv.ko{background:#fdecea;color:#b42318}.badge-ouv.nd{background:#e2e8f0;color:#475569}' +
        '.btn-hor{margin-top:6px;padding:6px 10px;cursor:pointer;background:#f0fdf9;color:#047857;border:1px solid #a7f3d0;border-radius:8px;font-size:.78rem;width:100%;font-weight:700;font-family:var(--corps);transition:.2s}' +
        '.btn-hor:hover{background:#d1fae5}' +
        '.hor-tab{width:100%;border-collapse:collapse;margin-top:6px;font-size:.78rem}' +
        '.hor-tab td{padding:3px 4px;border-bottom:1px solid #e2e8f0}.hor-tab td:last-child{text-align:right;font-weight:600}' +
        '.hor-tab tr.auj td{background:#f0fdf9;color:#065f46;font-weight:800}.hor-tab .ferme{color:#b42318}' +
        '.hor-serv{margin-top:8px;font-size:.78rem;line-height:1.6}' +
        '.hor-serv span{display:inline-block;margin:0 4px 4px 0;padding:1px 8px;border-radius:12px;background:#e0f2fe;color:#075985;font-weight:700}' +
        '.hor-serv span.off{background:#f1f5f9;color:#94a3b8;text-decoration:line-through}';
    document.head.appendChild(css);

    if (!document.getElementById('ic-clock')) {
        var sprite = document.createElement('div');
        sprite.innerHTML = '<svg width="0" height="0" style="position:absolute" aria-hidden="true"><symbol id="ic-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol></svg>';
        document.body.appendChild(sprite.firstChild);
    }
    var ico = function (id) { return '<svg class="svgi" aria-hidden="true"><use href="#ic-' + id + '"/></svg>'; };

    /* ---------- Carte dans le panneau « Filtres » ---------- */
    var card = document.createElement('div');
    card.className = 'card';
    card.innerHTML =
        '<div class="card-head"><div class="card-title"><span class="ico">' + ico('stethoscope') + '</span>Spécialité médicale</div>' +
        '<button type="button" class="btn-icone" id="sp-effacer">' + ico('trash-can') + ' Effacer</button></div>' +
        '<div class="chips-spec" id="sp-chips"></div>' +
        '<div class="champ" style="margin-top:10px;"><label for="sp-select">Toutes les spécialités</label>' +
        '<select id="sp-select"><option value="">Choisir une spécialité…</option></select></div>' +
        '<label style="font-size:.8rem;display:flex;gap:8px;align-items:center;margin-bottom:10px;">' +
        '<input type="checkbox" id="sp-ouvert" style="width:auto;"> Ouvert maintenant uniquement</label>' +
        '<div class="btn-grid">' +
        '<button type="button" class="btn btn-primary btn-sm" id="sp-chercher">' + ico('magnifying-glass') + ' Rechercher</button>' +
        '<button type="button" class="btn btn-outline btn-sm" id="sp-maintenant">' + ico('clock') + ' Ouvert maintenant</button></div>' +
        '<div id="sp-resultats" class="boite-resultat" style="margin-top:12px;">Aucune recherche.</div>';
    // La carte « Spécialité médicale » n'est volontairement pas ajoutée au panneau (seuls les popups utilisent ce script).

    /* ---------- Outils ---------- */
    function badgeStatut(p) {
        var cls = p.ouvert_maintenant ? 'ok' : (p.statut_texte === 'Horaires non renseignés' ? 'nd' : 'ko');
        return '<span class="badge-ouv ' + cls + '">' + esc(p.statut_texte) + '</span>';
    }
    function erreurApi(xhr) { return (xhr.responseJSON && xhr.responseJSON.erreur) || 'Erreur serveur'; }

    /* ---------- Spécialités ---------- */
    $.getJSON('php/api_horaires.php', { action: 'specialites' }, function (rows) {
        var chips = $('#sp-chips').empty();
        rows.forEach(function (r) { $('#sp-select').append($('<option>').val(r.nom).text(r.nom + ' (' + r.nb + ')')); });
        rows.filter(function (r) { return parseInt(r.nb, 10) > 0; }).slice(0, 8).forEach(function (r) {
            $('<button type="button" class="chip-spec">').attr('data-nom', r.nom)
                .append(document.createTextNode(r.nom)).append($('<small>').text(r.nb))
                .on('click', function () { $('#sp-select').val(r.nom); chercher(false); })
                .appendTo(chips);
        });
    }).fail(function (xhr) { $('#sp-chips').text(erreurApi(xhr)); });

    function chercher(forcerOuvert) {
        var s = $('#sp-select').val();
        var ouvert = forcerOuvert === true || $('#sp-ouvert').is(':checked');
        $('.chip-spec').each(function () { $(this).toggleClass('actif', $(this).attr('data-nom') === s); });
        if (!s && !ouvert) { $('#sp-resultats').text('Choisissez une spécialité ou cochez « Ouvert maintenant ».'); return; }
        $('#sp-resultats').text('Recherche...');
        $.getJSON('php/api_horaires.php', { action: 'rechercher', service: s, ouvert: ouvert ? 1 : 0 }, function (r) {
            var titre = r.features.length + ' structure(s)' + (s ? ' : ' + s : '') + (ouvert ? ' · ouvert(es) maintenant' : '');
            analyse.clearLayers();
            routeLayer.clearLayers();
            L.geoJSON(r, { pointToLayer: styleStructureAnalyse }).addTo(analyse).bindPopup(popupAnalyse);
            var html = '<div style="font-weight:800;margin-bottom:8px;">' + esc(titre) + '</div>';
            r.features.forEach(function (f) {
                var p = f.properties;
                html += '<div style="padding:5px 0;border-bottom:1px solid var(--border);"><b>' + esc(p.nom) + '</b> ' +
                        '<span style="color:var(--muted);font-size:.8rem;">(' + esc(p.type) + ', ' + esc(p.quartier) + ')</span><br>' +
                        badgeStatut(p) + (p.horaire_jour ? ' <span style="font-size:.78rem;">Aujourd\'hui : ' + esc(p.horaire_jour) + '</span>' : '') + '</div>';
            });
            if (!r.features.length) { html += 'Aucune structure ne correspond.'; }
            $('#sp-resultats').html(html);
            if (r.features.length) { map.fitBounds(analyse.getBounds(), { padding: [30, 30], maxZoom: 16 }); }
        }).fail(function (xhr) { $('#sp-resultats').text(erreurApi(xhr)); });
    }

    $('#sp-chercher').on('click', function () { chercher(false); });
    $('#sp-maintenant').on('click', function () { $('#sp-select').val(''); $('#sp-ouvert').prop('checked', true); chercher(true); });
    $('#sp-select').on('change', function () { if (this.value) { chercher(false); } });
    $('#sp-effacer').on('click', function () {
        analyse.clearLayers();
        $('#sp-select').val(''); $('#sp-ouvert').prop('checked', false); $('.chip-spec').removeClass('actif');
        $('#sp-resultats').text('Aucune recherche.');
    });

    /* ---------- Horaires dans les popups de la carte ---------- */
    function boutonHoraires(p) {
        return '<button class="btn-hor" onclick="voirHoraires(' + parseInt(p.id, 10) + ', this)">' + ico('clock') + ' Horaires et services</button><div class="hor-box"></div>';
    }
    window.voirHoraires = function (id, btn) {
        var box = $(btn).next('.hor-box');
        if (box.data('ouvert')) { box.empty().data('ouvert', false); return; }
        box.data('ouvert', true).text('Chargement...');
        $.getJSON('php/api_horaires.php', { action: 'horaires', id: id }, function (d) {
            var html = badgeStatut(d);
            if (d.semaine.length) {
                html += '<table class="hor-tab">';
                d.semaine.forEach(function (j) {
                    html += '<tr' + (j.jour === d.aujourdhui ? ' class="auj"' : '') + '><td>' + esc(j.libelle) + '</td><td>' +
                            (j.ouvert ? esc(j.ouverture) + ' – ' + esc(j.fermeture) : '<span class="ferme">Fermé</span>') + '</td></tr>';
                });
                html += '</table>';
            }
            if (d.services.length) {
                html += '<div class="hor-serv"><b>Services :</b><br>';
                d.services.forEach(function (s) { html += '<span' + (s.disponible ? '' : ' class="off"') + '>' + esc(s.nom) + '</span>'; });
                html += '</div>';
            }
            box.html(html);
            setTimeout(function () { if (map._popup) { map._popup.update(); } }, 0);
        }).fail(function (xhr) { box.text(erreurApi(xhr)); });
    };

    // Ajoute le bouton « Horaires » à tous les popups qui proposent « Signaler un problème »
    if (typeof window.boutonSignaler === 'function') {
        var signalerOrigine = window.boutonSignaler;
        window.boutonSignaler = function (p) { return boutonHoraires(p) + signalerOrigine(p); };
    }
    // Affiche l'état d'ouverture dans les popups des résultats de recherche
    if (typeof window.popupAnalyse === 'function') {
        var popupOrigine = window.popupAnalyse;
        window.popupAnalyse = function (layer) {
            var html = popupOrigine(layer), p = layer.feature.properties;
            return p.statut_texte ? html.replace('<br>Commune : ', '<br>' + badgeStatut(p) + '<br>Commune : ') : html;
        };
    }
})();