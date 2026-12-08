<?php
// Ouverture « nue » d'admin.php => tableau de bord. Avec un #onglet (menu, liens) => on garde la page actuelle.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['v'])) {
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Administration</title>'
       . '<script>location.replace(location.hash ? "admin.php?v=1" + location.hash : "tableau_bord.php");</script>'
       . '<noscript><meta http-equiv="refresh" content="0;url=tableau_bord.php"></noscript>';
    exit;
}

require 'php/config.php';
require 'php/auth.php';
require 'php/signalement_schema.php';

// 1. Vérification stricte : SEUL L'ADMIN peut être ici
if (!estAdmin()) {
    header('Location: login.php');
    exit;
}

assurerSchemaSignalements($pdo);

// Traduction des motifs
$libelles = [
    'position'        => 'Position incorrecte',
    'fermee'          => 'Structure fermée / déménagée',
    'info_incorrecte' => 'Nom ou type incorrect',
    'info_manquante'  => 'Information manquante',
    'autre'           => 'Autre problème'
];

// 2. Traitement d'un signalement : nouveau -> en_cours -> resolu | refuse (avec réponse à l'usager)
$statutsSig = ['en_cours' => 'En cours', 'resolu' => 'Résolu', 'refuse' => 'Refusé'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'traiter') {
    verifierCsrf();
    $id      = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
    $statut  = (string)($_POST['statut'] ?? '');
    $reponse = trim((string)($_POST['reponse'] ?? ''));
    $desactiver = !empty($_POST['desactiver']);

    if (!$id || $id < 1 || !isset($statutsSig[$statut])) {
        $_SESSION['message_erreur'] = "Données invalides.";
    } elseif ($statut === 'refuse' && $reponse === '') {
        $_SESSION['message_erreur'] = "Un refus doit être expliqué : écrivez une réponse pour l'usager.";
    } elseif (mb_strlen($reponse) > 500) {
        $_SESSION['message_erreur'] = "La réponse est limitée à 500 caractères.";
    } else {
        $q = $pdo->prepare("SELECT id, numero, structure_id, motif, statut FROM signalements WHERE id = :id");
        $q->execute([':id' => $id]);
        $sig0 = $q->fetch();
        if (!$sig0) {
            $_SESSION['message_erreur'] = "Signalement introuvable.";
        } elseif (in_array($sig0['statut'], ['resolu', 'refuse'], true)) {
            $_SESSION['message_erreur'] = "Ce signalement est déjà clôturé.";
        } else {
            $up = $pdo->prepare("UPDATE signalements
                                 SET statut = :s, reponse = :r, traite_par = :p, maj_le = now(), lu_par_admin = true
                                 WHERE id = :id");
            $up->execute([':s' => $statut, ':r' => ($reponse === '' ? null : $reponse), ':p' => $_SESSION['utilisateur'], ':id' => $id]);

            // Un signalement « fermée » résolu peut entraîner la désactivation de la structure (décision de l'admin)
            $extra = '';
            if ($desactiver && $statut === 'resolu' && $sig0['motif'] === 'fermee' && $sig0['structure_id']) {
                $pdo->prepare("UPDATE structure_sanitaire SET statut = false WHERE id = :sid")->execute([':sid' => $sig0['structure_id']]);
                $extra = ' + structure désactivée';
            }
            logAction($pdo, 'Signalement ' . mb_strtolower($statutsSig[$statut]), 'N° ' . $sig0['numero'] . ' : ' . $sig0['statut'] . ' → ' . $statut . $extra);
            $_SESSION['message_succes'] = "Signalement " . $sig0['numero'] . " : statut « " . $statutsSig[$statut] . " »" . ($extra ? " et structure désactivée." : ".");
        }
    }
    header('Location: admin.php#signalements');
    exit;
}

// 3. Marquer automatiquement les messages de contact comme "LUS"
try {
    $pdo->query("UPDATE messages_contact SET lu = true WHERE lu = false");
} catch (Exception $e) {}

// 4. Récupération des structures
try {
    $st = $pdo->query("SELECT id, nom, type, quartier, statut FROM structure_sanitaire ORDER BY statut DESC, nom ASC");
    $structures = $st->fetchAll();
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'statut') !== false) {
        die("<div style='padding:20px; background:#fdecea; color:#b71c1c; border:1px solid #f5c6cb; margin:20px; border-radius:4px; font-family:Arial;'>
            <strong>Erreur :</strong> La colonne <code>statut</code> n'existe pas.<br>
            Exécutez : <code>ALTER TABLE structure_sanitaire ADD COLUMN statut BOOLEAN DEFAULT TRUE;</code>
        </div>");
    }
    throw $e;
}

// Liste des types présents (pour le filtre de recherche)
$typesListe = [];
foreach ($structures as $s0) {
    $t0 = html_entity_decode((string)$s0['type']);
    if ($t0 !== '') { $typesListe[$t0] = true; }
}
$typesListe = array_keys($typesListe);
sort($typesListe);

