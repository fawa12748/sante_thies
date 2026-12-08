<?php
// Espace gestionnaire : tableau de bord, structures, demandes, carte, statistiques
require 'php/config.php';
require 'php/auth.php';

if (!estGestionnaire()) { header('Location: login.php'); exit; }

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function d($v) { return html_entity_decode((string)$v, ENT_QUOTES, 'UTF-8'); }
function nf($n) { return number_format((float)$n, 0, ',', ' '); }

$ACTIF = "COALESCE(s.statut::text, 'true') IN ('true', 't', '1')";
$TYPES = ['Hopital' => '#ef4444', 'Centre de santé' => '#3b82f6', 'Poste de santé' => '#22c55e', 'Clinique' => '#a855f7', 'Pharmacie' => '#f97316'];
$MOTIFS = [
    'position'        => 'Position incorrecte',
    'fermee'          => 'Structure fermée ou déménagée',
    'info_incorrecte' => 'Nom ou type incorrect',
    'info_manquante'  => 'Information manquante',
    'autre'           => 'Autre problème'
];
$STATUTS = [
    'en_attente' => ['En attente', 'b-att'],
    'approuvee'  => ['Acceptée',   'b-ok'],
    'refusee'    => ['Refusée',    'b-no']
];
$login = $_SESSION['utilisateur'];

/* ---------- Profil et domaine de gestion ---------- */
try {
    $st = $pdo->prepare("SELECT login, role, domaine, commune FROM utilisateurs WHERE login = :l");
    $st->execute([':l' => $login]);
    $moi = $st->fetch();
    $pdo->query("SELECT 1 FROM demandes LIMIT 1");
} catch (PDOException $e) {
    error_log('gestionnaire.php : ' . $e->getMessage());
    http_response_code(500);
    die("Base non à jour : exécutez le script sql/migration_gestionnaire.sql dans pgAdmin.");
}
if (!$moi) { header('Location: logout.php'); exit; }
// Gestionnaire unique : il gère toutes les structures (aucun filtre d'affectation)
$nbMes = (int)$pdo->query("SELECT COUNT(*) FROM structure_sanitaire")->fetchColumn();
$libDomaine = 'Toutes les structures (' . $nbMes . ')';

// Condition de portée : seules les structures du domaine du gestionnaire
function portee($login, $alias = 's') {
    return [[], []];
}
function requete($pdo, $sql, $params = []) {
    $st = $pdo->prepare($sql); $st->execute($params); return $st;
}
[$cond, $pPortee] = portee($login);
$where = $cond ? 'WHERE ' . implode(' AND ', $cond) : '';

/* ---------- Page demandée ---------- */
$pages = ['dashboard', 'structures', 'signaler', 'suivi', 'carte', 'stats'];
$p = $_GET['p'] ?? 'dashboard';
if (!in_array($p, $pages, true)) { $p = 'dashboard'; }

/* ---------- Envoi d'une demande (signaler une erreur) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $sid   = filter_var($_POST['structure_id'] ?? 0, FILTER_VALIDATE_INT);
    $motif = (string)($_POST['motif'] ?? '');
    $msg   = trim((string)($_POST['message'] ?? ''));
    $err = null;
    if (!$sid || $sid < 1)               { $err = "Choisissez une structure."; }
    elseif (!isset($MOTIFS[$motif]))     { $err = "Motif invalide."; }
    elseif (mb_strlen($msg) < 5 || mb_strlen($msg) > 1000) { $err = "La description doit contenir entre 5 et 1000 caractères."; }
    else {
        $c2 = $cond; $p2 = $pPortee;
        $c2[] = 's.id = :id'; $p2[':id'] = $sid;
        $ok = requete($pdo, "SELECT s.id FROM structure_sanitaire s WHERE " . implode(' AND ', $c2), $p2)->fetch();
        if (!$ok) { $err = "Cette structure n'est pas dans votre domaine de gestion."; }
        else {
            requete($pdo, "INSERT INTO demandes (structure_id, gestionnaire, motif, message) VALUES (:s, :g, :m, :t)",
                [':s' => $sid, ':g' => $login, ':m' => $motif, ':t' => $msg]);
            logAction($pdo, 'Demande gestionnaire', "Structure #$sid : $motif");
        }
    }
    if ($err) { $_SESSION['flash'] = ['err', $err]; header('Location: gestionnaire.php?p=signaler&id=' . (int)$sid); }
    else      { $_SESSION['flash'] = ['ok', "Votre demande a été envoyée à l'administrateur."]; header('Location: gestionnaire.php?p=suivi'); }
    exit;
}
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$csrf = csrfToken();

/* ---------- Données communes ---------- */
$nbDem = ['en_attente' => 0, 'approuvee' => 0, 'refusee' => 0];
foreach (requete($pdo, "SELECT statut, COUNT(*) n FROM demandes WHERE gestionnaire = :g GROUP BY statut", [':g' => $login]) as $r) {
    $nbDem[$r['statut']] = (int)$r['n'];
}
$peutGarde = true;

