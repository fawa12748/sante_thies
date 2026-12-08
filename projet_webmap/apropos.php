<?php
require_once __DIR__ . '/php/auth.php';   // la session doit démarrer avant tout affichage
// Page « À propos » : présentation du projet, objectifs, données et méthode, fonctionnalités.
$page = 'apropos';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>À propos - Santé Thiès</title>
    <style>
        :root { --navy:#061d28; --teal:#059669; --mint:#d1fae5; --ink:#0f172a; --muted:#475569; --border:#cbd5e1; --gold:#fbbf24;
                --titre:'Outfit',system-ui,sans-serif; --corps:'Inter',system-ui,sans-serif; --shadow:0 4px 14px rgba(15,23,42,.07); }
        * { box-sizing: border-box; }
        body { margin:0; font-family:var(--corps); color:var(--ink); line-height:1.6;
               background: radial-gradient(rgba(5,150,105,.12) 1.3px, transparent 1.5px) 0 0 / 26px 26px,
                           linear-gradient(180deg,#f0fdfa 0%,#fff 35%,#f1f5f9 100%); }
        .wrap { width:min(1100px,calc(100% - 40px)); margin:auto; }
        .tete { text-align:center; padding:70px 0 40px; }
        .kicker { display:inline-block; font-size:.72rem; font-weight:800; letter-spacing:1.6px; text-transform:uppercase; color:#065f46; background:var(--mint); border:1px solid #a7f3d0; padding:6px 16px; border-radius:20px; }
        h1 { font:900 clamp(2rem,4.5vw,3rem)/1.12 var(--titre); letter-spacing:-1px; color:var(--navy); margin:18px 0 14px; }
        h1 span { color:var(--teal); }
        .intro { max-width:720px; margin:0 auto; color:#334155; font-size:1.08rem; }
        .nav-ancres { display:flex; flex-wrap:wrap; justify-content:center; gap:10px; margin-top:26px; }
        .nav-ancres a { text-decoration:none; font-weight:700; font-size:.85rem; color:var(--navy); background:#fff; border:1px solid var(--border); padding:8px 16px; border-radius:20px; transition:.25s; }
        .nav-ancres a:hover { border-color:var(--teal); color:var(--teal); transform:translateY(-2px); }
        section { padding:46px 0; scroll-margin-top:90px; }
        h2 { font:800 clamp(1.5rem,3vw,2rem) var(--titre); color:var(--navy); margin:0 0 8px; letter-spacing:-.5px; }
        .sous { color:var(--muted); margin:0 0 26px; max-width:700px; }
        .grille { display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:20px; }
        .carte { background:#fff; border:1px solid var(--border); border-radius:20px; padding:26px 24px; box-shadow:var(--shadow); transition:.3s; }
        .carte:hover { transform:translateY(-6px); box-shadow:0 12px 32px -8px rgba(15,23,42,.16); }
        .carte .num { display:grid; place-items:center; width:44px; height:44px; border-radius:14px; background:linear-gradient(135deg,#059669,#0f766e); color:#fff; font:800 1.1rem var(--titre); margin-bottom:14px; }
        .carte h3 { font:800 1.1rem var(--titre); margin:0 0 8px; }
        .carte p { margin:0; color:#334155; font-size:.93rem; }
        .bloc-texte { background:#fff; border:1px solid var(--border); border-radius:20px; padding:30px 32px; box-shadow:var(--shadow); }
        .bloc-texte p { margin:0 0 12px; color:#334155; }
        .bloc-texte p:last-child { margin-bottom:0; }
        .types { display:flex; flex-wrap:wrap; gap:10px; margin-top:14px; }
        .types span { font-size:.82rem; font-weight:700; padding:6px 14px; border-radius:20px; background:#f1f5f9; border:1px solid var(--border); }
        .etapes { counter-reset:e; display:grid; gap:14px; }
        .etape { position:relative; background:#fff; border:1px solid var(--border); border-radius:16px; padding:18px 20px 18px 66px; box-shadow:var(--shadow); }
        .etape::before { counter-increment:e; content:counter(e); position:absolute; left:18px; top:16px; width:34px; height:34px; border-radius:50%; display:grid; place-items:center; background:var(--mint); color:#065f46; font:800 .95rem var(--titre); }
        .etape strong { display:block; font-family:var(--titre); }
        .etape span { color:#334155; font-size:.93rem; }
        .appel { margin:30px 0 70px; border-radius:28px; padding:54px 30px; text-align:center; color:#fff; background:linear-gradient(135deg,#020617 0%,#071b26 55%,#064e3b 100%); box-shadow:0 30px 60px -12px rgba(3,20,30,.5); }
        .appel h2 { color:#fff; }
        .appel p { color:#e2e8f0; max-width:560px; margin:0 auto 24px; }
        .btns { display:flex; flex-wrap:wrap; justify-content:center; gap:14px; }
        .btn { display:inline-block; text-decoration:none; font:800 .93rem var(--titre); padding:14px 24px; border-radius:14px; transition:.3s; }
        .btn:hover { transform:translateY(-3px); }
        .btn-or { background:linear-gradient(90deg,#fbbf24,#fcd34d,#fbbf24); color:#0f172a; }
        .btn-contour { color:#fff; border:1px solid rgba(255,255,255,.4); background:rgba(255,255,255,.1); }
        .reveal { opacity:0; transform:translateY(30px); transition:opacity .7s ease, transform .7s cubic-bezier(.16,1,.3,1); }
        .reveal.visible { opacity:1; transform:none; }
        @media (prefers-reduced-motion: reduce) { .reveal { opacity:1; transform:none; transition:none; } }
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

<div class="wrap">
    <div class="tete">
        <span class="kicker">À propos</span>
        <h1>Le géoportail sanitaire de <span>Thiès</span></h1>
        <p class="intro">Un système d'information géographique qui rend visibles les structures de santé de la ville, aide chacun à trouver le service le plus proche et permet de repérer les quartiers les moins bien couverts.</p>
        <div class="nav-ancres">
            <a href="#presentation">Présentation</a>
            <a href="#objectifs">Objectifs</a>
            <a href="#donnees">Données et méthode</a>
            <a href="#fonctionnalites">Fonctionnalités</a>
            <a href="#contribuer">Contribuer</a>
        </div>
    </div>

    <section id="presentation" class="reveal">
        <h2>Présentation du projet</h2>
        <p class="sous">Pourquoi ce géoportail existe et à qui il s'adresse.</p>
        <div class="bloc-texte">
            <p>Santé Thiès regroupe sur une carte interactive les hôpitaux, centres de santé, postes de santé, cliniques et pharmacies de la ville de Thiès. Chaque structure est localisée, décrite et consultable depuis un téléphone ou un ordinateur.</p>
            <p>Le portail s'adresse aux habitants, qui cherchent un service de santé ou une pharmacie de garde, et aux gestionnaires et administrateurs, qui tiennent les informations à jour et traitent les signalements des visiteurs.</p>
            <div class="types"><span>Hôpitaux</span><span>Centres de santé</span><span>Postes de santé</span><span>Cliniques</span><span>Pharmacies</span></div>
        </div>
    </section>

    <section id="objectifs" class="reveal">
        <h2>Objectifs</h2>
        <p class="sous">Ce que le projet cherche à améliorer.</p>
        <div class="grille">
            <div class="carte"><div class="num">1</div><h3>Localiser</h3><p>Trouver rapidement une structure de santé, filtrer par type, commune, quartier ou milieu.</p></div>
            <div class="carte"><div class="num">2</div><h3>Analyser</h3><p>Mesurer l'accessibilité aux soins : structures dans un rayon donné, plus proches, quartiers sans structure.</p></div>
            <div class="carte"><div class="num">3</div><h3>Informer</h3><p>Diffuser les pharmacies de garde, les horaires, les spécialités et les actualités sanitaires.</p></div>
            <div class="carte"><div class="num">4</div><h3>Corriger</h3><p>Permettre à chacun de signaler une erreur ou un problème et de suivre son traitement.</p></div>
        </div>
    </section>

    <section id="donnees" class="reveal">
        <h2>Données et méthode</h2>
        <p class="sous">Comment l'information est stockée, calculée et affichée.</p>
        <div class="etapes">
            <div class="etape"><strong>Une base géographique</strong><span>Les structures (points) et les quartiers (polygones) sont stockés dans PostgreSQL avec l'extension PostGIS.</span></div>
            <div class="etape"><strong>Des API en PHP</strong><span>Des scripts PHP (PDO, requêtes préparées) interrogent la base et renvoient du JSON et du GeoJSON.</span></div>
            <div class="etape"><strong>Des calculs spatiaux</strong><span>PostGIS détermine dans quel quartier se trouve chaque structure, ainsi que les distances et les rayons de recherche.</span></div>
            <div class="etape"><strong>Un affichage interactif</strong><span>Leaflet dessine la carte côté navigateur et Chart.js les graphiques du tableau de bord.</span></div>
            <div class="etape"><strong>Des données tenues à jour</strong><span>Les administrateurs et gestionnaires modifient ou désactivent les structures. Les structures désactivées n'apparaissent plus au public.</span></div>
        </div>
    </section>

    <section id="fonctionnalites" class="reveal">
        <h2>Fonctionnalités</h2>
        <p class="sous">Ce que l'on peut faire sur le portail.</p>
        <div class="grille">
            <div class="carte"><h3>Carte interactive</h3><p>Filtres, couches, analyses spatiales et calcul d'itinéraire.</p></div>
            <div class="carte"><h3>Tableau de bord</h3><p>Répartition des structures par type et par commune, couverture des quartiers.</p></div>
            <div class="carte"><h3>Pharmacies de garde</h3><p>Les pharmacies ouvertes en dehors des horaires habituels.</p></div>
            <div class="carte"><h3>Horaires et spécialités</h3><p>Les jours d'ouverture et les spécialités proposées par les structures.</p></div>
            <div class="carte"><h3>Actualités</h3><p>Campagnes de vaccination, dépistage et sensibilisation.</p></div>
            <div class="carte"><h3>Signalements</h3><p>Envoi d'un problème avec pièces jointes, puis suivi par numéro.</p></div>
        </div>
    </section>

    <section id="contribuer" class="reveal">
        <div class="appel">
            <h2>Une erreur, une question, une suggestion ?</h2>
            <p>Signalez une position erronée, une structure fermée ou une information manquante, ou écrivez-nous directement.</p>
            <div class="btns">
                <a href="signaler.php" class="btn btn-or">Signaler un problème</a>
                <a href="contact.php" class="btn btn-contour">Nous contacter</a>
            </div>
        </div>
    </section>
</div>

<script>
(function () {
    var els = document.querySelectorAll('.reveal');
    if (!('IntersectionObserver' in window)) { els.forEach(function (e) { e.classList.add('visible'); }); return; }
    var o = new IntersectionObserver(function (es) {
        es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('visible'); o.unobserve(e.target); } });
    }, { threshold: 0.1 });
    els.forEach(function (e) { o.observe(e); });
})();
</script>
</body>
</html>