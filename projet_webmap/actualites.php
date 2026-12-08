<?php
require 'php/auth.php';
$estAdmin = estAdmin();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Actualités sanitaires | Santé Thiès</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="icon" type="image/png" href="images/logo.png">
<style>
:root { --dark:#03141e; --navy:#061d28; --blue:#0b4a5d; --teal:#059669; --mint:#d1fae5; --gold:#fbbf24; --ink:#0f172a; --muted:#475569;
        --bg:#f1f5f9; --white:#fff; --border:#cbd5e1; --red:#c0392b; --titre:'Outfit',system-ui,sans-serif; --corps:'Inter',system-ui,sans-serif;
        --shadow-sm:0 4px 14px rgba(15,23,42,.07); --shadow-md:0 12px 32px -8px rgba(15,23,42,.14); }
* { box-sizing:border-box; margin:0; padding:0; }
body { font-family:var(--corps); color:var(--ink); background:var(--bg); line-height:1.5; -webkit-font-smoothing:antialiased; }
a { text-decoration:none; color:inherit; }
.container { width:min(1200px, calc(100% - 40px)); margin:auto; }

/* (le menu est maintenant fourni par includes/header_public.php) */

.entete { background:linear-gradient(120deg,var(--navy),var(--blue)); color:#fff; padding:44px 0 56px; }
.kicker { display:inline-block; font-size:.72rem; font-weight:800; letter-spacing:1.6px; text-transform:uppercase; background:rgba(6,78,59,.5); border:1px solid rgba(52,211,153,.4); color:#6ee7b7; padding:6px 16px; border-radius:20px; }
.entete h1 { font:900 clamp(1.7rem,3.5vw,2.4rem) var(--titre); letter-spacing:-.6px; margin:12px 0 8px; }
.entete p { color:#cbd5e1; max-width:640px; }
.entete .ligne { display:flex; justify-content:space-between; align-items:flex-end; gap:20px; flex-wrap:wrap; }
.btn { display:inline-flex; align-items:center; gap:8px; padding:12px 20px; border-radius:12px; font:800 .9rem var(--titre); border:0; cursor:pointer; transition:.25s; }
.btn-gold { background:linear-gradient(90deg,#fbbf24,#fcd34d); color:#0f172a; box-shadow:0 8px 20px -4px rgba(217,119,6,.45); }
.btn-gold:hover { transform:translateY(-2px); }

.outils { margin-top:-28px; position:relative; z-index:5; background:#fff; border:1px solid var(--border); border-radius:20px; padding:18px 20px; box-shadow:var(--shadow-md); }
.pills { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:14px; }
.pill { border:1px solid var(--border); background:#fff; color:var(--ink); border-radius:30px; padding:8px 16px; font:600 .86rem var(--corps); cursor:pointer; transition:.2s; }
.pill:hover { border-color:var(--teal); color:var(--teal); }
.pill.actif { background:var(--navy); border-color:var(--navy); color:#fff; }
.recherche { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
.recherche input { flex:1 1 280px; height:46px; border:1.5px solid var(--border); border-radius:12px; padding:0 14px; font:500 .93rem var(--corps); outline:none; transition:.2s; }
.recherche input:focus { border-color:var(--teal); box-shadow:0 0 0 4px rgba(5,150,105,.14); }
.compteur { font-size:.82rem; font-weight:700; color:var(--muted); background:var(--bg); padding:8px 14px; border-radius:20px; }

.grille { display:grid; grid-template-columns:repeat(3,1fr); gap:22px; margin:32px 0 70px; }
.carte { background:#fff; border:1px solid var(--border); border-top:5px solid var(--c, var(--teal)); border-radius:20px; padding:22px; box-shadow:var(--shadow-sm); display:flex; flex-direction:column; gap:10px; transition:.25s; }
.carte:hover { transform:translateY(-5px); box-shadow:var(--shadow-md); }
.etiquettes { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
.cat { font-size:.68rem; font-weight:800; letter-spacing:.6px; text-transform:uppercase; padding:4px 11px; border-radius:20px; color:var(--c); background:color-mix(in srgb, var(--c) 14%, white); border:1px solid color-mix(in srgb, var(--c) 40%, white); }
.avenir { font-size:.68rem; font-weight:800; letter-spacing:.5px; text-transform:uppercase; padding:4px 10px; border-radius:20px; background:#fef3c7; color:#92400e; border:1px solid #fcd34d; }
.carte h3 { font:800 1.12rem var(--titre); line-height:1.25; }
.carte p.texte { color:#334155; font-size:.92rem; line-height:1.6; white-space:pre-line; }

/* Images et vidéos */
.medias { display:grid; gap:6px; border-radius:14px; overflow:hidden; grid-template-columns:1fr 1fr; }
.medias.n1 { grid-template-columns:1fr; }
.medias.n3 > :first-child { grid-column:1/-1; }
.medias a, .medias video { display:block; background:#0f172a; }
.medias img, .medias video { width:100%; height:100%; max-height:230px; object-fit:cover; display:block; }
.medias.n1 img, .medias.n1 video { max-height:260px; }
.medias video { object-fit:contain; }
.medias .plus { position:relative; }
.medias .plus::after { content:attr(data-plus); position:absolute; inset:0; display:grid; place-items:center; background:rgba(3,20,30,.6); color:#fff; font:800 1.4rem var(--titre); pointer-events:none; }

.meta { margin-top:auto; padding-top:12px; border-top:1px dashed var(--border); display:flex; flex-direction:column; gap:4px; font-size:.82rem; color:var(--muted); }
.meta b { color:var(--ink); }
.vide { grid-column:1/-1; background:#fff; border:1px dashed #94a3b8; border-radius:20px; padding:44px 22px; text-align:center; color:var(--muted); }
.vide b { display:block; color:var(--ink); font:800 1.1rem var(--titre); margin-bottom:6px; }
footer { background:#020e16; color:#94a3b8; padding:30px 0; font-size:.9rem; }
footer .container { display:flex; justify-content:space-between; gap:16px; flex-wrap:wrap; }
footer a:hover { color:#6ee7b7; }
@media (max-width:1024px) { .grille { grid-template-columns:repeat(2,1fr); } }
@media (max-width:680px) { .grille { grid-template-columns:1fr; } }
</style>
<script src="js/theme.js"></script>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<?php $page = 'actualites'; include 'includes/header_public.php'; ?>

<section class="entete">
  <div class="container ligne">
    <div>
      <span class="kicker">Informations sanitaires</span>
      <h1>Actualités sanitaires de Thiès</h1>
      <p>Campagnes de vaccination, journées de dépistage, actions de sensibilisation et informations de santé locales.</p>
    </div>
    <?php if ($estAdmin): ?>
      <a href="admin_actualites.php" class="btn btn-gold">✎ Gérer les actualités</a>
    <?php endif; ?>
  </div>
</section>

<main class="container">
  <div class="outils">
    <div class="pills" id="pills">
      <button class="pill actif" data-cat="">Toutes</button>
      <button class="pill" data-cat="vaccination">Vaccination</button>
      <button class="pill" data-cat="depistage">Dépistage</button>
      <button class="pill" data-cat="sensibilisation">Sensibilisation</button>
      <button class="pill" data-cat="information">Information</button>
    </div>
    <div class="recherche">
      <input type="search" id="q" placeholder="Rechercher une campagne, un lieu, un mot-clé…" autocomplete="off">
      <span class="compteur" id="compteur">Chargement…</span>
    </div>
  </div>

  <div class="grille" id="grille"></div>
</main>

<footer>
  <div class="container">
    <span>© 2026–2027 · Santé Thiès · L3 Géomatique</span>
    <a href="accueil.html">← Retour à l'accueil</a>
  </div>
</footer>

<script>
var CATEGORIES = {
  vaccination:     { nom: 'Vaccination',     couleur: '#2563eb' },
  depistage:       { nom: 'Dépistage',       couleur: '#9333ea' },
  sensibilisation: { nom: 'Sensibilisation', couleur: '#059669' },
  information:     { nom: 'Information',     couleur: '#d97706' }
};
var categorie = '';
var minuterie;

function esc(s) {
  return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (c) {
    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
  });
}
function dateFr(iso) {
  if (!iso) return '';
  var d = new Date(iso + 'T00:00:00');
  return isNaN(d) ? '' : d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });
}
function estAVenir(iso) {
  if (!iso) return false;
  var auj = new Date(); auj.setHours(0, 0, 0, 0);
  return new Date(iso + 'T00:00:00') >= auj;
}

// Images et vidéos de l'actualité (4 visibles au maximum, « +N » pour le reste)
function blocMedias(a) {
  var l = a.medias || [];
  if (!l.length) return '';
  var visibles = l.slice(0, 4), html = '';
  visibles.forEach(function (m, i) {
    if (m.type === 'video') {
      html += '<video controls preload="metadata" playsinline src="' + esc(m.url) + '"></video>';
    } else {
      var reste = (i === 3 && l.length > 4) ? ' class="plus" data-plus="+' + (l.length - 4) + '"' : '';
      html += '<a href="' + esc(m.url) + '" target="_blank" rel="noopener"' + reste + '><img loading="lazy" src="' + esc(m.url) + '" alt="' + esc(a.titre) + '"></a>';
    }
  });
  return '<div class="medias n' + visibles.length + '">' + html + '</div>';
}

function carte(a) {
  var c = CATEGORIES[a.categorie] || { nom: a.categorie, couleur: '#64748b' };
  var meta = '';
  if (a.date_evenement) meta += '<span>📅 <b>' + esc(dateFr(a.date_evenement)) + '</b></span>';
  if (a.lieu)           meta += '<span>📍 ' + esc(a.lieu) + '</span>';
  if (a.structure_nom)  meta += '<span>🏥 ' + esc(a.structure_nom) + '</span>';
  meta += '<span>Publié le ' + esc(dateFr(a.publie_le)) + '</span>';
  return '<article class="carte" style="--c:' + c.couleur + '">' +
    '<div class="etiquettes"><span class="cat">' + esc(c.nom) + '</span>' +
    (estAVenir(a.date_evenement) ? '<span class="avenir">À venir</span>' : '') + '</div>' +
    '<h3>' + esc(a.titre) + '</h3>' +
    blocMedias(a) +
    '<p class="texte">' + esc(a.contenu) + '</p>' +
    '<div class="meta">' + meta + '</div></article>';
}

function charger() {
  var p = new URLSearchParams();
  if (categorie) p.set('categorie', categorie);
  var q = document.getElementById('q').value.trim();
  if (q) p.set('q', q);
  document.getElementById('compteur').textContent = 'Chargement…';
  fetch('php/api_actualites.php?' + p.toString(), { cache: 'no-store' })
    .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
    .then(function (x) {
      if (!x.ok) throw new Error(x.d.erreur || 'Erreur');
      var l = x.d.actualites || [];
      document.getElementById('compteur').textContent = l.length + ' actualité(s)';
      document.getElementById('grille').innerHTML = l.length
        ? l.map(carte).join('')
        : '<div class="vide"><b>Aucune actualité pour le moment</b>Revenez bientôt ou modifiez votre recherche.</div>';
    })
    .catch(function (e) {
      document.getElementById('compteur').textContent = 'Erreur';
      document.getElementById('grille').innerHTML = '<div class="vide"><b>Actualités indisponibles</b>' + esc(e.message) + '</div>';
    });
}

document.querySelectorAll('#pills .pill').forEach(function (b) {
  b.addEventListener('click', function () {
    document.querySelectorAll('#pills .pill').forEach(function (x) { x.classList.remove('actif'); });
    b.classList.add('actif');
    categorie = b.getAttribute('data-cat');
    charger();
  });
});
document.getElementById('q').addEventListener('input', function () {
  clearTimeout(minuterie);
  minuterie = setTimeout(charger, 350);
});
charger();
</script>
</body>
</html>