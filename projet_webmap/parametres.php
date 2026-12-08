<?php
require 'php/config.php';
require 'php/auth.php';

// Page réservée à l'administrateur
if (!estAdmin()) { header('Location: login.php'); exit; }

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// 1. Table des paramètres (créée au besoin, valeurs par défaut sans écraser l'existant)
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS parametres (cle VARCHAR(50) PRIMARY KEY, valeur TEXT);
        INSERT INTO parametres (cle, valeur) VALUES
        ('app_nom', 'Géoportail Sanitaire · Thiès'), ('app_email', 'contact@sante-thies.sn'),
        ('app_tel', '+221 33 951 00 00'), ('app_adresse', 'Thiès, Sénégal'),
        ('map_lat', '14.79'), ('map_lng', '-16.93'), ('map_zoom', '13'), ('theme_sombre', '0'),
        ('langue', 'fr')
        ON CONFLICT (cle) DO NOTHING;
    ");
} catch (Exception $e) { error_log('parametres : ' . $e->getMessage()); }

// 2. Enregistrement : chaque rubrique envoie ses propres champs, validés côté serveur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_settings') {
    verifierCsrf();
    $rubrique = $_POST['rubrique'] ?? 'general';
    $champs = [
        'general'    => ['app_nom', 'app_email', 'app_tel', 'app_adresse'],
        'carte'      => ['map_lat', 'map_lng', 'map_zoom'],
        'apparence'  => [],
    ];
    $erreurs = [];
    $valeurs = [];
    foreach (($champs[$rubrique] ?? []) as $cle) {
        $v = trim((string)($_POST[$cle] ?? ''));
        switch ($cle) {
            case 'app_nom':     if ($v === '' || mb_strlen($v) > 100) { $erreurs[] = "Nom de l'application : 1 à 100 caractères."; } break;
            case 'app_email':   if (!filter_var($v, FILTER_VALIDATE_EMAIL)) { $erreurs[] = "Adresse email invalide."; } break;
            case 'app_tel':     if (mb_strlen($v) > 30)  { $erreurs[] = "Téléphone : 30 caractères maximum."; } break;
            case 'app_adresse': if (mb_strlen($v) > 150) { $erreurs[] = "Adresse : 150 caractères maximum."; } break;
            case 'map_lat':     if (!is_numeric($v) || $v < -90  || $v > 90)  { $erreurs[] = "Latitude : un nombre entre -90 et 90."; } break;
            case 'map_lng':     if (!is_numeric($v) || $v < -180 || $v > 180) { $erreurs[] = "Longitude : un nombre entre -180 et 180."; } break;
            case 'map_zoom':    if (!ctype_digit($v) || $v < 1 || $v > 19)    { $erreurs[] = "Zoom : un entier entre 1 et 19."; } break;
        }
        $valeurs[$cle] = $v;
    }
    if ($rubrique === 'apparence') {
        $valeurs['theme_sombre'] = isset($_POST['theme_sombre']) ? '1' : '0';
        $l = $_POST['langue'] ?? 'fr';
        $valeurs['langue'] = in_array($l, ['fr', 'en'], true) ? $l : 'fr';
    }

    if ($erreurs) {
        $_SESSION['erreur_param'] = implode(' ', $erreurs);
    } else {
        $up = $pdo->prepare("INSERT INTO parametres (cle, valeur) VALUES (:c, :v) ON CONFLICT (cle) DO UPDATE SET valeur = EXCLUDED.valeur");
        foreach ($valeurs as $cle => $v) { $up->execute([':c' => $cle, ':v' => $v]); }
        logAction($pdo, 'Paramètres modifiés', 'Rubrique : ' . $rubrique);
        $_SESSION['message_succes'] = "Les paramètres ont été enregistrés.";
    }
    header('Location: parametres.php#' . preg_replace('/[^a-z]/', '', $rubrique));
    exit;
}