/* ---------- Données par page ---------- */
$titres = [
    'dashboard'  => ['Tableau de bord', 'Vue d\'ensemble de votre domaine de gestion'],
    'structures' => ['Consulter les structures', 'Hôpitaux, centres, postes de santé, cliniques et pharmacies'],
    'signaler'   => ['Signaler une erreur', 'Mauvaise localisation ou informations incorrectes'],
    'suivi'      => ['Suivi des demandes', 'Demandes envoyées à l\'administrateur'],
    'carte'      => ['Consultation cartographique', 'Localiser vos structures sur la carte'],
    'stats'      => ['Statistiques', 'Chiffres de votre domaine de gestion']
];

if ($p === 'dashboard') {
    $k = requete($pdo, "SELECT COUNT(*) total, COUNT(*) FILTER (WHERE $ACTIF) actifs, COUNT(DISTINCT s.quartier) quartiers FROM structure_sanitaire s $where", $pPortee)->fetch();
    $recentes = requete($pdo, "SELECT d.*, s.nom AS structure_nom FROM demandes d LEFT JOIN structure_sanitaire s ON s.id = d.structure_id WHERE d.gestionnaire = :g ORDER BY d.cree_le DESC LIMIT 5", [':g' => $login])->fetchAll();
}
if ($p === 'structures' || $p === 'signaler') {
    $liste = requete($pdo, "SELECT s.id, s.nom, s.type, s.commune, s.quartier, ($ACTIF) AS actif FROM structure_sanitaire s $where ORDER BY s.nom", $pPortee)->fetchAll();
    $typesListe = []; $quartiersListe = [];
    foreach ($liste as $s0) { $typesListe[d($s0['type'])] = true; $quartiersListe[d($s0['quartier'])] = true; }
    $typesListe = array_keys($typesListe); sort($typesListe);
    $quartiersListe = array_keys($quartiersListe); sort($quartiersListe);
}
if ($p === 'suivi') {
    $etat = $_GET['etat'] ?? 'toutes';
    $sql = "SELECT d.*, s.nom AS structure_nom FROM demandes d LEFT JOIN structure_sanitaire s ON s.id = d.structure_id WHERE d.gestionnaire = :g";
    $pp = [':g' => $login];
    if (isset($STATUTS[$etat])) { $sql .= " AND d.statut = :e"; $pp[':e'] = $etat; } else { $etat = 'toutes'; }
    $demandes = requete($pdo, $sql . " ORDER BY d.cree_le DESC", $pp)->fetchAll();
}
if ($p === 'carte') {
    $points = [];
    foreach (requete($pdo, "SELECT s.id, s.nom, s.type, s.commune, s.quartier, ST_AsGeoJSON(ST_Transform(s.geom, 4326)) AS g FROM structure_sanitaire s " . ($where ? "$where AND " : "WHERE ") . $ACTIF, $pPortee) as $r) {
        $g = json_decode($r['g'], true);
        if (!$g || $g['type'] !== 'Point') { continue; }
        $points[] = ['id' => (int)$r['id'], 'nom' => d($r['nom']), 'type' => d($r['type']), 'commune' => d($r['commune']), 'quartier' => d($r['quartier']), 'lng' => $g['coordinates'][0], 'lat' => $g['coordinates'][1]];
    }
}
if ($p === 'stats') {
    $parType    = requete($pdo, "SELECT s.type, COUNT(*) n FROM structure_sanitaire s " . ($where ? "$where AND " : "WHERE ") . "$ACTIF GROUP BY s.type ORDER BY n DESC", $pPortee)->fetchAll();
    $parCommune = requete($pdo, "SELECT s.commune, COUNT(*) n FROM structure_sanitaire s " . ($where ? "$where AND " : "WHERE ") . "$ACTIF GROUP BY s.commune ORDER BY n DESC", $pPortee)->fetchAll();
    $parQuartier = requete($pdo, "SELECT s.quartier, COUNT(*) n FROM structure_sanitaire s " . ($where ? "$where AND " : "WHERE ") . "$ACTIF GROUP BY s.quartier ORDER BY n DESC, s.quartier LIMIT 12", $pPortee)->fetchAll();
    // Quartiers de la zone sans structure du domaine (LEFT JOIN + IS NULL, ST_Within)
    $join = "ST_Within(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326)) AND $ACTIF";
    $sans = requete($pdo, "SELECT q.commune, q.quartier FROM quartiers q LEFT JOIN structure_sanitaire s ON $join WHERE s.id IS NULL ORDER BY q.commune, q.quartier")->fetchAll();
    $nbQ = requete($pdo, "SELECT COUNT(*) FROM quartiers q")->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titres[$p][0]) ?> · Espace gestionnaire · Santé Thiès</title>
