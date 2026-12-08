<?php
require 'php/config.php';
require 'php/auth.php';
require 'php/actualites_medias.php';

// Réservé à l'administrateur
if (!estAdmin()) {
    header('Location: login.php');
    exit;
}

$categories = [
    'vaccination'     => 'Vaccination',
    'depistage'       => 'Dépistage',
    'sensibilisation' => 'Sensibilisation',
    'information'     => 'Information'
];

$actus = [];
$structuresListe = [];
$mediasParActu = [];
$erreurTable = false;
try {
    $actus = $pdo->query("SELECT a.*, s.nom AS structure_nom
                          FROM actualites a LEFT JOIN structure_sanitaire s ON s.id = a.structure_id
                          ORDER BY a.date_publication DESC, a.id DESC")->fetchAll();
    $structuresListe = $pdo->query("SELECT id, nom FROM structure_sanitaire ORDER BY nom")->fetchAll();
    assurerTableMedias($pdo);
    $mediasParActu = mediasDesActualites($pdo, array_column($actus, 'id'));
} catch (PDOException $e) {
    $erreurTable = true;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Actualités - Administration - Santé Thiès</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --navy: #061d28; --teal: #059669; --mint: #d1fae5; --bg: #f1f5f9;
            --white: #ffffff; --border: #cbd5e1; --ink: #0f172a; --muted: #475569;
            --red: #c0392b; --gold: #d97706;
            --shadow-md: 0 12px 32px -8px rgba(15,23,42,.14);
            --titre: 'Outfit', sans-serif; --corps: 'Inter', sans-serif;
        }
        * { box-sizing: border-box; }
        body { font-family: var(--corps); background: var(--bg); color: var(--ink); margin: 0; padding: 0; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes popIn { 0% { transform: scale(0.95); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }

        .container { max-width: 1200px; margin: 40px auto; background: var(--white); padding: 35px; border-radius: 24px; box-shadow: var(--shadow-md); animation: slideUp 0.5s ease-out; }
        .top-section { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 20px; margin-bottom: 30px; }
        h1 { color: var(--ink); font-family: var(--titre); margin: 0 0 8px; font-size: 1.8rem; letter-spacing: -0.5px; }
        .subtitle { color: var(--muted); margin: 0; font-size: 0.95rem; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 20px; border-radius: 12px; text-decoration: none; font-weight: 700; font-size: 0.95rem; font-family: var(--corps); transition: all 0.25s; cursor: pointer; border: none; }
        .btn-add { background: var(--navy); color: white; box-shadow: 0 6px 15px rgba(6,29,40,0.2); }
        .btn-add:hover { background: var(--teal); transform: translateY(-2px); }
        .btn-lien { background: transparent; color: var(--muted); border: 1.5px solid var(--border); }
        .btn-lien:hover { border-color: var(--ink); color: var(--ink); }
        .actions-top { display: flex; gap: 12px; flex-wrap: wrap; }

        .alert-success { padding: 16px 20px; background: var(--mint); color: #065f46; border-left: 4px solid var(--teal); border-radius: 12px; margin-bottom: 25px; font-weight: 600; display: flex; align-items: center; gap: 10px; animation: popIn 0.3s ease-out; }
        .alert-erreur { padding: 18px 22px; background: #fdecea; color: #b71c1c; border: 1px solid #f5c6cb; border-radius: 12px; margin-bottom: 25px; line-height: 1.6; }
        .alert-erreur code { background: #fff; padding: 2px 6px; border-radius: 5px; }

        .table-wrapper { overflow-x: auto; border-radius: 16px; border: 1px solid var(--border); }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background: var(--navy); color: white; padding: 18px 20px; font-weight: 600; font-size: 0.9rem; letter-spacing: 0.5px; }
        td { padding: 16px 20px; border-bottom: 1px solid var(--border); font-size: 0.93rem; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f8fafc; }
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; }
        .badge-pub { background: var(--mint); color: #065f46; }
        .badge-brouillon { background: #f1f5f9; color: var(--muted); border: 1px solid var(--border); }
        .cat { font-size: .7rem; font-weight: 800; text-transform: uppercase; letter-spacing: .5px; padding: 3px 10px; border-radius: 20px; background: #eef2ff; color: #3730a3; }
        .petit { color: var(--muted); font-size: .8rem; }

        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-action { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 0.85rem; font-weight: 700; border: 1px solid transparent; cursor: pointer; transition: all 0.2s; font-family: var(--corps); }
        .btn-edit { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
        .btn-edit:hover { background: #1d4ed8; color: white; }
        .btn-masquer { background: #fffbeb; color: #b45309; border-color: #fde68a; }
        .btn-masquer:hover { background: #b45309; color: white; }
        .btn-publier { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
        .btn-publier:hover { background: #047857; color: white; }
        .btn-supprimer { background: #fff; color: #991b1b; border-color: #fecaca; }
        .btn-supprimer:hover { background: #991b1b; color: white; }

        .barre-outils { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 16px; }
        .recherche-box { position: relative; flex: 1 1 280px; min-width: 220px; }
        .recherche-box i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--muted); pointer-events: none; }
        .recherche-box input, .barre-outils select { width: 100%; padding: 11px 14px; border: 1.5px solid var(--border); border-radius: 12px; background: var(--white); font-family: var(--corps); font-size: 0.92rem; color: var(--ink); outline: none; transition: 0.2s; }
        .recherche-box input { padding-left: 40px; }
        .barre-outils select { width: auto; cursor: pointer; }
        .recherche-box input:focus, .barre-outils select:focus { border-color: var(--teal); box-shadow: 0 0 0 4px rgba(5,150,105,.14); }
        .btn-reset { padding: 11px 16px; border: 1.5px solid var(--border); border-radius: 12px; background: var(--white); color: var(--muted); font-weight: 700; font-size: 0.88rem; font-family: var(--corps); cursor: pointer; }
        .btn-reset:hover { border-color: var(--ink); color: var(--ink); }
        .compteur-res { margin-left: auto; font-size: 0.85rem; font-weight: 700; color: var(--muted); background: var(--bg); padding: 8px 14px; border-radius: 20px; }

        /* Fenêtres (formulaire et suppression) */
        .modal-fond { position: fixed; inset: 0; background: rgba(3,20,30,0.65); backdrop-filter: blur(3px); z-index: 2000; display: flex; align-items: center; justify-content: center; padding: 16px; overflow-y: auto; }
        .modal-fond[hidden] { display: none; }
        .modal-carte { background: var(--white); width: 100%; max-width: 440px; border-radius: 20px; padding: 30px 28px 24px; text-align: center; box-shadow: 0 24px 50px rgba(15,23,42,.25); animation: popIn 0.2s ease-out; }
        .modal-carte.large { max-width: 620px; text-align: left; }
        .modal-ico { width: 62px; height: 62px; border-radius: 50%; background: #fdecea; color: var(--red); display: grid; place-items: center; font-size: 1.6rem; margin: 0 auto 16px; }
        .modal-carte h3 { margin: 0 0 14px; font-family: var(--titre); font-size: 1.3rem; }
        .modal-carte p { margin: 0 0 10px; color: var(--muted); font-size: 0.95rem; line-height: 1.5; }
        .modal-carte p strong { color: var(--ink); }
        .champ { margin-bottom: 14px; }
        .champ label { display: block; font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: var(--muted); margin-bottom: 6px; }
        .champ input, .champ select, .champ textarea { width: 100%; padding: 11px 13px; border: 1.5px solid var(--border); border-radius: 10px; font: 500 .93rem var(--corps); color: var(--ink); outline: none; }
        .champ textarea { min-height: 130px; resize: vertical; }
        .champ input:focus, .champ select:focus, .champ textarea:focus { border-color: var(--teal); box-shadow: 0 0 0 4px rgba(5,150,105,.14); }
        .grille2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .case { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: .92rem; margin: 4px 0 6px; }
        .case input { width: 18px; height: 18px; }
        .modal-actions { display: flex; gap: 12px; margin-top: 18px; }
        .modal-actions button { flex: 1; padding: 13px; border-radius: 12px; font-weight: 700; font-size: 0.95rem; font-family: var(--corps); cursor: pointer; border: 1.5px solid transparent; display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-annuler { background: var(--bg); color: var(--ink); border-color: var(--border) !important; }
        .btn-danger { background: var(--red); color: white; }
        .btn-danger:hover { background: #a93226; }
        .btn-valider { background: var(--teal); color: white; }
        .btn-valider:hover { background: #047857; }

        /* Images et vidéos */
        .aide { display: block; margin-top: 6px; color: var(--muted); font-size: .76rem; }
        .champ input[type=file] { padding: 9px; background: #f8fafc; cursor: pointer; }
        .medias-liste { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
        .media-item { width: 110px; border: 1px solid var(--border); border-radius: 10px; overflow: hidden; background: #fff; font-size: .72rem; }
        .media-item img, .media-item video { width: 100%; height: 76px; object-fit: cover; display: block; background: #0f172a; }
        .media-item .nom { padding: 4px 6px 0; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .media-item label { display: flex; align-items: center; gap: 5px; padding: 4px 6px 6px; color: #991b1b; font-weight: 700; cursor: pointer; text-transform: none; letter-spacing: 0; font-size: .72rem; margin: 0; }
        .media-item label input { width: 14px; height: 14px; }
        .media-item.retire { opacity: .45; }
        .avert-media { color: #b45309; font-size: .8rem; font-weight: 600; margin-top: 6px; }
        .nb-medias { display: inline-flex; align-items: center; gap: 5px; color: var(--muted); font-size: .78rem; margin-left: 8px; }

        @media print { .barre-outils, .no-print, .modal-fond { display: none !important; } }
        @media (max-width: 768px) {
            .barre-outils select, .btn-reset { width: 100%; }
            .compteur-res { margin-left: 0; }
            .grille2 { grid-template-columns: 1fr; }
            th { display: none; }
            td { display: block; text-align: right; border-bottom: 1px dashed var(--border); }
            td::before { content: attr(data-label); float: left; font-weight: 700; color: var(--muted); }
            .action-buttons { justify-content: flex-end; }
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
<?php $pageActive = 'actualites'; require 'php/menu.php'; ?>

<div class="container">
    <?php if (isset($_SESSION['message_succes'])): ?>
        <div class="alert-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($_SESSION['message_succes']) ?></div>
        <?php unset($_SESSION['message_succes']); ?>
    <?php endif; ?>

    <div class="top-section">
        <div>
            <h1>Actualités sanitaires</h1>
            <p class="subtitle">Publiez les campagnes de vaccination, dépistages, sensibilisations et informations locales.</p>
        </div>
        <div class="actions-top">
            <a href="actualites.php" class="btn btn-lien" target="_blank"><i class="fa-solid fa-eye"></i> Voir la page publique</a>
            <?php if (!$erreurTable): ?>
                <button type="button" class="btn btn-add" onclick="ouvrirFormulaire(null)"><i class="fa-solid fa-plus"></i> Nouvelle actualité</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($erreurTable): ?>
        <div class="alert-erreur">
            <strong>La table « actualites » n'existe pas encore.</strong><br>
            Exécutez le script <code>sql/actualites.sql</code> dans pgAdmin (Query Tool) sur la base du projet, puis rechargez cette page.
        </div>
    <?php else: ?>

    <div class="barre-outils">
        <div class="recherche-box"><i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" id="rech" placeholder="Rechercher par titre, lieu ou contenu…" autocomplete="off"></div>
        <select id="filtre-cat" aria-label="Catégorie">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $k => $nom): ?><option value="<?= $k ?>"><?= htmlspecialchars($nom) ?></option><?php endforeach; ?>
        </select>
        <select id="filtre-statut" aria-label="Statut">
            <option value="">Tous les statuts</option>
            <option value="1">Publiées</option>
            <option value="0">Masquées</option>
        </select>
        <button type="button" class="btn-reset" id="reset"><i class="fa-solid fa-rotate-left"></i> Réinitialiser</button>
        <span class="compteur-res" id="compteur"></span>
    </div>

    <div class="table-wrapper">
        <table>
            <thead><tr><th>Actualité</th><th>Catégorie</th><th>Événement</th><th>Statut</th><th class="no-print">Actions</th></tr></thead>
            <tbody id="tbody">
                <tr id="vide" style="display:none;"><td colspan="5" style="text-align:center; color:var(--muted); padding:30px;"><i class="fa-regular fa-face-frown"></i> Aucun résultat pour cette recherche.</td></tr>
                <?php if (empty($actus)): ?>
                    <tr><td colspan="5" style="text-align:center; color:var(--muted); padding:30px;">Aucune actualité. Cliquez sur « Nouvelle actualité » pour commencer.</td></tr>
                <?php else: ?>
                    <?php foreach ($actus as $a): ?>
                        <?php
                            $pub = ($a['publie'] === true || $a['publie'] === 't' || $a['publie'] === 1 || $a['publie'] === '1');
                            $json = [
                                'id' => (int)$a['id'], 'titre' => $a['titre'], 'categorie' => $a['categorie'], 'contenu' => $a['contenu'],
                                'lieu' => $a['lieu'] ?? '', 'structure_id' => $a['structure_id'] ?? '',
                                'date_evenement' => $a['date_evenement'] ?? '', 'publie' => $pub,
                                'medias' => $mediasParActu[(int)$a['id']] ?? []
                            ];
                        ?>
                        <tr data-recherche="<?= htmlspecialchars($a['titre'] . ' ' . ($a['lieu'] ?? '') . ' ' . $a['contenu'] . ' ' . ($a['structure_nom'] ?? ''), ENT_QUOTES) ?>"
                            data-cat="<?= htmlspecialchars($a['categorie'], ENT_QUOTES) ?>" data-statut="<?= $pub ? 1 : 0 ?>"
                            <?= $pub ? '' : 'style="opacity:.75;"' ?>>
                            <td data-label="Actualité">
                                <?php $lm = $mediasParActu[(int)$a['id']] ?? []; $nbImg = count(array_filter($lm, function ($m) { return $m['type'] === 'image'; })); $nbVid = count($lm) - $nbImg; ?>
                                <strong><?= htmlspecialchars($a['titre']) ?></strong>
                                <?php if ($nbImg): ?><span class="nb-medias"><i class="fa-regular fa-image"></i> <?= $nbImg ?></span><?php endif; ?>
                                <?php if ($nbVid): ?><span class="nb-medias"><i class="fa-solid fa-film"></i> <?= $nbVid ?></span><?php endif; ?>
                                <br>
                                <span class="petit">Publiée le <?= date('d/m/Y', strtotime($a['date_publication'])) ?><?= !empty($a['structure_nom']) ? ' · ' . htmlspecialchars($a['structure_nom']) : '' ?></span>
                            </td>
                            <td data-label="Catégorie"><span class="cat"><?= htmlspecialchars($categories[$a['categorie']] ?? $a['categorie']) ?></span></td>
                            <td data-label="Événement">
                                <?= !empty($a['date_evenement']) ? date('d/m/Y', strtotime($a['date_evenement'])) : '<span class="petit">—</span>' ?>
                                <?= !empty($a['lieu']) ? '<br><span class="petit">' . htmlspecialchars($a['lieu']) . '</span>' : '' ?>
                            </td>
                            <td data-label="Statut">
                                <?= $pub ? '<span class="badge badge-pub"><i class="fa-solid fa-check-circle"></i> Publiée</span>'
                                         : '<span class="badge badge-brouillon"><i class="fa-solid fa-eye-slash"></i> Masquée</span>' ?>
                            </td>
                            <td data-label="Actions" class="no-print">
                                <div class="action-buttons">
                                    <button type="button" class="btn-action btn-edit" data-json="<?= htmlspecialchars(json_encode($json, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>" onclick="ouvrirFormulaire(JSON.parse(this.getAttribute('data-json')))"><i class="fa-solid fa-pen"></i> Modifier</button>
                                    <form method="POST" action="php/actualite_action.php" style="margin:0;">
                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="basculer">
                                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                        <?php if ($pub): ?>
                                            <button type="submit" class="btn-action btn-masquer"><i class="fa-solid fa-eye-slash"></i> Masquer</button>
                                        <?php else: ?>
                                            <button type="submit" class="btn-action btn-publier"><i class="fa-solid fa-eye"></i> Publier</button>
                                        <?php endif; ?>
                                    </form>
                                    <button type="button" class="btn-action btn-supprimer" data-id="<?= (int)$a['id'] ?>" data-titre="<?= htmlspecialchars($a['titre'], ENT_QUOTES) ?>" onclick="ouvrirSuppression(this)"><i class="fa-solid fa-trash-can"></i> Supprimer</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php if (!$erreurTable): ?>
<!-- FORMULAIRE : CRÉER / MODIFIER -->
<div id="modalForm" class="modal-fond" hidden>
    <form method="POST" action="php/actualite_action.php" class="modal-carte large" enctype="multipart/form-data" id="formActu">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
        <input type="hidden" name="action" id="f-action" value="creer">
        <input type="hidden" name="id" id="f-id" value="">
        <h3 id="f-titre-modal">Nouvelle actualité</h3>

        <div class="champ"><label for="f-titre">Titre *</label>
            <input type="text" id="f-titre" name="titre" maxlength="200" required placeholder="Ex : Campagne de vaccination contre la rougeole"></div>
        <div class="grille2">
            <div class="champ"><label for="f-categorie">Catégorie *</label>
                <select id="f-categorie" name="categorie" required>
                    <?php foreach ($categories as $k => $nom): ?><option value="<?= $k ?>"><?= htmlspecialchars($nom) ?></option><?php endforeach; ?>
                </select></div>
            <div class="champ"><label for="f-date">Date de l'événement</label>
                <input type="date" id="f-date" name="date_evenement"></div>
        </div>
        <div class="grille2">
            <div class="champ"><label for="f-lieu">Lieu</label>
                <input type="text" id="f-lieu" name="lieu" maxlength="200" placeholder="Ex : Place de l'Indépendance"></div>
            <div class="champ"><label for="f-structure">Structure concernée</label>
                <select id="f-structure" name="structure_id">
                    <option value="">— Aucune —</option>
                    <?php foreach ($structuresListe as $s): ?><option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars(html_entity_decode((string)$s['nom'])) ?></option><?php endforeach; ?>
                </select></div>
        </div>
        <div class="champ"><label for="f-contenu">Contenu *</label>
            <textarea id="f-contenu" name="contenu" maxlength="3000" required placeholder="Décrivez la campagne ou l'information : public concerné, horaires, consignes…"></textarea></div>

        <div class="champ" id="zone-medias-actuels" hidden>
            <label>Médias actuels</label>
            <div class="medias-liste" id="medias-actuels"></div>
        </div>
        <div class="champ">
            <label for="f-medias">Images et vidéos</label>
            <input type="file" id="f-medias" name="medias[]" multiple accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm">
            <span class="aide">Images JPG, PNG, WebP, GIF (5 Mo max) · Vidéos MP4, WebM (50 Mo max) · 8 fichiers maximum par actualité.</span>
            <div class="avert-media" id="avert-media" hidden></div>
            <div class="medias-liste" id="apercu-medias"></div>
        </div>

        <label class="case"><input type="checkbox" name="publie" id="f-publie" checked> Publier immédiatement (visible sur le site)</label>

        <div class="modal-actions">
            <button type="button" class="btn-annuler" onclick="fermer('modalForm')">Annuler</button>
            <button type="submit" class="btn-valider"><i class="fa-solid fa-check"></i> Enregistrer</button>
        </div>
    </form>
</div>

<!-- CONFIRMATION DE SUPPRESSION -->
<div id="modalSuppr" class="modal-fond" hidden>
    <form method="POST" action="php/actualite_action.php" class="modal-carte">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
        <input type="hidden" name="action" value="supprimer">
        <input type="hidden" name="id" id="supprId" value="">
        <div class="modal-ico"><i class="fa-solid fa-trash-can"></i></div>
        <h3>Supprimer cette actualité ?</h3>
        <p>Vous allez supprimer définitivement <strong id="supprTitre"></strong>, ainsi que ses images et vidéos. Cette action est irréversible.</p>
        <div class="modal-actions">
            <button type="button" class="btn-annuler" onclick="fermer('modalSuppr')">Annuler</button>
            <button type="submit" class="btn-danger"><i class="fa-solid fa-trash-can"></i> Supprimer</button>
        </div>
    </form>
</div>

<script>
function fermer(id) { document.getElementById(id).hidden = true; }

function ouvrirFormulaire(a) {
    var modif = !!a;
    document.getElementById('f-titre-modal').textContent = modif ? 'Modifier l\'actualité' : 'Nouvelle actualité';
    document.getElementById('f-action').value = modif ? 'modifier' : 'creer';
    document.getElementById('f-id').value = modif ? a.id : '';
    document.getElementById('f-titre').value = modif ? a.titre : '';
    document.getElementById('f-categorie').value = modif ? a.categorie : 'vaccination';
    document.getElementById('f-date').value = modif ? (a.date_evenement || '') : '';
    document.getElementById('f-lieu').value = modif ? (a.lieu || '') : '';
    document.getElementById('f-structure').value = modif && a.structure_id ? a.structure_id : '';
    document.getElementById('f-contenu').value = modif ? a.contenu : '';
    document.getElementById('f-publie').checked = modif ? !!a.publie : true;
    afficherMediasActuels(modif ? (a.medias || []) : []);
    document.getElementById('f-medias').value = '';
    afficherApercu();
    document.getElementById('modalForm').hidden = false;
    document.getElementById('f-titre').focus();
}

function echapper(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML.replace(/"/g, '&quot;'); }

// Médias déjà enregistrés (modification) : case « Retirer » pour chacun
function afficherMediasActuels(liste) {
    var zone = document.getElementById('zone-medias-actuels'), conteneur = document.getElementById('medias-actuels');
    conteneur.innerHTML = '';
    zone.hidden = liste.length === 0;
    liste.forEach(function (m) {
        var el = document.createElement('div');
        el.className = 'media-item';
        el.innerHTML = (m.type === 'video'
                ? '<video src="' + echapper(m.url) + '" preload="metadata" muted></video>'
                : '<img src="' + echapper(m.url) + '" alt="">') +
            '<div class="nom" title="' + echapper(m.nom) + '">' + echapper(m.nom || (m.type === 'video' ? 'Vidéo' : 'Image')) + '</div>' +
            '<label><input type="checkbox" name="suppr_medias[]" value="' + (parseInt(m.id, 10) || 0) + '"> Retirer</label>';
        el.querySelector('input').addEventListener('change', function () { el.classList.toggle('retire', this.checked); });
        conteneur.appendChild(el);
    });
}

// Aperçu et contrôle des nouveaux fichiers avant l'envoi (le serveur revérifie tout)
var MAX_IMG = 5 * 1024 * 1024, MAX_VID = 50 * 1024 * 1024;
function afficherApercu() {
    var champ = document.getElementById('f-medias'), zone = document.getElementById('apercu-medias'), av = document.getElementById('avert-media');
    zone.innerHTML = ''; av.hidden = true; av.textContent = '';
    var trop = [];
    Array.prototype.forEach.call(champ.files, function (f) {
        var video = f.type.indexOf('video/') === 0;
        if (f.size > (video ? MAX_VID : MAX_IMG)) { trop.push(f.name); }
        var url = URL.createObjectURL(f);
        var el = document.createElement('div');
        el.className = 'media-item';
        el.innerHTML = (video ? '<video src="' + url + '" preload="metadata" muted></video>' : '<img src="' + url + '" alt="">') +
            '<div class="nom" title="' + echapper(f.name) + '">' + echapper(f.name) + '</div>';
        zone.appendChild(el);
    });
    if (trop.length) {
        av.hidden = false;
        av.textContent = 'Trop volumineux (refusé à l\'envoi) : ' + trop.join(', ');
    }
}
document.getElementById('f-medias').addEventListener('change', afficherApercu);

function ouvrirSuppression(btn) {
    document.getElementById('supprId').value = btn.getAttribute('data-id');
    document.getElementById('supprTitre').textContent = '« ' + btn.getAttribute('data-titre') + ' »';
    document.getElementById('modalSuppr').hidden = false;
}

['modalForm', 'modalSuppr'].forEach(function (id) {
    document.getElementById(id).addEventListener('click', function (e) { if (e.target === this) fermer(id); });
});
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { fermer('modalForm'); fermer('modalSuppr'); } });

// Recherche et filtres instantanés (sans accents ni majuscules)
function normaliser(t) { return String(t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim(); }
function filtrer() {
    var q = normaliser(document.getElementById('rech').value);
    var cat = document.getElementById('filtre-cat').value;
    var st = document.getElementById('filtre-statut').value;
    var lignes = document.querySelectorAll('#tbody tr[data-recherche]');
    var n = 0;
    lignes.forEach(function (tr) {
        var ok = normaliser(tr.dataset.recherche).indexOf(q) !== -1
              && (cat === '' || tr.dataset.cat === cat)
              && (st === '' || tr.dataset.statut === st);
        tr.style.display = ok ? '' : 'none';
        if (ok) n++;
    });
    document.getElementById('vide').style.display = (lignes.length > 0 && n === 0) ? '' : 'none';
    document.getElementById('compteur').textContent = n + ' / ' + lignes.length + ' résultat(s)';
}
document.getElementById('rech').addEventListener('input', filtrer);
document.getElementById('filtre-cat').addEventListener('change', filtrer);
document.getElementById('filtre-statut').addEventListener('change', filtrer);
document.getElementById('reset').addEventListener('click', function () {
    document.getElementById('rech').value = ''; document.getElementById('filtre-cat').value = ''; document.getElementById('filtre-statut').value = '';
    filtrer();
});
filtrer();
</script>
<?php endif; ?>
</div><!-- ferme le conteneur ouvert par php/menu.php, comme dans admin.php -->
</body>
</html>