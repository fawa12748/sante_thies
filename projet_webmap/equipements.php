<?php
require 'php/config.php';
require 'php/auth.php';

if (!estAdmin()) { header('Location: login.php'); exit; }

$ETATS = ['fonctionnel' => 'Fonctionnel', 'maintenance' => 'En maintenance', 'en_panne' => 'En panne'];
$erreur = '';
$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Date AAAA-MM-JJ valide, null si vide, false si invalide
function dateOuNull($v) {
    $v = trim((string)$v);
    if ($v === '') { return null; }
    $d = DateTime::createFromFormat('Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $v : false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'ajouter') {
            $sid  = filter_var($_POST['structure_id'] ?? '', FILTER_VALIDATE_INT);
            $nom  = trim($_POST['nom'] ?? '');
            $etat = $_POST['etat'] ?? '';
            $dm   = dateOuNull($_POST['derniere_maintenance'] ?? '');
            $pm   = dateOuNull($_POST['prochaine_maintenance'] ?? '');
            if (!$sid || $nom === '' || mb_strlen($nom) > 120 || !isset($ETATS[$etat]) || $dm === false || $pm === false) {
                $erreur = "Données invalides : structure, nom, état et dates correctes sont requis.";
            } else {
                $st = $pdo->prepare("INSERT INTO equipement (structure_id, nom, etat, derniere_maintenance, prochaine_maintenance)
                                     VALUES (:s, :n, :e, :d, :p)");
                $st->execute([':s' => $sid, ':n' => $nom, ':e' => $etat, ':d' => $dm, ':p' => $pm]);
                logAction($pdo, 'equipement_ajout', $nom);
                $_SESSION['flash'] = "Équipement ajouté.";
                header('Location: equipements.php');
                exit;
            }
        } elseif ($action === 'etat') {
            $id   = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
            $etat = $_POST['etat'] ?? '';
            if (!$id || !isset($ETATS[$etat])) {
                $erreur = "Données invalides.";
            } else {
                $st = $pdo->prepare("UPDATE equipement SET etat = :e WHERE id = :id");
                $st->execute([':e' => $etat, ':id' => $id]);
                logAction($pdo, 'equipement_etat', "id $id -> $etat");
                $_SESSION['flash'] = "État mis à jour.";
                header('Location: equipements.php');
                exit;
            }
        } elseif ($action === 'supprimer') {
            $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
            if ($id) {
                $st = $pdo->prepare("DELETE FROM equipement WHERE id = :id");
                $st->execute([':id' => $id]);
                logAction($pdo, 'equipement_suppression', "id $id");
                $_SESSION['flash'] = "Équipement supprimé.";
                header('Location: equipements.php');
                exit;
            }
        }
    } catch (PDOException $e) {
        error_log('equipements : ' . $e->getMessage());
        $erreur = "Erreur d'enregistrement.";
    }
}

$structures = [];
$liste = [];
$filtre = filter_var($_GET['structure'] ?? '', FILTER_VALIDATE_INT);
try {
    $structures = $pdo->query("SELECT id, nom, quartier FROM structure_sanitaire ORDER BY nom")->fetchAll();
    $sql = "SELECT e.id, e.nom, e.etat, e.derniere_maintenance, e.prochaine_maintenance,
                   s.nom AS structure, s.quartier,
                   (e.prochaine_maintenance IS NOT NULL AND e.prochaine_maintenance < CURRENT_DATE) AS en_retard
            FROM equipement e
            JOIN structure_sanitaire s ON s.id = e.structure_id";
    $params = [];
    if ($filtre) { $sql .= " WHERE e.structure_id = :f"; $params[':f'] = $filtre; }
    $sql .= " ORDER BY (e.etat = 'en_panne') DESC, en_retard DESC, e.prochaine_maintenance NULLS LAST, s.nom";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $liste = $st->fetchAll();
} catch (PDOException $e) {
    error_log('equipements liste : ' . $e->getMessage());
    $erreur = $erreur ?: "Table equipement introuvable : exécutez services.sql.";
}