<link rel="icon" type="image/png" href="images/logo.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="css/espace.css">
<?php if ($p === 'carte'): ?><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><?php endif; ?>
<script src="js/theme.js"></script>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<button class="menu-btn" onclick="document.getElementById('sb').classList.toggle('ouvert')" aria-label="Menu">☰</button>

<aside class="sb" id="sb">
    <a href="gestionnaire.php" class="logo"><img src="images/logo.png" alt="Logo"><span>SANTÉ THIÈS<small>Espace gestionnaire</small></span></a>

    <div class="sb-titre">Gestion</div>
    <a class="item <?= $p === 'dashboard' ? 'actif' : '' ?>" href="gestionnaire.php?p=dashboard"><i class="fa-solid fa-gauge"></i> Tableau de bord</a>
    <a class="item <?= $p === 'structures' ? 'actif' : '' ?>" href="gestionnaire.php?p=structures"><i class="fa-solid fa-hospital"></i> Consulter les structures</a>
    <a class="item <?= $p === 'signaler' ? 'actif' : '' ?>" href="gestionnaire.php?p=signaler"><i class="fa-solid fa-flag"></i> Signaler une erreur</a>
    <a class="item <?= $p === 'suivi' ? 'actif' : '' ?>" href="gestionnaire.php?p=suivi"><i class="fa-solid fa-clipboard-check"></i> Suivi des demandes<?php if ($nbDem['en_attente']): ?><span class="nb"><?= $nbDem['en_attente'] ?></span><?php endif; ?></a>

    <div class="sb-titre">Analyse</div>
    <a class="item <?= $p === 'carte' ? 'actif' : '' ?>" href="gestionnaire.php?p=carte"><i class="fa-solid fa-map-location-dot"></i> Consultation cartographique</a>
    <a class="item <?= $p === 'stats' ? 'actif' : '' ?>" href="gestionnaire.php?p=stats"><i class="fa-solid fa-chart-pie"></i> Statistiques</a>

    <div class="sb-titre">Liens</div>
    <?php if ($peutGarde): ?><a class="item" href="garde.php"><i class="fa-solid fa-moon"></i> Pharmacies de garde</a><?php endif; ?>
    <a class="item" href="index.html"><i class="fa-solid fa-map"></i> Carte publique</a>
    <?php if (estAdmin()): ?><a class="item" href="admin.php"><i class="fa-solid fa-user-shield"></i> Administration</a><?php endif; ?>
    <a class="item" href="profil.php"><i class="fa-regular fa-user"></i> Mon profil</a>
    <a class="item out" href="logout.php" style="margin-top:auto"><i class="fa-solid fa-arrow-right-from-bracket"></i> Déconnexion</a>
