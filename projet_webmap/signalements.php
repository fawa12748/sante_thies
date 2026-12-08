<?php
// Page publique « Signaler un problème » : présentation + formulaire complet en 3 étapes
// (Problème · Localisation · Preuves). Envoi vers php/api_signalement.php.
require 'php/auth.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Signaler un problème | Santé Thiès</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="lib/leaflet/dist/leaflet.css">
<link rel="icon" type="image/png" href="images/logo.png">
<style>
:root { --dark:#03141e; --navy:#061d28; --blue:#0b4a5d; --teal:#059669; --teal-d:#047857; --mint:#d1fae5; --gold:#fbbf24;
        --ink:#0f172a; --muted:#475569; --bg:#f1f5f9; --white:#fff; --border:#cbd5e1; --red:#c0392b;
        --titre:'Outfit',system-ui,sans-serif; --corps:'Inter',system-ui,sans-serif;
        --shadow-sm:0 4px 14px rgba(15,23,42,.07); --shadow-md:0 12px 32px -8px rgba(15,23,42,.14); }
* { box-sizing:border-box; margin:0; padding:0; }
body { font-family:var(--corps); color:var(--ink); background:var(--bg); line-height:1.5; -webkit-font-smoothing:antialiased; }
a { text-decoration:none; color:inherit; }
.container { width:min(1200px, calc(100% - 40px)); margin:auto; }

