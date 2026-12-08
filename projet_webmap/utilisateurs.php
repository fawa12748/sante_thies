<?php
// Gestion des utilisateurs : comptes administrateur + compte gestionnaire unique
require 'php/config.php';
require 'php/auth.php';

if (!estAdmin()) { header('Location: login.php'); exit; }

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$flash = $_SESSION['flash_u'] ?? null; unset($_SESSION['flash_u']);
function retour($type, $msg) { $_SESSION['flash_u'] = [$type, $msg]; header('Location: utilisateurs.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    $op = $_POST['op'] ?? '';
    try {
        if ($op === 'creer') {
            $login = trim((string)($_POST['login'] ?? ''));
            $mdp   = (string)($_POST['mdp'] ?? '');
            $mdp2  = (string)($_POST['mdp2'] ?? '');
            if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $login)) { retour('err', "Identifiant invalide (3 à 50 caractères : lettres, chiffres, . _ -)."); }
            if (strlen($mdp) < 8)  { retour('err', "Le mot de passe doit contenir au moins 8 caractères."); }
            if ($mdp !== $mdp2)    { retour('err', "Les deux mots de passe ne correspondent pas."); }
            $ex = $pdo->prepare("SELECT 1 FROM utilisateurs WHERE role = 'user'"); $ex->execute();
            if ($ex->fetchColumn()) { retour('err', "Un gestionnaire existe déjà : il ne peut y en avoir qu'un seul."); }
            $dup = $pdo->prepare("SELECT 1 FROM utilisateurs WHERE login = :l"); $dup->execute([':l' => $login]);
            if ($dup->fetchColumn()) { retour('err', "Cet identifiant est déjà utilisé."); }
            $st = $pdo->prepare("INSERT INTO utilisateurs (login, mot_de_passe, role) VALUES (:l, :m, 'user')");
            $st->execute([':l' => $login, ':m' => password_hash($mdp, PASSWORD_DEFAULT)]);
            logAction($pdo, 'Gestionnaire créé', $login);
            retour('ok', "Le compte gestionnaire « $login » a été créé.");
        }
        elseif ($op === 'mdp') {
            $mdp = (string)($_POST['mdp'] ?? ''); $mdp2 = (string)($_POST['mdp2'] ?? '');
            if (strlen($mdp) < 8) { retour('err', "Le mot de passe doit contenir au moins 8 caractères."); }
            if ($mdp !== $mdp2)   { retour('err', "Les deux mots de passe ne correspondent pas."); }
            $st = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = :m WHERE role = 'user'");
            $st->execute([':m' => password_hash($mdp, PASSWORD_DEFAULT)]);
            logAction($pdo, 'Mot de passe gestionnaire modifié', 'Réinitialisation par l\'administrateur');
            retour('ok', "Le mot de passe du gestionnaire a été modifié.");
        }
        elseif ($op === 'supprimer') {
            $st = $pdo->prepare("DELETE FROM utilisateurs WHERE role = 'user'");
            $st->execute();
            logAction($pdo, 'Gestionnaire supprimé', 'Compte gestionnaire supprimé');
            retour('ok', "Le compte gestionnaire a été supprimé.");
        }
        else { retour('err', "Action inconnue."); }
    } catch (PDOException $e) {
        error_log('utilisateurs : ' . $e->getMessage());
        retour('err', $e->getCode() === '23505' ? "Un gestionnaire existe déjà." : "Erreur lors de l'enregistrement.");
    }
}