</aside>

<div class="main">
    <div class="top">
        <div><h1><?= h($titres[$p][0]) ?></h1><small><?= h($titres[$p][1]) ?></small></div>
        <div class="chips">
            <span class="chip"><i class="fa-solid fa-user"></i> <?= h($login) ?></span>
            <span class="chip gris"><i class="fa-solid fa-layer-group"></i> <?= h($libDomaine) ?></span>
        </div>
    </div>

    <div class="contenu">
    <?php if ($flash): ?><div class="flash <?= $flash[0] ?>"><?= h($flash[1]) ?></div><?php endif; ?>

<?php /* ================= TABLEAU DE BORD ================= */ if ($p === 'dashboard'): ?>
    <div class="kpis">
        <div class="kpi"><span>Structures gérées</span><b><?= nf($k['total']) ?></b><small><?= nf($k['actifs']) ?> active(s) · <?= nf($k['total'] - $k['actifs']) ?> désactivée(s)</small></div>
        <div class="kpi bleu"><span>Quartiers couverts</span><b><?= nf($k['quartiers']) ?></b><small>où se trouvent vos structures</small></div>
        <div class="kpi or"><span>Demandes en cours</span><b><?= $nbDem['en_attente'] ?></b><small>en attente de l'administrateur</small></div>
        <div class="kpi rouge"><span>Demandes traitées</span><b><?= $nbDem['approuvee'] + $nbDem['refusee'] ?></b><small><?= $nbDem['approuvee'] ?> acceptée(s) · <?= $nbDem['refusee'] ?> refusée(s)</small></div>
    </div>

    <div class="grille2">
        <div class="card">
            <h2>Dernières demandes</h2><p class="sous">Vos 5 dernières demandes à l'administrateur</p>
            <?php if (!$recentes): ?><div class="vide">Aucune demande envoyée pour le moment.</div><?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Structure</th><th>Motif</th><th>État</th></tr></thead><tbody>
            <?php foreach ($recentes as $r): [$lib, $cl] = $STATUTS[$r['statut']] ?? [$r['statut'], 'b-off']; ?>
                <tr><td><b><?= h(d($r['structure_nom'] ?? 'Structure supprimée')) ?></b></td><td><?= h($MOTIFS[$r['motif']] ?? $r['motif']) ?></td><td><span class="badge <?= $cl ?>"><?= h($lib) ?></span></td></tr>
            <?php endforeach; ?></tbody></table></div>
            <?php endif; ?>
        </div>
        <div class="card">
            <h2>Accès rapides</h2><p class="sous">Les actions les plus utilisées</p>
            <div style="display:flex;flex-direction:column;gap:10px">
                <a class="btn btn-p" href="gestionnaire.php?p=signaler"><i class="fa-solid fa-flag"></i> Signaler une erreur</a>
                <a class="btn btn-n" href="gestionnaire.php?p=structures"><i class="fa-solid fa-hospital"></i> Consulter mes structures</a>
                <a class="btn btn-o" href="gestionnaire.php?p=carte"><i class="fa-solid fa-map-location-dot"></i> Voir sur la carte</a>
                <a class="btn btn-o" href="gestionnaire.php?p=stats"><i class="fa-solid fa-chart-pie"></i> Mes statistiques</a>
                <?php if ($peutGarde): ?><a class="btn btn-o" href="garde.php"><i class="fa-solid fa-moon"></i> Planning des pharmacies de garde</a><?php endif; ?>
            </div>
        </div>
    </div>