/* ---------- Bandeau de présentation ---------- */
.entete { background:linear-gradient(135deg,var(--dark),var(--blue) 70%,#0f766e); color:#fff; padding:54px 0 78px; position:relative; overflow:hidden; }
.entete::after { content:""; position:absolute; right:-80px; top:-80px; width:340px; height:340px; border-radius:50%; background:rgba(251,191,36,.12); }
.entete .container { position:relative; z-index:1; }
.kicker { display:inline-block; background:rgba(251,191,36,.16); color:var(--gold); font:800 .72rem var(--corps); letter-spacing:1px; text-transform:uppercase; padding:6px 12px; border-radius:99px; margin-bottom:14px; }
.entete h1 { font:900 clamp(1.9rem,4vw,2.8rem)/1.1 var(--titre); letter-spacing:-.5px; margin-bottom:14px; }
.entete p.intro { max-width:720px; color:#cbd5e1; font-size:1.05rem; }
.puces { display:flex; flex-wrap:wrap; gap:10px; margin-top:22px; }
.puce { display:inline-flex; align-items:center; gap:8px; background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.18); padding:8px 14px; border-radius:99px; font-size:.86rem; font-weight:600; }
.puce i { color:#6ee7b7; }

/* ---------- Mise en page ---------- */
.contenu { display:grid; grid-template-columns:minmax(0,1fr) 320px; gap:26px; margin-top:-46px; padding-bottom:60px; position:relative; z-index:2; align-items:start; }
.carte-form { background:var(--white); border-radius:22px; box-shadow:var(--shadow-md); overflow:hidden; }
.aside { display:flex; flex-direction:column; gap:18px; position:sticky; top:96px; }
.bloc { background:var(--white); border-radius:18px; box-shadow:var(--shadow-sm); padding:22px; }
.bloc h3 { font:800 1.05rem var(--titre); margin-bottom:12px; display:flex; align-items:center; gap:9px; }
.bloc h3 i { color:var(--teal); }
.bloc ul { list-style:none; display:grid; gap:10px; font-size:.9rem; color:var(--muted); }
.bloc li { display:flex; gap:10px; }
.bloc li i { color:var(--teal); margin-top:4px; font-size:.8rem; }
.bloc.urgence { background:#fff7ed; border:1px solid #fed7aa; }
.bloc.urgence h3 i { color:#ea580c; }
.bloc.urgence p { font-size:.9rem; color:#7c2d12; }
.bloc .lien { display:inline-block; margin-top:12px; font-weight:700; font-size:.9rem; color:#0f766e; }
.bloc .lien:hover { text-decoration:underline; }

/* ---------- Indicateur d'étapes ---------- */
.etapes { display:grid; grid-template-columns:repeat(3,1fr); background:var(--bg); border-bottom:1px solid var(--border); }
.etapes li { list-style:none; display:flex; align-items:center; justify-content:center; gap:10px; padding:16px 10px; font:700 .9rem var(--corps); color:#64748b; position:relative; }
.etapes .rond { width:28px; height:28px; border-radius:50%; display:grid; place-items:center; background:#e2e8f0; color:#475569; font-size:.82rem; flex-shrink:0; transition:.25s; }
.etapes li.actif { color:var(--ink); background:var(--white); box-shadow:inset 0 -3px 0 var(--teal); }
.etapes li.actif .rond { background:var(--teal); color:#fff; }
.etapes li.fait { color:var(--teal-d); }
.etapes li.fait .rond { background:var(--mint); color:var(--teal-d); }

/* ---------- Formulaire ---------- */
form { padding:30px; }
.etape { display:none; animation:apparait .3s ease; }
.etape.visible { display:block; }
@keyframes apparait { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:none; } }
.etape h2 { font:800 1.35rem var(--titre); margin-bottom:4px; }
.etape .sous { color:var(--muted); font-size:.92rem; margin-bottom:22px; }
.champ { margin-bottom:18px; }
.champ > label:not(.certif):not(.depot), .champ > legend { display:block; font-weight:700; font-size:.88rem; margin-bottom:7px; color:#334155; }
.req { color:var(--red); }
.facultatif { color:#64748b; font-weight:500; font-size:.8rem; }
input[type=text], input[type=email], select, textarea { width:100%; padding:13px 14px; border:1.5px solid var(--border); border-radius:12px; font:500 .95rem var(--corps); color:var(--ink); background:#fff; outline:none; transition:.2s; }
input:focus, select:focus, textarea:focus { border-color:var(--teal); box-shadow:0 0 0 4px rgba(5,150,105,.12); }
textarea { resize:vertical; min-height:130px; }
.compteur { text-align:right; font-size:.78rem; color:#64748b; margin-top:4px; }
.deux { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
fieldset { border:0; }
.invalide input, .invalide select, .invalide textarea { border-color:var(--red); }
.msg-champ { display:none; color:var(--red); font-size:.82rem; font-weight:600; margin-top:6px; }
.invalide .msg-champ { display:block; }

/* Niveau d'urgence */
.pills { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; }
.pill input { position:absolute; opacity:0; pointer-events:none; }
.pill span { display:flex; align-items:center; justify-content:center; gap:8px; padding:12px; border:1.5px solid var(--border); border-radius:12px; font-weight:700; font-size:.9rem; cursor:pointer; transition:.2s; background:#fff; }
.pill span::before { content:""; width:10px; height:10px; border-radius:50%; background:currentColor; }
.pill.f span { color:#15803d; } .pill.m span { color:#b45309; } .pill.e span { color:#b91c1c; }
.pill input:checked + span { background:currentColor; border-color:currentColor; }
.pill input:checked + span b { color:#fff; }
.pill span b { color:var(--ink); font-weight:700; }
.pill input:focus-visible + span { box-shadow:0 0 0 4px rgba(5,150,105,.25); }

/* Carte */
.carte-aide { display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:8px; }
.carte-aide strong { font-size:.88rem; color:#334155; }
.btn-mini { border:1.5px solid var(--border); background:#fff; padding:7px 12px; border-radius:10px; font:700 .8rem var(--corps); cursor:pointer; color:var(--ink); transition:.2s; }
.btn-mini:hover { border-color:var(--teal); color:var(--teal-d); }
#carte { height:340px; border-radius:14px; border:1.5px solid var(--border); z-index:1; }
.point-info { font-size:.83rem; color:var(--muted); margin-top:8px; min-height:1.3em; }
.point-info.ok { color:var(--teal-d); font-weight:600; }

/* Pièces jointes */
.depot { border:2px dashed var(--border); border-radius:16px; padding:28px 18px; text-align:center; cursor:pointer; transition:.2s; background:#f8fafc; }
.depot:hover, .depot.survol { border-color:var(--teal); background:#ecfdf5; }
.depot i { font-size:1.8rem; color:var(--teal); margin-bottom:8px; }
.depot strong { display:block; font-size:.95rem; }
.depot small { color:#64748b; }
.depot input { display:none; }
.fichiers { display:grid; gap:10px; margin-top:14px; }
.fichier { display:flex; align-items:center; gap:12px; background:#fff; border:1px solid var(--border); border-radius:12px; padding:9px 12px; }
.fichier .vignette { width:44px; height:44px; border-radius:8px; object-fit:cover; background:#e2e8f0; display:grid; place-items:center; color:#b91c1c; font-size:1.2rem; flex-shrink:0; }
.fichier .nom { flex:1; min-width:0; font-size:.88rem; font-weight:600; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.fichier .nom small { display:block; color:#64748b; font-weight:500; }
.fichier button { border:0; background:#fee2e2; color:#b91c1c; width:30px; height:30px; border-radius:50%; cursor:pointer; flex-shrink:0; }
.certif { display:flex; gap:12px; align-items:flex-start; background:#f8fafc; border:1.5px solid var(--border); border-radius:12px; padding:14px; cursor:pointer; font-size:.9rem; font-weight:600; }
.certif input { width:18px; height:18px; margin-top:2px; accent-color:var(--teal); flex-shrink:0; }
.invalide .certif { border-color:var(--red); }
.piege { position:absolute; left:-9999px; width:1px; height:1px; overflow:hidden; }

/* Boutons */
.actions { display:flex; justify-content:space-between; gap:12px; margin-top:26px; padding-top:20px; border-top:1px solid #e2e8f0; }
.btn { display:inline-flex; align-items:center; justify-content:center; gap:9px; padding:13px 24px; border-radius:12px; border:0; font:800 .95rem var(--corps); cursor:pointer; transition:.2s; }
.btn-sec { background:#fff; color:var(--ink); border:1.5px solid var(--border); }
.btn-sec:hover { background:var(--bg); }
.btn-prim { background:var(--teal); color:#fff; box-shadow:0 6px 16px rgba(5,150,105,.28); margin-left:auto; }
.btn-prim:hover { background:var(--teal-d); transform:translateY(-2px); }
.btn:disabled { opacity:.65; cursor:not-allowed; transform:none; }
.alerte { display:none; margin-top:16px; padding:13px 16px; border-radius:12px; font-weight:600; font-size:.9rem; background:#fdecea; color:var(--red); border:1px solid #f5c6cb; }
.alerte.visible { display:block; }

/* Confirmation */
.succes { display:none; padding:48px 30px; text-align:center; }
.succes.visible { display:block; animation:apparait .4s ease; }
.succes .ok { width:76px; height:76px; border-radius:50%; background:var(--mint); color:var(--teal); display:grid; place-items:center; font-size:2rem; margin:0 auto 18px; }
.succes h2 { font:800 1.6rem var(--titre); margin-bottom:8px; }
.succes p { color:var(--muted); max-width:460px; margin:0 auto; }
.numero { display:inline-flex; align-items:center; gap:12px; margin:22px 0; background:#f8fafc; border:2px dashed var(--teal); border-radius:14px; padding:14px 20px; }
.numero code { font:800 1.4rem 'Outfit',monospace; letter-spacing:1.5px; color:var(--teal-d); }
.succes .liens { display:flex; gap:12px; justify-content:center; flex-wrap:wrap; margin-top:8px; }

footer { background:#020e16; color:#94a3b8; padding:30px 0; font-size:.9rem; }
footer .container { display:flex; justify-content:space-between; gap:16px; flex-wrap:wrap; }
footer a:hover { color:#6ee7b7; }

@media (max-width:980px) { .contenu { grid-template-columns:1fr; } .aside { position:static; } }
@media (max-width:620px) {
  form { padding:20px 16px; } .deux { grid-template-columns:1fr; }
  .etapes li { flex-direction:column; gap:4px; font-size:.74rem; padding:12px 4px; text-align:center; }
  .pills { grid-template-columns:1fr; }
}
</style>
<script src="js/theme.js"></script>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<?php $page = 'signalement'; include 'includes/header_public.php'; ?>

<section class="entete">
  <div class="container">
    <span class="kicker">Participation citoyenne</span>
    <h1>Signaler un problème</h1>
    <p class="intro">Manque de médicaments, structure fermée, équipement en panne, information erronée sur la carte&nbsp;: dites-nous ce que vous avez constaté. Votre signalement est transmis à l'administration, qui l'examine et vous informe de la suite donnée.</p>
    <div class="puces">
      <span class="puce"><i class="fa-solid fa-user-secret"></i> Sans compte, contact facultatif</span>
      <span class="puce"><i class="fa-solid fa-hashtag"></i> Numéro de suivi remis à l'envoi</span>
      <span class="puce"><i class="fa-solid fa-stopwatch"></i> Moins de 3 minutes</span>
    </div>
  </div>
</section>

<main class="container contenu">
  <div class="carte-form">
    <ol class="etapes" id="etapes" aria-label="Progression">
      <li class="actif" data-e="1"><span class="rond">1</span> Problème</li>
      <li data-e="2"><span class="rond">2</span> Localisation</li>
      <li data-e="3"><span class="rond">3</span> Preuves</li>
    </ol>

    <form id="formSignal" novalidate enctype="multipart/form-data">
      <!-- Piège anti-robot : invisible pour les humains -->
      <div class="piege" aria-hidden="true"><label>Site <input type="text" name="site" tabindex="-1" autocomplete="off"></label></div>

      <!-- ===== ÉTAPE 1 : PROBLÈME ===== -->
      <section class="etape visible" data-e="1">
        <h2>Informations sur le problème</h2>
        <p class="sous">Décrivez ce que vous avez constaté, le plus précisément possible.</p>

        <div class="champ" id="c-motif">
          <label for="motif">Type de problème <span class="req">*</span></label>
          <select id="motif" name="motif" required>
            <option value="">— Choisir un type de problème —</option>
            <optgroup label="Service de santé">
              <option value="medicaments">Manque de médicaments</option>
              <option value="personnel">Manque de personnel</option>
              <option value="equipements">Équipement défaillant ou manquant</option>
              <option value="hygiene">Hygiène et propreté</option>
              <option value="attente">Temps d'attente excessif</option>
              <option value="accueil">Accueil ou comportement du personnel</option>
              <option value="tarifs">Tarifs abusifs ou non affichés</option>
            </optgroup>
            <optgroup label="Information sur la carte">
              <option value="position">Position incorrecte sur la carte</option>
              <option value="fermee">Structure fermée ou déménagée</option>
              <option value="info_incorrecte">Nom ou type incorrect</option>
              <option value="info_manquante">Information manquante</option>
            </optgroup>
            <option value="autre">Autre problème</option>
          </select>
          <div class="msg-champ">Veuillez choisir un type de problème.</div>
        </div>

        <div class="champ" id="c-titre">
          <label for="titre">Titre du signalement <span class="req">*</span></label>
          <input type="text" id="titre" name="titre" maxlength="150" placeholder="Ex. : Rupture d'antipaludiques depuis deux semaines" autocomplete="off">
          <div class="msg-champ">Le titre doit contenir au moins 5 caractères.</div>
        </div>

        <div class="champ" id="c-message">
          <label for="message">Description détaillée <span class="req">*</span></label>
          <textarea id="message" name="message" maxlength="1000" placeholder="Que s'est-il passé ? Depuis quand ? Qui est concerné ?"></textarea>
          <div class="compteur"><span id="nbCar">0</span> / 1000</div>
          <div class="msg-champ">La description doit contenir au moins 5 caractères.</div>
        </div>

        <fieldset class="champ">
          <legend>Niveau d'urgence</legend>
          <div class="pills">
            <label class="pill f"><input type="radio" name="urgence" value="faible"><span><b>Faible</b></span></label>
            <label class="pill m"><input type="radio" name="urgence" value="moyen" checked><span><b>Moyen</b></span></label>
            <label class="pill e"><input type="radio" name="urgence" value="eleve"><span><b>Élevé</b></span></label>
          </div>
        </fieldset>
      </section>

      <!-- ===== ÉTAPE 2 : LOCALISATION ===== -->
      <section class="etape" data-e="2">
        <h2>Localisation</h2>
        <p class="sous">Où se situe le problème&nbsp;? Choisissez une zone, une structure, ou placez directement un point sur la carte.</p>

        <div class="deux">
          <div class="champ">
            <label for="commune">Commune</label>
            <select id="commune" name="commune"><option value="">Choisir une commune</option></select>
          </div>
          <div class="champ">
            <label for="quartier">Quartier</label>
            <select id="quartier" name="quartier"><option value="">Choisir un quartier…</option></select>
          </div>
        </div>

        <div class="champ">
          <label for="structure">Structure sanitaire concernée <span class="facultatif">(facultatif)</span></label>
          <select id="structure" name="structure_id"><option value="">Aucune / je ne sais pas</option></select>
        </div>

        <div class="champ" id="c-lieu">
          <div class="carte-aide">
            <strong><i class="fa-solid fa-location-dot" style="color:var(--teal)"></i> Localiser le problème sur la carte</strong>
            <span>
              <button type="button" class="btn-mini" id="btnPosition"><i class="fa-solid fa-crosshairs"></i> Ma position</button>
              <button type="button" class="btn-mini" id="btnRetirer"><i class="fa-regular fa-trash-can"></i> Retirer le point</button>
            </span>
          </div>
          <div id="carte" role="application" aria-label="Carte pour placer un marqueur"></div>
          <input type="hidden" name="latitude" id="latitude">
          <input type="hidden" name="longitude" id="longitude">
          <div class="point-info" id="pointInfo">Cliquez sur la carte pour placer un marqueur (vous pouvez ensuite le déplacer).</div>
          <div class="msg-champ">Indiquez au moins une commune, une structure ou un point sur la carte.</div>
        </div>
      </section>

      <!-- ===== ÉTAPE 3 : PREUVES ===== -->
      <section class="etape" data-e="3">
        <h2>Pièces justificatives</h2>
        <p class="sous">Une photo ou un document aide l'administration à vérifier le problème. Évitez toute donnée médicale personnelle.</p>

        <div class="champ">
          <label>Ajouter une photo ou un document <span class="facultatif">(facultatif)</span></label>
          <label class="depot" id="depot" for="fichiers">
            <i class="fa-solid fa-cloud-arrow-up"></i>
            <strong>Cliquez ou déposez vos fichiers ici</strong>
            <small>JPG, PNG ou PDF · 3 fichiers maximum · 5 Mo chacun</small>
            <input type="file" id="fichiers" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" multiple>
          </label>
          <div class="fichiers" id="listeFichiers"></div>
          <div class="alerte" id="alerteFichier"></div>
        </div>

        <div class="champ">
          <label for="contact">Votre contact <span class="facultatif">(facultatif — e-mail ou téléphone, pour être informé)</span></label>
          <input type="text" id="contact" name="contact" maxlength="150" placeholder="vous@exemple.com ou 77 000 00 00" autocomplete="off">
        </div>

        <div class="champ" id="c-certif">
          <label class="certif"><input type="checkbox" id="certifie" name="certifie" value="1">
            <span>Je certifie que les informations fournies sont exactes.</span></label>
          <div class="msg-champ">Vous devez certifier l'exactitude des informations.</div>
        </div>
      </section>

      <div class="alerte" id="alerteForm" role="alert"></div>

      <div class="actions">
        <button type="button" class="btn btn-sec" id="btnPrec" style="display:none"><i class="fa-solid fa-arrow-left"></i> Précédent</button>
        <button type="button" class="btn btn-prim" id="btnSuiv">Suivant <i class="fa-solid fa-arrow-right"></i></button>
        <button type="submit" class="btn btn-prim" id="btnEnvoyer" style="display:none"><i class="fa-solid fa-paper-plane"></i> Envoyer le signalement</button>
      </div>
    </form>

    <!-- Confirmation -->
    <div class="succes" id="succes">
      <div class="ok"><i class="fa-solid fa-check"></i></div>
      <h2>Merci, votre signalement est envoyé</h2>
      <p>Conservez ce numéro&nbsp;: il vous permet de suivre l'avancement du traitement.</p>
      <div class="numero"><code id="numero"></code><button type="button" class="btn-mini" id="btnCopier"><i class="fa-regular fa-copy"></i> Copier</button></div>
      <div class="liens">
        <a class="btn btn-prim" style="margin-left:0" id="lienSuivi" href="suivi.php"><i class="fa-solid fa-magnifying-glass"></i> Suivre mon signalement</a>
        <button type="button" class="btn btn-sec" id="btnNouveau">Faire un autre signalement</button>
      </div>
    </div>
  </div>

  <aside class="aside">
    <div class="bloc">
      <h3><i class="fa-solid fa-circle-info"></i> Comment ça marche</h3>
      <ul>
        <li><i class="fa-solid fa-1"></i><span><b>Décrivez</b> le problème et son niveau d'urgence.</span></li>
        <li><i class="fa-solid fa-2"></i><span><b>Localisez-le</b> par zone, structure ou sur la carte.</span></li>
        <li><i class="fa-solid fa-3"></i><span><b>Ajoutez une preuve</b> (photo ou PDF) si vous en avez une.</span></li>
        <li><i class="fa-solid fa-4"></i><span><b>Suivez</b> le traitement avec votre numéro SIG-…</span></li>
      </ul>
      <a class="lien" href="suivi.php">Déjà un signalement&nbsp;? Suivre son état →</a>
    </div>
    <div class="bloc urgence">
      <h3><i class="fa-solid fa-truck-medical"></i> Urgence vitale&nbsp;?</h3>
      <p>Ce formulaire n'est pas un service d'urgence. Pour une urgence médicale, appelez le SAMU au <b>1515</b>.</p>
    </div>
  </aside>
</main>

<footer>
  <div class="container">
    <span>© 2026–2027 · Santé Thiès · L3 Géomatique</span>
    <a href="accueil.html">← Retour à l'accueil</a>
  </div>
</footer>

<script src="lib/leaflet/dist/leaflet.js"></script>
<script>
(function () {
  'use strict';
  var $ = function (s) { return document.querySelector(s); };
  var form = $('#formSignal');
  var etape = 1;
  var carte = null, marqueur = null;
  var fichiers = [];
  var structures = [];          // propriétés + coordonnées des structures chargées
  var MAX_FICHIERS = 3, MAX_OCTETS = 5 * 1024 * 1024;

  /* ---------- Navigation entre les étapes ---------- */
  function afficher(n) {
    etape = n;
    document.querySelectorAll('.etape').forEach(function (s) { s.classList.toggle('visible', +s.dataset.e === n); });
    document.querySelectorAll('#etapes li').forEach(function (li) {
      var e = +li.dataset.e;
      li.classList.toggle('actif', e === n);
      li.classList.toggle('fait', e < n);
      li.querySelector('.rond').innerHTML = e < n ? '<i class="fa-solid fa-check"></i>' : e;
    });
    $('#btnPrec').style.display = n > 1 ? '' : 'none';
    $('#btnSuiv').style.display = n < 3 ? '' : 'none';
    $('#btnEnvoyer').style.display = n === 3 ? '' : 'none';
    $('#alerteForm').classList.remove('visible');
    if (n === 2) { initCarte(); setTimeout(function () { carte.invalidateSize(); }, 60); }
    var haut = document.querySelector('.carte-form').getBoundingClientRect().top + window.scrollY - 90;
    window.scrollTo({ top: haut, behavior: 'smooth' });
  }

  function marquer(idChamp, ok) {
    var c = document.getElementById(idChamp);
    if (c) { c.classList.toggle('invalide', !ok); }
    return ok;
  }

  function valider(n) {
    var ok = true;
    if (n === 1) {
      ok = marquer('c-motif', $('#motif').value !== '') && ok;
      ok = marquer('c-titre', $('#titre').value.trim().length >= 5) && ok;
      ok = marquer('c-message', $('#message').value.trim().length >= 5) && ok;
    }
    if (n === 2) {
      var aLieu = $('#commune').value !== '' || $('#structure').value !== '' || $('#latitude').value !== '';
      ok = marquer('c-lieu', aLieu) && ok;
    }
    if (n === 3) {
      ok = marquer('c-certif', $('#certifie').checked) && ok;
    }
    return ok;
  }

  $('#btnSuiv').addEventListener('click', function () { if (valider(etape)) { afficher(etape + 1); } });
  $('#btnPrec').addEventListener('click', function () { afficher(etape - 1); });
  ['motif', 'titre', 'message', 'certifie'].forEach(function (id) {
    $('#' + id).addEventListener('input', function () { var c = this.closest('.champ'); if (c) { c.classList.remove('invalide'); } });
    $('#' + id).addEventListener('change', function () { var c = this.closest('.champ'); if (c) { c.classList.remove('invalide'); } });
  });
  $('#message').addEventListener('input', function () { $('#nbCar').textContent = this.value.length; });

  /* ---------- Listes déroulantes : communes, quartiers, structures ---------- */
  function remplir(select, valeurs, vide) {
    select.innerHTML = '';
    select.appendChild(new Option(vide, ''));
    valeurs.forEach(function (v) { select.appendChild(new Option(v, v)); });
  }

  function chargerFiltres(commune) {
    var url = 'php/api_filtres.php' + (commune ? '?commune=' + encodeURIComponent(commune) : '');
    return fetch(url).then(function (r) { return r.json(); }).then(function (d) {
      if (!commune) { remplir($('#commune'), d.communes || [], 'Choisir une commune'); }
      remplir($('#quartier'), d.quartiers || [], 'Choisir un quartier…');
    }).catch(function () {});
  }

  function chargerStructures() {
    var p = [];
    if ($('#commune').value) { p.push('commune=' + encodeURIComponent($('#commune').value)); }
    if ($('#quartier').value) { p.push('quartier=' + encodeURIComponent($('#quartier').value)); }
    return fetch('php/api_structures.php' + (p.length ? '?' + p.join('&') : ''))
      .then(function (r) { return r.json(); }).then(function (d) {
        var sel = $('#structure'), ancienne = sel.value;
        sel.innerHTML = '';
        sel.appendChild(new Option('Aucune / je ne sais pas', ''));
        structures = [];
        (d.features || []).forEach(function (f) {
          var pr = f.properties || {};
          var c = f.geometry && f.geometry.coordinates;
          structures.push({ id: String(pr.id), commune: pr.commune || '', quartier: pr.quartier || '', lat: c ? c[1] : null, lng: c ? c[0] : null });
          sel.appendChild(new Option((pr.nom || 'Structure') + (pr.type ? ' (' + pr.type + ')' : ''), pr.id));
        });
        if (ancienne && structures.some(function (s) { return s.id === ancienne; })) { sel.value = ancienne; }
      }).catch(function () {});
  }

  $('#commune').addEventListener('change', function () {
    $('#c-lieu').classList.remove('invalide');
    chargerFiltres(this.value).then(chargerStructures);
  });
  $('#quartier').addEventListener('change', function () { $('#c-lieu').classList.remove('invalide'); chargerStructures(); });
  $('#structure').addEventListener('change', function () {
    $('#c-lieu').classList.remove('invalide');
    var s = structures.filter(function (x) { return x.id === $('#structure').value; })[0];
    if (s && s.lat !== null) {
      initCarte();
      carte.setView([s.lat, s.lng], 16);
      if (!marqueur) { placer(L.latLng(s.lat, s.lng), 'Point placé sur la structure : déplacez-le si le problème est ailleurs.'); }
    }
  });

  /* ---------- Carte ---------- */
  function initCarte() {
    if (carte) { return; }
    L.Icon.Default.imagePath = 'lib/leaflet/dist/images/';
    carte = L.map('carte').setView([14.79, -16.93], 12);   // Thiès
    L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
      subdomains: 'abcd', maxZoom: 19, attribution: '&copy; OpenStreetMap &copy; CARTO'
    }).addTo(carte);
    carte.on('click', function (e) { placer(e.latlng); });
  }

  function placer(ll, texte) {
    if (!marqueur) {
      marqueur = L.marker(ll, { draggable: true }).addTo(carte);
      marqueur.on('dragend', function () { maj(marqueur.getLatLng()); });
    } else { marqueur.setLatLng(ll); }
    maj(ll, texte);
  }

  function maj(ll, texte) {
    $('#latitude').value = ll.lat.toFixed(6);
    $('#longitude').value = ll.lng.toFixed(6);
    $('#c-lieu').classList.remove('invalide');
    var info = $('#pointInfo');
    info.className = 'point-info ok';
    info.textContent = texte || ('Point placé : ' + ll.lat.toFixed(5) + ', ' + ll.lng.toFixed(5) + ' (déplaçable).');
  }

  $('#btnRetirer').addEventListener('click', function () {
    if (marqueur) { carte.removeLayer(marqueur); marqueur = null; }
    $('#latitude').value = ''; $('#longitude').value = '';
    var info = $('#pointInfo');
    info.className = 'point-info';
    info.textContent = 'Cliquez sur la carte pour placer un marqueur (vous pouvez ensuite le déplacer).';
  });

  $('#btnPosition').addEventListener('click', function () {
    var info = $('#pointInfo');
    if (!navigator.geolocation) { info.className = 'point-info'; info.textContent = 'La géolocalisation n\'est pas disponible sur cet appareil.'; return; }
    info.className = 'point-info'; info.textContent = 'Recherche de votre position…';
    navigator.geolocation.getCurrentPosition(function (p) {
      initCarte();
      var ll = L.latLng(p.coords.latitude, p.coords.longitude);
      carte.setView(ll, 16);
      placer(ll);
    }, function () {
      info.className = 'point-info'; info.textContent = 'Position refusée ou introuvable : cliquez directement sur la carte.';
    }, { enableHighAccuracy: true, timeout: 10000 });
  });

  /* ---------- Pièces jointes ---------- */
  function alerteFichier(msg) {
    var a = $('#alerteFichier');
    a.textContent = msg || '';
    a.classList.toggle('visible', !!msg);
  }
  function taille(o) { return o > 1048576 ? (o / 1048576).toFixed(1) + ' Mo' : Math.max(1, Math.round(o / 1024)) + ' Ko'; }

  function ajouterFichiers(liste) {
    alerteFichier('');
    Array.prototype.forEach.call(liste, function (f) {
      var ext = (f.name.split('.').pop() || '').toLowerCase();
      var typeOk = ['image/jpeg', 'image/png', 'application/pdf'].indexOf(f.type) !== -1 && ['jpg', 'jpeg', 'png', 'pdf'].indexOf(ext) !== -1;
      if (!typeOk) { alerteFichier('« ' + f.name + ' » refusé : formats acceptés JPG, PNG ou PDF.'); return; }
      if (f.size > MAX_OCTETS) { alerteFichier('« ' + f.name + ' » dépasse 5 Mo.'); return; }
      if (fichiers.length >= MAX_FICHIERS) { alerteFichier('3 fichiers au maximum.'); return; }
      fichiers.push(f);
    });
    dessiner();
  }

  function dessiner() {
    var zone = $('#listeFichiers');
    zone.innerHTML = '';
    fichiers.forEach(function (f, i) {
      var li = document.createElement('div'); li.className = 'fichier';
      var vig;
      if (f.type === 'application/pdf') { vig = document.createElement('div'); vig.className = 'vignette'; vig.innerHTML = '<i class="fa-solid fa-file-pdf"></i>'; }
      else { vig = document.createElement('img'); vig.className = 'vignette'; vig.alt = ''; vig.src = URL.createObjectURL(f); }
      var nom = document.createElement('div'); nom.className = 'nom';
      nom.textContent = f.name;
      var pt = document.createElement('small'); pt.textContent = taille(f.size); nom.appendChild(pt);
      var b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Retirer ' + f.name); b.innerHTML = '<i class="fa-solid fa-xmark"></i>';
      b.addEventListener('click', function () { fichiers.splice(i, 1); alerteFichier(''); dessiner(); });
      li.appendChild(vig); li.appendChild(nom); li.appendChild(b); zone.appendChild(li);
    });
  }

  $('#fichiers').addEventListener('change', function () { ajouterFichiers(this.files); this.value = ''; });
  var depot = $('#depot');
  ['dragenter', 'dragover'].forEach(function (ev) { depot.addEventListener(ev, function (e) { e.preventDefault(); depot.classList.add('survol'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { depot.addEventListener(ev, function (e) { e.preventDefault(); depot.classList.remove('survol'); }); });
  depot.addEventListener('drop', function (e) { ajouterFichiers(e.dataTransfer.files); });

  /* ---------- Envoi ---------- */
  function erreur(msg) { var a = $('#alerteForm'); a.textContent = msg; a.classList.add('visible'); }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!valider(1)) { afficher(1); return; }
    if (!valider(2)) { afficher(2); return; }
    if (!valider(3)) { return; }

    var fd = new FormData();
    fd.append('formulaire', 'complet');
    ['site', 'motif', 'titre', 'message', 'commune', 'quartier', 'latitude', 'longitude', 'contact'].forEach(function (n) {
      fd.append(n, form.elements[n].value);
    });
    fd.append('urgence', (form.querySelector('input[name=urgence]:checked') || {}).value || 'moyen');
    fd.append('certifie', '1');
    var sid = $('#structure').value;
    fd.append('structure_id', sid);
    if (sid) {
      var s = structures.filter(function (x) { return x.id === sid; })[0];
      if (s) {
        if (!fd.get('commune')) { fd.set('commune', s.commune); }
        if (!fd.get('quartier')) { fd.set('quartier', s.quartier); }
      }
    }
    fichiers.forEach(function (f) { fd.append('pieces[]', f, f.name); });

    var btn = $('#btnEnvoyer');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Envoi en cours…';
    $('#alerteForm').classList.remove('visible');

    fetch('php/api_signalement.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json().catch(function () { return { erreur: 'Réponse inattendue du serveur.' }; }); })
      .then(function (d) {
        if (d.succes && d.numero) { confirmer(d.numero); }
        else if (d.succes) { erreur('Signalement reçu.'); }
        else { erreur(d.erreur || 'Une erreur est survenue.'); }
      })
      .catch(function () { erreur('Impossible de contacter le serveur. Vérifiez votre connexion et réessayez.'); })
      .then(function () { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Envoyer le signalement'; });
  });

  function confirmer(numero) {
    form.style.display = 'none';
    $('#etapes').style.display = 'none';
    $('#numero').textContent = numero;
    $('#lienSuivi').href = 'suivi.php?q=' + encodeURIComponent(numero);
    $('#succes').classList.add('visible');
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  $('#btnCopier').addEventListener('click', function () {
    var n = $('#numero').textContent, b = this;
    var fait = function () { b.innerHTML = '<i class="fa-solid fa-check"></i> Copié'; setTimeout(function () { b.innerHTML = '<i class="fa-regular fa-copy"></i> Copier'; }, 1800); };
    if (navigator.clipboard) { navigator.clipboard.writeText(n).then(fait); }
  });

  $('#btnNouveau').addEventListener('click', function () { location.reload(); });

  /* ---------- Démarrage ---------- */
  chargerFiltres('').then(chargerStructures);
})();
</script>
</body>
</html>