<?php
/* Menu latéral commun aux pages d'administration.
   Utilisation : <?php $pageActive = 'dashboard'; require 'php/menu.php'; ?> juste après <body>,
   puis fermer </div> (le conteneur .sb-contenu) avant </body>.
   Valeurs de $pageActive : dashboard, structures, quartiers, utilisateurs, garde, actualites, equipements, horaires, signalements, messages, historique, parametres */
$pageActive = $pageActive ?? 'dashboard';
if (!isset($pdo)) { require_once __DIR__ . '/config.php'; }
$sbn = function ($sql) use ($pdo) { try { return (int)$pdo->query($sql)->fetchColumn(); } catch (Exception $e) { return 0; } };
$sbSig = $sbn("SELECT COUNT(*) FROM signalements WHERE statut = 'nouveau'");
$sbPanne = $sbn("SELECT COUNT(*) FROM equipement WHERE etat = 'en_panne'");
$sbEmp = $sbn("SELECT COUNT(*) FROM garde_empechement WHERE statut = 'en_attente'");
$sbMsg = $sbn("SELECT COUNT(*) FROM messages_contact WHERE lu = false");
$sbNotif = $sbSig + $sbMsg;
$sbLienNotif = ($sbMsg > 0) ? 'admin.php#messages' : 'admin.php#signalements';
// Date du jour en français (heure de Dakar)
$sbJ = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
$sbM = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
$sbNow = new DateTime('now', new DateTimeZone('Africa/Dakar'));
$sbDate = $sbJ[(int)$sbNow->format('w')] . ' ' . $sbNow->format('j') . ' ' . $sbM[(int)$sbNow->format('n') - 1] . ' ' . $sbNow->format('Y');
$sbNom = $_SESSION['utilisateur'] ?? 'Administrateur';