// 3. Importation CSV (colonnes : nom, type, commune, quartier, latitude, longitude)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_csv') {
    verifierCsrf();
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            $_SESSION['erreur_param'] = "Seuls les fichiers CSV sont autorisés.";
        } else {
            $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
            fgetcsv($handle, 1000, ',');   // en-tête
            $importes = 0; $rejetes = 0;
            $stmt = $pdo->prepare("INSERT INTO structure_sanitaire (nom, type, commune, quartier, longitude, latitude, geom)
                                   VALUES (?, ?, ?, ?, ?, ?, ST_SetSRID(ST_MakePoint(?, ?), 4326))");
            while (($d = fgetcsv($handle, 1000, ',')) !== false) {
                if (count($d) < 6) { $rejetes++; continue; }
                [$nom, $type, $commune, $quartier, $lat, $lng] = array_map('trim', array_slice($d, 0, 6));
                if ($nom === '' || !is_numeric($lat) || !is_numeric($lng) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) { $rejetes++; continue; }
                try { $stmt->execute([$nom, $type, $commune, $quartier, $lng, $lat, $lng, $lat]); $importes++; }
                catch (Exception $e) { $rejetes++; }
            }
            fclose($handle);
            logAction($pdo, 'Importation', "$importes structure(s) importée(s), $rejetes ligne(s) rejetée(s)");
            $_SESSION['message_succes'] = "$importes structure(s) importée(s)" . ($rejetes ? ", $rejetes ligne(s) rejetée(s) (données invalides)." : ".");
        }
    } else {
        $_SESSION['erreur_param'] = "Erreur lors de l'envoi du fichier.";
    }
    header('Location: parametres.php#donnees');
    exit;
}

// 4. Lecture
$config = [];
foreach ($pdo->query("SELECT cle, valeur FROM parametres")->fetchAll() as $r) { $config[$r['cle']] = $r['valeur']; }
$utilisateurs = []; $logs = [];
try { $utilisateurs = $pdo->query("SELECT id, login, role FROM utilisateurs ORDER BY (role = 'admin') DESC, login")->fetchAll(); } catch (Exception $e) {}
try { $logs = $pdo->query("SELECT * FROM historique ORDER BY date_action DESC LIMIT 15")->fetchAll(); } catch (Exception $e) {}

