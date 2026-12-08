<?php
require 'php/auth.php';

// ============================================================
// 1. VÉRIFICATION DE L'ACCÈS (Seul l'admin peut ajouter)
// ============================================================
if (!estAdmin()) {
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Accès restreint - Santé Thiès</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            :root {
                --navy: #061d28;
                --teal: #059669;
                --ink: #0f172a;
                --muted: #475569;
                --bg: #f1f5f9;
                --white: #ffffff;
                --border: #cbd5e1;
                --shadow-lg: 0 24px 50px rgba(15,23,42,.18);
                --titre: 'Outfit', sans-serif;
                --corps: 'Inter', sans-serif;
            }

            * { box-sizing: border-box; }
            body {
                font-family: var(--corps);
                background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
                display: flex; align-items: center; justify-content: center;
                min-height: 100vh; margin: 0; padding: 20px;
            }

            .card {
                background: var(--white);
                padding: 45px 40px;
                border-radius: 24px;
                box-shadow: var(--shadow-lg);
                text-align: center;
                max-width: 440px; width: 100%;
                border: 1px solid rgba(255,255,255,0.5);
                position: relative;
                overflow: hidden;
            }

            /* Liseré décoratif en haut */
            .card::before {
                content: "";
                position: absolute; top: 0; left: 0; width: 100%; height: 6px;
                background: linear-gradient(90deg, var(--teal), #0d9488);
            }

            .icon-box {
                width: 80px; height: 80px;
                background: #fffbeb; color: #d97706;
                border-radius: 50%;
                display: flex; align-items: center; justify-content: center;
                font-size: 2.2rem;
                margin: 0 auto 25px;
                box-shadow: 0 8px 16px rgba(217,119,6,0.15);
            }

            h1 {
                font-family: var(--titre);
                color: var(--ink);
                margin: 0 0 12px;
                font-size: 1.6rem;
                letter-spacing: -0.5px;
            }

            p {
                color: var(--muted);
                margin: 0 0 30px;
                line-height: 1.6;
                font-size: 0.95rem;
            }

            .btn {
                display: flex; align-items: center; justify-content: center; gap: 10px;
                width: 100%; padding: 15px;
                border-radius: 14px;
                text-decoration: none;
                font-weight: 700; font-size: 0.95rem;
                font-family: var(--corps);
                box-sizing: border-box;
                transition: all 0.25s ease;
                cursor: pointer;
            }

            .btn-primary {
                background: linear-gradient(90deg, #059669, #0d9488);
                color: white;
                box-shadow: 0 8px 20px rgba(5,150,105,0.25);
                border: none;
                margin-bottom: 15px;
            }
            .btn-primary:hover {
                transform: translateY(-2px);
                box-shadow: 0 12px 25px rgba(5,150,105,0.35);
            }

            .btn-outline {
                background: transparent;
                color: var(--navy);
                border: 1.5px solid var(--border);
            }
            .btn-outline:hover {
                background: #f8fafc;
                border-color: var(--navy);
            }
        </style>
    <meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
    <body>
        <div class="card">
            <div class="icon-box">
                <i class="fa-solid fa-lock"></i>
            </div>
            <h1>Accès restreint</h1>
            <p>Seul l'administrateur de la plateforme est autorisé à ajouter de nouvelles structures sanitaires au Géoportail.</p>

            <a href="login.php" class="btn btn-primary">
                <i class="fa-solid fa-right-to-bracket"></i> Se connecter en tant qu'Admin
            </a>
            <a href="index.html" class="btn btn-outline">
                <i class="fa-solid fa-arrow-left"></i> Retour à la carte
            </a>
        </div>
    </body>
    </html>
    <?php
    exit; // On arrête l'exécution ici.
}

// Jeton CSRF (vérifié par php/api_ajout.php)
$csrf = csrfToken();
// Libère le verrou de session : les requêtes de la page ne s'attendent pas les unes les autres
session_write_close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajouter une structure - Santé Thiès</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="lib/leaflet/dist/leaflet.css">
    <script src="lib/leaflet/dist/leaflet.js"></script>
    <style>
        :root {
            --navy: #092f42;
            --blue: #105b73;
            --teal: #079b94;
            --mint: #e3f6f1;
            --gold: #f5c76c;
            --ink: #173746;
            --muted: #657b87;
            --bg: #f4f8fa;
            --white: #fff;
            --border: #e1eaee;
            --red: #c0392b;
            --shadow-sm: 0 4px 14px rgba(9,47,66,.06);
            --shadow-md: 0 12px 32px rgba(9,47,66,.10);
            --shadow-lg: 0 24px 50px rgba(9,47,66,.16);

            /* alias rétro-compatibles */
            --primaire: var(--navy);
            --primaire-fonce: var(--blue);
            --primaire-clair: var(--mint);
            --texte: var(--ink);
            --gris: var(--muted);
            --bord: var(--border);
            --fond: var(--bg);
            --ok: #05665f;
            --ok-fond: var(--mint);
            --ok-bord: #a9e5dc;
            --err: var(--red);
            --err-fond: #fdecea;
            --err-bord: #f1a9a9;
        }
        * { box-sizing: border-box; }
        body { font-family: 'DM Sans', system-ui, sans-serif; margin: 0; background: var(--fond); color: var(--texte); line-height: 1.5; }

        /* ===== EN-TÊTE ===== */
        header { background: var(--navy); color: #fff; padding: 14px 26px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; box-shadow: var(--shadow-sm); }
        .titre { display: flex; align-items: center; gap: 12px; }
        .titre .logo { width: 42px; height: 42px; border-radius: 13px; background: linear-gradient(135deg, var(--teal), var(--blue)); display: flex; align-items: center; justify-content: center; font-size: 1.3rem; box-shadow: 0 8px 16px rgba(7,155,148,.25); }
        .titre strong { display: block; font-size: 1.05rem; font-family: 'Manrope', sans-serif; font-weight: 800; }
        .titre small { opacity: .85; font-size: .8rem; color: #a9c6cf; }
        nav { display: flex; gap: 8px; flex-wrap: wrap; }
        nav a { color: #fff; text-decoration: none; font-size: .85rem; padding: 7px 14px; border-radius: 20px; background: rgba(255,255,255,.10); transition: .2s; font-weight: 600; }
        nav a:hover { background: var(--teal); }

        /* ===== MISE EN PAGE ===== */
        main { max-width: 1250px; margin: 22px auto; padding: 0 18px; display: grid; grid-template-columns: 400px 1fr; gap: 22px; align-items: start; }
        .panel { background: var(--white); padding: 24px; border-radius: 20px; box-shadow: var(--shadow-sm); border: 1px solid var(--border); }
        .bloc { margin-bottom: 22px; }
        .bloc-titre { display: flex; align-items: center; gap: 10px; font-weight: 800; color: var(--navy); margin-bottom: 10px; font-size: .95rem; font-family: 'Manrope', sans-serif; }
        .bloc-titre .num { width: 26px; height: 26px; border-radius: 50%; background: var(--teal); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: .78rem; font-weight: 800; }

        label { display: block; font-size: .82rem; margin: 10px 0 5px; font-weight: 700; color: var(--ink); }
        input, select { width: 100%; height: 44px; padding: 0 14px; border: 1px solid var(--border); border-radius: 12px; font-size: .92rem; background: var(--white); color: var(--ink); transition: border-color .15s, box-shadow .15s; font-family: inherit; }
        input:focus, select:focus { outline: none; border-color: var(--teal); box-shadow: 0 0 0 4px rgba(7,155,148,.12); }
        input[readonly] { background: var(--bg); color: var(--ink); cursor: default; }
        input.auto-ok  { background: var(--ok-fond); border-color: var(--ok-bord); font-weight: 600; color: var(--ok); }
        input.auto-non { background: var(--err-fond); border-color: var(--err-bord); color: var(--err); }
        .ligne2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .auto-box { background: var(--bg); border: 1px dashed var(--border); border-radius: 14px; padding: 4px 14px 14px; }
        .conseil { font-size: .82rem; color: var(--muted); margin: 10px 0 0; }

        /* ===== BOUTONS ===== */
        .btn { width: 100%; height: 46px; cursor: pointer; border: none; border-radius: 12px; font-weight: 800; font-size: .95rem; font-family: inherit; transition: .25s; }
        .btn-principal { background: var(--navy); color: #fff; margin-top: 6px; }
        .btn-principal:hover { background: var(--teal); box-shadow: 0 10px 22px rgba(7,155,148,.28); transform: translateY(-1px); }
        .btn-secondaire { background: var(--mint); color: #05665f; margin-top: 10px; height: 42px; font-size: .88rem; }
        .btn-secondaire:hover { background: #d2ede7; }
        .btn[disabled] { background: #94a3b8; color: #fff; cursor: not-allowed; box-shadow: none; transform: none; }

        /* ===== MESSAGES ===== */
        .msg { margin-top: 14px; font-size: .9rem; padding: 12px 14px; border-radius: 12px; display: none; text-align: center; font-weight: 600; }
        .msg.ok  { background: var(--ok-fond); color: var(--ok); display: block; border: 1px solid var(--ok-bord); }
        .msg.err { background: var(--err-fond); color: var(--err); display: block; border: 1px solid var(--err-bord); }
        #infoQuartier { margin-top: 12px; padding: 10px 13px; border-radius: 10px; font-size: .85rem; display: none; font-weight: 600; }
        #infoQuartier.ok  { display: block; background: var(--ok-fond); color: var(--ok); border: 1px solid var(--ok-bord); }
        #infoQuartier.non { display: block; background: var(--err-fond); color: var(--err); border: 1px solid var(--err-bord); }

        /* ===== CARTE ===== */
        .carte-cadre { position: sticky; top: 16px; }
        #map { width: 100%; height: calc(100vh - 130px); height: calc(100dvh - 130px); min-height: 520px; border-radius: 18px; box-shadow: var(--shadow-md); border: 3px solid var(--white); }
        .btn-fond { display: flex; align-items: center; gap: 8px; background: var(--white); border: 1px solid var(--border); border-radius: 12px; padding: 9px 14px; font: 700 .85rem 'DM Sans', sans-serif; color: var(--navy); cursor: pointer; box-shadow: var(--shadow-md); transition: .2s; }
        .btn-fond:hover { background: var(--mint); border-color: var(--teal); color: var(--teal); }
        .btn-fond .ico { font-size: 1.15rem; line-height: 1; }

        @media (max-width: 900px) {
            main { grid-template-columns: 1fr; }
            .carte-cadre { position: static; }
            #map { height: 480px; min-height: 0; }
        }
    </style>
    <script src="js/theme.js"></script>

</head>
<body>
    <header>
        <div class="titre">
            <div class="logo">➕</div>
            <div>
                <strong>Ajouter une structure sanitaire</strong>
                <small>Connecté : <?= htmlspecialchars($_SESSION['utilisateur']) ?> (Admin)</small>
            </div>
        </div>
        <nav>
            <a href="admin.php">Tableau de bord</a>
            <a href="index.html">← Carte</a>
            <a href="logout.php">Déconnexion</a>
        </nav>
    </header>

    <main>
        <form id="form" class="panel">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

            <div class="bloc">
                <div class="bloc-titre"><span class="num">1</span> Informations</div>

                <label for="nom">Nom de la structure</label>
                <input id="nom" name="nom" required maxlength="150" placeholder="Ex : Hôpital Principal">

                <label for="type">Type de structure</label>
                <select id="type" name="type" required>
                    <option value="">— choisir —</option>
                    <option value="Hopital">Hôpital</option>
                    <option value="Centre de santé">Centre de santé</option>
                    <option value="Poste de santé">Poste de santé</option>
                    <option value="Clinique">Clinique</option>
                    <option value="Pharmacie">Pharmacie</option>
                </select>
            </div>

            <div class="bloc">
                <div class="bloc-titre"><span class="num">2</span> Position</div>

                <div class="ligne2">
                    <div>
                        <label for="lat">Latitude</label>
                        <input id="lat" name="lat" type="number" step="any" required placeholder="14.79">
                    </div>
                    <div>
                        <label for="lng">Longitude</label>
                        <input id="lng" name="lng" type="number" step="any" required placeholder="-16.93">
                    </div>
                </div>
                <p class="conseil">👆 Cliquez sur la carte, ou glissez le marqueur pour ajuster.</p>
                <button id="btnGps" type="button" class="btn btn-secondaire">📍 Utiliser ma position actuelle</button>
            </div>

            <div class="bloc">
                <div class="bloc-titre"><span class="num">3</span> Localisation automatique</div>
                <div class="auto-box">
                    <label for="commune">Commune</label>
                    <input id="commune" type="text" readonly placeholder="Cliquez sur la carte">

                    <label for="quartier">Quartier</label>
                    <input id="quartier" type="text" readonly placeholder="Cliquez sur la carte">

                    <label for="milieu">Milieu</label>
                    <input id="milieu" type="text" readonly placeholder="Cliquez sur la carte">
                </div>
                <div id="infoQuartier"></div>
            </div>

            <button id="btn" type="submit" class="btn btn-principal">Enregistrer la structure</button>
            <div id="msg" class="msg"></div>
        </form>

        <div class="carte-cadre">
            <div id="map"></div>
        </div>
    </main>

<script>
// ---------- Carte : un seul bouton pour basculer Plan / Satellite ----------
const map = L.map('map').setView([14.79, -16.93], 13);
const plan = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19, attribution: '&copy; OpenStreetMap'
}).addTo(map);
const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
    maxZoom: 19, attribution: 'Imagery &copy; Esri'
});
L.control.scale({ imperial: false }).addTo(map);

const BasculeFond = L.Control.extend({
    options: { position: 'topright' },
    onAdd: function () {
        const btn = L.DomUtil.create('button', 'btn-fond');
        btn.type = 'button';
        let surSatellite = false;
        const afficher = () => {
            btn.innerHTML = surSatellite
                ? '<span class="ico">🗺️</span> Plan'
                : '<span class="ico">🛰️</span> Satellite';
            btn.title = surSatellite ? 'Passer au plan' : 'Passer à la vue satellite';
        };
        afficher();
        L.DomEvent.disableClickPropagation(btn);
        btn.addEventListener('click', () => {
            surSatellite = !surSatellite;
            if (surSatellite) { map.removeLayer(plan); satellite.addTo(map); }
            else              { map.removeLayer(satellite); plan.addTo(map); }
            afficher();
        });
        return btn;
    }
});
map.addControl(new BasculeFond());

// ---------- Éléments du formulaire ----------
const champLat      = document.getElementById('lat');
const champLng      = document.getElementById('lng');
const champCommune  = document.getElementById('commune');
const champQuartier = document.getElementById('quartier');
const champMilieu   = document.getElementById('milieu');
const info          = document.getElementById('infoQuartier');
const auto = [champCommune, champQuartier, champMilieu];

// ---------- Remplissage automatique commune / quartier / milieu (via le serveur) ----------
let requeteN = 0;
let dernier = undefined;

function viderAuto() {
    auto.forEach(c => { c.value = ''; c.classList.remove('auto-ok', 'auto-non'); });
    info.className = ''; info.textContent = '';
}

async function majInfo() {
    const lat = parseFloat(champLat.value), lng = parseFloat(champLng.value);
    dernier = undefined;
    if (isNaN(lat) || isNaN(lng)) { viderAuto(); return; }

    const n = ++requeteN;
    auto.forEach(c => { c.value = '…'; c.classList.remove('auto-ok', 'auto-non'); });
    info.className = ''; info.textContent = '';

    try {
        const r = await fetch('php/api_localiser.php?lng=' + encodeURIComponent(lng) + '&lat=' + encodeURIComponent(lat));
        const d = await r.json();
        if (n !== requeteN) return;
        if (!r.ok) throw new Error(d.erreur || 'Erreur serveur');

        if (d.trouve) {
            dernier = d;
            champCommune.value  = d.commune  || '';
            champQuartier.value = d.quartier || '';
            champMilieu.value   = d.milieu   || '';
            auto.forEach(c => { c.classList.add('auto-ok'); c.classList.remove('auto-non'); });
            info.className = 'ok';
            info.textContent = '✔ Point valide : ' + d.quartier + ' (' + d.commune + ')';
        } else {
            dernier = null;
            auto.forEach(c => { c.value = '—'; c.classList.add('auto-non'); c.classList.remove('auto-ok'); });
            info.className = 'non';
            info.textContent = '✖ Ce point est hors des quartiers de Thiès : il sera refusé.';
        }
    } catch (e) {
        if (n !== requeteN) return;
        viderAuto();
        info.className = 'non';
        info.textContent = 'Impossible de déterminer le quartier : ' + e.message;
    }
}

// ---------- Marqueur ----------
let marker = null;

function placer(lat, lng) {
    champLat.value = Number(lat).toFixed(6);
    champLng.value = Number(lng).toFixed(6);
    if (!marker) {
        marker = L.marker([lat, lng], { draggable: true }).addTo(map);
        marker.on('dragend', () => {
            const p = marker.getLatLng();
            placer(p.lat, p.lng);
        });
    } else {
        marker.setLatLng([lat, lng]);
    }
    majInfo();
}

map.on('click', (e) => placer(e.latlng.lat, e.latlng.lng));

[champLat, champLng].forEach(c => c.addEventListener('change', () => {
    const lat = parseFloat(champLat.value), lng = parseFloat(champLng.value);
    if (!isNaN(lat) && !isNaN(lng)) {
        placer(lat, lng);
        map.setView([lat, lng], Math.max(map.getZoom(), 17));
    } else {
        viderAuto();
    }
}));

document.getElementById('btnGps').addEventListener('click', () => {
    if (!navigator.geolocation) { alert("La géolocalisation n'est pas disponible sur cet appareil."); return; }
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            placer(pos.coords.latitude, pos.coords.longitude);
            map.setView([pos.coords.latitude, pos.coords.longitude], 18);
        },
        () => alert("Position impossible à obtenir. Autorisez la localisation dans le navigateur."),
        { enableHighAccuracy: true, timeout: 15000 }
    );
});

// ---------- Envoi du formulaire ----------
document.getElementById('form').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const btn = document.getElementById('btn');
    const msg = document.getElementById('msg');
    const nomSaisi = document.getElementById('nom').value.trim();
    msg.className = 'msg';
    msg.textContent = '';

    if (dernier === null) {
        msg.className = 'msg err';
        msg.textContent = "Ce point n'est dans aucun quartier de Thiès. Cliquez à l'intérieur d'un quartier.";
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Enregistrement en cours...';

    try {
        const r = await fetch('php/api_ajout.php', {
            method: 'POST', body: new FormData(ev.target)
        });

        let data;
        try {
            data = await r.json();
        } catch (_) {
            throw new Error('Réponse invalide du serveur (code ' + r.status + ').');
        }

        if (!r.ok) throw new Error(data.erreur || 'Erreur inconnue');

        msg.className = 'msg ok';
        msg.textContent = `« ${data.structure.nom || nomSaisi} » enregistrée avec succès dans le quartier ${data.structure.quartier} (${data.structure.commune}) !`;
        ev.target.reset();
        dernier = undefined;
        viderAuto();
        if (marker) { map.removeLayer(marker); marker = null; }
    } catch (e) {
        msg.className = 'msg err';
        msg.textContent = e.message;
    } finally {
        btn.disabled = false;
        btn.textContent = 'Enregistrer la structure';
    }
});
</script>
<script src="js/chatbot.js?v=3" defer></script>
</body>
</html>