$SB_IC = [
 'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
 'build' => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2"/>',
 'map' => '<path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/>',
 'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.5a3.5 3.5 0 010 7M18 14.5c2 .7 3.5 2.6 3.5 5.5"/>',
 'user' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.6 3.1-6 7-6s7 2.4 7 6"/>',
 'check' => '<rect x="3.5" y="3.5" width="17" height="17" rx="3"/><path d="M8 12l3 3 5-6"/>',
 'chart' => '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>',
 'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
 'moon' => '<path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/>',
 'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1L7 17M17 7l2.1-2.1"/>',
 'tool' => '<path d="M14.5 6.5a4 4 0 005 5L21 13l-8 8-4-4 8-8z"/><path d="M3 21l4-4"/>',
 'shield' => '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
 'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
 'news' => '<path d="M4 5h13a1 1 0 011 1v13H6a2 2 0 01-2-2V5z"/><path d="M18 9h2v8a2 2 0 01-2 2M8 9h6M8 13h6M8 16h4"/>',
 'cal' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4M8 14h2M12 14h2M8 17h2"/>',
 'out' => '<path d="M9 4H5a1 1 0 00-1 1v14a1 1 0 001 1h4"/><path d="M16 8l4 4-4 4M20 12H9"/>',
];
/* [clé, libellé, lien, icône, pastille] : adaptez les liens si vos pages portent d'autres noms */
$SB_MENU = [
 ['dashboard', 'Tableau de bord', 'tableau_bord.php', 'home', 0],
 ['structures', 'Gestion des structures', 'admin.php#structures', 'build', 0],
 ['quartiers', 'Gestion des quartiers', 'quartiers.php', 'map', 0],
 ['utilisateurs', 'Gestion des utilisateurs', 'utilisateurs.php', 'users', 0],
 ['garde', 'Pharmacies de garde', 'garde.php', 'moon', $sbEmp],
 ['actualites', 'Actualités', 'admin_actualites.php', 'news', 0],
 ['equipements', 'Équipements', 'equipements.php', 'tool', $sbPanne],
 ['horaires', 'Horaires et spécialités', 'horaires.php', 'cal', 0],
 ['signalements', 'Validation des données', 'admin.php#signalements', 'check', $sbSig],
 ['messages', 'Messages', 'admin.php#messages', 'mail', 0],
 ['historique', 'Historique', 'admin.php#historique', 'clock', 0],
 ['parametres', 'Paramètres', 'parametres.php', 'gear', 0],
];
$sbIco = function ($k) use ($SB_IC) { return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $SB_IC[$k] . '</svg>'; };
?>
<style>
 .sb-side { position:fixed; inset:0 auto 0 0; width:290px; background:#0b1b2e; color:#cbd5e1; display:flex; flex-direction:column; padding:20px 12px; z-index:1500; overflow-y:auto; transition:transform .2s; font-family:'Inter',system-ui,sans-serif; }
 .sb-logo { display:flex; align-items:center; gap:12px; text-decoration:none; color:#fff; font-weight:700; font-size:1.02rem; line-height:1.2; padding:2px 8px 20px; }
 .sb-logo .i { width:40px; height:40px; border-radius:10px; background:#fff; padding:3px; display:grid; place-items:center; flex:none; }
 .sb-logo img { width:100%; height:100%; object-fit:contain; }
 .sb-logo small { display:block; color:#8aa0b5; font-weight:500; font-size:.75rem; }
 .sb-menu { list-style:none; margin:0; padding:0; display:grid; gap:4px; flex:1; align-content:start; }
 .sb-menu a, .sb-bas a { display:flex; align-items:center; gap:12px; padding:11px 12px; border-radius:10px; color:#d5deea; text-decoration:none; font-weight:500; font-size:.92rem; line-height:1.3; white-space:nowrap; }
 .sb-menu a svg, .sb-bas a svg { flex:none; width:20px; height:20px; }
 .sb-menu a:focus-visible, .sb-bas a:focus-visible { outline:2px solid #60a5fa; outline-offset:-2px; }
 .sb-menu a:hover { background:rgba(255,255,255,.07); color:#fff; }
 .sb-menu a.actif { background:#1d6df2; color:#fff; font-weight:600; }
 .sb-bulle { margin-left:auto; min-width:22px; padding:1px 7px; border-radius:999px; background:#ef4444; color:#fff; font-size:.74rem; font-weight:700; text-align:center; }
 .sb-bas { border-top:1px solid rgba(255,255,255,.1); margin-top:14px; padding-top:12px; }
 .sb-bas a:hover { background:rgba(255,255,255,.07); color:#fff; }
 .sb-bas a.actif { background:#1d6df2; color:#fff; font-weight:600; }
 .sb-bas a.sortie:hover { background:rgba(239,68,68,.15); color:#fecaca; }
 .sb-contenu { margin-left:290px; }
 .sb-barre, .sb-voile { display:none; }
 @media (max-width:900px) {
   .sb-side { transform:translateX(-100%); } .sb-side.ouvert { transform:none; box-shadow:0 0 40px rgba(0,0,0,.4); }
   .sb-contenu { margin-left:0; }
   .sb-barre { display:flex; align-items:center; gap:12px; background:#0b1b2e; color:#fff; padding:10px 16px; position:sticky; top:0; z-index:1400; font-weight:700; font-family:'Inter',system-ui,sans-serif; }
   .sb-barre button { background:none; border:1px solid rgba(255,255,255,.25); color:#fff; border-radius:8px; padding:6px 10px; font-size:1.1rem; cursor:pointer; }
   .sb-voile.ouvert { display:block; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:1450; }
 }
 .sb-top { display:flex; justify-content:flex-end; align-items:center; gap:16px; background:#fff; border-bottom:1px solid #e2e8f0; padding:10px 28px; position:sticky; top:0; z-index:1300; font-family:'Inter',system-ui,sans-serif; }
 .sb-date { color:#64748b; font-size:.88rem; font-weight:500; margin-right:auto; text-transform:capitalize; }
 .sb-cloche { position:relative; display:grid; place-items:center; width:40px; height:40px; border-radius:10px; border:1px solid #e2e8f0; background:#fff; color:#0f172a; text-decoration:none; }
 .sb-cloche:hover { background:#f1f5f9; }
 .sb-cloche .sb-bulle { position:absolute; top:-6px; right:-6px; margin:0; }
 .sb-compte { position:relative; }
 .sb-compte > button { display:flex; align-items:center; gap:8px; background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:8px 14px; font:600 .9rem 'Inter',sans-serif; color:#0f172a; cursor:pointer; }
 .sb-compte > button:hover { background:#f1f5f9; }
 .sb-menu-compte { display:none; position:absolute; right:0; top:calc(100% + 8px); min-width:210px; background:#fff; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 10px 30px rgba(15,23,42,.15); padding:6px; }
 .sb-menu-compte.ouvert { display:block; }
 .sb-menu-compte a { display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:8px; color:#0f172a; text-decoration:none; font-size:.9rem; font-weight:500; }
 .sb-menu-compte a:hover { background:#f1f5f9; }
 .sb-menu-compte a.sortie { color:#b91c1c; }
 .sb-menu-compte hr { border:0; border-top:1px solid #e2e8f0; margin:4px 0; }
 @media (max-width:900px) { .sb-top { padding:8px 14px; top:46px; } .sb-date { display:none; } .sb-top { justify-content:flex-end; } }
 @media print { .sb-side, .sb-barre, .sb-voile, .sb-top { display:none !important; } .sb-contenu { margin:0; } }
</style>
<aside class="sb-side" id="sbSide">
  <a href="accueil.html" class="sb-logo"><span class="i"><img src="images/logo.png" alt="Logo"></span><span>Santé Thiès<small>Espace administration</small></span></a>
  <nav aria-label="Navigation principale">
    <ul class="sb-menu">
      <?php foreach ($SB_MENU as $m): ?>
        <li><a href="<?= htmlspecialchars($m[2]) ?>" data-cle="<?= $m[0] ?>"<?= $m[0] === $pageActive ? ' class="actif" aria-current="page"' : '' ?>><?= $sbIco($m[3]) ?><span><?= htmlspecialchars($m[1]) ?></span><?php if ($m[4] > 0): ?><span class="sb-bulle"><?= (int)$m[4] ?></span><?php endif; ?></a></li>
      <?php endforeach; ?>
    </ul>
  </nav>
  <div class="sb-bas"><a href="profil.php" data-cle="profil"<?= $pageActive === 'profil' ? ' class="actif" aria-current="page"' : '' ?>><?= $sbIco('user') ?><span>Mon profil</span></a><a href="securite.php" data-cle="securite"<?= $pageActive === 'securite' ? ' class="actif" aria-current="page"' : '' ?>><?= $sbIco('shield') ?><span>Sécurité</span></a><a href="index.html"><?= $sbIco('map') ?><span>Voir la carte</span></a><a href="logout.php" class="sortie"><?= $sbIco('out') ?><span>Se déconnecter</span></a></div>
</aside>
<div class="sb-voile" id="sbVoile"></div>
<div class="sb-contenu">
<div class="sb-barre"><button type="button" id="sbBurger" aria-label="Ouvrir le menu">&#9776;</button>Santé Thiès</div>
<div class="sb-top">
  <span class="sb-date"><?= htmlspecialchars($sbDate) ?></span>
  <a class="sb-cloche" href="<?= htmlspecialchars($sbLienNotif) ?>" title="Notifications : <?= (int)$sbNotif ?> à traiter" aria-label="Notifications">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0112 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 21a2 2 0 004 0"/></svg>
    <?php if ($sbNotif > 0): ?><span class="sb-bulle"><?= (int)$sbNotif ?></span><?php endif; ?>
  </a>
  <div class="sb-compte" id="sbCompte">
    <button type="button" id="sbCompteBtn" aria-haspopup="true" aria-expanded="false"><?= $sbIco('user') ?> <?= htmlspecialchars($sbNom) ?> <span aria-hidden="true">&#9662;</span></button>
    <div class="sb-menu-compte" id="sbCompteMenu">
      <a href="profil.php"><?= $sbIco('user') ?> Mon profil</a>
      <a href="securite.php"><?= $sbIco('shield') ?> Sécurité</a>
      <hr>
      <a href="logout.php" class="sortie"><?= $sbIco('out') ?> Déconnexion</a>
    </div>
  </div>
</div>
<script>
(function () {
  var s = document.getElementById('sbSide'), v = document.getElementById('sbVoile');
  function tg() { s.classList.toggle('ouvert'); v.classList.toggle('ouvert'); }
  document.getElementById('sbBurger').onclick = tg; v.onclick = tg;
  s.addEventListener('click', function (e) { if (e.target.closest('a')) { s.classList.remove('ouvert'); v.classList.remove('ouvert'); } });
  var cb = document.getElementById('sbCompteBtn'), cm = document.getElementById('sbCompteMenu');
  if (cb && cm) {
    cb.addEventListener('click', function (e) { e.stopPropagation(); var o = cm.classList.toggle('ouvert'); cb.setAttribute('aria-expanded', o ? 'true' : 'false'); });
    document.addEventListener('click', function (e) { if (!cm.contains(e.target)) { cm.classList.remove('ouvert'); cb.setAttribute('aria-expanded', 'false'); } });
  }
  /* Met en surbrillance l'entrée du menu correspondant à l'onglet affiché */
  window.marquerMenu = function (cle) {
    var liens = s.querySelectorAll('.sb-menu a'), trouve = false;
    liens.forEach(function (a) { if (a.dataset.cle === cle) trouve = true; });
    if (!trouve) return;
    liens.forEach(function (a) { a.classList.toggle('actif', a.dataset.cle === cle); });
  };
})();
</script>
<script src="js/chatbot.js?v=3" defer></script>