$nbPanne = $nbMaint = $nbRetard = 0;
foreach ($liste as $r) {
    if ($r['etat'] === 'en_panne') { $nbPanne++; }
    if ($r['etat'] === 'maintenance') { $nbMaint++; }
    if ($r['en_retard']) { $nbRetard++; }
}
$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Équipements médicaux · Santé Thiès</title>
<style>
 :root { --navy:#061d28; --teal:#059669; --mint:#d1fae5; --ink:#0f172a; --muted:#475569; --bg:#f1f5f9; --border:#cbd5e1; --red:#c0392b; }
 * { box-sizing: border-box; }
 body { margin:0; font-family: Inter, system-ui, sans-serif; background:var(--bg); color:var(--ink); }
 header { background:var(--navy); color:#fff; padding:0 20px; height:60px; display:flex; align-items:center; justify-content:space-between; }
 header a { color:#cbd5e1; text-decoration:none; margin-left:16px; font-weight:600; font-size:.9rem; }
 header a:hover { color:#fff; }
 main { max-width:1100px; margin:20px auto; padding:0 16px; }
 h1 { font-size:1.4rem; margin:0 0 14px; }
 .kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:16px; }
 .kpi { background:#fff; border:1px solid var(--border); border-radius:12px; padding:14px; }
 .kpi b { display:block; font-size:1.6rem; }
 .kpi span { font-size:.72rem; text-transform:uppercase; letter-spacing:.6px; color:var(--muted); font-weight:700; }
 .kpi.alerte b { color:var(--red); }
 .card { background:#fff; border:1px solid var(--border); border-radius:14px; padding:16px; margin-bottom:16px; }
 .grille { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:10px; align-items:end; }
 label { font-size:.7rem; text-transform:uppercase; letter-spacing:.6px; color:var(--muted); font-weight:700; display:block; margin-bottom:4px; }
 input, select { width:100%; padding:9px 10px; border:1.5px solid var(--border); border-radius:10px; font:inherit; }
 button { padding:9px 14px; border:0; border-radius:10px; background:var(--navy); color:#fff; font-weight:700; cursor:pointer; }
 button:hover { background:var(--teal); }
 button.danger { background:#fff; color:var(--red); border:1px solid #fca5a5; }
 table { width:100%; border-collapse:collapse; font-size:.88rem; }
 th, td { padding:10px; border-bottom:1px solid var(--border); text-align:left; vertical-align:middle; }
 th { font-size:.7rem; text-transform:uppercase; letter-spacing:.6px; color:var(--muted); }
 .badge { padding:3px 9px; border-radius:20px; font-size:.75rem; font-weight:700; }
 .fonctionnel { background:var(--mint); color:#065f46; } .maintenance { background:#fef3c7; color:#92400e; } .en_panne { background:#fdecea; color:var(--red); }
 .retard { color:var(--red); font-weight:700; }
 .msg { padding:10px 14px; border-radius:10px; margin-bottom:14px; font-weight:600; }
 .ok { background:var(--mint); color:#065f46; } .err { background:#fdecea; color:var(--red); }
 form.inline { display:inline-flex; gap:6px; margin:0; }
 form.inline select { width:auto; padding:5px 8px; }
 form.inline button { padding:5px 10px; }
</style>
<script src="js/theme.js"></script>

<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<?php $pageActive = 'equipements'; require 'php/menu.php'; ?>
<main>
  <h1>Suivi des équipements médicaux</h1>
  <?php if ($message): ?><div class="msg ok"><?= h($message) ?></div><?php endif; ?>
  <?php if ($erreur): ?><div class="msg err"><?= h($erreur) ?></div><?php endif; ?>

  <div class="kpis">
    <div class="kpi"><b><?= count($liste) ?></b><span>Équipements suivis</span></div>
    <div class="kpi <?= $nbPanne ? 'alerte' : '' ?>"><b><?= $nbPanne ?></b><span>En panne</span></div>
    <div class="kpi"><b><?= $nbMaint ?></b><span>En maintenance</span></div>
    <div class="kpi <?= $nbRetard ? 'alerte' : '' ?>"><b><?= $nbRetard ?></b><span>Maintenance en retard</span></div>
  </div>

  <div class="card">
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
      <input type="hidden" name="action" value="ajouter">
      <div class="grille">
        <div><label for="structure_id">Structure</label>
          <select name="structure_id" id="structure_id" required>
            <option value="">Choisir…</option>
            <?php foreach ($structures as $s): ?>
              <option value="<?= h($s['id']) ?>"><?= h($s['nom']) ?> (<?= h($s['quartier']) ?>)</option>
            <?php endforeach; ?>
          </select></div>
        <div><label for="nom">Équipement</label><input type="text" name="nom" id="nom" maxlength="120" required placeholder="Ex : Échographe"></div>
        <div><label for="etat">État</label>
          <select name="etat" id="etat"><?php foreach ($ETATS as $k => $v): ?><option value="<?= h($k) ?>"><?= h($v) ?></option><?php endforeach; ?></select></div>
        <div><label for="dm">Dernière maintenance</label><input type="date" name="derniere_maintenance" id="dm"></div>
        <div><label for="pm">Prochaine maintenance</label><input type="date" name="prochaine_maintenance" id="pm"></div>
        <div><button type="submit">Ajouter</button></div>
      </div>
    </form>
  </div>

  <div class="card">
    <form method="get" style="margin-bottom:12px;">
      <div class="grille">
        <div><label for="f">Filtrer par structure</label>
          <select name="structure" id="f" onchange="this.form.submit()">
            <option value="">Toutes</option>
            <?php foreach ($structures as $s): ?>
              <option value="<?= h($s['id']) ?>" <?= ($filtre == $s['id']) ? 'selected' : '' ?>><?= h($s['nom']) ?></option>
            <?php endforeach; ?>
          </select></div>
      </div>
    </form>
    <table>
      <tr><th>Structure</th><th>Équipement</th><th>État</th><th>Dernière maintenance</th><th>Prochaine maintenance</th><th>Actions</th></tr>
      <?php if (!$liste): ?><tr><td colspan="6">Aucun équipement enregistré.</td></tr><?php endif; ?>
      <?php foreach ($liste as $r): ?>
      <tr>
        <td><?= h($r['structure']) ?><br><small style="color:var(--muted)"><?= h($r['quartier']) ?></small></td>
        <td><b><?= h($r['nom']) ?></b></td>
        <td><span class="badge <?= h($r['etat']) ?>"><?= h($ETATS[$r['etat']] ?? $r['etat']) ?></span></td>
        <td><?= h($r['derniere_maintenance'] ?: '-') ?></td>
        <td class="<?= $r['en_retard'] ? 'retard' : '' ?>"><?= h($r['prochaine_maintenance'] ?: '-') ?><?= $r['en_retard'] ? ' (en retard)' : '' ?></td>
        <td>
          <form class="inline" method="post">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="action" value="etat">
            <input type="hidden" name="id" value="<?= h($r['id']) ?>">
            <select name="etat"><?php foreach ($ETATS as $k => $v): ?><option value="<?= h($k) ?>" <?= $r['etat'] === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
            <button type="submit">OK</button>
          </form>
          <form class="inline" method="post" onsubmit="return confirm('Supprimer cet équipement ?');">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="action" value="supprimer">
            <input type="hidden" name="id" value="<?= h($r['id']) ?>">
            <button type="submit" class="danger">Supprimer</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</main>
</div>
</body>
</html>