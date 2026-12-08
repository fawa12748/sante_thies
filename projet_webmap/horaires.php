<?php
require 'php/config.php';
require 'php/auth.php';

if (!estAdmin()) { header('Location: login.php'); exit; }

$JOURS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];
$erreur  = '';
$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

function heureValide($v) { return is_string($v) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v); }

$sid = filter_var($_REQUEST['structure'] ?? '', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sid) {
    verifierCsrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'horaires') {
            $pdo->beginTransaction();
            $st = $pdo->prepare("INSERT INTO horaire (structure_id, jour, ouvert, ouverture, fermeture)
                                 VALUES (:s, :j, :ou, :o, :f)
                                 ON CONFLICT (structure_id, jour)
                                 DO UPDATE SET ouvert = EXCLUDED.ouvert, ouverture = EXCLUDED.ouverture, fermeture = EXCLUDED.fermeture");
            foreach ($JOURS as $j => $nom) {
                $ouvert = (($_POST['ouvert'][$j] ?? '1') === '1');
                $o = $_POST['ouverture'][$j] ?? '';
                $f = $_POST['fermeture'][$j] ?? '';
                if ($ouvert && (!heureValide($o) || !heureValide($f))) {
                    throw new InvalidArgumentException("$nom : indiquez une heure d'ouverture et de fermeture valides (HH:MM).");
                }
                $st->bindValue(':s', $sid, PDO::PARAM_INT);
                $st->bindValue(':j', $j, PDO::PARAM_INT);
                $st->bindValue(':ou', $ouvert, PDO::PARAM_BOOL);
                $st->bindValue(':o', heureValide($o) ? $o : null);
                $st->bindValue(':f', heureValide($f) ? $f : null);
                $st->execute();
            }
            $pdo->prepare("INSERT INTO horaire_communique (structure_id, maj) VALUES (:s, now())
                           ON CONFLICT (structure_id) DO UPDATE SET maj = now()")
                ->execute([':s' => $sid]);
            $pdo->commit();
            logAction($pdo, 'horaires_maj', "structure $sid");
            $_SESSION['flash'] = 'Horaires enregistrés.';
            header('Location: horaires.php?structure=' . $sid);
            exit;
        } elseif ($action === 'services') {
            $pdo->beginTransaction();
            $liste = $pdo->query("SELECT id FROM service")->fetchAll();
            $maj = $pdo->prepare("UPDATE structure_service SET disponible = :d WHERE structure_id = :s AND service_id = :v");
            $ins = $pdo->prepare("INSERT INTO structure_service (structure_id, service_id, disponible) VALUES (:s, :v, :d)");
            $del = $pdo->prepare("DELETE FROM structure_service WHERE structure_id = :s AND service_id = :v");
            foreach ($liste as $sv) {
                $v = (int)$sv['id'];
                $choix = $_POST['svc'][$v] ?? 'non';
                if ($choix === 'non') {
                    $del->execute([':s' => $sid, ':v' => $v]);
                } else {
                    $d = ($choix === 'oui');
                    $maj->bindValue(':s', $sid, PDO::PARAM_INT); $maj->bindValue(':v', $v, PDO::PARAM_INT); $maj->bindValue(':d', $d, PDO::PARAM_BOOL);
                    $maj->execute();
                    if ($maj->rowCount() === 0) {
                        $ins->bindValue(':s', $sid, PDO::PARAM_INT); $ins->bindValue(':v', $v, PDO::PARAM_INT); $ins->bindValue(':d', $d, PDO::PARAM_BOOL);
                        $ins->execute();
                    }
                }
            }
            $pdo->commit();
            logAction($pdo, 'services_maj', "structure $sid");
            $_SESSION['flash'] = 'Spécialités enregistrées.';
            header('Location: horaires.php?structure=' . $sid);
            exit;
        }
    } catch (InvalidArgumentException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        $erreur = $e->getMessage();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('horaires : ' . $e->getMessage());
        $erreur = "Erreur d'enregistrement.";
    }
}

$structures = []; $horaires = []; $services = []; $choix = [];
try {
    $structures = $pdo->query("SELECT id, nom, type, quartier FROM structure_sanitaire ORDER BY nom")->fetchAll();
    if ($sid) {
        $st = $pdo->prepare("SELECT jour, ouvert, to_char(ouverture, 'HH24:MI') AS o, to_char(fermeture, 'HH24:MI') AS f FROM horaire WHERE structure_id = :s");
        $st->execute([':s' => $sid]);
        foreach ($st->fetchAll() as $h) { $horaires[(int)$h['jour']] = $h; }

        $services = $pdo->query("SELECT id, nom FROM service ORDER BY nom")->fetchAll();
        $st = $pdo->prepare("SELECT service_id, disponible FROM structure_service WHERE structure_id = :s");
        $st->execute([':s' => $sid]);
        foreach ($st->fetchAll() as $r) {
            $d = ($r['disponible'] === true || $r['disponible'] === 't' || $r['disponible'] === 1 || $r['disponible'] === '1');
            $choix[(int)$r['service_id']] = $d ? 'oui' : 'indispo';
        }
    }
} catch (PDOException $e) {
    error_log('horaires liste : ' . $e->getMessage());
    $erreur = $erreur ?: "Tables introuvables : exécutez horaires.sql dans pgAdmin.";
}
$csrf = csrfToken();