$succes = $_SESSION['message_succes'] ?? null; unset($_SESSION['message_succes']);
$erreur = $_SESSION['erreur_param'] ?? null;   unset($_SESSION['erreur_param']);
$csrf   = csrfToken();
$c      = fn($k) => $config[$k] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Paramètres · Santé Thiès</title>
<link rel="icon" type="image/png" href="images/logo.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
 :root{--navy:#061d28;--teal:#059669;--mint:#d1fae5;--bg:#f1f5f9;--white:#fff;--border:#cbd5e1;--ink:#0f172a;--muted:#475569;--red:#c0392b;--gold:#d97706}
 *{box-sizing:border-box}
 body{margin:0;background:var(--bg);color:var(--ink);font-family:'Inter',sans-serif}
 .p-main{max-width:960px;margin:0 auto;padding:26px 22px 60px}
 h1{font-family:'Outfit',sans-serif;margin:0 0 4px}
 .intro{color:var(--muted);margin:0 0 18px}
 .onglets{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px}
 .onglets button{border:1px solid var(--border);background:var(--white);border-radius:999px;padding:9px 16px;font:600 .88rem 'Inter',sans-serif;cursor:pointer;color:var(--ink)}
 .onglets button.actif{background:var(--navy);color:#fff;border-color:var(--navy)}
 .card{display:none;background:var(--white);border-radius:16px;box-shadow:0 4px 14px rgba(15,23,42,.06);padding:26px}
 .card.actif{display:block}
 .card h2{font-family:'Outfit',sans-serif;margin:0 0 4px;font-size:1.3rem;display:flex;gap:10px;align-items:center}
 .card h2 i{color:var(--teal)}
 .desc{color:var(--muted);margin:0 0 22px;font-size:.92rem}
 label{display:block;font-weight:600;font-size:.88rem;margin:0 0 7px}
 input[type=text],input[type=email],input[type=number],select{width:100%;padding:11px 14px;border:1px solid var(--border);border-radius:10px;font:inherit;background:var(--white);color:var(--ink)}
 input:focus,select:focus{border-color:var(--teal);box-shadow:0 0 0 3px rgba(5,150,105,.15);outline:none}
 .g2{display:grid;grid-template-columns:1fr 1fr;gap:18px}.g3{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
 .fg{margin-bottom:18px}
 .btn{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:10px;padding:12px 22px;font:700 .92rem 'Inter',sans-serif;cursor:pointer;text-decoration:none;color:#fff;background:var(--teal)}
 .btn:hover{filter:brightness(.92)}.btn-n{background:var(--navy)}.btn-g{background:var(--gold)}
 .alerte{padding:13px 16px;border-radius:10px;margin-bottom:18px;font-weight:600}
 .ok{background:var(--mint);color:#065f46}.ko{background:#fdecea;color:var(--red)}
 .toggle{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:6px 0 20px}
 .toggle h4{margin:0 0 3px}.toggle p{margin:0;color:var(--muted);font-size:.85rem}
 .switch{position:relative;width:46px;height:24px;flex:none}.switch input{opacity:0;width:0;height:0}
 .slider{position:absolute;inset:0;background:#cbd5e1;border-radius:24px;cursor:pointer;transition:.3s}
 .slider:before{content:"";position:absolute;height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.3s}
 input:checked+.slider{background:var(--teal)}input:checked+.slider:before{transform:translateX(22px)}
 table{width:100%;border-collapse:collapse;font-size:.9rem}
 th{text-align:left;background:var(--bg);padding:10px}td{padding:10px;border-bottom:1px solid var(--border)}
 .badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.78rem;font-weight:700;background:var(--mint);color:#065f46}
 .boite{padding:20px;border:1px dashed var(--border);border-radius:12px;text-align:center}
 .regles{list-style:none;margin:0;padding:0}.regles li{padding:11px 0;border-bottom:1px solid var(--border);display:flex;gap:12px}
 .regles i{color:var(--teal);margin-top:3px}
 @media(max-width:700px){.g2,.g3{grid-template-columns:1fr}}
</style>
<script src="js/theme.js"></script>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<?php $pageActive = 'parametres'; require 'php/menu.php'; ?>
<div class="p-main">
  <h1>Paramètres</h1>
  <p class="intro">Seuls les réglages qui ont un effet réel dans l'application sont proposés ici.</p>

  <?php if ($succes): ?><div class="alerte ok"><i class="fa-solid fa-circle-check"></i> <?= h($succes) ?></div><?php endif; ?>
  <?php if ($erreur): ?><div class="alerte ko"><i class="fa-solid fa-circle-exclamation"></i> <?= h($erreur) ?></div><?php endif; ?>

  <div class="onglets" id="onglets">
    <button data-s="general" class="actif">Informations générales</button>
    <button data-s="apparence">Apparence</button>
    <button data-s="carte">Carte</button>
    <button data-s="utilisateurs">Utilisateurs</button>
    <button data-s="donnees">Données</button>
    <button data-s="securite">Sécurité</button>
    <button data-s="journal">Journal</button>
  </div>

  <!-- Informations générales -->
  <section class="card actif" id="s-general">
    <h2><i class="fa-solid fa-circle-info"></i> Informations générales</h2>
    <p class="desc">Identité et coordonnées du géoportail (disponibles via <code>php/api_parametres.php</code>).</p>
    <form method="POST" action="parametres.php">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="save_settings"><input type="hidden" name="rubrique" value="general">
      <div class="fg"><label>Nom de l'application</label><input type="text" name="app_nom" maxlength="100" value="<?= h($c('app_nom')) ?>" required></div>
      <div class="g2">
        <div class="fg"><label>Email de contact</label><input type="email" name="app_email" value="<?= h($c('app_email')) ?>" required></div>
        <div class="fg"><label>Téléphone</label><input type="text" name="app_tel" maxlength="30" value="<?= h($c('app_tel')) ?>"></div>
      </div>
      <div class="fg"><label>Adresse</label><input type="text" name="app_adresse" maxlength="150" value="<?= h($c('app_adresse')) ?>"></div>
      <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
    </form>
  </section>

  <!-- Apparence : thème sombre et langue -->
  <section class="card" id="s-apparence">
    <h2><i class="fa-solid fa-palette"></i> Apparence</h2>
    <p class="desc">Le thème et la langue choisis s'appliquent à toutes les pages de l'application, pour tous les utilisateurs.</p>
    <form method="POST" action="parametres.php">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="save_settings"><input type="hidden" name="rubrique" value="apparence">
      <div class="toggle">
        <div><h4>Mode sombre</h4><p>Aperçu immédiat ; il devient définitif après l'enregistrement.</p></div>
        <label class="switch"><input type="checkbox" name="theme_sombre" id="chk-sombre" <?= $c('theme_sombre') === '1' ? 'checked' : '' ?>><span class="slider"></span></label>
      </div>
      <div class="fg">
        <label for="sel-langue">Langue</label>
        <select name="langue" id="sel-langue">
          <option value="fr" <?= $c('langue') !== 'en' ? 'selected' : '' ?>>Français</option>
          <option value="en" <?= $c('langue') === 'en' ? 'selected' : '' ?>>English</option>
        </select>
      </div>
      <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Enregistrer le thème</button>
    </form>
  </section>

  <!-- Carte : position de départ réellement utilisée par index.html -->
  <section class="card" id="s-carte">
    <h2><i class="fa-solid fa-map"></i> Carte</h2>
    <p class="desc">Position et zoom de départ de la carte publique.</p>
    <form method="POST" action="parametres.php">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="save_settings"><input type="hidden" name="rubrique" value="carte">
      <div class="g3">
        <div class="fg"><label>Latitude (-90 à 90)</label><input type="text" name="map_lat" value="<?= h($c('map_lat')) ?>" required></div>
        <div class="fg"><label>Longitude (-180 à 180)</label><input type="text" name="map_lng" value="<?= h($c('map_lng')) ?>" required></div>
        <div class="fg"><label>Zoom (1 à 19)</label><input type="number" name="map_zoom" min="1" max="19" value="<?= h($c('map_zoom')) ?>" required></div>
      </div>
      <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Enregistrer la position</button>
    </form>
  </section>

  <!-- Utilisateurs -->
  <section class="card" id="s-utilisateurs">
    <h2><i class="fa-solid fa-users"></i> Utilisateurs</h2>
    <p class="desc">Comptes ayant accès à l'application.</p>
    <table><tr><th>Identifiant</th><th>Rôle</th></tr>
      <?php foreach ($utilisateurs as $u): ?><tr><td><b><?= h($u['login']) ?></b></td><td><span class="badge"><?= $u['role'] === 'admin' ? 'Administrateur' : 'Gestionnaire' ?></span></td></tr><?php endforeach; ?>
    </table>
    <p style="margin-top:18px"><a class="btn btn-n" href="utilisateurs.php"><i class="fa-solid fa-user-gear"></i> Gérer les utilisateurs</a></p>
  </section>

  <!-- Données -->
  <section class="card" id="s-donnees">
    <h2><i class="fa-solid fa-database"></i> Données</h2>
    <p class="desc">Importation de structures et sauvegarde de la base.</p>
    <div class="g2">
      <div class="boite">
        <i class="fa-solid fa-file-import" style="font-size:2rem;color:var(--teal)"></i>
        <h4>Importer des structures (CSV)</h4>
        <p class="desc" style="margin-bottom:14px">Colonnes : nom, type, commune, quartier, latitude, longitude. Les lignes invalides sont comptées et rejetées.</p>
        <form method="POST" action="parametres.php" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="import_csv">
          <input type="file" name="csv_file" accept=".csv" required style="width:100%;margin-bottom:10px">
          <button class="btn btn-n" style="width:100%;justify-content:center" type="submit"><i class="fa-solid fa-upload"></i> Importer</button>
        </form>
      </div>
      <div class="boite">
        <i class="fa-solid fa-file-export" style="font-size:2rem;color:var(--gold)"></i>
        <h4>Sauvegarder la base</h4>
        <p class="desc" style="margin-bottom:14px">Génère un fichier .sql de secours.</p>
        <a class="btn btn-g" style="width:100%;justify-content:center" href="export_sql.php"><i class="fa-solid fa-download"></i> Télécharger</a>
      </div>
    </div>
  </section>

  <!-- Sécurité : règles réellement appliquées (lecture seule) -->
  <section class="card" id="s-securite">
    <h2><i class="fa-solid fa-shield-halved"></i> Sécurité</h2>
    <p class="desc">Règles appliquées par le code de l'application (non modifiables ici).</p>
    <ul class="regles">
      <li><i class="fa-solid fa-check"></i><span>Mots de passe stockés sous forme de hash (<code>password_hash</code>), jamais en clair.</span></li>
      <li><i class="fa-solid fa-check"></i><span>Connexion limitée : après 5 échecs consécutifs, la connexion est bloquée 60 secondes.</span></li>
      <li><i class="fa-solid fa-check"></i><span>Identifiant de session régénéré à chaque connexion réussie.</span></li>
      <li><i class="fa-solid fa-check"></i><span>Jeton CSRF vérifié sur les formulaires de modification.</span></li>
      <li><i class="fa-solid fa-check"></i><span>Requêtes SQL préparées (PDO) : protection contre l'injection SQL.</span></li>
      <li><i class="fa-solid fa-check"></i><span>Accès aux pages d'administration réservé au rôle administrateur ; un seul gestionnaire autorisé.</span></li>
    </ul>
    <p style="margin-top:18px"><a class="btn btn-n" href="securite.php"><i class="fa-solid fa-key"></i> Changer mon mot de passe</a></p>
  </section>

  <!-- Journal -->
  <section class="card" id="s-journal">
    <h2><i class="fa-solid fa-list-ul"></i> Journal système</h2>
    <p class="desc">Les 15 dernières opérations enregistrées.</p>
    <table><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Détails</th></tr>
      <?php foreach ($logs as $l): ?><tr>
        <td><?= h(date('d/m/Y H:i', strtotime($l['date_action']))) ?></td><td><b><?= h($l['utilisateur']) ?></b></td>
        <td><span class="badge"><?= h($l['action']) ?></span></td><td><?= h($l['details']) ?></td></tr><?php endforeach; ?>
    </table>
  </section>
</div>
</div><!-- fin .sb-contenu -->

<script>
function ouvrir(id) {
  if (!document.getElementById('s-' + id)) { id = 'general'; }
  document.querySelectorAll('.card').forEach(function (c) { c.classList.toggle('actif', c.id === 's-' + id); });
  document.querySelectorAll('#onglets button').forEach(function (b) { b.classList.toggle('actif', b.dataset.s === id); });
}
document.querySelectorAll('#onglets button').forEach(function (b) {
  b.addEventListener('click', function () { ouvrir(b.dataset.s); history.replaceState(null, '', '#' + b.dataset.s); });
});
ouvrir((location.hash || '#general').replace('#', ''));

// Aperçu immédiat du mode sombre (devient définitif à l'enregistrement)
var chk = document.getElementById('chk-sombre');
if (chk) { chk.addEventListener('change', function () { if (window.appliquerTheme) { window.appliquerTheme(chk.checked); } }); }

// Aperçu immédiat de la langue (devient définitive à l'enregistrement)
var selLangue = document.getElementById('sel-langue');
if (selLangue) { selLangue.addEventListener('change', function () { if (window.appliquerLangue) { window.appliquerLangue(selLangue.value); } }); }
</script>
</body>
</html>