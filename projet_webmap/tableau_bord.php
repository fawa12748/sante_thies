<?php
require 'php/config.php';
require 'php/auth.php';

if (!estAdmin()) { header('Location: login.php'); exit; }

require 'php/signalement_schema.php';
assurerSchemaSignalements($pdo);
assurerSchemaFormulaire($pdo);

$ACT = "COALESCE(s.statut::text, 'true') IN ('true', 't', '1')";

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function dec($s) { return html_entity_decode((string)$s); }
function lignes($pdo, $sql) {
    try { return $pdo->query($sql)->fetchAll(); }
    catch (PDOException $e) { error_log('tableau_bord : ' . $e->getMessage()); return []; }
}
function ligne($pdo, $sql) { $r = lignes($pdo, $sql); return $r ? $r[0] : []; }
function un($pdo, $sql) { $l = ligne($pdo, $sql); return $l ? array_values($l)[0] : null; }
function nb($v, $d = 0) { return $v === null ? '—' : number_format((float)$v, $d, ',', ' '); }
function pct($a, $b) { return $b > 0 ? number_format($a * 100 / $b, 1, ',', ' ') . ' %' : '—'; }
function classe($nb, $d) { if ($nb == 0 && $d > 1000) return 3; if ($nb == 0 || $d > 2000) return 2; if ($d > 1000) return 1; return 0; }

$MOTIFS = ['position' => 'Position incorrecte', 'fermee' => 'Structure fermée', 'info_incorrecte' => 'Nom ou type incorrect', 'info_manquante' => 'Information manquante', 'autre' => 'Autre'];
$LIB = ['Faible', 'Moyenne', 'Haute', 'Très haute'];

/* ---------- Données ---------- */
$st = ligne($pdo, "SELECT COUNT(*) FILTER (WHERE $ACT) AS actifs, COUNT(*) FILTER (WHERE NOT ($ACT)) AS inactifs FROM structure_sanitaire s");
$actifs = (int)($st['actifs'] ?? 0); $inactifs = (int)($st['inactifs'] ?? 0);
$types = lignes($pdo, "SELECT s.type, COUNT(*) AS nb FROM structure_sanitaire s WHERE $ACT GROUP BY s.type ORDER BY nb DESC");
$comTypes = lignes($pdo, "SELECT s.commune, s.type, COUNT(*) AS nb FROM structure_sanitaire s WHERE $ACT GROUP BY s.commune, s.type ORDER BY s.commune");
$horsQ = un($pdo, "SELECT COUNT(*) FROM structure_sanitaire s WHERE NOT EXISTS (SELECT 1 FROM quartiers q WHERE ST_Within(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326)))");

$quartiers = lignes($pdo, "SELECT q.quartier, q.commune, COUNT(s.id) AS nb FROM quartiers q
    LEFT JOIN structure_sanitaire s ON ST_Within(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326)) AND $ACT
    GROUP BY q.id, q.quartier, q.commune");