// 5. Récupération des signalements
$signalements = [];
try {
    $stSig = $pdo->query("
        SELECT s.*, st.nom AS vrai_nom_structure, st.statut AS structure_active 
        FROM signalements s 
        LEFT JOIN structure_sanitaire st ON s.structure_id = st.id 
        ORDER BY s.cree_le DESC
    ");
    $signalements = $stSig->fetchAll();
} catch (Exception $e) {}

// 6. Récupération de l'historique
$logs = [];
try {
    $stLogs = $pdo->query("SELECT * FROM historique ORDER BY date_action DESC LIMIT 50");
    $logs = $stLogs->fetchAll();
} catch (Exception $e) {}

// 7. Récupération des messages de contact
$messages = [];
try {
    $stMsg = $pdo->query("SELECT * FROM messages_contact ORDER BY cree_le DESC");
    $messages = $stMsg->fetchAll();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administration - Santé Thiès</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --navy: #061d28; --teal: #059669; --mint: #d1fae5; --bg: #f1f5f9;
            --white: #ffffff; --border: #cbd5e1; --ink: #0f172a; --muted: #475569;
            --red: #c0392b; --gold: #d97706; --blue: #0ea5e9;
            --shadow-sm: 0 4px 14px rgba(15,23,42,.07); --shadow-md: 0 12px 32px -8px rgba(15,23,42,.14);
            --titre: 'Outfit', sans-serif; --corps: 'Inter', sans-serif;
        }
        * { box-sizing: border-box; }
        body { font-family: var(--corps); background: var(--bg); color: var(--ink); margin: 0; padding: 0; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes popIn { 0% { transform: scale(0.95); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
        @keyframes shake { 0% { transform: rotate(0); } 25% { transform: rotate(15deg); } 50% { transform: rotate(-15deg); } 75% { transform: rotate(10deg); } 100% { transform: rotate(0); } }
        
        .header { background: var(--navy); color: white; padding: 15px 0; box-shadow: var(--shadow-md); position: sticky; top: 0; z-index: 100; }
        .nav { max-width: 1200px; margin: auto; display: flex; justify-content: space-between; align-items: center; padding: 0 20px; }
        
        .logo { display: flex; align-items: center; gap: 12px; font-weight: 800; font-size: 1.2rem; color: white; text-decoration: none; font-family: var(--titre); }
        .logo-icon { width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; background: white; padding: 3px; box-shadow: 0 4px 10px rgba(0,0,0,0.2); transition: transform 0.3s; }
        .logo:hover .logo-icon { transform: rotate(10deg) scale(1.05); }
        .logo-icon img { width: 100%; height: 100%; object-fit: contain; border-radius: 10px; }
        .logo small { display: block; color: #94a3b8; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        
        .user-menu-container { position: relative; display: inline-block; }
        .user-menu-btn { background: transparent; border: none; color: #cbd5e1; font-size: 0.95rem; font-weight: 600; font-family: var(--corps); cursor: pointer; display: flex; align-items: center; gap: 8px; padding: 8px 12px; border-radius: 10px; transition: all 0.2s; }
        .user-menu-btn:hover { color: white; background: rgba(255,255,255,0.1); }
        .user-dropdown { display: none; position: absolute; right: 0; top: calc(100% + 10px); background: var(--white); min-width: 220px; border-radius: 16px; box-shadow: 0 10px 30px rgba(15,23,42,0.15); border: 1px solid var(--border); padding: 8px; z-index: 1000; animation: slideUp 0.2s ease-out; }
        .user-dropdown.show { display: block; }
        .dropdown-item { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: var(--ink); text-decoration: none; font-size: 0.9rem; font-weight: 500; border-radius: 10px; transition: background 0.2s; }
        .dropdown-item i { color: var(--muted); font-size: 1.1rem; width: 20px; text-align: center; }
        .dropdown-item:hover { background: var(--bg); color: var(--teal); }
        .dropdown-item:hover i { color: var(--teal); }
        .dropdown-divider { height: 1px; background: var(--border); margin: 6px 0; }
        .item-deconnexion { color: var(--red); }
        .item-deconnexion i { color: var(--red); }
        .item-deconnexion:hover { background: #fdecea; color: var(--red); }
        .user-menu-btn.active .fa-chevron-down { transform: rotate(180deg); transition: transform 0.3s; }

        .container { max-width: 1200px; margin: 40px auto; background: var(--white); padding: 35px; border-radius: 24px; box-shadow: var(--shadow-md); animation: slideUp 0.5s ease-out; }
        .top-section { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 20px; margin-bottom: 30px; }
        h1 { color: var(--ink); font-family: var(--titre); margin: 0 0 8px; font-size: 1.8rem; letter-spacing: -0.5px; }
        .subtitle { color: var(--muted); margin: 0; font-size: 0.95rem; }
        .subtitle strong { color: var(--ink); font-weight: 600; }
        
        .actions-top { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 20px; border-radius: 12px; text-decoration: none; font-weight: 700; font-size: 0.95rem; font-family: var(--corps); transition: all 0.25s; cursor: pointer; border: none; }
        .btn-retour { background: transparent; color: var(--muted); border: 1.5px solid var(--border); }
        .btn-retour:hover { background: #f8fafc; border-color: var(--ink); color: var(--ink); transform: translateX(-3px); }
        .btn-add { background: var(--navy); color: white; box-shadow: 0 6px 15px rgba(6,29,40,0.2); }
        .btn-add:hover { background: var(--teal); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(5,150,105,0.3); }
        
        .btn-pdf { background: #fffbeb; color: var(--gold); border: 1.5px solid #fcd34d; }
        .btn-pdf:hover { background: var(--gold); color: white; transform: translateY(-2px); }

        .notif-bell-container { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; border-radius: 12px; background: #f8fafc; border: 1.5px solid var(--border); cursor: pointer; transition: all 0.2s; }
        .notif-bell-container:hover { background: #e2e8f0; }
        .notif-bell { font-size: 1.2rem; color: var(--muted); }
        .notif-bell.has-notif { animation: shake 0.5s ease-in-out infinite; color: var(--red); }
        .notif-badge { position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; font-size: 0.7rem; font-weight: 800; padding: 2px 6px; border-radius: 10px; border: 2px solid var(--white); display: none; }

        .alert-success { padding: 16px 20px; background: var(--mint); color: #065f46; border-left: 4px solid var(--teal); border-radius: 12px; margin-bottom: 25px; font-weight: 600; display: flex; align-items: center; gap: 10px; animation: popIn 0.3s ease-out; }

        .admin-tabs { display: flex; gap: 10px; border-bottom: 2px solid var(--border); margin-bottom: 25px; overflow-x: auto; }
        .admin-tab-btn { padding: 12px 24px; background: transparent; border: none; font-size: 1rem; font-family: var(--titre); font-weight: 700; color: var(--muted); cursor: pointer; position: relative; transition: color 0.3s; white-space: nowrap; }
        .admin-tab-btn:hover { color: var(--ink); }
        .admin-tab-btn.active { color: var(--teal); }
        .admin-tab-btn::after { content: ""; position: absolute; bottom: -2px; left: 0; width: 100%; height: 3px; background: var(--teal); transform: scaleX(0); transition: transform 0.3s; transform-origin: left; }
        .admin-tab-btn.active::after { transform: scaleX(1); }
        
        .admin-tab-content { display: none; animation: slideUp 0.4s ease-out; }
        .admin-tab-content.active { display: block; }

        .table-wrapper { overflow-x: auto; border-radius: 16px; border: 1px solid var(--border); }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background: var(--navy); color: white; padding: 18px 20px; font-weight: 600; font-size: 0.9rem; letter-spacing: 0.5px; }
        td { padding: 16px 20px; border-bottom: 1px solid var(--border); font-size: 0.95rem; vertical-align: middle; transition: background 0.2s; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f8fafc; }

        .badge { padding: 6px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; }
        .badge-actif { background: var(--mint); color: #065f46; }
        .badge-inactif { background: #fdecea; color: var(--red); }
        .badge-attente { background: #fef3c7; color: #b45309; }
        .badge-encours { background: #e0f2fe; color: #0369a1; }
        .badge-resolu  { background: var(--mint); color: #065f46; }
        .badge-refuse  { background: #fdecea; color: var(--red); }
        .alert-error { padding: 16px 20px; background: #fdecea; color: var(--red); border-left: 4px solid var(--red); border-radius: 12px; margin-bottom: 25px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .num-sig { display:block; margin-top:4px; font: 700 .72rem 'Inter',monospace; color: var(--teal); letter-spacing:.3px; }
        .rep-sig { margin-top:6px; font-size:.8rem; color: var(--muted); max-width: 220px; line-height:1.4; }
        .modal-form { text-align: left; max-width: 520px; }
        .modal-form h3 { text-align: left; }
        .modal-form label { display:block; font-weight:700; font-size:.85rem; margin: 14px 0 6px; }
        .modal-form textarea { width:100%; min-height:100px; padding:11px 13px; border:1.5px solid var(--border); border-radius:12px; font: inherit; resize: vertical; outline:none; }
        .modal-form textarea:focus { border-color: var(--teal); box-shadow: 0 0 0 4px rgba(5,150,105,.14); }
        .choix-statut { display:flex; gap:8px; flex-wrap:wrap; }
        .choix-statut label { margin:0; font-weight:600; border:1.5px solid var(--border); border-radius:10px; padding:9px 14px; cursor:pointer; display:inline-flex; gap:8px; align-items:center; }
        .choix-statut input:checked + span { color: var(--teal); }
        .resume-sig { background: var(--bg); border-radius: 12px; padding: 12px 14px; font-size: .88rem; margin-top: 10px; }
        .resume-sig b { color: var(--ink); }
        .erreur-form { color: var(--red); font-size:.85rem; font-weight:600; margin-top:8px; min-height: 1em; }
        
        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-action { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 0.85rem; font-weight: 700; text-decoration: none; border: 1px solid transparent; cursor: pointer; transition: all 0.2s; font-family: var(--corps); }
        
        .btn-edit { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
        .btn-edit:hover { background: #1d4ed8; color: white; transform: translateY(-2px); }
        .btn-toggle { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
        .btn-toggle:hover { background: #b91c1c; color: white; transform: translateY(-2px); }
        .btn-activer { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
        .btn-activer:hover { background: #047857; color: white; transform: translateY(-2px); }
        .btn-supprimer { background: #fff; color: #991b1b; border-color: #fecaca; }
        .btn-supprimer:hover { background: #991b1b; color: white; transform: translateY(-2px); }
        .btn-traiter { background: var(--teal); color: white; padding: 10px 18px; border-radius: 10px; font-weight: 700; border: none; cursor: pointer; transition: all 0.25s; display: inline-flex; align-items: center; gap: 6px; }
        .btn-traiter:hover { background: #047857; transform: translateY(-2px); }
        .badge-traite { color: #059669; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; }

        .btn-repondre { background: #e0f2fe; color: #0284c7; border-color: #bae6fd; }
        .btn-repondre:hover { background: #0284c7; color: white; transform: translateY(-2px); }

        /* ===== BARRE DE RECHERCHE ===== */
        .barre-outils { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 16px; }
        .recherche-box { position: relative; flex: 1 1 280px; min-width: 220px; }
        .recherche-box i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--muted); pointer-events: none; }
        .recherche-box input, .barre-outils select {
            width: 100%; padding: 11px 14px; border: 1.5px solid var(--border); border-radius: 12px; background: var(--white);
            font-family: var(--corps); font-size: 0.92rem; color: var(--ink); outline: none; transition: 0.2s;
        }
        .recherche-box input { padding-left: 40px; }
        .barre-outils select { width: auto; cursor: pointer; }
        .recherche-box input:focus, .barre-outils select:focus { border-color: var(--teal); box-shadow: 0 0 0 4px rgba(5,150,105,.14); }
        .btn-reset { padding: 11px 16px; border: 1.5px solid var(--border); border-radius: 12px; background: var(--white); color: var(--muted); font-weight: 700; font-size: 0.88rem; font-family: var(--corps); cursor: pointer; transition: 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .btn-reset:hover { border-color: var(--ink); color: var(--ink); }
        .compteur-res { margin-left: auto; font-size: 0.85rem; font-weight: 700; color: var(--muted); background: var(--bg); padding: 8px 14px; border-radius: 20px; }

        /* ===== FENÊTRE DE CONFIRMATION DE SUPPRESSION ===== */
        .modal-fond { position: fixed; inset: 0; background: rgba(3,20,30,0.65); backdrop-filter: blur(3px); z-index: 2000; display: flex; align-items: center; justify-content: center; padding: 16px; }
        .modal-fond[hidden] { display: none; }
        .modal-carte { background: var(--white); width: 100%; max-width: 440px; border-radius: 20px; padding: 30px 28px 24px; text-align: center; box-shadow: 0 24px 50px rgba(15,23,42,.25); animation: popIn 0.2s ease-out; }
        .modal-ico { width: 62px; height: 62px; border-radius: 50%; background: #fdecea; color: var(--red); display: grid; place-items: center; font-size: 1.6rem; margin: 0 auto 16px; }
        .modal-carte h3 { margin: 0 0 10px; font-family: var(--titre); font-size: 1.3rem; }
        .modal-carte p { margin: 0 0 10px; color: var(--muted); font-size: 0.95rem; line-height: 1.5; }
        .modal-carte p strong { color: var(--ink); }
        .modal-carte .astuce { background: #fffbeb; color: #92400e; border-radius: 10px; padding: 10px 12px; font-size: 0.85rem; text-align: left; }
        .modal-actions { display: flex; gap: 12px; margin-top: 18px; }
        .modal-actions button { flex: 1; padding: 13px; border-radius: 12px; font-weight: 700; font-size: 0.95rem; font-family: var(--corps); cursor: pointer; border: 1.5px solid transparent; display: inline-flex; align-items: center; justify-content: center; gap: 8px; transition: 0.2s; }
        .btn-annuler { background: var(--bg); color: var(--ink); border-color: var(--border) !important; }
        .btn-annuler:hover { background: #e2e8f0; }
        .btn-danger { background: var(--red); color: white; }
        .btn-danger:hover { background: #a93226; }

        /* ===== STYLE POUR L'IMPRESSION PDF (VRAI TABLEAU) ===== */
        @media print {
            .header, .top-section, .admin-tabs, .actions-top, .notif-bell-container, .user-menu-container, .btn, .no-print, .action-buttons, .barre-outils, .modal-fond, td::before {
                display: none !important;
            }
            .container {
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
                border-radius: 0 !important;
            }
            .admin-tab-content {
                display: none !important;
            }
            .admin-tab-content.active {
                display: block !important;
            }
            table {
                width: 100% !important;
                border-collapse: collapse !important;
                table-layout: auto !important;
            }
            th, td {
                display: table-cell !important;
                border: 1px solid #cbd5e1 !important;
                text-align: left !important;
                vertical-align: top !important;
                font-size: 10pt !important; 
            }
            th {
                background-color: #061d28 !important;
                color: white !important;
                padding: 10px !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            td {
                padding: 8px !important;
            }
        }

        @media (max-width: 768px) {
            .top-section { flex-direction: column; align-items: flex-start; }
            .actions-top { width: 100%; flex-direction: column; }
            .btn { width: 100%; }
            .notif-bell-container { width: 100%; border-radius: 12px; }
            .barre-outils select, .btn-reset { width: 100%; }
            .compteur-res { margin-left: 0; }
            .admin-tabs { flex-direction: column; border-bottom: none; gap: 5px; }
            .admin-tab-btn { text-align: left; background: #f8fafc; border-radius: 10px; }
            .admin-tab-btn::after { display: none; }
            .admin-tab-btn.active { background: var(--mint); }
            th { display: none; }
            td { display: block; text-align: right; border-bottom: 1px dashed var(--border); }
            td::before { content: attr(data-label); float: left; font-weight: 700; color: var(--muted); }
            .action-buttons { justify-content: flex-end; }
        }
            .admin-tabs { display: none !important; }
    </style>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<?php $pageActive = 'structures'; require 'php/menu.php'; ?>

<div class="container">
    <?php if (isset($_SESSION['message_succes'])): ?>
        <div class="alert-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($_SESSION['message_succes']) ?></div>
        <?php unset($_SESSION['message_succes']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['message_erreur'])): ?>
        <div class="alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($_SESSION['message_erreur']) ?></div>
        <?php unset($_SESSION['message_erreur']); ?>
    <?php endif; ?>
    
    <div class="top-section">
        <div>
            <h1 id="titre-section">Gestion des structures</h1>
            <p class="subtitle" id="sous-titre-section">Consultez, modifiez, activez ou supprimez les structures sanitaires.</p>
        </div>
        <div class="actions-top">
            <button onclick="telechargerPDF()" class="btn btn-pdf" id="btn-pdf">
                <i class="fa-solid fa-file-pdf"></i> Télécharger PDF (Structures)
            </button>
            
            <div class="notif-bell-container" id="notif-bell" style="display:none" onclick="ouvrirMessages()" title="Voir les nouveaux messages">
                <i class="fa-solid fa-bell notif-bell" id="cloche-icon"></i>
                <span class="notif-badge" id="cloche-badge">0</span>
            </div>

            <a href="ajout.php" class="btn btn-add" id="btn-ajout"><i class="fa-solid fa-plus"></i> Ajouter une structure</a>
        </div>
    </div>

    <div class="admin-tabs">
        <button class="admin-tab-btn active" onclick="switchAdminTab('structures', this)"><i class="fa-solid fa-hospital" style="margin-right: 8px;"></i> Structures</button>
        <button class="admin-tab-btn" id="tab-btn-signalements" onclick="switchAdminTab('signalements', this)"><i class="fa-solid fa-triangle-exclamation" style="margin-right: 8px;"></i> Signalements (<?= count($signalements) ?>)</button>
        <button class="admin-tab-btn" id="tab-btn-messages" onclick="switchAdminTab('messages', this)"><i class="fa-regular fa-envelope" style="margin-right: 8px;"></i> Messages (<?= count($messages) ?>)</button>
        <button class="admin-tab-btn" onclick="switchAdminTab('historique', this)"><i class="fa-solid fa-clock-rotate-left" style="margin-right: 8px;"></i> Historique</button>
    </div>

    <!-- CONTENU : STRUCTURES -->
    <div id="tab-structures" class="admin-tab-content active">
        <div class="barre-outils">
            <div class="recherche-box"><i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="rech-structures" placeholder="Rechercher par nom, type ou quartier…" autocomplete="off"></div>
            <select id="filtre-type" aria-label="Filtrer par type">
                <option value="">Tous les types</option>
                <?php foreach ($typesListe as $t): ?><option value="<?= htmlspecialchars($t, ENT_QUOTES) ?>"><?= htmlspecialchars($t) ?></option><?php endforeach; ?>
            </select>
            <select id="filtre-statut" aria-label="Filtrer par statut">
                <option value="">Tous les statuts</option>
                <option value="1">Actifs</option>
                <option value="0">Désactivés</option>
            </select>
            <button type="button" class="btn-reset" id="reset-structures"><i class="fa-solid fa-rotate-left"></i> Réinitialiser</button>
            <span class="compteur-res" id="cpt-structures"></span>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Nom</th><th>Type</th><th>Quartier</th><th>Statut</th><th class="no-print">Actions</th></tr></thead>
                <tbody id="tbody-structures">
                    <tr id="vide-structures" style="display:none;"><td colspan="5" style="text-align:center; color:var(--muted); padding:30px;"><i class="fa-regular fa-face-frown"></i> Aucun résultat pour cette recherche.</td></tr>
                    <?php if (empty($structures)): ?>
                        <tr><td colspan="5" style="text-align:center; color:var(--muted); padding:30px;">Aucune structure trouvée.</td></tr>
                    <?php else: ?>
                        <?php foreach ($structures as $s): ?>
                            <?php 
                                $isActif = ($s['statut'] === true || $s['statut'] === 't' || $s['statut'] === 1 || $s['statut'] === '1');
                                $statutInt = $isActif ? 1 : 0;
                                $nomS = html_entity_decode((string)$s['nom']);
                                $typeS = html_entity_decode((string)$s['type']);
                                $quartierS = html_entity_decode((string)$s['quartier']);
                            ?>
                            <tr data-recherche="<?= htmlspecialchars($nomS . ' ' . $typeS . ' ' . $quartierS, ENT_QUOTES) ?>" data-type="<?= htmlspecialchars($typeS, ENT_QUOTES) ?>" data-statut="<?= $statutInt ?>" style="<?= $isActif ? '' : 'opacity: 0.7; background: #f8fafc;' ?>">
                                <td data-label="Nom"><strong><?= htmlspecialchars($nomS) ?></strong></td>
                                <td data-label="Type"><?= htmlspecialchars($typeS) ?></td>
                                <td data-label="Quartier"><?= htmlspecialchars($quartierS) ?></td>
                                <td data-label="Statut">
                                    <?php if ($isActif): ?><span class="badge badge-actif"><i class="fa-solid fa-check-circle"></i> Actif</span>
                                    <?php else: ?><span class="badge badge-inactif"><i class="fa-solid fa-ban"></i> Désactivé</span><?php endif; ?>
                                </td>
                                <td data-label="Actions" class="no-print">
                                    <div class="action-buttons">
                                        <a href="modifier.php?id=<?= $s['id'] ?>" class="btn-action btn-edit"><i class="fa-solid fa-pen"></i> Modifier</a>
                                        <form method="POST" action="php/toggle_statut.php" style="margin: 0;">
                                            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
                                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                            <input type="hidden" name="statut_actuel" value="<?= $statutInt ?>">
                                            <?php if ($isActif): ?>
                                                <button type="submit" class="btn-action btn-toggle"><i class="fa-solid fa-eye-slash"></i> Désactiver</button>
                                            <?php else: ?>
                                                <button type="submit" class="btn-action btn-activer"><i class="fa-solid fa-eye"></i> Activer</button>
                                            <?php endif; ?>
                                        </form>
                                        <button type="button" class="btn-action btn-supprimer" data-id="<?= (int)$s['id'] ?>" data-nom="<?= htmlspecialchars($nomS, ENT_QUOTES) ?>" onclick="ouvrirSuppression(this)"><i class="fa-solid fa-trash-can"></i> Supprimer</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- CONTENU : SIGNALEMENTS -->
    <div id="tab-signalements" class="admin-tab-content">
        <div class="barre-outils">
            <div class="recherche-box"><i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="rech-signalements" placeholder="Rechercher par structure, motif, message ou contact…" autocomplete="off"></div>
            <select id="filtre-sig-statut" aria-label="Filtrer par statut">
                <option value="">Tous les statuts</option>
                <option value="nouveau">En attente</option>
                <option value="en_cours">En cours</option>
                <option value="resolu">Résolus</option>
                <option value="refuse">Refusés</option>
            </select>
            <button type="button" class="btn-reset" id="reset-signalements"><i class="fa-solid fa-rotate-left"></i> Réinitialiser</button>
            <span class="compteur-res" id="cpt-signalements"></span>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Date</th><th>Structure</th><th>Motif</th><th>Message</th><th>Contact</th><th>Statut</th><th class="no-print">Action</th></tr></thead>
                <tbody id="tbody-signalements">
                    <tr id="vide-signalements" style="display:none;"><td colspan="7" style="text-align:center; color:var(--muted); padding:30px;"><i class="fa-regular fa-face-frown"></i> Aucun résultat pour cette recherche.</td></tr>
                    <?php if (empty($signalements)): ?>
                        <tr><td colspan="7" style="text-align:center; color:var(--muted); padding:30px;">Aucun signalement.</td></tr>
                    <?php else: ?>
                        <?php foreach ($signalements as $sig): ?>
                            <?php
                                $nomSig = html_entity_decode((string)($sig['vrai_nom_structure'] ?? $sig['structure_nom'] ?? 'Inconnue'));
                                $motifSig = $libelles[$sig['motif']] ?? $sig['motif'];
                                $msgSig = html_entity_decode((string)$sig['message']);
                                $contactSig = html_entity_decode((string)($sig['contact'] ?? ''));
                                $st = $sig['statut'];
                                $final = in_array($st, ['resolu', 'refuse'], true);
                                $structActive = ($sig['structure_active'] === true || $sig['structure_active'] === 't' || $sig['structure_active'] === 1 || $sig['structure_active'] === '1');
                                $repSig = html_entity_decode((string)($sig['reponse'] ?? ''));
                            ?>
                            <tr data-recherche="<?= htmlspecialchars($nomSig . ' ' . $motifSig . ' ' . $msgSig . ' ' . $contactSig . ' ' . ($sig['numero'] ?? ''), ENT_QUOTES) ?>" data-statut="<?= htmlspecialchars($st, ENT_QUOTES) ?>">
                                <td data-label="Date" style="color: var(--muted);"><?= date('d/m/Y H:i', strtotime($sig['cree_le'])) ?><span class="num-sig"><?= htmlspecialchars($sig['numero'] ?? '') ?></span></td>
                                <td data-label="Structure"><strong><?= htmlspecialchars($nomSig) ?></strong></td>
                                <td data-label="Motif"><?= htmlspecialchars($motifSig) ?></td>
                                <td data-label="Message"><?= nl2br(htmlspecialchars($msgSig)) ?></td>
                                <td data-label="Contact">
                                    <?php if (!empty($sig['contact'])): ?>
                                        <span style="color: var(--navy); font-weight: 600;"><i class="fa-regular fa-envelope" style="color: var(--muted);"></i> <?= htmlspecialchars($contactSig) ?></span>
                                    <?php else: ?><span style="color: var(--muted); font-style: italic; font-size: 0.85rem;">—</span><?php endif; ?>
                                </td>
                                <td data-label="Statut">
                                    <?php if ($st === 'nouveau'): ?><span class="badge badge-attente"><i class="fa-regular fa-clock"></i> En attente</span>
                                    <?php elseif ($st === 'en_cours'): ?><span class="badge badge-encours"><i class="fa-solid fa-spinner"></i> En cours</span>
                                    <?php elseif ($st === 'refuse'): ?><span class="badge badge-refuse"><i class="fa-solid fa-ban"></i> Refusé</span>
                                    <?php else: ?><span class="badge badge-resolu"><i class="fa-solid fa-check-double"></i> Résolu</span><?php endif; ?>
                                    <?php if ($repSig !== ''): ?><div class="rep-sig"><i class="fa-solid fa-reply"></i> <?= nl2br(htmlspecialchars($repSig)) ?></div><?php endif; ?>
                                </td>
                                <td data-label="Action" class="no-print">
                                    <div class="action-buttons">
                                    <?php if (!$final): ?>
                                        <button type="button" class="btn-traiter"
                                            data-id="<?= (int)$sig['id'] ?>" data-numero="<?= htmlspecialchars($sig['numero'] ?? '', ENT_QUOTES) ?>"
                                            data-nom="<?= htmlspecialchars($nomSig, ENT_QUOTES) ?>" data-motif="<?= htmlspecialchars($sig['motif'], ENT_QUOTES) ?>"
                                            data-motif-lib="<?= htmlspecialchars($motifSig, ENT_QUOTES) ?>" data-statut="<?= htmlspecialchars($st, ENT_QUOTES) ?>"
                                            data-actif="<?= $structActive ? '1' : '0' ?>" data-reponse="<?= htmlspecialchars($repSig, ENT_QUOTES) ?>"
                                            onclick="ouvrirTraitement(this)"><i class="fa-solid fa-pen-to-square"></i> Traiter</button>
                                    <?php endif; ?>
                                    <?php if (!empty($sig['structure_id']) && $sig['vrai_nom_structure'] !== null): ?>
                                        <a href="modifier.php?id=<?= (int)$sig['structure_id'] ?>" class="btn-action btn-edit"><i class="fa-solid fa-hospital"></i> Voir la structure</a>
                                    <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- CONTENU : MESSAGES -->
    <div id="tab-messages" class="admin-tab-content">
        <div class="barre-outils">
            <div class="recherche-box"><i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="rech-messages" placeholder="Rechercher par expéditeur, e-mail, sujet ou message…" autocomplete="off"></div>
            <button type="button" class="btn-reset" id="reset-messages"><i class="fa-solid fa-rotate-left"></i> Réinitialiser</button>
            <span class="compteur-res" id="cpt-messages"></span>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Date</th><th>Expéditeur</th><th>Sujet</th><th>Message</th><th class="no-print">Action</th></tr></thead>
                <tbody id="tbody-messages">
                    <tr id="vide-messages" style="display:none;"><td colspan="5" style="text-align:center; color:var(--muted); padding:30px;"><i class="fa-regular fa-face-frown"></i> Aucun résultat pour cette recherche.</td></tr>
                    <?php if (empty($messages)): ?>
                        <tr><td colspan="5" style="text-align:center; color:var(--muted); padding:30px;">Aucun message de contact.</td></tr>
                    <?php else: ?>
                        <?php foreach ($messages as $msg): ?>
                            <tr data-recherche="<?= htmlspecialchars(html_entity_decode((string)$msg['nom']) . ' ' . $msg['email'] . ' ' . html_entity_decode((string)$msg['sujet']) . ' ' . html_entity_decode((string)$msg['message']), ENT_QUOTES) ?>">
                                <td data-label="Date" style="color: var(--muted);"><?= date('d/m/Y H:i', strtotime($msg['cree_le'])) ?></td>
                                <td data-label="Expéditeur">
                                    <strong><?= htmlspecialchars(html_entity_decode($msg['nom'])) ?></strong><br>
                                    <a href="mailto:<?= htmlspecialchars($msg['email']) ?>" style="font-size:0.8rem; color:var(--teal); text-decoration:none;">
                                        <i class="fa-regular fa-envelope"></i> <?= htmlspecialchars($msg['email']) ?>
                                    </a>
                                </td>
                                <td data-label="Sujet"><strong><?= htmlspecialchars(html_entity_decode($msg['sujet'])) ?></strong></td>
                                <td data-label="Message"><?= nl2br(htmlspecialchars(html_entity_decode($msg['message']))) ?></td>
                                <td data-label="Action" class="no-print">
                                    <button type="button" class="btn-action btn-repondre" onclick="repondre(
                                        '<?= htmlspecialchars(addslashes($msg['email'])) ?>', 
                                        '<?= htmlspecialchars(addslashes(html_entity_decode($msg['sujet']))) ?>', 
                                        '<?= htmlspecialchars(addslashes(html_entity_decode($msg['nom']))) ?>', 
                                        '<?= htmlspecialchars(addslashes(html_entity_decode($msg['message']))) ?>'
                                    )">
                                        <i class="fa-solid fa-reply"></i> Répondre
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- CONTENU : HISTORIQUE -->
    <div id="tab-historique" class="admin-tab-content">
        <div class="barre-outils">
            <div class="recherche-box"><i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="rech-historique" placeholder="Rechercher par utilisateur, action ou détail…" autocomplete="off"></div>
            <button type="button" class="btn-reset" id="reset-historique"><i class="fa-solid fa-rotate-left"></i> Réinitialiser</button>
            <span class="compteur-res" id="cpt-historique"></span>
        </div>
        <div class="table-wrapper">
            <table>
                <thead><tr><th>Date & Heure</th><th>Utilisateur</th><th>Action</th><th>Détails</th></tr></thead>
                <tbody id="tbody-historique">
                    <tr id="vide-historique" style="display:none;"><td colspan="4" style="text-align:center; color:var(--muted); padding:30px;"><i class="fa-regular fa-face-frown"></i> Aucun résultat pour cette recherche.</td></tr>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="4" style="text-align:center; color:var(--muted); padding:30px;">Aucune action enregistrée.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr data-recherche="<?= htmlspecialchars(html_entity_decode((string)$log['utilisateur']) . ' ' . html_entity_decode((string)$log['action']) . ' ' . html_entity_decode((string)$log['details']), ENT_QUOTES) ?>">
                                <td data-label="Date" style="color: var(--muted);"><?= date('d/m/Y H:i', strtotime($log['date_action'])) ?></td>
                                <td data-label="Utilisateur"><strong><?= htmlspecialchars(html_entity_decode($log['utilisateur'])) ?></strong></td>
                                <td data-label="Action"><span class="badge" style="background:#f1f5f9; color:var(--ink); border:1px solid var(--border);"><?= htmlspecialchars(html_entity_decode($log['action'])) ?></span></td>
                                <td data-label="Détails"><?= htmlspecialchars(html_entity_decode($log['details'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- TRAITEMENT D'UN SIGNALEMENT -->
<div id="modalTraiter" class="modal-fond" hidden>
    <form method="POST" action="admin.php" class="modal-carte modal-form" id="formTraiter">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
        <input type="hidden" name="action" value="traiter">
        <input type="hidden" name="id" id="traiterId" value="">
        <h3><i class="fa-solid fa-pen-to-square" style="color:var(--teal)"></i> Traiter le signalement</h3>
        <div class="resume-sig"><b id="traiterNumero"></b><br><b id="traiterNom"></b> — <span id="traiterMotif"></span></div>

        <label>Nouveau statut</label>
        <div class="choix-statut">
            <label><input type="radio" name="statut" value="en_cours"> <span>En cours d'examen</span></label>
            <label><input type="radio" name="statut" value="resolu"> <span>Résolu</span></label>
            <label><input type="radio" name="statut" value="refuse"> <span>Refusé</span></label>
        </div>

        <label for="traiterReponse">Réponse à l'usager <span style="font-weight:500;color:var(--muted)">(obligatoire en cas de refus)</span></label>
        <textarea name="reponse" id="traiterReponse" maxlength="500" placeholder="Ex. : La position a été corrigée sur la carte. Merci de votre aide."></textarea>

        <label id="blocDesactiver" style="display:none;font-weight:600;cursor:pointer">
            <input type="checkbox" name="desactiver" value="1"> Désactiver aussi la structure (la retirer de la carte publique)
        </label>
        <div class="erreur-form" id="traiterErreur"></div>

        <div class="modal-actions">
            <button type="button" class="btn-annuler" id="traiterAnnuler">Annuler</button>
            <button type="submit" class="btn-danger" style="background:var(--teal)"><i class="fa-solid fa-check"></i> Enregistrer</button>
        </div>
    </form>
</div>

<!-- CONFIRMATION DE SUPPRESSION D'UNE STRUCTURE -->
<div id="modalSuppr" class="modal-fond" hidden>
    <form method="POST" action="php/supprimer_structure.php" class="modal-carte">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
        <input type="hidden" name="id" id="supprId" value="">
        <div class="modal-ico"><i class="fa-solid fa-trash-can"></i></div>
        <h3>Supprimer cette structure ?</h3>
        <p>Vous allez supprimer définitivement <strong id="supprNom"></strong>. Cette action est irréversible.</p>
        <p class="astuce"><i class="fa-solid fa-lightbulb"></i> Pour seulement la retirer de la carte, utilisez plutôt « Désactiver » : vous pourrez la réactiver plus tard.</p>
        <div class="modal-actions">
            <button type="button" class="btn-annuler" id="supprAnnuler">Annuler</button>
            <button type="submit" class="btn-danger"><i class="fa-solid fa-trash-can"></i> Supprimer</button>
        </div>
    </form>
</div>

<script>
// Variable globale pour savoir sur quel onglet on est
let ongletActif = 'structures';

// JS pour les onglets
function switchAdminTab(tabId, btn) {
    document.querySelectorAll('.admin-tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    
    document.querySelectorAll('.admin-tab-content').forEach(c => {
        c.classList.remove('active');
        c.style.display = 'none';
    });
    
    const target = document.getElementById('tab-' + tabId);
    if (target) {
        target.classList.add('active');
        target.style.display = 'block';
    }
    
    // Surligne l'entrée correspondante du menu latéral
    if (window.marquerMenu) { marquerMenu(tabId); }

    // Titre de la section affichée et bouton « Ajouter » (réservé aux structures)
    var titres = {
        structures:   ['Gestion des structures', 'Consultez, modifiez, activez ou supprimez les structures sanitaires.'],
        signalements: ['Validation des données', 'Signalements envoyés par les visiteurs et le gestionnaire, à traiter.'],
        messages:     ['Messages', 'Messages reçus par le formulaire de contact.'],
        historique:   ['Historique', "Journal des actions effectuées dans l'application."]
    };
    if (titres[tabId]) {
        document.getElementById('titre-section').textContent = titres[tabId][0];
        document.getElementById('sous-titre-section').textContent = titres[tabId][1];
    }
    var ajout = document.getElementById('btn-ajout');
    if (ajout) { ajout.style.display = (tabId === 'structures') ? '' : 'none'; }

    // Mettre à jour le bouton PDF
    ongletActif = tabId;
    const btnPdf = document.getElementById('btn-pdf');
    if (btnPdf) {
        const noms = { 
            'structures': 'Structures', 
            'signalements': 'Signalements', 
            'messages': 'Messages', 
            'historique': 'Historique' 
        };
        btnPdf.innerHTML = '<i class="fa-solid fa-file-pdf"></i> Télécharger PDF (' + noms[tabId] + ')';
    }
}

// JS pour le menu déroulant
function toggleUserMenu() {
    var dropdown = document.getElementById('userDropdown');
    var btn = document.querySelector('.user-menu-btn');
    dropdown.classList.toggle('show');
    btn.classList.toggle('active');
}

window.addEventListener('click', function(e) {
    var container = document.querySelector('.user-menu-container');
    var dropdown = document.getElementById('userDropdown');
    var btn = document.querySelector('.user-menu-btn');
    if (container && !container.contains(e.target)) {
        dropdown.classList.remove('show');
        btn.classList.remove('active');
    }
});

// ===== SUPPRESSION D'UNE STRUCTURE : fenêtre de confirmation =====
function ouvrirSuppression(btn) {
    document.getElementById('supprId').value = btn.getAttribute('data-id');
    document.getElementById('supprNom').textContent = '« ' + btn.getAttribute('data-nom') + ' »';
    document.getElementById('modalSuppr').hidden = false;
}
function fermerSuppression() { document.getElementById('modalSuppr').hidden = true; }
document.getElementById('supprAnnuler').addEventListener('click', fermerSuppression);
document.getElementById('modalSuppr').addEventListener('click', function (e) { if (e.target === this) fermerSuppression(); });
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fermerSuppression(); });

// ===== TRAITEMENT D'UN SIGNALEMENT =====
function ouvrirTraitement(btn) {
    document.getElementById('traiterId').value = btn.dataset.id;
    document.getElementById('traiterNumero').textContent = btn.dataset.numero || '';
    document.getElementById('traiterNom').textContent = btn.dataset.nom;
    document.getElementById('traiterMotif').textContent = btn.dataset.motifLib;
    document.getElementById('traiterReponse').value = btn.dataset.reponse || '';
    document.getElementById('traiterErreur').textContent = '';
    // proposition logique : un signalement nouveau passe d'abord « en cours »
    var propose = btn.dataset.statut === 'en_cours' ? 'resolu' : 'en_cours';
    document.querySelectorAll('#formTraiter input[name=statut]').forEach(function (r) { r.checked = (r.value === propose); });
    // désactivation de la structure : seulement pour « fermée » si elle est encore active
    var bloc = document.getElementById('blocDesactiver');
    bloc.style.display = (btn.dataset.motif === 'fermee' && btn.dataset.actif === '1') ? 'block' : 'none';
    bloc.querySelector('input').checked = false;
    document.getElementById('modalTraiter').hidden = false;
}
document.getElementById('traiterAnnuler').addEventListener('click', function () { document.getElementById('modalTraiter').hidden = true; });
document.getElementById('modalTraiter').addEventListener('click', function (e) { if (e.target === this) { this.hidden = true; } });
document.getElementById('formTraiter').addEventListener('submit', function (e) {
    var statut = (document.querySelector('#formTraiter input[name=statut]:checked') || {}).value;
    var rep = document.getElementById('traiterReponse').value.trim();
    if (!statut) { e.preventDefault(); document.getElementById('traiterErreur').textContent = 'Choisissez un statut.'; return; }
    if (statut === 'refuse' && rep === '') { e.preventDefault(); document.getElementById('traiterErreur').textContent = "Un refus doit être expliqué à l'usager."; }
});
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { document.getElementById('modalTraiter').hidden = true; } });

// ===== RECHERCHE ET FILTRES (instantanés, sans rechargement) =====
function normaliser(t) {
    return String(t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
}

// cfg : { champ, tbody, vide, compteur, reset, filtres: [{ id, attr }] }
function brancherRecherche(cfg) {
    var champ = document.getElementById(cfg.champ);
    var filtres = cfg.filtres || [];

    function appliquer() {
        var q = normaliser(champ.value);
        var lignes = document.querySelectorAll('#' + cfg.tbody + ' tr[data-recherche]');
        var n = 0;
        lignes.forEach(function (tr) {
            var ok = normaliser(tr.dataset.recherche).indexOf(q) !== -1;
            filtres.forEach(function (f) {
                var v = document.getElementById(f.id).value;
                if (v !== '' && tr.dataset[f.attr] !== v) ok = false;
            });
            tr.style.display = ok ? '' : 'none';
            if (ok) n++;
        });
        document.getElementById(cfg.vide).style.display = (lignes.length > 0 && n === 0) ? '' : 'none';
        document.getElementById(cfg.compteur).textContent = n + ' / ' + lignes.length + ' résultat(s)';
    }

    champ.addEventListener('input', appliquer);
    filtres.forEach(function (f) { document.getElementById(f.id).addEventListener('change', appliquer); });
    document.getElementById(cfg.reset).addEventListener('click', function () {
        champ.value = '';
        filtres.forEach(function (f) { document.getElementById(f.id).value = ''; });
        appliquer();
        champ.focus();
    });
    appliquer();
}

brancherRecherche({ champ: 'rech-structures', tbody: 'tbody-structures', vide: 'vide-structures', compteur: 'cpt-structures', reset: 'reset-structures',
                    filtres: [{ id: 'filtre-type', attr: 'type' }, { id: 'filtre-statut', attr: 'statut' }] });
brancherRecherche({ champ: 'rech-signalements', tbody: 'tbody-signalements', vide: 'vide-signalements', compteur: 'cpt-signalements', reset: 'reset-signalements',
                    filtres: [{ id: 'filtre-sig-statut', attr: 'statut' }] });
brancherRecherche({ champ: 'rech-messages', tbody: 'tbody-messages', vide: 'vide-messages', compteur: 'cpt-messages', reset: 'reset-messages' });
brancherRecherche({ champ: 'rech-historique', tbody: 'tbody-historique', vide: 'vide-historique', compteur: 'cpt-historique', reset: 'reset-historique' });

// NOUVELLE FONCTION PDF (Utilise l'impression du navigateur et s'adapte à l'onglet)
// Seules les lignes affichées (résultat de la recherche) sont imprimées.
function telechargerPDF() {
    let titreOriginal = document.title;
    let noms = { 
        'structures': 'Rapport_Structures', 
        'signalements': 'Rapport_Signalements', 
        'messages': 'Rapport_Messages', 
        'historique': 'Rapport_Historique' 
    };
    document.title = noms[ongletActif] + '_' + new Date().toISOString().slice(0, 10);
    
    window.print();
    
    setTimeout(() => { document.title = titreOriginal; }, 1000);
}

// Ouvre l'onglet Messages quand on clique sur la cloche
function ouvrirMessages() {
    const btn = document.getElementById('tab-btn-messages');
    switchAdminTab('messages', btn);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// FONCTION REPONDRE (Ouvre Gmail)
function repondre(email, sujet, nom, message) {
    if (!email || email === '') {
        alert("Cet utilisateur n'a pas laissé d'adresse e-mail.");
        return;
    }
    var sujetFinal = "Re: " + sujet;
    var corpsFinal = "Bonjour " + nom + ",\n\n" + message;
    var lienGmail = "https://mail.google.com/mail/?view=cm&fs=1" + 
                    "&to=" + encodeURIComponent(email) + 
                    "&su=" + encodeURIComponent(sujetFinal) + 
                    "&body=" + encodeURIComponent(corpsFinal);
    window.open(lienGmail, '_blank');
}
</script>

<script>
// NOTIFICATIONS
function verifierNotifications() {
    fetch('php/api_notifications.php')
        .then(response => response.json())
        .then(data => {
            const badge = document.getElementById('cloche-badge');
            const cloche = document.getElementById('cloche-icon');
            
            if (data.total > 0) {
                badge.textContent = data.total;
                badge.style.display = 'block';
                cloche.classList.add('has-notif'); 
                
                if (Notification.permission === "granted") {
                    if (!window.derniereNotif || window.derniereNotif !== data.total) {
                        new Notification("Géoportail Santé Thiès", { 
                            body: "⚠️ Vous avez des nouvelles notifications ! (" + data.total + ")",
                            icon: "images/logo.png"
                        });
                        window.derniereNotif = data.total;
                    }
                }
            } else {
                badge.style.display = 'none';
                cloche.classList.remove('has-notif');
            }
        })
        .catch(err => console.error("Erreur vérif notif:", err));
}

if ("Notification" in window) {
    Notification.requestPermission();
}

setInterval(verifierNotifications, 30000);
verifierNotifications();

// Ouvre l'onglet demandé par le menu latéral (admin.php#signalements, #messages, #historique, #structures)
function ouvrirOngletDepuisAncre() {
    var cle = (location.hash || '').replace('#', '');
    if (['structures', 'signalements', 'messages', 'historique'].indexOf(cle) === -1) { return; }
    var btn = document.querySelector('.admin-tabs button[onclick*="\'' + cle + '\'"]');
    if (btn) { switchAdminTab(cle, btn); }
}
window.addEventListener('hashchange', ouvrirOngletDepuisAncre);
ouvrirOngletDepuisAncre();
</script>
</div>
</body>
</html>