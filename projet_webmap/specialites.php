<?php
require 'php/auth.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Horaires et spécialités | Santé Thiès</title>
<link rel="icon" type="image/png" href="images/logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800;900&display=swap" rel="stylesheet">
<style>
:root { --navy:#061d28; --blue:#0b4a5d; --teal:#059669; --mint:#d1fae5; --ink:#0f172a; --muted:#475569; --bg:#f1f5f9;
        --border:#cbd5e1; --red:#b42318; --titre:'Outfit',system-ui,sans-serif; --corps:'Inter',system-ui,sans-serif;
        --shadow-sm:0 4px 14px rgba(15,23,42,.07); --shadow-md:0 12px 32px -8px rgba(15,23,42,.14); }
* { box-sizing:border-box; margin:0; padding:0; }
body { font-family:var(--corps); color:var(--ink); background:var(--bg); line-height:1.5; }
a { text-decoration:none; color:inherit; }
.container { width:min(1200px, calc(100% - 40px)); margin:auto; }

.entete { background:linear-gradient(120deg,var(--navy),var(--blue)); color:#fff; padding:44px 0 62px; }
.kicker { display:inline-block; font-size:.72rem; font-weight:800; letter-spacing:1.6px; text-transform:uppercase; background:rgba(6,78,59,.5); border:1px solid rgba(52,211,153,.4); color:#6ee7b7; padding:5px 12px; border-radius:20px; }
.entete h1 { font:900 clamp(1.7rem,3.5vw,2.4rem) var(--titre); margin:12px 0 8px; }
.entete p { color:#cbd5e1; max-width:640px; }

.outils { margin-top:-32px; position:relative; z-index:5; background:#fff; border:1px solid var(--border); border-radius:20px; padding:18px 20px; box-shadow:var(--shadow-md); }
.pills { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:14px; }
.pill { border:1px solid var(--border); background:#fff; color:var(--ink); border-radius:30px; padding:7px 15px; font:600 .84rem var(--corps); cursor:pointer; transition:.2s; }
.pill small { color:var(--muted); margin-left:4px; }
.pill:hover { border-color:var(--teal); color:var(--teal); }
.pill.actif { background:var(--navy); border-color:var(--navy); color:#fff; }
.pill.actif small { color:#a7c4cf; }
.filtres { display:grid; grid-template-columns:2fr 1fr 1fr auto auto; gap:10px; align-items:center; }
.filtres input[type=search], .filtres select { height:46px; border:1.5px solid var(--border); border-radius:12px; padding:0 14px; font:500 .93rem var(--corps); background:#fff; color:var(--ink); outline:none; width:100%; }
.filtres input:focus, .filtres select:focus { border-color:var(--teal); box-shadow:0 0 0 4px rgba(5,150,105,.14); }
.coche { display:flex; align-items:center; gap:8px; font:600 .88rem var(--corps); white-space:nowrap; cursor:pointer; }
.coche input { width:18px; height:18px; accent-color:var(--teal); }
.btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:12px 18px; border-radius:12px; font:800 .88rem var(--titre); border:0; cursor:pointer; transition:.2s; }
.btn-clair { background:#e2e8f0; color:var(--ink); }
.btn-clair:hover { background:#cbd5e1; }
.compteur { margin-top:12px; font-size:.84rem; font-weight:700; color:var(--muted); }

.grille { display:grid; grid-template-columns:repeat(3,1fr); gap:20px; margin:26px 0 20px; }
.fiche { background:#fff; border:1px solid var(--border); border-top:5px solid var(--c,var(--teal)); border-radius:18px; padding:20px; box-shadow:var(--shadow-sm); display:flex; flex-direction:column; gap:8px; }
.fiche h3 { font:800 1.08rem var(--titre); line-height:1.25; }
.type { align-self:flex-start; font-size:.68rem; font-weight:800; letter-spacing:.6px; text-transform:uppercase; padding:4px 11px; border-radius:20px; color:var(--c); background:color-mix(in srgb, var(--c) 14%, white); }
.lieu { color:var(--muted); font-size:.86rem; }
.badge { align-self:flex-start; display:inline-block; padding:3px 11px; border-radius:20px; font-size:.76rem; font-weight:800; }
.badge.ok { background:#d1fae5; color:#065f46; }
.badge.ko { background:#fdecea; color:var(--red); }
.badge.nd { background:#e2e8f0; color:#475569; }
.auj { font-size:.84rem; font-weight:600; }
.services { display:flex; flex-wrap:wrap; gap:5px; }
.services span { padding:2px 9px; border-radius:12px; background:#e0f2fe; color:#075985; font-size:.72rem; font-weight:700; }
.services span.off { background:#f1f5f9; color:#94a3b8; text-decoration:line-through; }
.actions { display:flex; gap:8px; flex-wrap:wrap; margin-top:auto; padding-top:8px; }
.actions button, .actions a { font:700 .8rem var(--corps); padding:8px 12px; border-radius:9px; border:1px solid #a7f3d0; background:#f0fdf9; color:#047857; cursor:pointer; }
.actions button:hover, .actions a:hover { background:#d1fae5; }
.semaine { width:100%; border-collapse:collapse; font-size:.82rem; margin-top:6px; }
.semaine td { padding:4px 6px; border-bottom:1px solid #e2e8f0; }
.semaine td:last-child { text-align:right; font-weight:600; }
.semaine tr.aujourdhui td { background:#f0fdf9; color:#065f46; font-weight:800; }
.semaine .ferme { color:var(--red); }
.vide { grid-column:1/-1; background:#fff; border-radius:16px; padding:34px; text-align:center; color:var(--muted); }
.groupe { grid-column:1/-1; display:flex; align-items:center; gap:10px; font:800 1.05rem var(--titre); margin-top:6px; }
.groupe::before { content:''; width:10px; height:10px; border-radius:50%; background:#94a3b8; }
.groupe.ouvert::before { background:#16a34a; }
.groupe.ferme::before { background:var(--red); }
.groupe span { font:700 .78rem var(--corps); padding:2px 10px; border-radius:20px; background:#e2e8f0; color:var(--muted); }
.groupe.ouvert span { background:#d1fae5; color:#065f46; }
.groupe.ferme span { background:#fdecea; color:var(--red); }
.plus { display:block; margin:0 auto 60px; }
.btn-plus { background:var(--navy); color:#fff; }
@media (max-width:980px) { .grille { grid-template-columns:repeat(2,1fr); } .filtres { grid-template-columns:1fr 1fr; } }
@media (max-width:620px) { .grille { grid-template-columns:1fr; } .filtres { grid-template-columns:1fr; } }
</style>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>

<?php $page = 'horaires'; include 'includes/header_public.php'; ?>

<section class="entete">
  <div class="container">
    <span class="kicker">Informations pratiques</span>
    <h1>Horaires et spécialités</h1>
    <p>Consultez les jours et heures d'ouverture des structures sanitaires de Thiès et les spécialités qu'elles proposent. L'état « ouvert maintenant » est calculé à l'heure de Dakar.</p>
  </div>
</section>

<main class="container">
  <div class="outils">
    <div class="pills" id="pills" aria-label="Spécialités les plus courantes"></div>
    <div class="filtres">
      <input type="search" id="rech" placeholder="Rechercher une structure ou un quartier…" autocomplete="off" aria-label="Rechercher">
      <select id="f-type" aria-label="Type de structure"><option value="">Tous les types</option></select>
      <select id="f-spec" aria-label="Spécialité"><option value="">Toutes les spécialités</option></select>
      <label class="coche"><input type="checkbox" id="f-ouvert"> Ouvert maintenant</label>
      <button type="button" class="btn btn-clair" id="reset">Réinitialiser</button>
    </div>
    <div class="compteur" id="compteur" aria-live="polite">Chargement…</div>
  </div>

  <div class="grille" id="grille"></div>
  <button type="button" class="btn btn-plus plus" id="plus" hidden>Afficher plus de structures</button>
</main>

<script>
(function () {
  'use strict';
  var PAR_PAGE = 24;
  var COULEURS = { hopital: '#ef4444', centre: '#3b82f6', poste: '#22c55e', clinique: '#a855f7', pharmacie: '#f97316' };
  var toutes = [], filtrees = [], affichees = PAR_PAGE, jeton = 0;

  var el = {
    pills: document.getElementById('pills'), rech: document.getElementById('rech'), type: document.getElementById('f-type'),
    spec: document.getElementById('f-spec'), ouvert: document.getElementById('f-ouvert'), reset: document.getElementById('reset'),
    compteur: document.getElementById('compteur'), grille: document.getElementById('grille'), plus: document.getElementById('plus')
  };

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function norm(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
  function couleur(type) {
    var t = norm(type);
    return t.indexOf('hopital') > -1 ? COULEURS.hopital : t.indexOf('clinique') > -1 ? COULEURS.clinique :
           t.indexOf('centre') > -1 ? COULEURS.centre : t.indexOf('poste') > -1 ? COULEURS.poste :
           t.indexOf('pharmacie') > -1 ? COULEURS.pharmacie : '#64748b';
  }
  function classeBadge(p) { return p.ouvert_maintenant ? 'ok' : (p.statut_texte === 'Horaires non renseignés' ? 'nd' : 'ko'); }
  function json(url) {
    return fetch(url, { cache: 'no-store' }).then(function (r) {
      return r.json().then(function (d) { if (!r.ok) { throw new Error(d.erreur || ('HTTP ' + r.status)); } return d; });
    });
  }

  /* ---------- Rendu ---------- */
  function carte(f) {
    var p = f.properties, c = f.geometry.coordinates;
    var svc = p.services ? p.services.split(', ') : [];
    var puces = svc.slice(0, 4).map(function (s) { return '<span>' + esc(s) + '</span>'; }).join('') +
                (svc.length > 4 ? '<span>+' + (svc.length - 4) + '</span>' : '');
    return '<article class="fiche" style="--c:' + couleur(p.type) + '" data-id="' + p.id + '">' +
      '<span class="type">' + esc(p.type) + '</span>' +
      '<h3>' + esc(p.nom) + '</h3>' +
      '<div class="lieu">' + esc(p.quartier) + (p.commune ? ' · ' + esc(p.commune) : '') + '</div>' +
      '<span class="badge ' + classeBadge(p) + '">' + esc(p.statut_texte) + '</span>' +
      (p.horaire_jour ? '<div class="auj">Aujourd\'hui : ' + esc(p.horaire_jour) + '</div>' : '') +
      (puces ? '<div class="services">' + puces + '</div>' : '') +
      '<div class="detail"></div>' +
      '<div class="actions">' +
        '<button type="button" data-semaine="' + p.id + '">Horaires de la semaine</button>' +
        '<a href="https://www.google.com/maps/dir/?api=1&destination=' + c[1] + ',' + c[0] + '" target="_blank" rel="noopener">Itinéraire</a>' +
        '<a href="index.html">Carte</a>' +
      '</div></article>';
  }

  var TITRES = { ouvert: 'Ouvertes maintenant', ferme: 'Fermées actuellement', inconnu: 'Ouverture non communiquée' };

  function afficher() {
    var n = filtrees.length, nb = { ouvert: 0, ferme: 0, inconnu: 0 };
    filtrees.forEach(function (f) { nb[f.properties.etat || 'inconnu']++; });
    el.compteur.textContent = n + ' structure' + (n > 1 ? 's' : '') + ' trouvée' + (n > 1 ? 's' : '') +
      ' · ' + nb.ouvert + ' ouverte' + (nb.ouvert > 1 ? 's' : '') + ' maintenant';

    var html = '', dernier = '';
    filtrees.slice(0, affichees).forEach(function (f) {
      var e = f.properties.etat || 'inconnu';
      if (e !== dernier) {
        html += '<h2 class="groupe ' + e + '">' + TITRES[e] + ' <span>' + nb[e] + '</span></h2>';
        dernier = e;
      }
      html += carte(f);
    });
    el.grille.innerHTML = n ? html
      : '<div class="vide"><b>Aucune structure ne correspond.</b><br>Essayez d\'élargir votre recherche.</div>';
    el.plus.hidden = n <= affichees;
  }

  /* ---------- Filtres (texte et type côté navigateur) ---------- */
  function filtrer(garder) {
    var mot = norm(el.rech.value.trim()), type = el.type.value;
    filtrees = toutes.filter(function (f) {
      var p = f.properties;
      return (!type || p.type === type) && (!mot || norm(p.nom + ' ' + p.quartier + ' ' + p.commune).indexOf(mot) > -1);
    });
    if (garder !== true) { affichees = PAR_PAGE; }
    afficher();
  }

  /* ---------- Chargement (spécialité et ouverture côté serveur) ---------- */
  function charger(garder) {
    var mon = ++jeton;
    el.compteur.textContent = 'Chargement…';
    var q = 'php/api_horaires.php?action=rechercher&service=' + encodeURIComponent(el.spec.value) + '&ouvert=' + (el.ouvert.checked ? 1 : 0);
    json(q).then(function (fc) {
      if (mon !== jeton) { return; }
      toutes = fc.features;
      var types = {};
      toutes.forEach(function (f) { types[f.properties.type] = true; });
      if (el.type.options.length <= 1) {
        Object.keys(types).sort().forEach(function (t) { el.type.add(new Option(t, t)); });
      }
      filtrer(garder === true);
    }).catch(function (e) {
      console.error(e);
      el.grille.innerHTML = '<div class="vide"><b>Informations indisponibles.</b><br>' + esc(e.message) + '</div>';
      el.compteur.textContent = '';
    });
  }

  function majPills() {
    el.pills.querySelectorAll('.pill').forEach(function (b) { b.classList.toggle('actif', b.dataset.nom === el.spec.value); });
  }

  json('php/api_horaires.php?action=specialites').then(function (rows) {
    rows.forEach(function (r) { el.spec.add(new Option(r.nom + ' (' + r.nb + ')', r.nom)); });
    rows.filter(function (r) { return +r.nb > 0; }).slice(0, 8).forEach(function (r) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'pill'; b.dataset.nom = r.nom;
      b.innerHTML = esc(r.nom) + '<small>' + esc(r.nb) + '</small>';
      b.addEventListener('click', function () { el.spec.value = (el.spec.value === r.nom ? '' : r.nom); majPills(); charger(); });
      el.pills.appendChild(b);
    });
  }).catch(function (e) { console.error(e); });

  /* ---------- Horaires de la semaine (à la demande) ---------- */
  el.grille.addEventListener('click', function (e) {
    var b = e.target.closest('[data-semaine]');
    if (!b) { return; }
    var zone = b.closest('.fiche').querySelector('.detail');
    if (zone.dataset.ouvert === '1') { zone.innerHTML = ''; zone.dataset.ouvert = '0'; return; }
    zone.dataset.ouvert = '1'; zone.textContent = 'Chargement…';
    json('php/api_horaires.php?action=horaires&id=' + encodeURIComponent(b.dataset.semaine)).then(function (d) {
      var h = '';
      if (d.semaine.length) {
        h += '<table class="semaine">' + d.semaine.map(function (j) {
          return '<tr' + (j.jour === d.aujourdhui ? ' class="aujourdhui"' : '') + '><td>' + esc(j.libelle) + '</td><td>' +
                 (j.ouvert ? esc(j.ouverture) + ' – ' + esc(j.fermeture) : '<span class="ferme">Fermé</span>') + '</td></tr>';
        }).join('') + '</table>';
      } else { h += '<div class="lieu">Horaires non renseignés.</div>'; }
      if (d.services.length) {
        h += '<div class="services" style="margin-top:8px">' + d.services.map(function (s) {
          return '<span' + (s.disponible ? '' : ' class="off"') + '>' + esc(s.nom) + '</span>';
        }).join('') + '</div>';
      }
      zone.innerHTML = h;
    }).catch(function (err) { zone.textContent = err.message; });
  });

  /* ---------- Événements ---------- */
  var minuteur;
  el.rech.addEventListener('input', function () { clearTimeout(minuteur); minuteur = setTimeout(filtrer, 150); });
  el.type.addEventListener('change', filtrer);
  el.spec.addEventListener('change', function () { majPills(); charger(); });
  el.ouvert.addEventListener('change', function () { charger(); });
  el.plus.addEventListener('click', function () { affichees += PAR_PAGE; afficher(); });
  el.reset.addEventListener('click', function () {
    el.rech.value = ''; el.type.value = ''; el.spec.value = ''; el.ouvert.checked = false; majPills(); charger();
  });

  charger();
  // L'état « ouvert maintenant » est recalculé toutes les 2 minutes (sauf si une fiche détaillée est ouverte)
  setInterval(function () {
    if (!document.querySelector('.detail[data-ouvert="1"]')) { charger(true); }
  }, 120000);
})();
</script>
</body>
</html>