<?php
/* En-tête public commun à toutes les pages (même menu que accueil.html).
   Utilisation, au début du <body> de la page :
       <?php $page = 'actualites'; include 'includes/header_public.php'; ?>
   Valeurs de $page : accueil | carte | garde | analyses | horaires | signalement | actualites | apropos | contact
*/
// Si la page a déjà affiché du contenu sans démarrer la session, on ne tente pas de la démarrer
// (sinon PHP affiche des « Warning ») : le menu s'affiche alors en mode visiteur.
if (session_status() === PHP_SESSION_NONE && headers_sent()) {
    if (!function_exists('estConnecte'))     { function estConnecte()     { return false; } }
    if (!function_exists('estAdmin'))        { function estAdmin()        { return false; } }
    if (!function_exists('estGestionnaire')) { function estGestionnaire() { return false; } }
} else {
    require_once __DIR__ . '/../php/auth.php';
}
$page = $page ?? '';
$connecte = function_exists('estConnecte') && estConnecte();
$admin    = $connecte && function_exists('estAdmin') && estAdmin();
$nom      = $connecte ? (string)($_SESSION['utilisateur'] ?? '') : '';
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$act = fn($p) => $page === $p ? ' active' : '';
$grp = fn(array $ps) => in_array($page, $ps, true) ? ' active' : '';
?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800;900&display=swap" rel="stylesheet">
<style>
.sh{--sh-teal:#059669;--sh-ink:#0f172a;--sh-border:#cbd5e1;--sh-mint:#d1fae5;font-family:'Inter',system-ui,sans-serif;position:sticky;top:0;z-index:1000;background:rgba(255,255,255,.96);backdrop-filter:blur(16px);border-bottom:1px solid var(--sh-border);box-shadow:0 1px 6px rgba(15,23,42,.05)}
.sh *{box-sizing:border-box}
.sh a{text-decoration:none;color:inherit}
.sh-in{width:min(1200px,calc(100% - 40px));margin:auto;min-height:76px;display:flex;align-items:center;justify-content:space-between;gap:20px}
.sh-logo{display:flex;align-items:center;gap:13px;color:var(--sh-ink);font:900 1.35rem 'Outfit',system-ui,sans-serif;letter-spacing:-.3px}
.sh-logo em{color:var(--sh-teal);font-style:normal}
.sh-logo small{display:block;color:#475569;font:800 .62rem 'Inter',sans-serif;letter-spacing:.8px;text-transform:uppercase;margin-top:1px}
.sh-lg{position:relative;width:46px;height:46px;flex-shrink:0}
.sh-lg img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;border-radius:10px}
.sh-em{width:46px;height:46px;border-radius:15px;background:linear-gradient(135deg,#059669,#0f766e 55%,#0f172a);display:grid;place-items:center;color:#fff;font:900 1.1rem 'Outfit',sans-serif}
.sh-nav{display:flex;align-items:center;gap:6px}
.sh-nav>a,.sh-dd>button{font:600 .9rem 'Inter',sans-serif;color:#334155;padding:9px 12px;border-radius:12px;border:0;background:transparent;cursor:pointer;transition:.25s}
.sh-nav>a:hover,.sh-dd>button:hover,.sh-dd.open>button{color:#047857;background:#f1f5f9}
.sh-nav>a.active,.sh-dd>button.active{color:#065f46;background:var(--sh-mint);font-weight:700;box-shadow:inset 0 0 0 1px #a7f3d0}
.sh-dd{position:relative}
.sh-menu{display:none;position:absolute;top:100%;right:0;min-width:220px;background:#fff;border:1px solid var(--sh-border);border-radius:16px;padding:8px;box-shadow:0 24px 50px rgba(15,23,42,.18);z-index:1100}
.sh-dd:hover .sh-menu,.sh-dd.open .sh-menu{display:block}
.sh-menu a{display:block;font:600 .9rem 'Inter',sans-serif;padding:10px 14px;border-radius:11px;color:var(--sh-ink)}
.sh-menu a:hover{background:var(--sh-mint)}
.sh-cta{background:linear-gradient(90deg,#059669,#0d9488,#0369a1);color:#fff!important;padding:11px 22px!important;border-radius:12px;font-weight:800!important;box-shadow:0 6px 16px rgba(5,150,105,.28);margin-left:6px}
.sh-cta:hover{transform:translateY(-2px);color:#fff!important;background:linear-gradient(90deg,#059669,#0d9488,#0369a1)!important}
/* Le bouton garde son fond dégradé : sans ceci, « .sh-nav>a » le rendait transparent (texte blanc sur blanc) */
.sh-nav>a.sh-cta,.sh-dd>button.sh-cta,.sh-dd.open>button.sh-cta{background:linear-gradient(90deg,#059669,#0d9488,#0369a1)!important;color:#fff!important;box-shadow:0 6px 16px rgba(5,150,105,.28)}
.sh-tg{display:none;border:0;background:#ecfdf5;border-radius:10px;padding:8px 13px;font-size:22px;color:#061d28;cursor:pointer}
@media(max-width:1000px){.sh-tg{display:block}
 .sh-nav{display:none;position:absolute;top:76px;left:0;right:0;background:#fff;padding:18px 22px;flex-direction:column;align-items:stretch;gap:8px;box-shadow:0 10px 20px rgba(0,0,0,.06);border-bottom:1px solid var(--sh-border);max-height:calc(100vh - 76px);overflow-y:auto}
 .sh-nav.open{display:flex}
 .sh-dd>button{width:100%;text-align:left}
 .sh-menu{position:static;min-width:0;box-shadow:none;border:0;padding:2px 0 0 10px;background:transparent}
 .sh-dd:hover .sh-menu{display:none}.sh-dd.open .sh-menu{display:block}
 .sh-cta{margin-left:0;text-align:center}}
</style>

<header class="sh">
  <div class="sh-in">
    <a href="accueil.html" class="sh-logo">
      <span class="sh-lg"><span class="sh-em">+</span><img src="images/logo.png" alt="Logo Santé Thiès" onerror="this.style.display='none'" onload="this.previousElementSibling.style.display='none'"></span>
      <span>SANTÉ <em>THIÈS</em><small>Géoportail sanitaire · Sénégal</small></span>
    </a>
    <button class="sh-tg" type="button" aria-label="Menu" onclick="document.getElementById('shNav').classList.toggle('open')">☰</button>
    <nav class="sh-nav" id="shNav">
      <a href="accueil.html" class="<?= trim($act('accueil')) ?>">Accueil</a>
      <div class="sh-dd">
        <button type="button" class="<?= trim($grp(['carte','garde'])) ?>">Carte</button>
        <div class="sh-menu">
          <a href="index.html">Carte interactive</a>
          <a href="accueil.html#garde">Pharmacies de garde</a>
        </div>
      </div>
      <div class="sh-dd">
        <button type="button" class="<?= trim($grp(['analyses','horaires'])) ?>">Analyses</button>
        <div class="sh-menu">
          <a href="accueil.html#dashboard">Tableau de bord</a>
          <a href="accueil.html#analyse">Analyse spatiale</a>
          <a href="specialites.php">Horaires et spécialités</a>
        </div>
      </div>
      <div class="sh-dd">
        <button type="button" class="<?= trim($grp(['signalement'])) ?>">Signalement</button>
        <div class="sh-menu">
          <a href="signaler.php">Signaler un problème</a>
          <a href="suivi.php">Suivi des signalements</a>
        </div>
      </div>
      <a href="actualites.php" class="<?= trim($act('actualites')) ?>">Actualités</a>
      <a href="apropos.php" class="<?= trim($act('apropos')) ?>">À propos</a>
      <a href="contact.php" class="<?= trim($act('contact')) ?>">Contact</a>
      <?php if ($connecte): ?>
      <div class="sh-dd">
        <button type="button" class="sh-cta"><?= $h($nom) ?></button>
        <div class="sh-menu">
          <?php if ($admin): ?><a href="admin.php">Administration</a><a href="admin_demandes.php">Demandes gestionnaires</a><?php endif; ?>
          <a href="gestionnaire.php">Mon espace</a>
          <a href="profil.php">Mon profil</a>
          <a href="logout.php" style="color:#c0392b">Déconnexion</a>
        </div>
      </div>
      <?php else: ?>
      <a href="login.php" class="sh-cta">Connexion →</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<script>
(function(){var d=document.querySelectorAll('.sh-dd');function f(){d.forEach(function(x){x.classList.remove('open')})}
d.forEach(function(x){x.querySelector('button').addEventListener('click',function(e){e.stopPropagation();var o=x.classList.contains('open');f();if(!o)x.classList.add('open')})});
document.addEventListener('click',function(e){if(!e.target.closest('.sh-dd'))f()});})();
</script>
<script src="js/chatbot.js?v=3" defer></script>