$csrf  = csrfToken();
$liste = $pdo->query("SELECT id, login, role FROM utilisateurs ORDER BY (role = 'admin') DESC, login")->fetchAll();
$gest  = null;
foreach ($liste as $u) { if ($u['role'] === 'user') { $gest = $u; } }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Gestion des utilisateurs · Santé Thiès</title>
<link rel="icon" type="image/png" href="images/logo.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
<style>
 body{margin:0;background:#f1f5f9;color:#0f172a;font-family:'Inter',system-ui,sans-serif}
 main{max-width:900px;margin:0 auto;padding:26px 22px 60px}
 h1{font-family:'Outfit',sans-serif;margin:0 0 4px;font-size:1.6rem}
 .sous{color:#64748b;margin:0 0 22px}
 .card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px;margin-bottom:18px}
 .card h2{margin:0 0 4px;font-size:1.1rem;font-family:'Outfit',sans-serif}
 .card p.d{color:#64748b;margin:0 0 14px;font-size:.88rem}
 table{width:100%;border-collapse:collapse;font-size:.92rem}
 th{text-align:left;color:#64748b;font-size:.75rem;text-transform:uppercase;padding:10px 12px;border-bottom:2px solid #e2e8f0}
 td{padding:11px 12px;border-bottom:1px solid #e2e8f0}
 .badge{display:inline-block;border-radius:999px;padding:3px 11px;font-size:.76rem;font-weight:700}
 .b-admin{background:#dbeafe;color:#1e40af}.b-user{background:#dcfce7;color:#166534}
 label{display:block;font-size:.8rem;font-weight:700;margin:12px 0 6px;color:#334155}
 input{width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font:inherit;box-sizing:border-box}
 .g3{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px}
 .btn{display:inline-flex;align-items:center;gap:8px;border:0;border-radius:10px;padding:10px 18px;font:700 .9rem 'Inter',sans-serif;cursor:pointer;margin-top:16px}
 .btn-p{background:#059669;color:#fff}.btn-d{background:#fff;color:#b91c1c;border:1px solid #fecaca}
 .flash{padding:12px 16px;border-radius:10px;margin-bottom:18px;font-weight:600}
 .ok{background:#dcfce7;color:#166534}.err{background:#fee2e2;color:#991b1b}
 .ligne{display:flex;gap:10px;flex-wrap:wrap}
</style>
<script src="js/theme.js"></script>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<?php $pageActive = 'utilisateurs'; require 'php/menu.php'; ?>
<main>
  <h1>Gestion des utilisateurs</h1>
  <p class="sous">Comptes administrateur et compte gestionnaire. L'application n'admet qu'un seul gestionnaire.</p>

  <?php if ($flash): ?><div class="flash <?= h($flash[0]) ?>"><?= h($flash[1]) ?></div><?php endif; ?>

  <div class="card">
    <h2>Comptes</h2><p class="d"><?= count($liste) ?> compte(s)</p>
    <table><thead><tr><th>Identifiant</th><th>Rôle</th></tr></thead><tbody>
    <?php foreach ($liste as $u): ?>
      <tr><td><b><?= h($u['login']) ?></b></td>
          <td><?= $u['role'] === 'admin' ? '<span class="badge b-admin">Administrateur</span>' : '<span class="badge b-user">Gestionnaire</span>' ?></td></tr>
    <?php endforeach; ?></tbody></table>
  </div>

  <?php if (!$gest): ?>
  <div class="card">
    <h2>Créer le gestionnaire</h2><p class="d">Aucun gestionnaire n'existe pour le moment.</p>
    <form method="post" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="op" value="creer">
      <div class="g3">
        <div><label for="login">Identifiant</label><input id="login" name="login" required maxlength="50" autocomplete="off"></div>
        <div><label for="mdp">Mot de passe (8 caractères min.)</label><input id="mdp" name="mdp" type="password" required minlength="8" autocomplete="new-password"></div>
        <div><label for="mdp2">Confirmer le mot de passe</label><input id="mdp2" name="mdp2" type="password" required minlength="8" autocomplete="new-password"></div>
      </div>
      <button class="btn btn-p" type="submit">Créer le gestionnaire</button>
    </form>
  </div>
  <?php else: ?>
  <div class="card">
    <h2>Gestionnaire : <?= h($gest['login']) ?></h2><p class="d">Changer son mot de passe ou supprimer son compte.</p>
    <form method="post" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="op" value="mdp">
      <div class="g3">
        <div><label for="mdp">Nouveau mot de passe</label><input id="mdp" name="mdp" type="password" required minlength="8" autocomplete="new-password"></div>
        <div><label for="mdp2">Confirmer</label><input id="mdp2" name="mdp2" type="password" required minlength="8" autocomplete="new-password"></div>
      </div>
      <div class="ligne"><button class="btn btn-p" type="submit">Modifier le mot de passe</button></div>
    </form>
    <form method="post" onsubmit="return confirm('Supprimer le compte gestionnaire ?');">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="op" value="supprimer">
      <button class="btn btn-d" type="submit">Supprimer le compte gestionnaire</button>
    </form>
  </div>
  <?php endif; ?>
</main>
</div>
</body>
</html>