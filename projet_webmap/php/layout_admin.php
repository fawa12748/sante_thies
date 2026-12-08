<?php
/*
 * Gabarit commun des pages d'administration.
 * Barre latérale + barre du haut FIXES (identiques sur toutes les pages) : seul le contenu défile.
 *
 * Utilisation dans une page :
 *
 *   require 'php/config.php';
 *   require 'php/auth.php';
 *   if (!estAdmin()) { header('Location: login.php'); exit; }
 *   require 'php/layout_admin.php';
 *
 *   debutAdmin('Gestion des quartiers', '68 quartier(s)', 'quartiers');
 *   ?>
 *   ... le contenu de la page ...
 *   <?php finAdmin();
 *
 * debutAdmin() écrit le début du document (doctype, <head>, barre latérale, barre du haut)
 * ainsi que le titre de la page. La page ne doit donc plus contenir son propre
 * <html>, <head>, <body>, sa barre latérale ni son <h1>.
 * Le 3e paramètre indique l'entrée du menu à mettre en évidence.
 */

if (!function_exists('h')) {
    function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

function debutAdmin($titre, $sousTitre = '', $actif = '') {
    $nom = (string)($_SESSION['utilisateur'] ?? 'admin');
    $ini = mb_strtoupper(mb_substr($nom, 0, 2));

    // [clé, lien, icône, libellé] ; une seule valeur = titre de groupe
    $menu = [
        ['Principal'],
        ['apercu',        'admin.php',                 'fa-table-cells-large',    'Tableau de bord'],
        ['carte',         'index.html',                'fa-map-location-dot',     'Carte'],
        ['Gestion'],
        ['structures',    'admin.php#structures',      'fa-hospital',             'Structures'],
        ['quartiers',     'quartiers.php',             'fa-map',                  'Quartiers'],
        ['actualites',    'admin_actualites.php',      'fa-newspaper',            'Actualités'],
        ['equipements',   'equipements.php',           'fa-screwdriver-wrench',   'Équipements'],
        ['signalements',  'admin.php#signalements',    'fa-triangle-exclamation', 'Signalements'],
        ['messages',      'admin.php#messages',        'fa-regular fa-envelope',  'Messages'],
        ['Comptes'],
        ['utilisateurs',  'utilisateurs.php',          'fa-user-shield',          'Administrateurs'],
        ['gestionnaires', 'gestionnaires.php',         'fa-users-gear',           'Gestionnaires'],
        ['Analyse'],
        ['statistiques',  'tableau_bord.php',          'fa-chart-line',           'Statistiques'],
        ['historique',    'admin.php#historique',      'fa-clock-rotate-left',    'Historique'],
        ['Système'],
        ['parametres',    'parametres.php',            'fa-gear',                 'Paramètres'],
        ['sauvegarde',    'export_sql.php',            'fa-database',             'Sauvegarde SQL'],
    ];
    // N'affiche que les pages qui existent réellement (évite les erreurs « Not Found »)
    $racine = dirname(__DIR__);
    $existe = function ($lien) use ($racine) { return is_file($racine . '/' . strtok($lien, '#')); };
    $filtre = [];
    foreach ($menu as $m) {
        if (count($m) === 1) { $filtre[] = $m; continue; }
        if ($existe($m[1])) { $filtre[] = $m; }
    }
    $menu = [];
    foreach ($filtre as $i => $m) {   // retire aussi les titres de groupe devenus vides
        if (count($m) === 1 && (!isset($filtre[$i + 1]) || count($filtre[$i + 1]) === 1)) { continue; }
        $menu[] = $m;
    }
    $lienCompte = function ($fichier, $icone, $libelle) use ($existe) {
        return $existe($fichier) ? '<a href="' . h($fichier) . '"><i class="' . h($icone) . '"></i> ' . h($libelle) . '</a>' : '';
    };
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titre) ?> · Santé Thiès</title>
<?php require __DIR__ . '/style_admin.php'; ?>
<style>
/* ===== Barre latérale fixe ===== */
html, body { height:100%; }
.sidebar { position:fixed; top:0; bottom:0; left:0; width:var(--sw); overflow:hidden; display:flex; flex-direction:column; z-index:300; transition:transform .25s; }
.sidebar .brand { padding:16px 16px 14px; border-bottom:1px solid rgba(255,255,255,.07); }
.sidebar .brand .logo { width:38px; height:38px; border-radius:50%; background:#fff; display:grid; place-items:center; padding:2px; flex-shrink:0; }
.sidebar .brand .logo img { width:100%; height:100%; object-fit:contain; border-radius:50%; }
.sidebar .brand b { display:block; font-size:.95rem; line-height:1.15; color:#fff; }
.sidebar .brand small { font-size:.7rem; font-weight:500; color:var(--side-txt); }
.sidebar .menu { scrollbar-width:thin; scrollbar-color:#27465a transparent; }
.sidebar .menu i { width:18px; text-align:center; font-size:.9rem; }
.sidebar .side-bas { padding:8px 10px 12px; border-top:1px solid rgba(255,255,255,.07); }
.sidebar .side-bas a { display:flex; align-items:center; gap:11px; padding:9px 11px; border-radius:9px; color:var(--side-txt); text-decoration:none; font-weight:500; font-size:.86rem; }
.sidebar .side-bas a:hover { background:rgba(214,69,69,.16); color:#ff9a9a; }

/* ===== Barre du haut fixe (identique à admin.php) ===== */
.main { margin-left:var(--sw); min-height:100%; }
.topbar { position:sticky; top:0; z-index:200; display:flex; align-items:center; gap:14px; min-height:66px; padding:10px 28px; background:#fff; border-bottom:1px solid var(--border); box-shadow:0 4px 16px rgba(15,31,46,.05); }
.topbar::after { content:""; position:absolute; left:0; right:0; bottom:-1px; height:2px; background:linear-gradient(90deg,var(--accent),var(--brand) 40%,transparent 80%); }
.burger { display:none; border:0; background:none; font-size:1.25rem; cursor:pointer; color:var(--ink); }
.fil { display:flex; align-items:center; gap:12px; min-width:0; }
.fil-ico { width:40px; height:40px; border-radius:12px; background:#dff6f9; color:var(--brand); display:grid; place-items:center; font-size:1rem; flex-shrink:0; }
.fil b { display:block; font-size:.95rem; font-weight:700; line-height:1.2; }
.fil small { display:flex; align-items:center; gap:6px; color:var(--muted); font-size:.76rem; }
.fil small i { font-size:.55rem; }
.fil small .vue { color:var(--brand); font-weight:700; }
.topbar-droite { margin-left:auto; display:flex; align-items:center; gap:10px; }
.sep { width:1px; height:28px; background:var(--border); }
.btn-nouveau { padding:9px 16px; box-shadow:0 4px 12px rgba(14,143,156,.28); }
.cloche { position:relative; width:40px; height:40px; border:1px solid var(--border); border-radius:12px; background:#fff; padding:0; display:grid; place-items:center; font-size:1.05rem; color:var(--muted); cursor:pointer; }
.cloche:hover { background:#f4f8fa; border-color:#cdd7e0; }
.cloche.has-notif { color:var(--red); }
.cloche .pt { position:absolute; top:-6px; right:-6px; min-width:17px; height:17px; padding:0 4px; border-radius:9px; background:var(--red); color:#fff; font-size:.64rem; font-weight:700; display:none; place-items:center; border:2px solid #fff; }
.compte { position:relative; }
.compte-btn { display:flex; align-items:center; gap:9px; padding:4px 10px 4px 4px; border:1px solid var(--border); border-radius:30px; background:#fff; cursor:pointer; }
.compte-btn:hover { background:#f4f8fa; }
.avatar { width:34px; height:34px; border-radius:50%; background:var(--side); color:#fff; display:grid; place-items:center; font-weight:700; font-size:.78rem; }
.compte-btn .qui { text-align:left; line-height:1.2; }
.qui b { display:block; font-size:.84rem; } .qui small { font-size:.72rem; color:var(--muted); }
.menu-compte { display:none; position:absolute; right:0; top:calc(100% + 8px); min-width:210px; background:#fff; border:1px solid var(--border); border-radius:12px; box-shadow:0 12px 30px rgba(15,31,46,.14); padding:6px; z-index:400; }
.menu-compte.show { display:block; }
.menu-compte a { display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:8px; text-decoration:none; font-size:.86rem; font-weight:500; color:var(--ink); }
.menu-compte a i { width:16px; color:var(--muted); text-align:center; }
.menu-compte a:hover { background:#f1f5f9; }

.contenu { padding:26px 32px 56px; max-width:1240px; }
.page-titre { margin-bottom:22px; }
.page-titre h1 { margin:0 0 4px; }
.page-titre p { margin:0; }

@media (max-width:900px) {
  .sidebar { display:flex; transform:translateX(-100%); }
  .sidebar.ouvert { transform:none; box-shadow:0 0 0 100vmax rgba(6,20,30,.5); }
  .main { margin-left:0; }
  .topbar { padding:10px 14px; } .burger { display:block; } .compte-btn .qui { display:none; }
  .contenu { padding:18px 16px 40px; }
}
@media (max-width:640px) { .btn-nouveau span, .sep, .fil small { display:none; } .btn-nouveau { padding:10px 12px; } }
@media print { .sidebar, .topbar { display:none !important; } .main { margin:0; } }
</style>
<script src="js/theme.js"></script>

<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>

<aside class="sidebar" id="sidebar">
  <a href="admin.php" class="brand">
    <span class="logo"><img src="images/logo.png" alt="Logo Santé Thiès"></span>
    <span><b>SANTÉ THIÈS</b><small>Espace administration</small></span>
  </a>
  <nav class="menu">
    <?php foreach ($menu as $m): ?>
      <?php if (count($m) === 1): ?>
        <div class="menu-titre"><?= h($m[0]) ?></div>
      <?php else: ?>
        <a href="<?= h($m[1]) ?>" <?= $m[0] === $actif ? 'class="actif" aria-current="page"' : '' ?>><i class="<?= strpos($m[2], 'fa-regular') === 0 ? '' : 'fa-solid ' ?><?= h($m[2]) ?>"></i> <?= h($m[3]) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>
  <div class="side-bas"><a href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i> Déconnexion</a></div>
</aside>

<div class="main">
  <header class="topbar">
    <button class="burger" type="button" aria-label="Ouvrir le menu" onclick="document.getElementById('sidebar').classList.toggle('ouvert')"><i class="fa-solid fa-bars"></i></button>
    <div class="fil">
      <span class="fil-ico"><i class="fa-regular fa-calendar"></i></span>
      <div><b id="fil-date">&nbsp;</b><small>Administration <i class="fa-solid fa-chevron-right"></i> <span class="vue"><?= h($titre) ?></span></small></div>
    </div>
    <div class="topbar-droite">
      <a href="ajout.php" class="btn btn-p btn-nouveau"><i class="fa-solid fa-plus"></i> <span>Nouvelle structure</span></a>
      <span class="sep"></span>
      <a class="cloche" id="cloche-icon" href="admin.php#messages" title="Messages" aria-label="Notifications"><i class="fa-regular fa-bell"></i><span class="pt" id="cloche-badge">0</span></a>
      <span class="sep"></span>
      <div class="compte" id="compte">
        <button class="compte-btn" id="compte-btn" type="button" aria-haspopup="true">
          <span class="avatar"><?= h($ini) ?></span>
          <span class="qui"><b><?= h($nom) ?></b><small>Administrateur</small></span>
          <i class="fa-solid fa-chevron-down" style="font-size:.65rem;color:var(--muted)"></i>
        </button>
        <div class="menu-compte" id="menu-compte">
          <?= $lienCompte('profil.php', 'fa-regular fa-user', 'Mon profil') ?>
          <?= $lienCompte('parametres.php', 'fa-solid fa-gear', 'Paramètres') ?>
          <?= $lienCompte('securite.php', 'fa-solid fa-shield-halved', 'Sécurité') ?>
        </div>
      </div>
    </div>
  </header>
  <main class="contenu" onclick="document.getElementById('sidebar').classList.remove('ouvert')">
    <div class="page-titre">
      <h1><?= h($titre) ?></h1>
      <?php if ($sousTitre !== ''): ?><p><?= h($sousTitre) ?></p><?php endif; ?>
    </div>
<?php
}

function finAdmin() {
    ?>
  </main>
</div>
<script>
(function () {
    var d = new Date().toLocaleDateString('fr-FR', { weekday:'long', day:'numeric', month:'long', year:'numeric' });
    document.getElementById('fil-date').textContent = d.charAt(0).toUpperCase() + d.slice(1);

    var menu = document.getElementById('menu-compte');
    document.getElementById('compte-btn').addEventListener('click', function (e) { e.stopPropagation(); menu.classList.toggle('show'); });
    document.addEventListener('click', function () { menu.classList.remove('show'); });

    function notifications() {
        fetch('php/api_notifications.php').then(function (r) { return r.json(); }).then(function (data) {
            var badge = document.getElementById('cloche-badge'), cloche = document.getElementById('cloche-icon');
            if (data.total > 0) { badge.textContent = data.total; badge.style.display = 'grid'; cloche.classList.add('has-notif'); }
            else { badge.style.display = 'none'; cloche.classList.remove('has-notif'); }
        }).catch(function () {});
    }
    notifications();
    setInterval(notifications, 30000);
})();
</script>
</body>
</html>
<?php
}