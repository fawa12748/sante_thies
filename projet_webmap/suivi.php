<?php
require 'php/config.php';
require 'php/signalement_schema.php';
assurerSchemaSignalements($pdo);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

/* ---------- Réglages ---------- */
// true  : une recherche par e-mail / téléphone n'affiche PAS la réponse de l'équipe
//         (il faut le numéro de suivi pour la lire). Plus confidentiel, moins pratique.
// false : la réponse est visible dans les deux cas.
$MODE_CONTACT_REDUIT = false;
$ESSAIS_MAX   = 15;    // recherches autorisées ...
$ESSAIS_FENETRE = 300; // ... par fenêtre de 5 minutes (par visiteur)

/* ---------- Libellés ---------- */
$libelles = [
    'position'        => 'Position incorrecte',
    'fermee'          => 'Structure fermée / déménagée',
    'info_incorrecte' => 'Nom ou type incorrect',
    'info_manquante'  => 'Information manquante',
    'autre'           => 'Autre problème',
    'medicaments'     => 'Manque de médicaments',
    'personnel'       => 'Manque de personnel',
    'equipements'     => 'Équipement défaillant ou manquant',
    'hygiene'         => 'Hygiène et propreté',
    'attente'         => 'Temps d\'attente excessif',
    'accueil'         => 'Accueil ou comportement du personnel',
    'tarifs'          => 'Tarifs abusifs ou non affichés'
];
$statuts = [
    'nouveau'  => ['En attente',          'fa-regular fa-clock',  'badge-attente'],
    'en_cours' => ["En cours d'examen",   'fa-solid fa-spinner',  'badge-encours'],
    'resolu'   => ['Résolu',              'fa-solid fa-check-double', 'badge-traite'],
    'refuse'   => ['Refusé',              'fa-solid fa-ban',      'badge-refuse'],
];
if (!function_exists('h')) { function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }
function normStatut($s) {
    if ($s === 'traite') { return 'resolu'; }              // ancien statut
    return in_array($s, ['nouveau', 'en_cours', 'resolu', 'refuse'], true) ? $s : 'nouveau';
}
function fd($d)  { return $d ? date('d/m/Y', strtotime($d)) : ''; }
function fdh($d) { return $d ? date('d/m/Y à H:i', strtotime($d)) : ''; }

$resultats = [];
$recherche_faite = false;
$recherche = '';
$par_numero = false;
$limite_atteinte = false;
$nb = ['total' => 0, 'attente' => 0, 'resolu' => 0, 'refuse' => 0];
$dernier_traite_id = 'aucun';

// Saisie : un numéro de suivi (SIG-2026-K7Q9XM) OU un e-mail / téléphone.
// « q » est le nom du champ ; l'ancien paramètre « contact » reste accepté.
$saisie = trim((string)($_GET['q'] ?? $_GET['contact'] ?? ''));
$saisie = mb_substr($saisie, 0, 150);