$dist = lignes($pdo, "SELECT q.quartier, q.commune, ROUND(d.dist::numeric) AS dist, d.nom AS plus_proche
    FROM quartiers q
    CROSS JOIN LATERAL (SELECT ST_PointOnSurface(ST_Transform(q.geom, 4326)) AS pt) p
    CROSS JOIN LATERAL (SELECT s.nom, ST_Distance(p.pt::geography, ST_Transform(s.geom, 4326)::geography) AS dist
        FROM structure_sanitaire s WHERE $ACT ORDER BY ST_Transform(s.geom, 4326) <-> p.pt LIMIT 1) d");

$sig = ligne($pdo, "SELECT COUNT(*) FILTER (WHERE statut = 'nouveau') AS attente, COUNT(*) FILTER (WHERE statut <> 'nouveau') AS traites,
    MIN(cree_le) FILTER (WHERE statut = 'nouveau') AS ancien FROM signalements");
$sigMois = lignes($pdo, "SELECT to_char(date_trunc('month', cree_le), 'YYYY-MM') AS m, COUNT(*) AS total, COUNT(*) FILTER (WHERE statut <> 'nouveau') AS traites
    FROM signalements WHERE cree_le >= date_trunc('month', CURRENT_DATE) - interval '5 months' GROUP BY 1");
$sigRecents = lignes($pdo, "SELECT s.motif, s.cree_le, COALESCE(st.nom, s.structure_nom) AS nom FROM signalements s
    LEFT JOIN structure_sanitaire st ON st.id = s.structure_id WHERE s.statut = 'nouveau' ORDER BY s.cree_le DESC LIMIT 5");
$msgNonLus = un($pdo, "SELECT COUNT(*) FROM messages_contact WHERE lu = false");
$hist = lignes($pdo, "SELECT utilisateur, action, details, date_action FROM historique ORDER BY date_action DESC LIMIT 8");
$histJours = lignes($pdo, "SELECT date_action::date AS d, COUNT(*) AS nb FROM historique WHERE date_action >= CURRENT_DATE - 13 GROUP BY 1");
$nbUsers = un($pdo, "SELECT COUNT(*) FROM utilisateurs");
$eq = ligne($pdo, "SELECT COUNT(*) AS total, COUNT(*) FILTER (WHERE etat = 'en_panne') AS panne, COUNT(*) FILTER (WHERE prochaine_maintenance < CURRENT_DATE) AS retard FROM equipement");

/* ---------- Calculs ---------- */
$nbQ = count($quartiers); $nbParQ = []; $bien = $faible = $non = 0;
foreach ($quartiers as $q) {
    $n = (int)$q['nb']; $nbParQ[$q['quartier']] = $n;
    if ($n >= 3) $bien++; elseif ($n >= 1) $faible++; else $non++;
}
$distMoy = $dist ? array_sum(array_column($dist, 'dist')) / count($dist) : null;
$loin = count(array_filter($dist, function ($r) { return $r['dist'] > 1000; }));
$prio = [];
foreach ($dist as $r) { $n = $nbParQ[$r['quartier']] ?? 0; $prio[] = $r + ['nbs' => $n, 'classe' => classe($n, (float)$r['dist'])]; }
usort($prio, function ($a, $b) { return $b['classe'] <=> $a['classe'] ?: $b['dist'] <=> $a['dist']; });
$prio = array_slice($prio, 0, 6);

$nSig = (int)($sig['attente'] ?? 0);
$ageSig = !empty($sig['ancien']) ? (int)floor((time() - strtotime($sig['ancien'])) / 86400) : 0;
$nPanne = (int)($eq['panne'] ?? 0); $nRetard = (int)($eq['retard'] ?? 0);

$mn = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$mois = [];
for ($i = 5; $i >= 0; $i--) { $mois[date('Y-m', strtotime("first day of -$i month"))] = [0, 0]; }
foreach ($sigMois as $r) { if (isset($mois[$r['m']])) { $mois[$r['m']] = [(int)$r['total'], (int)$r['traites']]; } }
$jours = [];
for ($i = 13; $i >= 0; $i--) { $jours[date('Y-m-d', strtotime("-$i day"))] = 0; }
foreach ($histJours as $r) { if (isset($jours[$r['d']])) { $jours[$r['d']] = (int)$r['nb']; } }
$actions7 = array_sum(array_slice($jours, -7));

$coul = ['Hopital' => '#b91c1c', 'Centre de santé' => '#1d4ed8', 'Poste de santé' => '#15803d', 'Clinique' => '#7e22ce', 'Pharmacie' => '#c2410c'];
$communes = array_values(array_unique(array_column($comTypes, 'commune')));
$typesC = array_values(array_unique(array_column($comTypes, 'type')));
$parCT = [];
foreach ($typesC as $t) {
    $serie = [];
    foreach ($communes as $c) { $v = 0; foreach ($comTypes as $r) { if ($r['commune'] === $c && $r['type'] === $t) $v = (int)$r['nb']; } $serie[] = $v; }
    $parCT[] = ['label' => $t, 'data' => $serie, 'backgroundColor' => $coul[$t] ?? '#64748b'];
}
$chart = [
    'types'  => ['labels' => array_column($types, 'type'), 'data' => array_map('intval', array_column($types, 'nb')),
                 'colors' => array_map(function ($t) use ($coul) { return $coul[$t] ?? '#64748b'; }, array_column($types, 'type'))],
    'communes' => ['labels' => $communes, 'datasets' => $parCT],
    'mois'   => ['labels' => array_map(function ($k) use ($mn) { return $mn[(int)substr($k, 5, 2) - 1]; }, array_keys($mois)),
                 'recus' => array_column($mois, 0), 'traites' => array_column($mois, 1)],
    'couv'   => [$bien, $faible, $non],
    'jours'  => ['labels' => array_map(function ($k) { return date('d/m', strtotime($k)); }, array_keys($jours)), 'data' => array_values($jours)],
];

/* ---------- Points d'attention ---------- */
$alertes = [];
$add = function ($niv, $n, $txt, $lien) use (&$alertes) { $alertes[] = ['niv' => $niv, 'n' => $n, 'txt' => $txt, 'lien' => $lien]; };
if ($nSig > 0)      { $add($ageSig >= 7 ? 'crit' : 'warn', $nSig, 'signalement(s) en attente' . ($ageSig > 0 ? ', le plus ancien date de ' . $ageSig . ' jour(s)' : ''), 'admin.php#signalements'); }
if ($nPanne > 0)    { $add('crit', $nPanne, 'équipement(s) en panne', 'equipements.php'); }
if ($nRetard > 0)   { $add('warn', $nRetard, 'maintenance(s) en retard', 'equipements.php'); }
if ($non > 0)       { $add('warn', $non, 'quartier(s) sans aucune structure', 'index.html?analyse=sans_structure'); }
if ($loin > 0)      { $add('warn', $loin, 'quartier(s) à plus de 1 km d\'une structure', 'index.html?analyse=couverture'); }
if ((int)$horsQ > 0){ $add('warn', (int)$horsQ, 'structure(s) situées hors de tout quartier (données à corriger)', 'admin.php'); }
if ((int)$msgNonLus > 0) { $add('info', (int)$msgNonLus, 'message(s) de contact non lus', 'admin.php#messages'); }
if ($inactifs > 0)  { $add('info', $inactifs, 'structure(s) désactivée(s) à revoir', 'admin.php'); }
$rang = ['crit' => 0, 'warn' => 1, 'info' => 2];
usort($alertes, function ($a, $b) use ($rang) { return $rang[$a['niv']] <=> $rang[$b['niv']]; });
$NIV = ['crit' => 'Urgent', 'warn' => 'À surveiller', 'info' => 'Information'];

/* ---------- Ajouts pour la nouvelle présentation (mêmes tables, aucune donnée modifiée) ---------- */
function depuis($d) {
    $s = time() - strtotime((string)$d);
    if ($s < 60) return "à l'instant";
    if ($s < 3600) return 'il y a ' . floor($s / 60) . ' min';
    if ($s < 86400) return 'il y a ' . floor($s / 3600) . ' h';
    return 'il y a ' . floor($s / 86400) . ' j';
}
// statut en base => [libellé, classe CSS, couleur de la carte]
$STAT = [
    'nouveau'  => ['En attente', 'att',   '#f59e0b'],
    'en_cours' => ['En cours',   'cours', '#3b82f6'],
    'resolu'   => ['Traité',     'trait', '#22c55e'],
    'refuse'   => ['Rejeté',     'rej',   '#ef4444'],
];
$cnt = ['nouveau' => 0, 'en_cours' => 0, 'resolu' => 0, 'refuse' => 0];
foreach (lignes($pdo, "SELECT statut, COUNT(*) AS nb FROM signalements GROUP BY statut") as $r) {
    if (isset($cnt[$r['statut']])) { $cnt[$r['statut']] = (int)$r['nb']; }
}
$totSig = array_sum($cnt);
$sig30 = (int)un($pdo, "SELECT COUNT(*) FROM signalements WHERE cree_le >= now() - interval '30 days'");
$sigTab = lignes($pdo, "SELECT s.numero, s.motif, s.statut, s.cree_le, s.quartier, s.commune, COALESCE(st.nom, s.structure_nom) AS nom
    FROM signalements s LEFT JOIN structure_sanitaire st ON st.id = s.structure_id ORDER BY s.cree_le DESC LIMIT 5");
$sigCarte = [];
foreach (lignes($pdo, "SELECT s.numero, s.motif, s.statut, s.cree_le, COALESCE(st.nom, s.structure_nom) AS nom,
        COALESCE(s.latitude,  ST_Y(ST_PointOnSurface(ST_Transform(st.geom, 4326)))) AS lat,
        COALESCE(s.longitude, ST_X(ST_PointOnSurface(ST_Transform(st.geom, 4326)))) AS lng
    FROM signalements s LEFT JOIN structure_sanitaire st ON st.id = s.structure_id ORDER BY s.cree_le DESC LIMIT 300") as $r) {
    if ($r['lat'] === null || $r['lng'] === null) continue;
    $sigCarte[] = ['lat' => (float)$r['lat'], 'lng' => (float)$r['lng'], 'st' => $r['statut'],
        'num' => (string)$r['numero'], 'motif' => $MOTIFS[$r['motif']] ?? (string)$r['motif'],
        'nom' => dec($r['nom'] ?? ''), 'date' => date('d/m/Y H:i', strtotime($r['cree_le']))];
}
// Secours si les colonnes du formulaire (quartier, commune, latitude, longitude) manquent : on relit sans elles
if (!$sigTab && $totSig > 0) {
    $sigTab = lignes($pdo, "SELECT s.numero, s.motif, s.statut, s.cree_le, NULL AS quartier, NULL AS commune, COALESCE(st.nom, s.structure_nom) AS nom
        FROM signalements s LEFT JOIN structure_sanitaire st ON st.id = s.structure_id ORDER BY s.cree_le DESC LIMIT 5");
}
if (!$sigCarte && $totSig > 0) {
    foreach (lignes($pdo, "SELECT s.numero, s.motif, s.statut, s.cree_le, COALESCE(st.nom, s.structure_nom) AS nom,
            ST_Y(ST_PointOnSurface(ST_Transform(st.geom, 4326))) AS lat, ST_X(ST_PointOnSurface(ST_Transform(st.geom, 4326))) AS lng
        FROM signalements s JOIN structure_sanitaire st ON st.id = s.structure_id ORDER BY s.cree_le DESC LIMIT 300") as $r) {
        if ($r['lat'] === null || $r['lng'] === null) continue;
        $sigCarte[] = ['lat' => (float)$r['lat'], 'lng' => (float)$r['lng'], 'st' => $r['statut'],
            'num' => (string)$r['numero'], 'motif' => $MOTIFS[$r['motif']] ?? (string)$r['motif'],
            'nom' => dec($r['nom'] ?? ''), 'date' => date('d/m/Y H:i', strtotime($r['cree_le']))];
    }
}
$donut = ['labels' => [], 'data' => [], 'colors' => []];
foreach ($STAT as $k => $m) { $donut['labels'][] = $m[0]; $donut['data'][] = $cnt[$k]; $donut['colors'][] = $m[2]; }
$MAP = ['points' => $sigCarte, 'couleurs' => array_map(function ($m) { return $m[2]; }, $STAT), 'libelles' => array_map(function ($m) { return $m[0]; }, $STAT)];
$nomAdmin = (string)($_SESSION['utilisateur'] ?? 'Administrateur');
$JSONF = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tableau de bord · Administration · Santé Thiès</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="lib/leaflet/dist/leaflet.css">
<script src="lib/leaflet/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
 :root { --navy:#061d28; --teal:#047857; --blue:#1d6df2; --bg:#f1f5fb; --line:#e3e9f2; --ink:#0f172a; --muted:#64748b; --red:#b42318; --amber:#b45309; --sky:#0369a1;
         --font:'Inter',system-ui,sans-serif; --r:16px; --ombre:0 2px 10px rgba(15,23,42,.05); }
 * { box-sizing:border-box; }
 body { margin:0; font:400 14px/1.5 var(--font); background:var(--bg); color:var(--ink); -webkit-font-smoothing:antialiased; }
 a { color:inherit; }
 :focus-visible { outline:2px solid var(--blue); outline-offset:2px; }
 main { max-width:1360px; margin:0 auto; padding:26px 28px 56px; }
 .titre { margin-bottom:20px; }
 h1 { font:800 1.55rem/1.2 var(--font); margin:0 0 4px; letter-spacing:-.4px; }
 .sous { color:var(--muted); }
 h2.sec { font:700 1.02rem var(--font); margin:30px 0 12px; }

 /* Cartes de chiffres */
 .kpis4 { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:18px; }
 .kc { display:flex; align-items:center; gap:14px; padding:18px 20px; border-radius:var(--r); border:1px solid transparent; }
 .kc .ico { width:54px; height:54px; border-radius:50%; display:grid; place-items:center; flex:none; background:#fff; box-shadow:0 2px 8px rgba(15,23,42,.08); }
 .kc .ico svg { width:26px; height:26px; fill:none; stroke:currentColor; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
 .kc b { display:block; font:800 1.9rem/1.1 var(--font); letter-spacing:-.6px; font-variant-numeric:tabular-nums; }
 .kc span { display:block; font-weight:600; font-size:.88rem; }
 .kc small { display:block; margin-top:3px; font-size:.78rem; opacity:.85; }
 .kc.bleu  { background:#e6efff; color:#1d4ed8; border-color:#d3e2ff; }
 .kc.or    { background:#fff1de; color:#c2610c; border-color:#fde2bd; }
 .kc.ciel  { background:#e1f0ff; color:#1d6df2; border-color:#cde4ff; }
 .kc.vert  { background:#e0f7e9; color:#15803d; border-color:#c5efd3; }
 .kc b, .kc span { color:var(--ink); } .kc small { color:var(--muted); opacity:1; }

 /* Grille principale */
 .dash { display:grid; grid-template-columns:minmax(0,1fr) 340px; gap:16px; align-items:start; }
 .colg, .cold { display:grid; gap:16px; min-width:0; }
 .mapdon { display:grid; grid-template-columns:minmax(0,1.7fr) minmax(0,1fr); gap:16px; }
 .card { background:#fff; border:1px solid var(--line); border-radius:var(--r); padding:18px 20px; box-shadow:var(--ombre); min-width:0; }
 .card h3 { font:700 .98rem var(--font); margin:0 0 12px; display:flex; justify-content:space-between; align-items:center; gap:12px; }
 .card h3 .t { display:flex; align-items:center; gap:8px; }
 .card h3 .t svg { width:18px; height:18px; fill:none; stroke:var(--blue); stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
 .lienpill { font:600 .76rem var(--font); color:var(--blue); text-decoration:none; border:1px solid #cfe0ff; background:#f5f9ff; padding:5px 10px; border-radius:8px; white-space:nowrap; }
 .lienpill:hover { background:#e6efff; }
 p.d { margin:-6px 0 12px; color:var(--muted); font-size:.84rem; }

 /* Carte */
 .map-wrap { position:relative; height:310px; border-radius:12px; overflow:hidden; isolation:isolate; border:1px solid var(--line); }
 #carte { position:absolute; inset:0; }
 .legende-carte { position:absolute; left:10px; bottom:10px; z-index:900; background:rgba(255,255,255,.94); border-radius:10px; padding:8px 12px; font-size:.78rem; box-shadow:0 2px 8px rgba(15,23,42,.18); display:grid; gap:4px; }
 .legende-carte i, .leg i { display:inline-block; width:10px; height:10px; border-radius:50%; margin-right:7px; }
 .pin { width:26px; height:26px; border-radius:50% 50% 50% 0; transform:rotate(-45deg); border:2px solid #fff; box-shadow:0 2px 6px rgba(0,0,0,.35); display:grid; place-items:center; }
 .pin::after { content:""; width:8px; height:8px; border-radius:50%; background:#fff; }
 .sans-pt { position:absolute; inset:auto 10px 10px auto; z-index:900; background:rgba(255,255,255,.94); border-radius:8px; padding:6px 10px; font-size:.78rem; color:var(--muted); }
 .leaflet-popup-content { font:400 .82rem/1.45 var(--font); margin:10px 12px; }

 /* Anneau */
 .donut-box { position:relative; height:190px; }
 .leg { list-style:none; margin:14px 0 0; padding:0; display:grid; gap:7px; font-size:.84rem; }
 .leg li { display:flex; align-items:center; }
 .leg li b { margin-left:auto; font-variant-numeric:tabular-nums; }
 .leg li span.p { color:var(--muted); margin-left:8px; width:46px; text-align:right; font-size:.8rem; }

 /* Tables */
 table { width:100%; border-collapse:collapse; font-size:.87rem; }
 th, td { padding:11px 8px; border-bottom:1px solid var(--line); text-align:left; vertical-align:middle; }
 th { font-size:.78rem; font-weight:600; color:var(--muted); background:#f8fafc; }
 th:first-child { border-radius:8px 0 0 8px; } th:last-child { border-radius:0 8px 8px 0; }
 tr:last-child td { border-bottom:0; }
 td.r, th.r { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
 .scroll { overflow-x:auto; }
 .bdg { padding:3px 11px; border-radius:999px; font-size:.76rem; font-weight:600; white-space:nowrap; display:inline-block; }
 .att { background:#ffecd0; color:#b45309; } .cours { background:#dbeafe; color:#1d4ed8; } .trait { background:#d9f5e3; color:#15803d; } .rej { background:#fee2e2; color:#b91c1c; }
 .p0 { background:#dcfce7; color:#166534; } .p1 { background:#fef9c3; color:#854d0e; } .p2 { background:#ffedd5; color:#9a3412; } .p3 { background:#fee2e2; color:#991b1b; }
 .btn-voir { display:inline-block; padding:5px 14px; border-radius:8px; border:1px solid #bfd5ff; background:#fff; color:var(--blue); font:600 .8rem var(--font); text-decoration:none; }
 .btn-voir:hover { background:var(--blue); color:#fff; }
 .sm { color:var(--muted); font-size:.82rem; }
 .vide { color:var(--muted); padding:12px 0; font-size:.88rem; }
 .note { color:var(--muted); font-size:.8rem; margin-top:10px; }

 /* Activité récente */
 .tl { list-style:none; margin:0; padding:0 0 0 4px; }
 .tl li { position:relative; padding:0 0 16px 22px; }
 .tl li:last-child { padding-bottom:0; }
 .tl li::before { content:""; position:absolute; left:4px; top:14px; bottom:-2px; width:2px; background:#e3e9f2; }
 .tl li:last-child::before { display:none; }
 .tl .pt { position:absolute; left:0; top:4px; width:10px; height:10px; border-radius:50%; background:var(--c,#3b82f6); box-shadow:0 0 0 3px #fff; }
 .tl b { display:block; font-size:.86rem; line-height:1.3; }
 .tl .qui { color:var(--muted); font-size:.78rem; }
 .tl .det { color:#475569; font-size:.8rem; margin-top:1px; overflow-wrap:anywhere; }

 /* Services rapides */
 .services { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
 .sv { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; text-align:center; min-height:96px; padding:12px 8px; border-radius:14px; text-decoration:none; font:600 .8rem/1.25 var(--font); border:1px solid transparent; cursor:pointer; }
 .sv svg { width:26px; height:26px; fill:none; stroke:currentColor; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
 .sv:hover { filter:brightness(.97); transform:translateY(-1px); }
 .sv.s1 { background:#e6efff; color:#1d4ed8; } .sv.s2 { background:#e0f7e9; color:#15803d; } .sv.s3 { background:#f1e8ff; color:#7e22ce; } .sv.s4 { background:#fff1de; color:#c2610c; }
 button.sv { font-family:var(--font); }

 /* Reste du tableau de bord (données d'origine) */
 .alertes { list-style:none; margin:0; padding:0; }
 .alertes li { display:grid; grid-template-columns:110px 54px 1fr auto; align-items:center; gap:14px; padding:12px 4px; border-bottom:1px solid var(--line); }
 .alertes li:last-child { border-bottom:0; }
 .niv { font-size:.76rem; font-weight:600; padding:3px 10px; border-radius:999px; text-align:center; }
 .crit .niv { background:#fee4e2; color:var(--red); } .warn .niv { background:#fef0c7; color:var(--amber); } .info .niv { background:#e0f2fe; color:var(--sky); }
 .alertes .n { font-size:1.15rem; font-weight:700; font-variant-numeric:tabular-nums; text-align:right; }
 .alertes a { font-weight:600; font-size:.84rem; color:var(--blue); text-decoration:none; }
 .alertes a:hover { text-decoration:underline; }
 .ok { padding:14px 16px; background:#ecfdf3; color:#067647; border-radius:10px; font-weight:600; }
 .kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; }
 .kpi { background:#fff; border:1px solid var(--line); border-radius:var(--r); padding:16px 18px; box-shadow:var(--ombre); }
 .kpi span { display:block; color:var(--muted); font-size:.84rem; font-weight:500; }
 .kpi b { display:block; font:800 1.8rem/1.2 var(--font); margin:4px 0 2px; letter-spacing:-.5px; font-variant-numeric:tabular-nums; }
 .kpi small { color:var(--muted); font-size:.8rem; }
 .kpi.rouge b { color:var(--red); } .kpi.orange b { color:var(--amber); }
 .g2 { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px; }
 .cv { position:relative; height:250px; }
 .pied { margin-top:36px; color:var(--muted); font-size:.8rem; text-align:center; }

 @media (max-width:1200px) { .dash { grid-template-columns:1fr; } .cold { grid-template-columns:1fr 1fr; } }
 @media (max-width:1000px) { .kpis4, .kpis { grid-template-columns:repeat(2,1fr); } .g2, .mapdon { grid-template-columns:1fr; } }
 @media (max-width:700px)  { main { padding:18px 14px 40px; } .cold { grid-template-columns:1fr; } }
 @media (max-width:640px)  { .kpis4, .kpis { grid-template-columns:1fr; } .alertes li { grid-template-columns:90px 40px 1fr; } .alertes li a { grid-column:3; } }
 @media print { .lienpill, .services, .btn-voir { display:none !important; } body { background:#fff; } .card, .kc, .kpi { break-inside:avoid; box-shadow:none; } }
</style>
<script src="js/theme.js"></script>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<?php $pageActive = 'dashboard'; require 'php/menu.php'; ?>

<main>
  <div class="titre">
    <h1>Tableau de bord Administrateur</h1>
    <div class="sous">Bienvenue, <b><?= h($nomAdmin) ?></b> ! Voici un aperçu général de la plateforme. Données actualisées le <?= date('d/m/Y à H:i') ?>.</div>
  </div>

  <!-- 4 cartes de chiffres : signalements -->
  <div class="kpis4">
    <div class="kc bleu">
      <div class="ico"><svg viewBox="0 0 24 24"><path d="M3 11v2a1 1 0 001 1h2l5 4V6L6 10H4a1 1 0 00-1 1z"/><path d="M15 9a4 4 0 010 6M18 6a8 8 0 010 12"/></svg></div>
      <div><b><?= nb($totSig) ?></b><span>Signalements au total</span><small><?= nb($sig30) ?> sur les 30 derniers jours</small></div>
    </div>
    <div class="kc or">
      <div class="ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div>
      <div><b><?= nb($cnt['nouveau']) ?></b><span>En attente</span><small><?= $ageSig > 0 && $cnt['nouveau'] > 0 ? 'le plus ancien : ' . $ageSig . ' jour(s)' : 'à traiter' ?></small></div>
    </div>
    <div class="kc ciel">
      <div class="ico"><svg viewBox="0 0 24 24"><path d="M20 11a8 8 0 10-2.3 5.7"/><path d="M20 4v7h-7"/></svg></div>
      <div><b><?= nb($cnt['en_cours']) ?></b><span>En cours</span><small>en cours de traitement</small></div>
    </div>
    <div class="kc vert">
      <div class="ico"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg></div>
      <div><b><?= nb($cnt['resolu']) ?></b><span>Traités</span><small><?= $totSig > 0 ? pct($cnt['resolu'], $totSig) . ' du total' : 'aucun signalement' ?><?= $cnt['refuse'] > 0 ? ' · ' . nb($cnt['refuse']) . ' rejeté(s)' : '' ?></small></div>
    </div>
  </div>

  <div class="dash">
    <div class="colg">
      <div class="mapdon">
        <div class="card">
          <h3><span class="t"><svg viewBox="0 0 24 24"><path d="M12 21s7-6.2 7-12a7 7 0 10-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/></svg>Carte des signalements</span>
              <a class="lienpill" href="admin.php#signalements">Voir tous les signalements →</a></h3>
          <div class="map-wrap">
            <div id="carte"></div>
            <?php if (!$sigCarte): ?><div class="sans-pt">Aucun signalement localisé</div><?php endif; ?>
            <div class="legende-carte">
              <?php foreach ($STAT as $m): ?><span><i style="background:<?= h($m[2]) ?>"></i><?= h($m[0]) ?></span><?php endforeach; ?>
            </div>
          </div>
        </div>
        <div class="card">
          <h3><span class="t"><svg viewBox="0 0 24 24"><path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/></svg>Répartition des signalements</span></h3>
          <?php if ($totSig > 0): ?>
            <div class="donut-box"><canvas id="c-sig"></canvas></div>
            <ul class="leg">
              <?php foreach ($STAT as $k => $m): ?>
                <li><i style="background:<?= h($m[2]) ?>"></i><?= h($m[0]) ?><b><?= (int)$cnt[$k] ?></b><span class="p"><?= round($cnt[$k] * 100 / $totSig) ?> %</span></li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?><div class="vide">Aucun signalement pour le moment.</div><?php endif; ?>
        </div>
      </div>

      <div class="card">
        <h3><span class="t"><svg viewBox="0 0 24 24"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/></svg>Signalements récents</span>
            <a class="lienpill" href="admin.php#signalements">Voir tous →</a></h3>
        <?php if ($sigTab): ?>
        <div class="scroll"><table>
          <tr><th>#</th><th>N°</th><th>Type de problème</th><th>Localisation</th><th>Date</th><th>Statut</th><th>Actions</th></tr>
          <?php foreach ($sigTab as $i => $r): $m = $STAT[$r['statut']] ?? [(string)$r['statut'], 'att', '#94a3b8'];
                $loc = trim(dec($r['quartier'] ?? '')) !== '' ? dec($r['quartier']) : (trim(dec($r['nom'] ?? '')) !== '' ? dec($r['nom']) : dec($r['commune'] ?? '—')); ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td class="sm"><?= h($r['numero']) ?></td>
              <td><?= h($MOTIFS[$r['motif']] ?? $r['motif']) ?></td>
              <td><?= h($loc ?: '—') ?></td>
              <td class="sm"><?= date('d/m/Y H:i', strtotime($r['cree_le'])) ?></td>
              <td><span class="bdg <?= h($m[1]) ?>"><?= h($m[0]) ?></span></td>
              <td><a class="btn-voir" href="admin.php#signalements">Voir</a></td>
            </tr>
          <?php endforeach; ?>
        </table></div>
        <?php else: ?><div class="vide">Aucun signalement.</div><?php endif; ?>
      </div>
    </div>

    <div class="cold">
      <div class="card">
        <h3><span class="t"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Activité récente</span>
            <a class="lienpill" href="admin.php#historique">Voir tout →</a></h3>
        <?php if ($hist): ?>
        <ul class="tl">
          <?php foreach (array_slice($hist, 0, 6) as $r):
                $a = mb_strtolower(dec($r['action']));
                $c = (strpos($a, 'refus') !== false || strpos($a, 'suppr') !== false || strpos($a, 'désactiv') !== false) ? '#ef4444'
                   : ((strpos($a, 'résolu') !== false || strpos($a, 'ajout') !== false || strpos($a, 'activ') !== false) ? '#22c55e'
                   : ((strpos($a, 'cours') !== false || strpos($a, 'modif') !== false) ? '#3b82f6' : '#f59e0b')); ?>
            <li style="--c:<?= $c ?>"><span class="pt"></span>
              <b><?= h(dec($r['action'])) ?></b>
              <div class="qui"><?= h(depuis($r['date_action'])) ?> · <?= h(dec($r['utilisateur'])) ?></div>
              <?php if (trim((string)$r['details']) !== ''): ?><div class="det"><?= h(mb_strimwidth(dec($r['details']), 0, 90, '…')) ?></div><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
        <?php else: ?><div class="vide">Aucune action enregistrée.</div><?php endif; ?>
      </div>

      <div class="card">
        <h3><span class="t"><svg viewBox="0 0 24 24"><path d="M13 2L4 14h7l-1 8 9-12h-7z"/></svg>Services rapides</span></h3>
        <div class="services">
          <a class="sv s1" href="ajout.php"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>Ajouter une structure</a>
          <a class="sv s2" href="index.html?analyse=couverture"><svg viewBox="0 0 24 24"><path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/></svg>Analyse de couverture</a>
          <a class="sv s3" href="utilisateurs.php"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M16 4.5a3.5 3.5 0 010 7M18 14.5c2 .7 3.5 2.6 3.5 5.5"/></svg>Gérer les utilisateurs</a>
          <button type="button" class="sv s4" onclick="window.print()"><svg viewBox="0 0 24 24"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2"/><path d="M7 14h10v7H7z"/></svg>Imprimer le tableau de bord</button>
        </div>
      </div>
    </div>
  </div>

  <h2 class="sec">À traiter en priorité</h2>
  <div class="card">
    <h3>Points d'attention <span class="sm"><?= count($alertes) ?> point(s), classés par urgence</span></h3>
    <?php if ($alertes): ?>
    <ul class="alertes">
      <?php foreach ($alertes as $a): ?>
        <li class="<?= h($a['niv']) ?>"><span class="niv"><?= h($NIV[$a['niv']]) ?></span><b class="n"><?= (int)$a['n'] ?></b><span><?= h($a['txt']) ?></span><a href="<?= h($a['lien']) ?>">Ouvrir</a></li>
      <?php endforeach; ?>
    </ul>
    <?php else: ?><div class="ok">Rien à signaler : aucun signalement en attente et tous les quartiers sont couverts.</div><?php endif; ?>
  </div>

  <h2 class="sec" id="analyse">Réseau et couverture</h2>
  <div class="kpis">
    <div class="kpi"><span>Structures actives</span><b><?= nb($actifs) ?></b><small><?= nb($inactifs) ?> désactivée(s)</small></div>
    <div class="kpi"><span>Quartiers couverts</span><b><?= pct($nbQ - $non, $nbQ) ?></b><small><?= nb($non) ?> sans structure sur <?= nb($nbQ) ?></small></div>
    <div class="kpi <?= $loin ? 'orange' : '' ?>"><span>Distance moyenne</span><b><?= $distMoy === null ? '—' : nb($distMoy) . ' m' ?></b><small>à la structure la plus proche ; <?= nb($loin) ?> quartier(s) au-delà de 1 km</small></div>
    <div class="kpi <?= $nPanne ? 'rouge' : '' ?>"><span>Équipements en panne</span><b><?= nb($eq['panne'] ?? null) ?></b><small>sur <?= nb($eq['total'] ?? null) ?> suivi(s), <?= nb($nRetard) ?> maintenance(s) en retard</small></div>
  </div>

  <h2 class="sec">Gestion et activité</h2>
  <div class="kpis">
    <div class="kpi <?= $nSig ? 'rouge' : '' ?>"><span>Signalements en attente</span><b><?= nb($nSig) ?></b><small><?= nb($sig['traites'] ?? 0) ?> traité(s) au total</small></div>
    <div class="kpi"><span>Messages non lus</span><b><?= nb($msgNonLus) ?></b><small>formulaire de contact</small></div>
    <div class="kpi"><span>Actions sur 7 jours</span><b><?= nb($actions7) ?></b><small>enregistrées dans l'historique</small></div>
    <div class="kpi"><span>Comptes utilisateurs</span><b><?= nb($nbUsers) ?></b><small>administrateurs et gestionnaires</small></div>
  </div>

  <h2 class="sec">Répartition des structures</h2>
  <div class="g2">
    <div class="card"><h3>Par type</h3><p class="d">Structures actives uniquement.</p><div class="cv"><canvas id="c-types"></canvas></div></div>
    <div class="card"><h3>Par commune</h3><p class="d">Répartition par type au sein de chaque commune.</p><div class="cv"><canvas id="c-communes"></canvas></div></div>
  </div>
  <div class="g2">
    <div class="card"><h3>Couverture des quartiers</h3><p class="d">Nombre de structures actives par quartier.</p><div class="cv"><canvas id="c-couv"></canvas></div></div>
    <div class="card"><h3>Signalements sur 6 mois</h3><p class="d">Reçus et traités par mois.</p><div class="cv"><canvas id="c-mois"></canvas></div></div>
  </div>

  <h2 class="sec">Suivi territorial et activité</h2>
  <div class="g2">
    <div class="card">
      <h3>Quartiers prioritaires <a class="lienpill" href="index.html?analyse=couverture">Analyse complète</a></h3>
      <p class="d">Classés selon le nombre de structures et la distance à la plus proche.</p>
      <div class="scroll"><table><tr><th>Quartier</th><th>Commune</th><th class="r">Structures</th><th class="r">Distance</th><th>Priorité</th></tr>
      <?php foreach ($prio as $r): ?>
        <tr><td><b><?= h($r['quartier']) ?></b></td><td><?= h($r['commune']) ?></td><td class="r"><?= (int)$r['nbs'] ?></td><td class="r"><?= nb($r['dist']) ?> m</td><td><span class="bdg p<?= $r['classe'] ?>"><?= $LIB[$r['classe']] ?></span></td></tr>
      <?php endforeach; if (!$prio): ?><tr><td colspan="5" class="vide">Aucune donnée.</td></tr><?php endif; ?></table></div>
      <div class="note">Distance mesurée depuis un point intérieur du quartier. Aucune donnée de population n'est prise en compte.</div>
    </div>
    <div class="card"><h3>Activité des 14 derniers jours</h3><p class="d">Nombre d'actions enregistrées par jour.</p><div class="cv"><canvas id="c-jours"></canvas></div></div>
  </div>

  <div class="pied">Santé Thiès · Cartographie des structures sanitaires · Espace réservé aux administrateurs</div>
</main>
</div>

<script>
const D = <?= json_encode($chart, $JSONF) ?>;
const M = <?= json_encode($MAP, $JSONF) ?>;
const S = <?= json_encode($donut, $JSONF) ?>;
const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

/* ---------- Carte des signalements ---------- */
(function () {
    const carte = L.map('carte', { zoomControl: true, scrollWheelZoom: false }).setView([14.79, -16.93], 13);
    const satellite = L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, attribution: 'Powered by Esri' });
    const plan = L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', { subdomains: 'abcd', maxZoom: 19, attribution: '&copy; OpenStreetMap &copy; CARTO' });
    satellite.addTo(carte);
    L.control.layers({ 'Satellite': satellite, 'Plan': plan }, null, { position: 'topright', collapsed: true }).addTo(carte);
    const bornes = [];
    M.points.forEach(p => {
        if (!isFinite(p.lat) || !isFinite(p.lng)) return;
        const couleur = M.couleurs[p.st] || '#94a3b8';
        const icone = L.divIcon({ className: '', html: '<div class="pin" style="background:' + esc(couleur) + '"></div>', iconSize: [26, 26], iconAnchor: [13, 26], popupAnchor: [0, -24] });
        L.marker([p.lat, p.lng], { icon: icone }).addTo(carte).bindPopup(
            '<b>' + esc(p.motif) + '</b><br>' + (p.nom ? esc(p.nom) + '<br>' : '') +
            '<span style="color:#64748b">' + esc(p.num) + ' · ' + esc(M.libelles[p.st] || p.st) + '<br>' + esc(p.date) + '</span>');
        bornes.push([p.lat, p.lng]);
    });
    if (bornes.length > 1) carte.fitBounds(bornes, { padding: [30, 30], maxZoom: 15 });
    else if (bornes.length === 1) carte.setView(bornes[0], 15);
    setTimeout(() => carte.invalidateSize(), 200);
})();

/* ---------- Graphiques ---------- */
Chart.defaults.font.family = 'Inter, sans-serif';
Chart.defaults.font.size = 12;
Chart.defaults.color = '#5b6675';
const vide = (id, msg) => { const c = document.getElementById(id); c.parentNode.innerHTML = '<div class="vide">' + msg + '</div>'; };
const legende = { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 14 } };
const rond = (id, labels, data, colors) => new Chart(document.getElementById(id), {
    type: 'doughnut', data: { labels, datasets: [{ data, backgroundColor: colors, borderColor: '#fff', borderWidth: 2 }] },
    options: { responsive: true, maintainAspectRatio: false, cutout: '60%', plugins: { legend: Object.assign({}, legende, { position: 'right' }) } }
});
const axes = { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef1f4' }, border: { display: false } } };

/* Anneau des signalements : total au centre */
if (document.getElementById('c-sig')) {
    const total = S.data.reduce((a, b) => a + b, 0);
    new Chart(document.getElementById('c-sig'), {
        type: 'doughnut',
        data: { labels: S.labels, datasets: [{ data: S.data, backgroundColor: S.colors, borderColor: '#fff', borderWidth: 3 }] },
        options: { responsive: true, maintainAspectRatio: false, cutout: '66%', plugins: { legend: { display: false } } },
        plugins: [{ id: 'centre', afterDraw(ch) {
            const { ctx, chartArea: a } = ch, x = (a.left + a.right) / 2, y = (a.top + a.bottom) / 2;
            ctx.save(); ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillStyle = '#0f172a'; ctx.font = '800 24px Inter, sans-serif'; ctx.fillText(total, x, y - 6);
            ctx.fillStyle = '#64748b'; ctx.font = '500 11px Inter, sans-serif'; ctx.fillText('signalements', x, y + 14);
            ctx.restore();
        } }]
    });
}

if (D.types.data.length) rond('c-types', D.types.labels, D.types.data, D.types.colors); else vide('c-types', 'Aucune structure active.');

if (D.communes.labels.length) new Chart(document.getElementById('c-communes'), {
    type: 'bar', data: { labels: D.communes.labels, datasets: D.communes.datasets.map(d => Object.assign({ borderRadius: 2, maxBarThickness: 48 }, d)) },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: legende },
               scales: { x: Object.assign({ stacked: true }, axes.x), y: Object.assign({ stacked: true }, axes.y) } }
}); else vide('c-communes', 'Aucune donnée.');

new Chart(document.getElementById('c-mois'), {
    type: 'bar', data: { labels: D.mois.labels, datasets: [
        { label: 'Reçus', data: D.mois.recus, backgroundColor: '#f59e0b', borderRadius: 4 },
        { label: 'Traités', data: D.mois.traites, backgroundColor: '#22c55e', borderRadius: 4 } ] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: legende }, scales: axes }
});

if (D.couv.reduce((a, b) => a + b, 0)) rond('c-couv', ['3 structures ou plus', '1 à 2 structures', 'Aucune structure'], D.couv, ['#047857', '#d4a017', '#b42318']); else vide('c-couv', 'Aucun quartier.');

new Chart(document.getElementById('c-jours'), {
    type: 'line', data: { labels: D.jours.labels, datasets: [{ label: 'Actions', data: D.jours.data, borderColor: '#1d6df2', backgroundColor: 'rgba(29,109,242,.10)', fill: true, tension: .3, pointRadius: 2.5 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: axes }
});
</script>
</body>
</html>