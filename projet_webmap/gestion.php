<?php
require 'php/config.php';
require 'php/auth.php';

// Accès : administrateur ou gestionnaire
if (!estGestionnaire()) {
    header('Location: login.php');
    exit;
}

$peutSupprimer = estAdmin();
$typesAutorises = ['Hopital', 'Centre de santé', 'Poste de santé', 'Clinique', 'Pharmacie'];

try {
    $structures = $pdo->query("SELECT id, nom, type, commune, quartier, statut
                               FROM structure_sanitaire
                               ORDER BY statut DESC, nom ASC")->fetchAll();
} catch (PDOException $e) {
    error_log('gestion.php : ' . $e->getMessage());
    http_response_code(500);
    die("Erreur : impossible de charger les structures.");
}

// Indicateurs
$total = count($structures);
$actifs = 0;
$quartiers = [];
$typesPresents = [];
foreach ($structures as &$s) {
    $s['actif'] = ($s['statut'] === true || $s['statut'] === 't' || $s['statut'] === 1 || $s['statut'] === '1' || $s['statut'] === null);
    $s['nom']      = html_entity_decode((string)$s['nom']);
    $s['type']     = html_entity_decode((string)$s['type']);
    $s['quartier'] = html_entity_decode((string)$s['quartier']);
    $s['commune']  = html_entity_decode((string)$s['commune']);
    if ($s['actif']) { $actifs++; }
    if ($s['quartier'] !== '') { $quartiers[$s['quartier']] = true; }
    if ($s['type'] !== '')     { $typesPresents[$s['type']] = true; }
}
unset($s);
$inactifs = $total - $actifs;
$quartiers = array_keys($quartiers); sort($quartiers);
$typesPresents = array_keys($typesPresents); sort($typesPresents);

$message = $_SESSION['message_succes'] ?? null;
unset($_SESSION['message_succes']);
$csrf = csrfToken();
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion des structures - Santé Thiès</title>
    <link rel="icon" type="image/png" href="images/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/gestion.css">
    <script src="js/theme.js"></script>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>

<header class="header">
    <a href="accueil.html" class="logo">
        <img src="images/logo.png" alt="Logo Santé Thiès">
        <span>SANTÉ THIÈS<small>Gestion des structures</small></span>
    </a>
    <nav class="header-nav">
        <a href="accueil.html"><i class="fa-solid fa-house"></i> Accueil</a>
        <a href="index.html"><i class="fa-solid fa-map-location-dot"></i> Carte</a>
        <?php if (estAdmin()): ?><a href="admin.php"><i class="fa-solid fa-gauge"></i> Administration</a><?php endif; ?>
        <a href="logout.php" class="deconnexion"><i class="fa-solid fa-arrow-right-from-bracket"></i> Déconnexion</a>
    </nav>
</header>

<main class="container">

    <div class="page-titre">
        <div>
            <h1>Gestion des structures sanitaires</h1>
            <p>Connecté en tant que <strong><?= $h($_SESSION['utilisateur']) ?></strong>
               (<?= estAdmin() ? 'administrateur' : 'gestionnaire' ?>)</p>
        </div>
        <a href="ajout.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Ajouter une structure</a>
    </div>

    <?php if ($message): ?>
        <div class="alerte" role="status"><i class="fa-solid fa-circle-check"></i> <?= $h($message) ?></div>
    <?php endif; ?>

    <section class="kpis" aria-label="Chiffres clés">
        <div class="kpi"><i class="fa-solid fa-hospital"></i><div><span><?= $total ?></span><small>Structures</small></div></div>
        <div class="kpi kpi-ok"><i class="fa-solid fa-circle-check"></i><div><span><?= $actifs ?></span><small>Actives</small></div></div>
        <div class="kpi kpi-off"><i class="fa-solid fa-ban"></i><div><span><?= $inactifs ?></span><small>Désactivées</small></div></div>
        <div class="kpi"><i class="fa-solid fa-map"></i><div><span><?= count($quartiers) ?></span><small>Quartiers couverts</small></div></div>
    </section>

    <section class="carte-blanche">
        <div class="barre-outils">
            <div class="recherche"><i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="rech" placeholder="Rechercher par nom, type ou quartier…" autocomplete="off"></div>
            <select id="f-type" aria-label="Filtrer par type">
                <option value="">Tous les types</option>
                <?php foreach ($typesPresents as $t): ?><option value="<?= $h($t) ?>"><?= $h($t) ?></option><?php endforeach; ?>
            </select>
            <select id="f-quartier" aria-label="Filtrer par quartier">
                <option value="">Tous les quartiers</option>
                <?php foreach ($quartiers as $q): ?><option value="<?= $h($q) ?>"><?= $h($q) ?></option><?php endforeach; ?>
            </select>
            <select id="f-statut" aria-label="Filtrer par statut">
                <option value="">Tous les statuts</option>
                <option value="1">Actives</option>
                <option value="0">Désactivées</option>
            </select>
            <button type="button" class="btn btn-clair" id="reset"><i class="fa-solid fa-rotate-left"></i> Réinitialiser</button>
            <span class="compteur" id="compteur"></span>
        </div>

        <div class="table-wrapper">
            <table>
                <thead><tr><th>Nom</th><th>Type</th><th>Commune</th><th>Quartier</th><th>Statut</th><th>Actions</th></tr></thead>
                <tbody id="corps">
                <?php foreach ($structures as $s): $statutInt = $s['actif'] ? 1 : 0; ?>
                    <tr data-recherche="<?= $h(mb_strtolower($s['nom'] . ' ' . $s['type'] . ' ' . $s['quartier'])) ?>"
                        data-type="<?= $h($s['type']) ?>" data-quartier="<?= $h($s['quartier']) ?>"
                        data-statut="<?= $statutInt ?>" class="<?= $s['actif'] ? '' : 'ligne-off' ?>">
                        <td data-label="Nom"><strong><?= $h($s['nom']) ?></strong></td>
                        <td data-label="Type"><?= $h($s['type']) ?></td>
                        <td data-label="Commune"><?= $h($s['commune']) ?></td>
                        <td data-label="Quartier"><?= $h($s['quartier']) ?></td>
                        <td data-label="Statut">
                            <?php if ($s['actif']): ?><span class="badge badge-ok"><i class="fa-solid fa-circle-check"></i> Active</span>
                            <?php else: ?><span class="badge badge-off"><i class="fa-solid fa-ban"></i> Désactivée</span><?php endif; ?>
                        </td>
                        <td data-label="Actions">
                            <div class="actions">
                                <button type="button" class="btn-action btn-edit js-modifier"
                                        data-id="<?= (int)$s['id'] ?>" data-nom="<?= $h($s['nom']) ?>" data-type="<?= $h($s['type']) ?>">
                                    <i class="fa-solid fa-pen"></i> Modifier</button>
                                <form method="POST" action="php/toggle_statut.php">
                                    <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                                    <input type="hidden" name="retour" value="gestion">
                                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                    <input type="hidden" name="statut_actuel" value="<?= $statutInt ?>">
                                    <?php if ($s['actif']): ?>
                                        <button type="submit" class="btn-action btn-toggle"><i class="fa-solid fa-eye-slash"></i> Désactiver</button>
                                    <?php else: ?>
                                        <button type="submit" class="btn-action btn-activer"><i class="fa-solid fa-eye"></i> Activer</button>
                                    <?php endif; ?>
                                </form>
                                <?php if ($peutSupprimer): ?>
                                <button type="button" class="btn-action btn-supprimer js-supprimer"
                                        data-id="<?= (int)$s['id'] ?>" data-nom="<?= $h($s['nom']) ?>">
                                    <i class="fa-solid fa-trash-can"></i> Supprimer</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                    <tr id="vide" hidden><td colspan="6"><i class="fa-regular fa-face-frown"></i> Aucune structure ne correspond à votre recherche.</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</main>

<!-- Fenêtre : modifier -->
<div class="modal" id="modal-modifier" hidden role="dialog" aria-modal="true" aria-labelledby="titre-modifier">
    <form method="POST" action="php/update_structure.php" class="modal-boite">
        <h2 id="titre-modifier"><i class="fa-solid fa-pen"></i> Modifier la structure</h2>
        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
        <input type="hidden" name="retour" value="gestion">
        <input type="hidden" name="id" id="m-id">
        <label for="m-nom">Nom</label>
        <input type="text" name="nom" id="m-nom" maxlength="150" required>
        <label for="m-type">Type</label>
        <select name="type" id="m-type" required>
            <?php foreach ($typesAutorises as $t): ?><option value="<?= $h($t) ?>"><?= $h($t) ?></option><?php endforeach; ?>
        </select>
        <p class="aide">Le quartier et la commune dépendent de la position géographique et ne sont pas modifiables ici.</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-clair js-fermer">Annuler</button>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
        </div>
    </form>
</div>

<?php if ($peutSupprimer): ?>
<!-- Fenêtre : supprimer (administrateur uniquement) -->
<div class="modal" id="modal-supprimer" hidden role="dialog" aria-modal="true" aria-labelledby="titre-supprimer">
    <form method="POST" action="php/supprimer_structure.php" class="modal-boite">
        <h2 id="titre-supprimer"><i class="fa-solid fa-triangle-exclamation"></i> Supprimer définitivement ?</h2>
        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
        <input type="hidden" name="retour" value="gestion">
        <input type="hidden" name="id" id="s-id">
        <p>La structure <strong id="s-nom"></strong> sera supprimée, ainsi que ses signalements. Cette action est irréversible.
           Pour seulement la retirer de la carte, utilisez « Désactiver ».</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-clair js-fermer">Annuler</button>
            <button type="submit" class="btn btn-danger"><i class="fa-solid fa-trash-can"></i> Supprimer</button>
        </div>
    </form>
</div>
<?php endif; ?>

<script src="js/gestion.js"></script>
<script src="js/chatbot.js?v=3" defer></script>
</body>
</html>