if ($saisie !== '') {
    $recherche_faite = true;
    $recherche = $saisie;

    // Numéro tolérant : « sig 2026 k7q9xm », « SIG2026K7Q9XM »… sont reconnus
    $compact = strtoupper(preg_replace('/[\s\-_]+/', '', $saisie));
    if (preg_match('/^SIG(\d{4})([A-Z0-9]{6})$/', $compact, $m)) {
        $par_numero = true;
        $numero_norm = 'SIG-' . $m[1] . '-' . $m[2];
    }

    // Limite de recherches (anti-devinette) : par visiteur, sur une fenêtre glissante
    $maintenant = time();
    $essais = array_filter($_SESSION['suivi_essais'] ?? [], function ($t) use ($maintenant, $ESSAIS_FENETRE) {
        return $t > $maintenant - $ESSAIS_FENETRE;
    });
    if (count($essais) >= $ESSAIS_MAX) {
        $limite_atteinte = true;
    } else {
        $essais[] = $maintenant;
        $_SESSION['suivi_essais'] = array_values($essais);

        $sql = "SELECT s.*, st.nom AS structure_nom
                FROM signalements s
                LEFT JOIN structure_sanitaire st ON s.structure_id = st.id
                WHERE " . ($par_numero ? "s.numero = :v" : "LOWER(TRIM(s.contact)) = LOWER(:v)") . "
                ORDER BY s.cree_le DESC";
        $q = $pdo->prepare($sql);
        $q->execute([':v' => $par_numero ? $numero_norm : $saisie]);
        $resultats = $q->fetchAll();

        foreach ($resultats as $r) {
            $nb['total']++;
            $c = normStatut($r['statut']);
            if ($c === 'nouveau' || $c === 'en_cours') { $nb['attente']++; }
            elseif ($c === 'resolu') { $nb['resolu']++; }
            else { $nb['refuse']++; }
            if ($c === 'resolu' || $c === 'refuse') {
                if ($dernier_traite_id === 'aucun') { $dernier_traite_id = $r['id']; }
            }
        }
    }
}
$nb_clos = $nb['resolu'] + $nb['refuse'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Suivi de mes signalements - Santé Thiès</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --navy: #092f42; --teal: #079b94; --mint: #e3f6f1; --bg: #f4f8fa;
            --white: #ffffff; --border: #e1eaee; --ink: #173746; --muted: #657b87;
            --gold: #f5c76c; --red: #c0392b; --green: #10b981;
            --shadow-sm: 0 4px 14px rgba(9,47,66,.06);
            --shadow-md: 0 12px 32px rgba(9,47,66,.10);
        }
        * { box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--ink); margin: 0; min-height: 100vh; display: flex; flex-direction: column; }

        /* HEADER */
        .header { background: var(--navy); color: white; padding: 15px 0; box-shadow: var(--shadow-sm); }
        .nav { max-width: 900px; margin: auto; display: flex; justify-content: space-between; align-items: center; padding: 0 20px; }
        .logo { display: flex; align-items: center; gap: 12px; font-family: 'Manrope', sans-serif; font-weight: 800; font-size: 1.2rem; color: white; text-decoration: none; }
        .logo-icon { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; background: linear-gradient(135deg, var(--teal), #05827c); color: white; font-size: 20px; }
        .nav-links a { color: #a1b9c2; text-decoration: none; font-weight: 600; font-size: .95rem; transition: .2s; display: flex; align-items: center; gap: 6px; }
        .nav-links a:hover { color: white; }

        .container { max-width: 900px; margin: 40px auto; padding: 0 20px; flex: 1; width: 100%; }

        /* BANNIÈRES */
        .notif-banner { padding: 16px 20px; border-radius: 12px; margin-bottom: 25px; display: flex; align-items: center; gap: 15px; animation: slideDown .5s ease-out; }
        .notif-banner i { font-size: 1.5rem; }
        .notif-banner p { margin: 0; font-size: .95rem; font-weight: 500; }
        .notif-attente { background: #fffbeb; border: 1px solid #fcd34d; border-left: 5px solid var(--gold); color: #92400e; }
        .notif-attente i { color: #d97706; }
        .notif-traite { background: #ecfdf5; border: 1px solid #a7f3d0; border-left: 5px solid var(--green); color: #065f46; }
        .notif-traite i { color: var(--green); }
        .notif-limite { background: #fdecea; border: 1px solid #f5c6c0; border-left: 5px solid var(--red); color: #7f1d1d; }
        .notif-limite i { color: var(--red); }
        @keyframes slideDown { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        /* RECHERCHE */
        .search-card { background: var(--white); padding: 40px; border-radius: 24px; box-shadow: var(--shadow-md); border: 1px solid var(--border); text-align: center; margin-bottom: 30px; position: relative; overflow: hidden; }
        .search-card::before { content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 6px; background: linear-gradient(90deg, var(--teal), var(--navy)); }
        .search-icon-large { width: 70px; height: 70px; background: var(--mint); color: var(--teal); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 20px; }
        h1 { color: var(--navy); font-family: 'Manrope', sans-serif; margin: 0 0 10px; font-size: 1.8rem; letter-spacing: -.5px; }
        .subtitle { color: var(--muted); font-size: 1rem; margin: 0 auto 26px; max-width: 520px; line-height: 1.6; }
        .search-form { display: flex; gap: 12px; max-width: 600px; margin: 0 auto; }
        .input-group { position: relative; flex: 1; }
        .input-group i { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 1.1rem; }
        .input-group input { width: 100%; padding: 16px 20px 16px 48px; border: 2px solid var(--border); border-radius: 14px; font-family: inherit; font-size: 1rem; color: var(--ink); background: var(--bg); transition: .2s; outline: none; }
        .input-group input:focus { border-color: var(--teal); background: var(--white); box-shadow: 0 0 0 4px rgba(7,155,148,.12); }
        .btn-search { background: var(--teal); color: white; border: none; padding: 0 30px; border-radius: 14px; font-weight: 700; font-size: 1rem; cursor: pointer; transition: .2s; display: flex; align-items: center; gap: 8px; height: 56px; font-family: inherit; }
        .btn-search:hover { background: #05827c; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(7,155,148,.3); }
        .astuce { margin: 14px auto 0; font-size: .82rem; color: var(--muted); }
        .astuce i { color: var(--teal); }

        /* RÉSUMÉ + FILTRES */
        .resume { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
        .resume h2 { margin: 0; font-family: 'Manrope', sans-serif; color: var(--navy); font-size: 1.15rem; display: flex; align-items: center; gap: 10px; }
        .cloche-notif { position: relative; display: inline-flex; align-items: center; justify-content: center; color: var(--navy); font-size: 1.15rem; background: #f0fdf4; width: 40px; height: 40px; border-radius: 50%; border: 1px solid #bbf7d0; }
        .cloche-badge { position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; font-size: .7rem; font-weight: 800; min-width: 20px; height: 20px; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: 2px solid white; padding: 0 4px; transition: opacity .5s ease; }
        .filtres { display: flex; flex-wrap: wrap; gap: 8px; }
        .filtre { border: 1px solid var(--border); background: var(--white); color: var(--ink); border-radius: 999px; padding: 8px 14px; font: 700 .82rem 'DM Sans', sans-serif; cursor: pointer; transition: .15s; }
        .filtre:hover { border-color: var(--teal); }
        .filtre.actif { background: var(--navy); color: #fff; border-color: var(--navy); }
        .filtre b { margin-left: 4px; opacity: .75; }

        /* CARTES DE SIGNALEMENT */
        .liste { display: grid; gap: 16px; }
        .sig { background: var(--white); border: 1px solid var(--border); border-radius: 18px; box-shadow: var(--shadow-sm); overflow: hidden; animation: fadeIn .4s ease; }
        .sig[hidden] { display: none; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .sig-tete { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; padding: 16px 22px; background: #fafcfd; border-bottom: 1px solid var(--border); }
        .sig-num { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .sig-num code { font: 800 1rem Consolas, 'Courier New', monospace; color: var(--teal); letter-spacing: .6px; white-space: nowrap; }
        .copier { border: 1px solid var(--border); background: #fff; color: var(--muted); border-radius: 8px; padding: 4px 10px; font: 700 .75rem 'DM Sans', sans-serif; cursor: pointer; transition: .15s; }
        .copier:hover { border-color: var(--teal); color: var(--teal); }
        .copier.ok { background: var(--mint); border-color: var(--teal); color: #05665f; }
        .sig-corps { display: grid; grid-template-columns: 1.4fr 1fr 1fr; gap: 16px; padding: 18px 22px 6px; }
        .sig-corps small { display: block; color: var(--muted); font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 3px; }
        .sig-corps strong { color: var(--navy); }

        .badge { padding: 6px 12px; border-radius: 20px; font-size: .8rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
        .badge-attente { background: #fef3c7; color: #b45309; animation: pulse 2s infinite; }
        .badge-traite { background: var(--mint); color: #05665f; }
        .badge-encours { background: #e0f2fe; color: #0369a1; }
        .badge-refuse { background: #fdecea; color: #c0392b; }
        @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(251,191,36,.7); } 70% { box-shadow: 0 0 0 6px rgba(251,191,36,0); } 100% { box-shadow: 0 0 0 0 rgba(251,191,36,0); } }

        /* FRISE D'AVANCEMENT */
        .etapes { list-style: none; display: grid; grid-template-columns: repeat(3, 1fr); margin: 14px 22px 4px; padding: 0; }
        .etapes li { position: relative; text-align: center; font-size: .78rem; color: #94a3b8; font-weight: 600; padding-top: 26px; }
        .etapes li::before { content: ""; position: absolute; top: 8px; left: 0; right: 0; height: 3px; background: var(--border); }
        .etapes li:first-child::before { left: 50%; } .etapes li:last-child::before { right: 50%; }
        .etapes li::after { content: ""; position: absolute; top: 2px; left: 50%; transform: translateX(-50%); width: 15px; height: 15px; border-radius: 50%; background: #fff; border: 3px solid var(--border); }
        .etapes li.fait { color: var(--ink); }
        .etapes li.fait::before { background: var(--teal); }
        .etapes li.fait::after { background: var(--teal); border-color: var(--teal); }
        .etapes li.fait.suite::before { background: linear-gradient(90deg, var(--teal), var(--border)); }
        .etapes li.fin-resolu::after { background: var(--green); border-color: var(--green); }
        .etapes li.fin-refuse::after { background: var(--red); border-color: var(--red); }
        .etapes small { display: block; font-weight: 500; color: var(--muted); font-size: .72rem; }

        /* RÉPONSE */
        .sig-reponse { margin: 14px 22px 20px; padding: 14px 16px; border-radius: 12px; font-size: .92rem; line-height: 1.55; }
        .sig-reponse b { display: block; font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 4px; }
        .rep-oui { background: var(--mint); border: 1px solid #b6e6da; color: #064e47; }
        .rep-refus { background: #fdecea; border: 1px solid #f5c6c0; color: #7f1d1d; }
        .rep-non { background: var(--bg); border: 1px dashed #cfdce2; color: var(--muted); }

        /* ÉTAT VIDE */
        .empty-state { text-align: center; padding: 56px 20px; background: var(--white); border-radius: 20px; border: 1px dashed #cfdce2; }
        .empty-state i { font-size: 3rem; color: #cbd5e1; margin-bottom: 15px; }
        .empty-state h3 { margin: 0 0 10px; color: var(--navy); font-family: 'Manrope', sans-serif; }
        .empty-state p { color: var(--muted); margin: 0 0 8px; font-size: .95rem; line-height: 1.6; }
        .vide-filtre { display: none; text-align: center; color: var(--muted); padding: 30px; }

        @media (max-width: 700px) {
            .search-card { padding: 28px 20px; }
            .search-form { flex-direction: column; }
            .btn-search { justify-content: center; }
            .notif-banner { flex-direction: column; text-align: center; gap: 10px; }
            .sig-corps { grid-template-columns: 1fr; gap: 10px; }
            .sig-tete { padding: 14px 16px; } .sig-corps, .etapes, .sig-reponse { margin-left: 16px; margin-right: 16px; padding-left: 0; padding-right: 0; }
            .sig-reponse { padding: 12px 14px; }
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

<header class="header">
    <div class="nav">
        <a href="index.html" class="logo">
            <span class="logo-icon"><i class="fa-solid fa-map-location-dot"></i></span>
            <span>SANTÉ THIÈS</span>
        </a>
        <div class="nav-links">
            <a href="index.html"><i class="fa-solid fa-arrow-left"></i> Retour à la carte</a>
        </div>
    </div>
</header>

<div class="container">

    <?php if ($limite_atteinte): ?>
        <div class="notif-banner notif-limite" role="alert">
            <i class="fa-solid fa-hourglass-half"></i>
            <p><strong>Trop de recherches.</strong> Patientez quelques minutes avant de réessayer.</p>
        </div>
    <?php elseif ($recherche_faite && $nb['attente'] > 0): ?>
        <div class="notif-banner notif-attente">
            <i class="fa-solid fa-bell"></i>
            <p><strong>Information :</strong> <strong><?= (int)$nb['attente'] ?></strong> signalement(s) en attente ou en cours d'examen. Nos équipes y travaillent.</p>
        </div>
    <?php elseif ($recherche_faite && $nb_clos > 0): ?>
        <div class="notif-banner notif-traite">
            <i class="fa-solid fa-circle-check"></i>
            <p><strong>Mise à jour :</strong> votre signalement a reçu une décision. Consultez la réponse de notre équipe ci-dessous.</p>
        </div>
    <?php endif; ?>

    <!-- RECHERCHE -->
    <div class="search-card">
        <div class="search-icon-large"><i class="fa-solid fa-magnifying-glass"></i></div>
        <h1>Suivi de vos signalements</h1>
        <p class="subtitle">Entrez le <strong>numéro de suivi</strong> reçu lors de votre signalement (ex. SIG-2026-K7Q9XM), ou l'adresse e-mail / le numéro de téléphone que vous avez indiqué pour retrouver tous vos signalements.</p>

        <form method="GET" class="search-form" autocomplete="off">
            <div class="input-group">
                <i class="fa-solid fa-hashtag" id="icone-saisie"></i>
                <input type="text" name="q" id="champ-saisie" maxlength="150" placeholder="SIG-2026-K7Q9XM  ou  e-mail / téléphone" value="<?= h($recherche) ?>" required>
            </div>
            <button type="submit" class="btn-search"><i class="fa-solid fa-magnifying-glass"></i> Rechercher</button>
        </form>
        <p class="astuce"><i class="fa-solid fa-circle-info"></i> Le numéro de suivi s'affiche juste après l'envoi de votre signalement : notez-le.</p>
    </div>

    <!-- RÉSULTATS -->
    <?php if ($recherche_faite && !$limite_atteinte): ?>
        <?php if (empty($resultats)): ?>
            <div class="empty-state">
                <i class="fa-regular fa-folder-open"></i>
                <h3>Aucun signalement trouvé</h3>
                <p>Aucun signalement ne correspond à <strong><?= h($recherche) ?></strong>.</p>
                <p>Vérifiez le numéro de suivi (format <strong>SIG-2026-ABC123</strong>) ou saisissez exactement l'e-mail / le téléphone indiqué lors de l'envoi.</p>
            </div>
        <?php else: ?>
            <div class="resume">
                <h2>
                    <span class="cloche-notif" id="maCloche" data-id="<?= h($dernier_traite_id) ?>" title="<?= (int)$nb_clos ?> signalement(s) avec décision">
                        <i class="fa-solid fa-bell"></i>
                        <?php if ($nb_clos > 0): ?><span class="cloche-badge" id="badgeNotif"><?= (int)$nb_clos ?></span><?php endif; ?>
                    </span>
                    Historique de vos demandes
                </h2>
                <div class="filtres" id="filtres" role="group" aria-label="Filtrer par statut">
                    <button type="button" class="filtre actif" data-f="tous">Tous <b><?= (int)$nb['total'] ?></b></button>
                    <?php if ($nb['attente']): ?><button type="button" class="filtre" data-f="attente">En cours <b><?= (int)$nb['attente'] ?></b></button><?php endif; ?>
                    <?php if ($nb['resolu']):  ?><button type="button" class="filtre" data-f="resolu">Résolus <b><?= (int)$nb['resolu'] ?></b></button><?php endif; ?>
                    <?php if ($nb['refuse']):  ?><button type="button" class="filtre" data-f="refuse">Refusés <b><?= (int)$nb['refuse'] ?></b></button><?php endif; ?>
                </div>
            </div>

            <div class="liste" id="liste">
            <?php foreach ($resultats as $r):
                $c = normStatut($r['statut']);
                [$lib, $ico, $cls] = $statuts[$c];
                $groupe = ($c === 'nouveau' || $c === 'en_cours') ? 'attente' : $c;
                $clos = ($c === 'resolu' || $c === 'refuse');
                $reponse = trim(html_entity_decode((string)($r['reponse'] ?? '')));
                $masquer = (!$par_numero && $MODE_CONTACT_REDUIT);
            ?>
                <article class="sig" data-groupe="<?= h($groupe) ?>">
                    <div class="sig-tete">
                        <div class="sig-num">
                            <code><?= h($r['numero'] ?? '') ?></code>
                            <?php if (!empty($r['numero'])): ?><button type="button" class="copier" data-num="<?= h($r['numero']) ?>"><i class="fa-regular fa-copy"></i> Copier</button><?php endif; ?>
                        </div>
                        <span class="badge <?= h($cls) ?>"><i class="<?= h($ico) ?>"></i> <?= h($lib) ?></span>
                    </div>

                    <div class="sig-corps">
                        <?php if (!empty($r['titre'])): ?><div><small>Objet</small><strong><?= h($r['titre']) ?></strong></div><?php endif; ?>
                        <div><small>Structure concernée</small><strong><?= h($r['structure_nom'] ?? (trim(($r['quartier'] ?? '') . ' ' . ($r['commune'] ?? '')) ?: 'Non précisée')) ?></strong></div>
                        <div><small>Motif</small><?= h($libelles[$r['motif']] ?? $r['motif']) ?></div>
                        <div><small>Envoyé le</small><?= h(fdh($r['cree_le'])) ?></div>
                    </div>

                    <ol class="etapes" aria-label="Avancement">
                        <li class="fait<?= $c !== 'nouveau' ? ' suite' : '' ?>">Reçu<small><?= h(fd($r['cree_le'])) ?></small></li>
                        <li class="<?= $c === 'nouveau' ? '' : 'fait' . ($clos ? ' suite' : '') ?>">En cours d'examen</li>
                        <li class="<?= $clos ? 'fait fin-' . h($c) : '' ?>"><?= $c === 'resolu' ? 'Résolu' : ($c === 'refuse' ? 'Refusé' : 'Décision') ?>
                            <?php if ($clos && !empty($r['maj_le'])): ?><small><?= h(fd($r['maj_le'])) ?></small><?php endif; ?></li>
                    </ol>

                    <?php if ($masquer && $clos): ?>
                        <div class="sig-reponse rep-non"><b>Réponse de l'équipe</b>Pour lire la réponse, recherchez avec votre numéro de suivi <strong><?= h($r['numero'] ?? '') ?></strong>.</div>
                    <?php elseif ($reponse !== ''): ?>
                        <div class="sig-reponse <?= $c === 'refuse' ? 'rep-refus' : 'rep-oui' ?>"><b>Réponse de l'équipe</b><?= nl2br(h($reponse)) ?></div>
                    <?php elseif ($clos): ?>
                        <div class="sig-reponse rep-non"><b>Réponse de l'équipe</b>Cette demande a été clôturée sans commentaire de l'équipe.</div>
                    <?php else: ?>
                        <div class="sig-reponse rep-non"><b>Réponse de l'équipe</b>Pas encore de réponse. Elle s'affichera ici dès qu'un agent aura traité votre demande.</div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
            </div>
            <p class="vide-filtre" id="vide-filtre">Aucun signalement dans cette catégorie.</p>
        <?php endif; ?>
    <?php endif; ?>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    /* Icône du champ : # pour un numéro, enveloppe pour un contact */
    var champ = document.getElementById('champ-saisie'), icone = document.getElementById('icone-saisie');
    function majIcone() {
        var v = champ.value.trim();
        icone.className = (v === '' || /^sig/i.test(v)) ? 'fa-solid fa-hashtag' : (v.indexOf('@') > -1 ? 'fa-regular fa-envelope' : 'fa-solid fa-phone');
    }
    if (champ && icone) { champ.addEventListener('input', majIcone); majIcone(); }

    /* Copier le numéro de suivi */
    document.querySelectorAll('.copier').forEach(function (b) {
        b.addEventListener('click', function () {
            var num = b.getAttribute('data-num'), ok = function () {
                var avant = b.innerHTML; b.classList.add('ok'); b.innerHTML = '<i class="fa-solid fa-check"></i> Copié';
                setTimeout(function () { b.classList.remove('ok'); b.innerHTML = avant; }, 1800);
            };
            if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(num).then(ok); }
            else { var t = document.createElement('textarea'); t.value = num; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); ok(); } catch (e) {} t.remove(); }
        });
    });

    /* Filtres par statut */
    var filtres = document.querySelectorAll('#filtres .filtre'), cartes = document.querySelectorAll('#liste .sig'), vide = document.getElementById('vide-filtre');
    filtres.forEach(function (f) {
        f.addEventListener('click', function () {
            var g = f.getAttribute('data-f'), visibles = 0;
            filtres.forEach(function (x) { x.classList.toggle('actif', x === f); });
            cartes.forEach(function (c) { var ok = (g === 'tous' || c.getAttribute('data-groupe') === g); c.hidden = !ok; if (ok) visibles++; });
            if (vide) { vide.style.display = visibles ? 'none' : 'block'; }
        });
    });

    /* Pastille de la cloche : disparaît une fois la décision vue */
    var cloche = document.getElementById('maCloche'), badge = document.getElementById('badgeNotif');
    if (cloche && badge) {
        var dernierId = cloche.getAttribute('data-id');
        var dernierVu = null;
        try { dernierVu = localStorage.getItem('sante_thies_dernier_traite'); } catch (e) {}
        if (dernierId !== 'aucun' && dernierId !== dernierVu) {
            setTimeout(function () {
                try { localStorage.setItem('sante_thies_dernier_traite', dernierId); } catch (e) {}
                badge.style.opacity = '0';
                setTimeout(function () { badge.style.display = 'none'; }, 500);
            }, 3000);
        } else { badge.style.display = 'none'; }
    }
});
</script>

<script src="js/chatbot.js?v=3" defer></script>

</body>
</html>