<?php /* ================= STRUCTURES ================= */ elseif ($p === 'structures'): ?>
    <div class="card">
        <div class="filtres">
            <div><label for="q">Recherche</label><input type="text" id="q" placeholder="Nom de la structure…"></div>
            <div><label for="ft">Type</label><select id="ft"><option value="">Tous les types</option><?php foreach ($typesListe as $t): ?><option><?= h($t) ?></option><?php endforeach; ?></select></div>
            <div><label for="fq">Quartier</label><select id="fq"><option value="">Tous les quartiers</option><?php foreach ($quartiersListe as $t): ?><option><?= h($t) ?></option><?php endforeach; ?></select></div>
        </div>
        <p class="sous" id="compte"><?= count($liste) ?> structure(s)</p>
        <div class="table-wrap"><table id="tab"><thead><tr><th>Nom</th><th>Type</th><th>Quartier</th><th>Commune</th><th>État</th><th></th></tr></thead><tbody>
        <?php foreach ($liste as $s): $t = d($s['type']); ?>
            <tr data-nom="<?= h(mb_strtolower(d($s['nom']))) ?>" data-type="<?= h($t) ?>" data-q="<?= h(d($s['quartier'])) ?>">
                <td><b><?= h(d($s['nom'])) ?></b></td>
                <td><span class="dot" style="background:<?= $TYPES[$t] ?? '#64748b' ?>"></span><?= h($t) ?></td>
                <td><?= h(d($s['quartier'])) ?></td><td><?= h(d($s['commune'])) ?></td>
                <td><?= $s['actif'] ? '<span class="badge b-ok">Active</span>' : '<span class="badge b-off">Désactivée</span>' ?></td>
                <td><a class="btn btn-o btn-s" href="gestionnaire.php?p=signaler&id=<?= (int)$s['id'] ?>"><i class="fa-solid fa-flag"></i> Signaler</a></td>
            </tr>
        <?php endforeach; ?></tbody></table></div>
    </div>
    <script>
    (function(){var q=document.getElementById('q'),t=document.getElementById('ft'),z=document.getElementById('fq'),rows=[].slice.call(document.querySelectorAll('#tab tbody tr')),c=document.getElementById('compte');
    function f(){var n=0,s=q.value.trim().toLowerCase();rows.forEach(function(r){var ok=(!s||r.dataset.nom.indexOf(s)>-1)&&(!t.value||r.dataset.type===t.value)&&(!z.value||r.dataset.q===z.value);r.style.display=ok?'':'none';if(ok)n++;});c.textContent=n+' structure(s)';}
    q.addEventListener('input',f);t.addEventListener('change',f);z.addEventListener('change',f);})();
    </script>