require 'php/layout_admin.php';
debutAdmin('Horaires et spécialités', "Jours et heures d'ouverture, spécialités proposées par chaque structure", 'horaires');
?>
<style>
 .barre-struct { display:flex; align-items:end; gap:14px; flex-wrap:wrap; }
 .barre-struct .champ { flex:1 1 360px; max-width:520px; } .barre-struct select { margin:0; }
 .grille-hor { display:grid; grid-template-columns:130px 150px 1fr 1fr; gap:10px 14px; align-items:center; }
 .grille-hor .en-tete { font-size:.74rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:var(--muted); }
 .grille-hor select, .grille-hor input { margin:0; }
 .grille-hor .jour { font-weight:700; }
 .grille-svc { display:grid; grid-template-columns:repeat(auto-fill,minmax(250px,1fr)); gap:12px 18px; }
 .grille-svc label { display:flex; justify-content:space-between; align-items:center; gap:10px; margin:0; font-weight:600; color:var(--ink); }
 .grille-svc select { width:auto; margin:0; padding:7px 30px 7px 10px; font-size:.82rem; }
 @media (max-width:700px) { .grille-hor { grid-template-columns:1fr 1fr; } .grille-hor .en-tete { display:none; } .grille-hor .jour { grid-column:1 / -1; margin-top:8px; } }
</style>

<?php if ($message): ?><div class="alerte-ok"><i class="fa-solid fa-circle-check"></i> <?= h($message) ?></div><?php endif; ?>
<?php if ($erreur): ?><div class="alerte-err"><i class="fa-solid fa-circle-exclamation"></i> <?= h($erreur) ?></div><?php endif; ?>

<div class="carte">
  <form method="get" class="barre-struct">
    <div class="champ"><label for="structure">Structure</label>
      <select name="structure" id="structure" onchange="this.form.submit()">
        <option value="">Choisir une structure…</option>
        <?php foreach ($structures as $s): ?>
          <option value="<?= h($s['id']) ?>" <?= ($sid == $s['id']) ? 'selected' : '' ?>><?= h($s['nom']) ?> — <?= h($s['type']) ?> (<?= h($s['quartier']) ?>)</option>
        <?php endforeach; ?>
      </select></div>
  </form>
</div>

<?php if ($sid): ?>
<div class="carte">
  <h2>Horaires d'ouverture</h2>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="horaires">
    <input type="hidden" name="structure" value="<?= (int)$sid ?>">
    <div class="grille-hor">
      <span class="en-tete">Jour</span><span class="en-tete">Statut</span><span class="en-tete">Ouverture</span><span class="en-tete">Fermeture</span>
      <?php foreach ($JOURS as $j => $nomJ):
          $h = $horaires[$j] ?? null;
          $ouv = $h ? ($h['ouvert'] === true || $h['ouvert'] === 't' || $h['ouvert'] === 1 || $h['ouvert'] === '1') : ($j <= 5);
          $o = ($h && $h['o']) ? $h['o'] : '08:00';
          $f = ($h && $h['f']) ? $h['f'] : '17:00'; ?>
        <span class="jour"><?= h($nomJ) ?></span>
        <select name="ouvert[<?= $j ?>]" aria-label="Statut <?= h($nomJ) ?>">
          <option value="1" <?= $ouv ? 'selected' : '' ?>>Ouvert</option>
          <option value="0" <?= !$ouv ? 'selected' : '' ?>>Fermé</option>
        </select>
        <input type="time" name="ouverture[<?= $j ?>]" value="<?= h($o) ?>" aria-label="Ouverture <?= h($nomJ) ?>">
        <input type="time" name="fermeture[<?= $j ?>]" value="<?= h($f) ?>" aria-label="Fermeture <?= h($nomJ) ?>">
      <?php endforeach; ?>
    </div>
    <p class="aide" style="margin:14px 0 0">Pour une ouverture 24h/24, indiquez 00:00 et 23:59. L'heure de référence est celle de Dakar.</p>
    <button type="submit"><i class="fa-solid fa-floppy-disk"></i> Enregistrer les horaires</button>
  </form>
</div>

<div class="carte">
  <h2>Spécialités et services</h2>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <input type="hidden" name="action" value="services">
    <input type="hidden" name="structure" value="<?= (int)$sid ?>">
    <div class="grille-svc">
      <?php foreach ($services as $sv): $c = $choix[(int)$sv['id']] ?? 'non'; ?>
        <label><?= h($sv['nom']) ?>
          <select name="svc[<?= (int)$sv['id'] ?>]">
            <option value="non" <?= $c === 'non' ? 'selected' : '' ?>>Non proposé</option>
            <option value="oui" <?= $c === 'oui' ? 'selected' : '' ?>>Disponible</option>
            <option value="indispo" <?= $c === 'indispo' ? 'selected' : '' ?>>Indisponible</option>
          </select></label>
      <?php endforeach; ?>
    </div>
    <button type="submit"><i class="fa-solid fa-floppy-disk"></i> Enregistrer les spécialités</button>
  </form>
</div>
<?php else: ?>
<div class="carte" style="text-align:center;color:var(--muted);padding:40px">Choisissez une structure pour modifier ses horaires et ses spécialités.</div>
<?php endif; ?>
<?php finAdmin();