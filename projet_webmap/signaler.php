<?php
// Page publique « Signaler un problème » : formulaire complet envoyé à php/api_signalement.php
$page = 'signalement';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Signaler un problème - Santé Thiès</title>
    <link rel="stylesheet" href="lib/leaflet/dist/leaflet.css">
    <style>
        :root { --navy:#092f42; --teal:#079b94; --mint:#e3f6f1; --bg:#f4f8fa; --border:#e1eaee; --ink:#173746; --muted:#657b87; --red:#c0392b; --green:#10b981; }
        * { box-sizing: border-box; }
        body { font-family: system-ui, 'Segoe UI', sans-serif; background: var(--bg); color: var(--ink); margin: 0; }
        .container { max-width: 820px; margin: 30px auto 60px; padding: 0 20px; }
        h1 { font-size: 1.7rem; margin: 0 0 6px; color: var(--navy); }
        .sub { color: var(--muted); margin: 0 0 24px; }
        .carte-form { background: #fff; border: 1px solid var(--border); border-radius: 16px; padding: 26px; box-shadow: 0 8px 24px rgba(9,47,66,.07); }
        .grille { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .plein { grid-column: 1 / -1; }
        label { display: block; font-weight: 700; font-size: .9rem; margin-bottom: 6px; }
        label small { font-weight: 400; color: var(--muted); }
        input[type=text], select, textarea { width: 100%; padding: 11px 12px; border: 1px solid var(--border); border-radius: 10px; font: inherit; background: #fff; color: var(--ink); }
        input:focus, select:focus, textarea:focus { outline: 2px solid var(--teal); border-color: var(--teal); }
        textarea { min-height: 120px; resize: vertical; }
        .compteur { text-align: right; font-size: .8rem; color: var(--muted); }
        #carte { height: 280px; border-radius: 12px; border: 1px solid var(--border); }
        .urgences { display: flex; gap: 10px; flex-wrap: wrap; }
        .urgences label { font-weight: 600; border: 1px solid var(--border); border-radius: 10px; padding: 9px 14px; cursor: pointer; margin: 0; }
        .urgences input { margin-right: 6px; }
        .btn { background: var(--teal); color: #fff; border: 0; border-radius: 10px; padding: 13px 24px; font: 700 1rem inherit; cursor: pointer; }
        .btn:disabled { opacity: .6; cursor: wait; }
        .btn-sec { background: var(--mint); color: var(--navy); border: 0; border-radius: 8px; padding: 8px 12px; font-weight: 600; cursor: pointer; }
        .msg { margin-top: 16px; padding: 12px 14px; border-radius: 10px; display: none; }
        .msg.err { display: block; background: #fdecea; color: var(--red); }
        .msg.ok { display: block; background: #e6f9f1; color: #0b7a55; }
        .numero { font: 800 1.5rem monospace; letter-spacing: 1px; color: var(--navy); margin: 8px 0; }
        .piege { position: absolute; left: -9999px; height: 0; overflow: hidden; }
        .coord { font-size: .85rem; color: var(--muted); margin-top: 6px; }
        @media (max-width: 640px) { .grille { grid-template-columns: 1fr; } }
    </style>
    <script src="js/theme.js"></script>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<?php include 'includes/header_public.php'; ?>

<div class="container">
    <h1>Signaler un problème</h1>
    <p class="sub">Position erronée, structure fermée, manque de médicaments, hygiène… Décrivez le problème : vous recevrez un numéro pour suivre son traitement.</p>

    <div class="carte-form">
        <form id="formSignaler" novalidate>
            <input type="hidden" name="formulaire" value="complet">
            <div class="piege" aria-hidden="true"><label>Site <input type="text" name="site" tabindex="-1" autocomplete="off"></label></div>

            <div class="grille">
                <div>
                    <label for="motif">Type de problème *</label>
                    <select id="motif" name="motif" required>
                        <option value="">— Choisir —</option>
                        <optgroup label="Données de la carte">
                            <option value="position">Position incorrecte</option>
                            <option value="fermee">Structure fermée / déménagée</option>
                            <option value="info_incorrecte">Nom ou type incorrect</option>
                            <option value="info_manquante">Information manquante</option>
                        </optgroup>
                        <optgroup label="Qualité du service">
                            <option value="medicaments">Médicaments</option>
                            <option value="personnel">Personnel</option>
                            <option value="equipements">Équipements</option>
                            <option value="hygiene">Hygiène</option>
                            <option value="attente">Temps d'attente</option>
                            <option value="accueil">Accueil</option>
                            <option value="tarifs">Tarifs</option>
                        </optgroup>
                        <option value="autre">Autre</option>
                    </select>
                </div>
                <div>
                    <label for="structure_id">Structure concernée <small>(facultatif)</small></label>
                    <select id="structure_id" name="structure_id"><option value="">— Aucune / je ne sais pas —</option></select>
                </div>

                <div class="plein">
                    <label for="titre">Titre * <small>(5 à 150 caractères)</small></label>
                    <input type="text" id="titre" name="titre" maxlength="150" required>
                </div>
                <div class="plein">
                    <label for="message">Description * <small>(5 à 1000 caractères)</small></label>
                    <textarea id="message" name="message" maxlength="1000" required></textarea>
                    <div class="compteur"><span id="nb">0</span> / 1000</div>
                </div>

                <div class="plein">
                    <label>Niveau d'urgence</label>
                    <div class="urgences">
                        <label><input type="radio" name="urgence" value="faible"> Faible</label>
                        <label><input type="radio" name="urgence" value="moyen" checked> Moyen</label>
                        <label><input type="radio" name="urgence" value="eleve"> Élevé</label>
                    </div>
                </div>

                <div>
                    <label for="commune">Commune</label>
                    <input type="text" id="commune" name="commune" maxlength="100" list="listeCommunes">
                    <datalist id="listeCommunes"></datalist>
                </div>
                <div>
                    <label for="quartier">Quartier</label>
                    <input type="text" id="quartier" name="quartier" maxlength="100">
                </div>

                <div class="plein">
                    <label>Point sur la carte <small>(facultatif : cliquez pour placer un repère ; la structure choisie s'affiche en rouge)</small></label>
                    <div id="carte"></div>
                    <input type="hidden" id="latitude" name="latitude">
                    <input type="hidden" id="longitude" name="longitude">
                    <div class="coord">
                        <span id="coordTexte">Aucun point choisi.</span>
                        <button type="button" class="btn-sec" id="btnEffacer">Effacer</button>
                    </div>
                </div>

                <div class="plein">
                    <label for="pieces">Pièces jointes <small>(3 maximum, 5 Mo chacune : JPG, PNG ou PDF)</small></label>
                    <input type="file" id="pieces" name="pieces[]" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" multiple>
                </div>

                <div class="plein">
                    <label for="contact">Contact <small>(e-mail ou téléphone, facultatif : permet de retrouver votre suivi)</small></label>
                    <input type="text" id="contact" name="contact" maxlength="150">
                </div>

                <div class="plein">
                    <label style="font-weight:500"><input type="checkbox" id="certifie" name="certifie" value="1"> Je certifie que les informations fournies sont exactes. *</label>
                </div>
            </div>

            <div style="margin-top:20px"><button type="submit" class="btn" id="btnEnvoyer">Envoyer le signalement</button></div>
            <div class="msg" id="msg" role="alert"></div>
        </form>
    </div>
</div>

<script src="lib/leaflet/dist/leaflet.js"></script>
<script>
(function () {
    var form = document.getElementById('formSignaler');
    var msg = document.getElementById('msg');
    var btn = document.getElementById('btnEnvoyer');

    function afficher(type, html) { msg.className = 'msg ' + type; msg.innerHTML = html; msg.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
    function echapper(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

    document.getElementById('message').addEventListener('input', function () { document.getElementById('nb').textContent = this.value.length; });

    var structures = {};   // id -> propriétés + coordonnées [lat, lng]

    /* ----- Liste des structures (GeoJSON de api_structures.php) ----- */
    fetch('php/api_structures.php').then(function (r) { return r.json(); }).then(function (g) {
        var sel = document.getElementById('structure_id');
        var items = (g.features || []).map(function (f) {
            var c = f.geometry && f.geometry.coordinates;
            if (c && Array.isArray(c[0])) { c = Array.isArray(c[0][0]) ? c[0][0] : c[0]; }   // MultiPoint
            f.properties._ll = (c && c.length >= 2) ? [c[1], c[0]] : null;                  // GeoJSON = [lng, lat]
            structures[f.properties.id] = f.properties;
            return f.properties;
        }).sort(function (a, b) { return (a.nom || '').localeCompare(b.nom || '', 'fr'); });
        items.forEach(function (p) {
            var o = document.createElement('option');
            o.value = p.id;
            o.textContent = (p.nom || 'Sans nom') + (p.commune ? ' — ' + p.commune : '');
            sel.appendChild(o);
        });
        var pre = new URLSearchParams(location.search).get('structure');
        if (pre) { sel.value = pre; afficherStructure(); }
    }).catch(function () {});

    /* ----- Communes (suggestions) ----- */
    fetch('php/api_quartiers.php').then(function (r) { return r.json(); }).then(function (g) {
        var vues = {}, dl = document.getElementById('listeCommunes');
        (g.features || []).forEach(function (f) {
            var c = f.properties && f.properties.commune;
            if (c && !vues[c]) { vues[c] = 1; var o = document.createElement('option'); o.value = c; dl.appendChild(o); }
        });
    }).catch(function () {});

    /* ----- Carte : un clic place le repère ----- */
    var carte = L.map('carte').setView([14.79, -16.93], 12);   // Thiès
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(carte);
    L.Icon.Default.imagePath = 'lib/leaflet/dist/images/';
    var repere = null;
    function poser(lat, lng) {
        if (repere) { repere.setLatLng([lat, lng]); } else { repere = L.marker([lat, lng]).addTo(carte); }
        document.getElementById('latitude').value = lat.toFixed(6);
        document.getElementById('longitude').value = lng.toFixed(6);
        document.getElementById('coordTexte').textContent = 'Point choisi : ' + lat.toFixed(5) + ', ' + lng.toFixed(5);
    }
    carte.on('click', function (e) { poser(e.latlng.lat, e.latlng.lng); });
    document.getElementById('btnEffacer').addEventListener('click', function () {
        if (repere) { carte.removeLayer(repere); repere = null; }
        document.getElementById('latitude').value = ''; document.getElementById('longitude').value = '';
        document.getElementById('coordTexte').textContent = 'Aucun point choisi.';
    });

    /* ----- Structure choisie : on la montre tout de suite sur la carte ----- */
    var reperStructure = null;
    var iconeStructure = L.divIcon({
        className: '',
        html: '<div style="width:22px;height:22px;border-radius:50%;background:#c0392b;border:3px solid #fff;box-shadow:0 0 0 2px #c0392b,0 2px 8px rgba(0,0,0,.4)"></div>',
        iconSize: [22, 22], iconAnchor: [11, 11]
    });
    function afficherStructure() {
        var id = document.getElementById('structure_id').value;
        if (reperStructure) { carte.removeLayer(reperStructure); reperStructure = null; }
        var s = id ? structures[id] : null;
        if (!s) { return; }

        // Pré-remplit commune et quartier s'ils sont vides
        var com = document.getElementById('commune'), qua = document.getElementById('quartier');
        if (!com.value.trim() && s.commune)  { com.value = s.commune; }
        if (!qua.value.trim() && s.quartier) { qua.value = s.quartier; }

        if (s._ll) {
            reperStructure = L.marker(s._ll, { icon: iconeStructure }).addTo(carte)
                .bindPopup('<strong>' + echapper(s.nom || 'Structure') + '</strong>' +
                           (s.type ? '<br>' + echapper(s.type) : '') +
                           (s.quartier ? '<br>' + echapper(s.quartier) : ''))
                .openPopup();
            carte.flyTo(s._ll, 17, { duration: 0.8 });
            document.getElementById('carte').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }
    document.getElementById('structure_id').addEventListener('change', afficherStructure);

    /* ----- Vérifications côté navigateur sur les fichiers ----- */
    document.getElementById('pieces').addEventListener('change', function () {
        var fichiers = Array.prototype.slice.call(this.files), probleme = '';
        if (fichiers.length > 3) { probleme = '3 fichiers au maximum.'; }
        fichiers.forEach(function (f) { if (f.size > 5 * 1024 * 1024) { probleme = '« ' + f.name + ' » dépasse 5 Mo.'; } });
        if (probleme) { this.value = ''; afficher('err', echapper(probleme)); } else { msg.className = 'msg'; }
    });

    /* ----- Envoi ----- */
    form.addEventListener('submit', async function (ev) {
        ev.preventDefault();
        msg.className = 'msg';
        if (!form.motif.value) { return afficher('err', 'Veuillez choisir un type de problème.'); }
        if (form.titre.value.trim().length < 5) { return afficher('err', 'Le titre doit contenir au moins 5 caractères.'); }
        if (form.message.value.trim().length < 5) { return afficher('err', 'La description doit contenir au moins 5 caractères.'); }
        if (!form.structure_id.value && !form.commune.value.trim() && !form.latitude.value) {
            return afficher('err', 'Indiquez au moins une commune, une structure ou un point sur la carte.');
        }
        if (!form.certifie.checked) { return afficher('err', 'Vous devez certifier l\'exactitude des informations.'); }

        btn.disabled = true; btn.textContent = 'Envoi…';
        try {
            var r = await fetch('php/api_signalement.php', { method: 'POST', body: new FormData(form) });
            var d;
            try { d = await r.json(); } catch (_) { throw new Error('Réponse invalide du serveur (code ' + r.status + ').'); }
            if (!r.ok) { throw new Error(d.erreur || 'Erreur inconnue'); }

            var suivi = 'suivi.php?q=' + encodeURIComponent(d.numero || '');
            afficher('ok', 'Merci ! Votre signalement a bien été envoyé.' +
                (d.numero ? '<div class="numero">' + echapper(d.numero) + '</div>Notez ce numéro : il permet de suivre le traitement. ' +
                '<a href="' + suivi + '">Suivre mon signalement</a>' : ''));
            form.reset(); document.getElementById('btnEffacer').click(); afficherStructure(); document.getElementById('nb').textContent = '0';
        } catch (e) {
            afficher('err', echapper(e.message));
        } finally {
            btn.disabled = false; btn.textContent = 'Envoyer le signalement';
        }
    });
})();
</script>
</body>
</html>