<?php /* ================= SIGNALER ================= */ elseif ($p === 'signaler'): $pre = (int)($_GET['id'] ?? 0); ?>
    <div class="grille2">
        <div class="card">
            <h2>Nouvelle demande</h2><p class="sous">L'administrateur recevra votre demande et vous répondra dans « Suivi des demandes ».</p>
            <form method="post" action="gestionnaire.php?p=signaler">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <div class="champ"><label for="structure_id">Structure concernée *</label>
                    <select name="structure_id" id="structure_id" required><option value="">— Choisir une structure —</option>
                    <?php foreach ($liste as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $pre === (int)$s['id'] ? 'selected' : '' ?>><?= h(d($s['nom'])) ?> (<?= h(d($s['type'])) ?> · <?= h(d($s['quartier'])) ?>)</option><?php endforeach; ?></select></div>
                <div class="champ"><label for="motif">Type de problème *</label>
                    <select name="motif" id="motif" required><option value="">— Choisir un motif —</option>
                    <?php foreach ($MOTIFS as $kk => $v): ?><option value="<?= h($kk) ?>"><?= h($v) ?></option><?php endforeach; ?></select></div>
                <div class="champ"><label for="message">Description *</label>
                    <textarea name="message" id="message" minlength="5" maxlength="1000" required placeholder="Expliquez le problème : ce qui est faux et ce qui devrait être corrigé…"></textarea></div>
                <button class="btn btn-p" type="submit"><i class="fa-solid fa-paper-plane"></i> Envoyer à l'administrateur</button>
            </form>
        </div>
        <div class="card">
            <h2>Comment ça marche ?</h2><p class="sous">Le circuit d'une demande</p>
            <ol style="line-height:1.9;color:var(--muted);padding-left:20px;margin:0">
                <li>Vous décrivez l'erreur (position, fermeture, nom, information manquante).</li>
                <li>La demande est envoyée à l'administrateur, état <span class="badge b-att">En attente</span>.</li>
                <li>L'administrateur vérifie, corrige la structure si nécessaire et répond.</li>
                <li>Vous suivez le résultat dans <a href="gestionnaire.php?p=suivi" style="color:var(--teal);font-weight:700">Suivi des demandes</a> : <span class="badge b-ok">Acceptée</span> ou <span class="badge b-no">Refusée</span>.</li>
            </ol>
        </div>
    </div>

<?php /* ================= SUIVI ================= */ elseif ($p === 'suivi'): ?>
    <div class="onglets">
        <a class="<?= $etat === 'toutes' ? 'actif' : '' ?>" href="gestionnaire.php?p=suivi">Toutes</a>
        <a class="<?= $etat === 'en_attente' ? 'actif' : '' ?>" href="gestionnaire.php?p=suivi&etat=en_attente">En attente (<?= $nbDem['en_attente'] ?>)</a>
        <a class="<?= $etat === 'approuvee' ? 'actif' : '' ?>" href="gestionnaire.php?p=suivi&etat=approuvee">Acceptées (<?= $nbDem['approuvee'] ?>)</a>
        <a class="<?= $etat === 'refusee' ? 'actif' : '' ?>" href="gestionnaire.php?p=suivi&etat=refusee">Refusées (<?= $nbDem['refusee'] ?>)</a>
    </div>
    <?php if (!$demandes): ?><div class="card vide">Aucune demande dans cette catégorie.</div><?php endif; ?>
    <?php foreach ($demandes as $r): [$lib, $cl] = $STATUTS[$r['statut']] ?? [$r['statut'], 'b-off']; ?>
        <div class="dem">
            <div class="dem-tete"><h3><?= h(d($r['structure_nom'] ?? 'Structure supprimée')) ?></h3><span class="badge <?= $cl ?>"><?= h($lib) ?></span></div>
            <div class="meta"><b><?= h($MOTIFS[$r['motif']] ?? $r['motif']) ?></b> · envoyée le <?= h(date('d/m/Y à H:i', strtotime($r['cree_le']))) ?></div>
            <p class="msg"><?= h($r['message']) ?></p>
            <?php if ($r['statut'] !== 'en_attente'): ?>
                <div class="rep"><b>Réponse de l'administrateur<?= $r['traite_par'] ? ' (' . h($r['traite_par']) . ')' : '' ?> :</b><br><?= $r['reponse'] ? h($r['reponse']) : 'Aucun commentaire.' ?></div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

<?php /* ================= CARTE ================= */ elseif ($p === 'carte'): ?>
    <div class="card">
        <h2>Vos structures sur la carte</h2><p class="sous"><?= count($points) ?> structure(s) active(s) · cliquez sur un point pour le détail.</p>
        <div id="carte"></div>
        <div style="display:flex;flex-wrap:wrap;gap:8px 18px;margin-top:14px;font-size:.82rem;font-weight:600">
            <?php foreach ($TYPES as $t => $c): ?><span><span class="dot" style="background:<?= $c ?>"></span><?= h($t) ?></span><?php endforeach; ?>
        </div>
    </div>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    var pts = <?= json_encode($points, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
    var C = <?= json_encode($TYPES) ?>;
    var map = L.map('carte').setView([14.79, -16.93], 13);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap'}).addTo(map);
    L.control.scale({imperial: false}).addTo(map);
    function e(s){return String(s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
    var g = L.featureGroup().addTo(map);
    pts.forEach(function(p){
        L.circleMarker([p.lat, p.lng], {radius: 8, color: '#fff', weight: 2, fillColor: C[p.type] || '#64748b', fillOpacity: 1}).addTo(g)
         .bindPopup('<b>'+e(p.nom)+'</b><br>'+e(p.type)+'<br>'+e(p.quartier)+' · '+e(p.commune)+'<br><a href="gestionnaire.php?p=signaler&id='+p.id+'">Signaler une erreur →</a>');
    });
    if (pts.length) map.fitBounds(g.getBounds(), {padding: [30, 30], maxZoom: 16});
    </script>

<?php /* ================= STATISTIQUES ================= */ elseif ($p === 'stats'): $tot = array_sum(array_column($parType, 'n')); $couv = $nbQ - count($sans); ?>
    <div class="kpis">
        <div class="kpi"><span>Structures actives</span><b><?= nf($tot) ?></b><small><?= h($libDomaine) ?></small></div>
        <div class="kpi bleu"><span>Quartiers couverts</span><b><?= nf($couv) ?> / <?= nf($nbQ) ?></b><small><?= $nbQ ? number_format($couv * 100 / $nbQ, 1, ',', ' ') : 0 ?> % de couverture</small></div>
        <div class="kpi rouge"><span>Quartiers sans structure</span><b><?= nf(count($sans)) ?></b><small>de votre domaine</small></div>
    </div>
    <div class="grille2">
        <div class="card"><h2>Répartition par type</h2><p class="sous">Part de chaque catégorie</p><div class="chart-box"><canvas id="c1"></canvas></div></div>
        <div class="card"><h2>Quartiers les mieux équipés</h2><p class="sous">12 premiers quartiers</p><div class="chart-box"><canvas id="c2"></canvas></div></div>
    </div>
    <div class="grille2">
        <div class="card"><h2>Par commune</h2><p class="sous">Nombre de structures</p>
            <div class="table-wrap"><table><thead><tr><th>Commune</th><th>Structures</th></tr></thead><tbody>
            <?php foreach ($parCommune as $r): ?><tr><td><?= h(d($r['commune'])) ?></td><td><b><?= (int)$r['n'] ?></b></td></tr><?php endforeach; ?></tbody></table></div></div>
        <div class="card"><h2>Quartiers sans structure</h2><p class="sous">Zones non couvertes par votre domaine (analyse PostGIS)</p>
            <?php if (!$sans): ?><div class="flash ok">Tous les quartiers contiennent au moins une structure.</div><?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Quartier</th><th>Commune</th></tr></thead><tbody>
            <?php foreach ($sans as $r): ?><tr><td><b><?= h(d($r['quartier'])) ?></b></td><td><?= h(d($r['commune'])) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
    var C = <?= json_encode($TYPES) ?>;
    var T = <?= json_encode(array_map(fn($r) => ['t' => d($r['type']), 'n' => (int)$r['n']], $parType), JSON_UNESCAPED_UNICODE) ?>;
    var Q = <?= json_encode(array_map(fn($r) => ['q' => d($r['quartier']), 'n' => (int)$r['n']], $parQuartier), JSON_UNESCAPED_UNICODE) ?>;
    new Chart(document.getElementById('c1'), {type: 'doughnut', data: {labels: T.map(function(x){return x.t;}), datasets: [{data: T.map(function(x){return x.n;}), backgroundColor: T.map(function(x){return C[x.t] || '#64748b';}), borderWidth: 0}]}, options: {responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: {legend: {position: 'right', labels: {usePointStyle: true}}}}});
    new Chart(document.getElementById('c2'), {type: 'bar', data: {labels: Q.map(function(x){return x.q;}), datasets: [{data: Q.map(function(x){return x.n;}), backgroundColor: '#059669', borderRadius: 6}]}, options: {indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: {legend: {display: false}}, scales: {x: {beginAtZero: true, ticks: {precision: 0}}}}});
    </script>
<?php endif; ?>
    </div>
</div>
<script src="js/chatbot.js?v=3" defer></script>
</body>
</html>