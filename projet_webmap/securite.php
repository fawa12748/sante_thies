<?php
require 'php/config.php';
require 'php/auth.php';

if (!estAdmin()) {
    header('Location: login.php');
    exit;
}

$erreur = '';
$succes = '';

// Traitement du changement de mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_password') {
    verifierCsrf();
    $ancien_mdp = $_POST['ancien_mdp'] ?? '';
    $nouveau_mdp = $_POST['nouveau_mdp'] ?? '';
    $confirm_mdp = $_POST['confirm_mdp'] ?? '';

    if ($ancien_mdp === '' || $nouveau_mdp === '' || $confirm_mdp === '') {
        $erreur = "Tous les champs sont obligatoires.";
    } elseif ($nouveau_mdp !== $confirm_mdp) {
        $erreur = "Les deux nouveaux mots de passe ne correspondent pas.";
    } elseif (strlen($nouveau_mdp) < 6) {
        $erreur = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
    } else {
        // Vérification de l'ancien mot de passe
        $st = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE login = :login");
        $st->execute([':login' => $_SESSION['utilisateur']]);
        $user = $st->fetch();

        if ($user && password_verify($ancien_mdp, $user['mot_de_passe'])) {
            // Hachage du nouveau mot de passe
            $hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
            
            $update = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = :hash WHERE login = :login");
            $update->execute([':hash' => $hash, ':login' => $_SESSION['utilisateur']]);
            
            logAction($pdo, 'Sécurité', "Mot de passe modifié par l'utilisateur");
            $succes = "Votre mot de passe a été modifié avec succès.";
        } else {
            $erreur = "L'ancien mot de passe est incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sécurité - Santé Thiès</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --navy: #061d28; --teal: #059669; --mint: #d1fae5; --bg: #f1f5f9;
            --white: #ffffff; --border: #cbd5e1; --ink: #0f172a; --muted: #475569;
            --red: #c0392b; --shadow-md: 0 12px 32px -8px rgba(15,23,42,.14);
            --titre: 'Outfit', sans-serif; --corps: 'Inter', sans-serif;
        }
        * { box-sizing: border-box; }
        body { font-family: var(--corps); background: var(--bg); color: var(--ink); margin: 0; padding: 0; }
        
        .header { background: var(--navy); color: white; padding: 15px 0; box-shadow: var(--shadow-md); }
        .nav { max-width: 1200px; margin: auto; display: flex; justify-content: space-between; align-items: center; padding: 0 20px; }
        .logo { display: flex; align-items: center; gap: 12px; font-weight: 800; font-size: 1.2rem; color: white; text-decoration: none; font-family: var(--titre); }
        .logo-icon { width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; background: linear-gradient(135deg, var(--teal), #0d9488); color: white; font-size: 24px; }
        
        .user-menu-container { position: relative; display: inline-block; }
        .user-menu-btn { background: transparent; border: none; color: #cbd5e1; font-size: 0.95rem; font-weight: 600; font-family: var(--corps); cursor: pointer; display: flex; align-items: center; gap: 8px; padding: 8px 12px; border-radius: 10px; transition: all 0.2s; }
        .user-menu-btn:hover { color: white; background: rgba(255,255,255,0.1); }
        .user-dropdown { display: none; position: absolute; right: 0; top: calc(100% + 10px); background: var(--white); min-width: 220px; border-radius: 16px; box-shadow: 0 10px 30px rgba(15,23,42,0.15); border: 1px solid var(--border); padding: 8px; z-index: 1000; }
        .user-dropdown.show { display: block; }
        .dropdown-item { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: var(--ink); text-decoration: none; font-size: 0.9rem; font-weight: 500; border-radius: 10px; }
        .dropdown-item:hover { background: var(--bg); color: var(--teal); }
        .dropdown-divider { height: 1px; background: var(--border); margin: 6px 0; }
        .item-deconnexion { color: var(--red); }
        .item-deconnexion:hover { background: #fdecea; color: var(--red); }

        .container { max-width: 600px; margin: 40px auto; background: var(--white); padding: 40px; border-radius: 24px; box-shadow: var(--shadow-md); }
        h1 { color: var(--ink); font-family: var(--titre); margin: 0 0 10px; font-size: 1.8rem; }
        p.desc { color: var(--muted); margin: 0 0 30px; font-size: 0.95rem; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: 600; font-size: 0.9rem; color: var(--ink); margin-bottom: 8px; }
        input { width: 100%; padding: 12px 15px; border: 1px solid var(--border); border-radius: 10px; font-family: var(--corps); font-size: 0.95rem; }
        input:focus { border-color: var(--teal); box-shadow: 0 0 0 3px rgba(5,150,105,0.15); outline: none; }
        
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-family: var(--corps); font-size: 1rem; cursor: pointer; border: none; width: 100%; transition: 0.2s; }
        .btn-save { background: var(--navy); color: white; }
        .btn-save:hover { background: var(--teal); }
        
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; }
        .alert-success { background: var(--mint); color: #065f46; border-left: 4px solid var(--teal); }
        .alert-error { background: #fdecea; color: var(--red); border-left: 4px solid var(--red); }
    </style>
    <script src="js/theme.js"></script>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<?php $retourVers = 'admin.php'; require __DIR__ . '/includes/retour.php'; ?>
<header class="header">
    <div class="nav">
        <a href="admin.php" class="logo">
            <span class="logo-icon"><i class="fa-solid fa-plus"></i></span>
            <span>SANTÉ THIÈS<small>Administration</small></span>
        </a>
        <div class="user-menu-container">
            <button class="user-menu-btn" onclick="toggleUserMenu()">
                <i class="fa-regular fa-circle-user"></i> Mon compte <i class="fa-solid fa-chevron-down" style="font-size: 0.7rem;"></i>
            </button>
            <div class="user-dropdown" id="userDropdown">
                <a href="profil.php" class="dropdown-item"><i class="fa-regular fa-user"></i> Mon profil</a>
                <a href="parametres.php" class="dropdown-item"><i class="fa-solid fa-gear"></i> Paramètres</a>
                <a href="securite.php" class="dropdown-item"><i class="fa-solid fa-shield-halved"></i> Sécurité</a>
                <div class="dropdown-divider"></div>
                <a href="logout.php" class="dropdown-item item-deconnexion"><i class="fa-solid fa-arrow-right-from-bracket"></i> Déconnexion</a>
            </div>
        </div>
    </div>
</header>

<div class="container">
    <h1>Sécurité</h1>
    <p class="desc">Modifiez votre mot de passe pour sécuriser votre compte.</p>
    
    <?php if ($succes): ?>
        <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?= htmlspecialchars($succes) ?></div>
    <?php endif; ?>
    <?php if ($erreur): ?>
        <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <form method="POST" action="securite.php">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
        <input type="hidden" name="action" value="update_password">
        
        <div class="form-group">
            <label>Mot de passe actuel</label>
            <input type="password" name="ancien_mdp" required placeholder="••••••••">
        </div>
        <div class="form-group">
            <label>Nouveau mot de passe</label>
            <input type="password" name="nouveau_mdp" required placeholder="Minimum 6 caractères" minlength="6">
        </div>
        <div class="form-group">
            <label>Confirmer le nouveau mot de passe</label>
            <input type="password" name="confirm_mdp" required placeholder="••••••••" minlength="6">
        </div>
        
        <button type="submit" class="btn btn-save"><i class="fa-solid fa-lock"></i> Mettre à jour le mot de passe</button>
    </form>
</div>

<script>
function toggleUserMenu() {
    document.getElementById('userDropdown').classList.toggle('show');
}
window.addEventListener('click', function(e) {
    var container = document.querySelector('.user-menu-container');
    if (container && !container.contains(e.target)) {
        document.getElementById('userDropdown').classList.remove('show');
    }
});
</script>
</body>
</html>