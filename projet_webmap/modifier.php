<?php
require 'php/config.php';
require 'php/auth.php';

// 1. Vérification stricte : admin uniquement
if (!estAdmin()) {
    header('Location: login.php');
    exit;
}

$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
if ($id === false || $id < 1) { die("Structure introuvable."); }

$st = $pdo->prepare("SELECT id, nom, type, quartier, commune FROM structure_sanitaire WHERE id = :id");
$st->execute([':id' => $id]);
$s = $st->fetch();

if (!$s) { die("Structure introuvable."); }
?>
<!DOCTYPE html>
<html lang="fr">
<script src="js/theme.js"></script>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier - Santé Thiès</title>
    <style>
        body { font-family: Arial, sans-serif; background: #eef1f5; margin: 0; padding: 20px; }
        .card { max-width: 500px; margin: auto; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2 { color: #1b4f72; margin-top: 0; text-align: center; }
        label { display: block; font-size: 0.9rem; margin: 10px 0 4px; font-weight: bold; color: #333; }
        input, select { width: 100%; height: 38px; box-sizing: border-box; padding: 0 8px; border: 1px solid #ccc; border-radius: 4px; }
        input[readonly] { background: #f1f3f5; color: #666; cursor: not-allowed; }
        .aide { font-size: 0.8rem; color: #666; margin-top: 4px; }
        .erreur { background: #fdecea; color: #b71c1c; border: 1px solid #f5c6cb; padding: 10px; border-radius: 4px; margin-bottom: 10px; font-size: 0.9rem; }
        button { width: 100%; height: 42px; margin-top: 20px; cursor: pointer; background: #1b4f72; color: #fff; border: none; border-radius: 4px; font-weight: bold; font-size: 1rem; }
        button:hover { background: #154360; }
        a { display: block; text-align: center; margin-top: 15px; color: #1b4f72; text-decoration: none; font-size: 0.9rem; }
        a:hover { text-decoration: underline; }
    </style>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<?php $retourVers = 'admin.php'; require __DIR__ . '/includes/retour.php'; ?>
    <div class="card">
        <h2>Modifier la structure</h2>

        <?php if (isset($_GET['erreur'])): ?>
            <div class="erreur">Données invalides : le nom est obligatoire (150 caractères maximum) et le type doit être dans la liste.</div>
        <?php endif; ?>

        <form method="POST" action="php/update_structure.php">
            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">

            <label for="nom">Nom</label>
            <input id="nom" type="text" name="nom" maxlength="150" value="<?= htmlspecialchars($s['nom']) ?>" required>

            <label for="type">Type</label>
            <select id="type" name="type" required>
                <option value="Hopital" <?= $s['type'] === 'Hopital' ? 'selected' : '' ?>>Hôpital</option>
                <option value="Centre de santé" <?= $s['type'] === 'Centre de santé' ? 'selected' : '' ?>>Centre de santé</option>
                <option value="Poste de santé" <?= $s['type'] === 'Poste de santé' ? 'selected' : '' ?>>Poste de santé</option>
                <option value="Clinique" <?= $s['type'] === 'Clinique' ? 'selected' : '' ?>>Clinique</option>
                <option value="Pharmacie" <?= $s['type'] === 'Pharmacie' ? 'selected' : '' ?>>Pharmacie</option>
            </select>

            <label for="quartier">Quartier</label>
            <input id="quartier" type="text" value="<?= htmlspecialchars($s['quartier']) ?> (<?= htmlspecialchars($s['commune']) ?>)" readonly>
            <div class="aide">Déterminé par la position géographique de la structure : il n'est pas modifiable ici.</div>

            <button type="submit">Enregistrer les modifications</button>
            <a href="admin.php">Annuler</a>
        </form>
    </div>
</body>
</html>