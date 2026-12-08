<?php
require 'php/config.php';
require 'php/auth.php';

if (!estConnecte()) {
    header('Location: login.php');
    exit;
}
$accueilGestion = estAdmin() ? 'admin.php' : 'gestionnaire.php';

// Prérequis : colonne avatar et dossier des photos
try { $pdo->exec("ALTER TABLE utilisateurs ADD COLUMN IF NOT EXISTS avatar VARCHAR(255)"); } catch (PDOException $e) {}
if (!is_dir(__DIR__ . '/uploads/avatars')) { @mkdir(__DIR__ . '/uploads/avatars', 0755, true); }

$erreur = '';
$succes = '';

// 1. Récupération des infos actuelles (on ajoute 'avatar')
$st = $pdo->prepare("SELECT login, role, avatar FROM utilisateurs WHERE login = :login");
$st->execute([':login' => $_SESSION['utilisateur']]);
$utilisateur = $st->fetch();

// 2. Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profil') {
    verifierCsrf();
    
    $nouveau_login = trim($_POST['login'] ?? '');
    $avatar_actuel = $utilisateur['avatar']; // On garde l'ancien par défaut

    if ($nouveau_login === '') {
        $erreur = "L'identifiant ne peut pas être vide.";
    } else {
        // --- GESTION DE LA PHOTO ---
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['avatar']['tmp_name'];
            $fileName = $_FILES['avatar']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            
            // On vérifie que c'est bien une image
            $extensionsAutorisees = ['jpg', 'jpeg', 'png'];
            if (!in_array($fileExtension, $extensionsAutorisees)) {
                $erreur = "Seuls les formats JPG et PNG sont autorisés.";
            } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) { // Max 2 Mo
                $erreur = "L'image est trop lourde (maximum 2 Mo).";
            } else {
                // On génère un nom unique pour éviter d'écraser d'autres images
                $nouveauNomFichier = uniqid() . '.' . $fileExtension;
                $destPath = __DIR__ . '/uploads/avatars/' . $nouveauNomFichier;
                
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    $avatar_actuel = $nouveauNomFichier; // On met à jour le nom du fichier
                } else {
                    $erreur = "Erreur lors de l'enregistrement de l'image sur le serveur.";
                }
            }
        }

        // --- MISE A JOUR DANS LA BASE ---
        if ($erreur === '') {
            // Si l'identifiant a changé, on vérifie qu'il n'est pas déjà pris
            if ($nouveau_login !== $utilisateur['login']) {
                $check = $pdo->prepare("SELECT id FROM utilisateurs WHERE login = :login");
                $check->execute([':login' => $nouveau_login]);
                if ($check->fetch()) {
                    $erreur = "Cet identifiant est déjà utilisé par un autre compte.";
                }
            }
            
            if ($erreur === '') {
                $update = $pdo->prepare("UPDATE utilisateurs SET login = :new, avatar = :avatar WHERE login = :old");
                $update->execute([
                    ':new' => $nouveau_login, 
                    ':avatar' => $avatar_actuel, 
                    ':old' => $utilisateur['login']
                ]);
                
                $_SESSION['utilisateur'] = $nouveau_login;
                $utilisateur['login'] = $nouveau_login;
                $utilisateur['avatar'] = $avatar_actuel; // Mise à jour visuelle locale
                
                logAction($pdo, 'Profil modifié', "Mise à jour du profil et/ou de la photo");
                $succes = "Votre profil a bien été mis à jour.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mon Profil - Santé Thiès</title>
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
        
        /* NOUVEAU : En-tête de page avec bouton Retour */
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        h1 { color: var(--ink); font-family: var(--titre); margin: 0; font-size: 1.8rem; }
        
        /* NOUVEAU : Style du bouton Retour */
        .btn-retour { 
            display: inline-flex; align-items: center; justify-content: center; gap: 8px; 
            padding: 10px 18px; border-radius: 10px; text-decoration: none; 
            font-weight: 600; font-size: 0.9rem; font-family: var(--corps); 
            background: transparent; color: var(--muted); border: 1.5px solid var(--border); 
            transition: all 0.25s;
        }
        .btn-retour:hover { background: #f8fafc; border-color: var(--ink); color: var(--ink); transform: translateX(-3px); }

        .avatar-box { display: flex; align-items: center; gap: 25px; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid var(--border); }
        
        .avatar { width: 90px; height: 90px; border-radius: 50%; background: var(--mint); color: var(--teal); display: flex; align-items: center; justify-content: center; font-size: 2.5rem; overflow: hidden; border: 3px solid white; box-shadow: 0 4px 10px rgba(0,0,0,0.1); flex-shrink: 0; }
        .avatar img { width: 100%; height: 100%; object-fit: cover; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: 600; font-size: 0.9rem; color: var(--ink); margin-bottom: 8px; }
        input[type="text"], input[type="file"] { width: 100%; padding: 12px 15px; border: 1px solid var(--border); border-radius: 10px; font-family: var(--corps); font-size: 0.95rem; background: var(--white); }
        input[type="text"]:focus { border-color: var(--teal); box-shadow: 0 0 0 3px rgba(5,150,105,0.15); outline: none; }
        input[readonly] { background: var(--bg); color: var(--muted); cursor: not-allowed; }
        input[type="file"] { padding: 9px; cursor: pointer; }
        
        .btn-save { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 14px 24px; border-radius: 10px; font-weight: 700; font-family: var(--corps); font-size: 1rem; cursor: pointer; border: none; width: 100%; transition: 0.2s; background: var(--teal); color: white; }
        .btn-save:hover { background: #047857; }
        
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; }
        .alert-success { background: var(--mint); color: #065f46; border-left: 4px solid var(--teal); }
        .alert-error { background: #fdecea; color: var(--red); border-left: 4px solid var(--red); }
    </style>
<meta name="theme-color" content="#061d28">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="images/icon-192.png">
<link rel="stylesheet" href="css/mobile.css">
<script src="js/mobile.js" defer></script>
</head>
<body>
<header class="header">
    <div class="nav">
        <a href="<?= $accueilGestion ?>" class="logo">
            <span class="logo-icon"><i class="fa-solid fa-plus"></i></span>
            <span>SANTÉ THIÈS<small>Administration</small></span>
        </a>
        <div class="user-menu-container">
            <button class="user-menu-btn" onclick="toggleUserMenu()">
                <i class="fa-regular fa-circle-user"></i> Mon compte <i class="fa-solid fa-chevron-down" style="font-size: 0.7rem;"></i>
            </button>
            <div class="user-dropdown" id="userDropdown">
                <a href="profil.php" class="dropdown-item"><i class="fa-regular fa-user"></i> Mon profil</a>
                <?php if (estAdmin()): ?><a href="parametres.php" class="dropdown-item"><i class="fa-solid fa-gear"></i> Paramètres</a>
                <a href="securite.php" class="dropdown-item"><i class="fa-solid fa-shield-halved"></i> Sécurité</a><?php endif; ?>
                <div class="dropdown-divider"></div>
                <a href="logout.php" class="dropdown-item item-deconnexion"><i class="fa-solid fa-arrow-right-from-bracket"></i> Déconnexion</a>
            </div>
        </div>
    </div>
<script src="js/theme.js"></script>
</header>

<div class="container">
    <!-- NOUVEAU : Ligne avec le titre et le bouton Retour -->
    <div class="page-header">
        <h1>Mon profil</h1>
        <a href="<?= $accueilGestion ?>" class="btn-retour"><i class="fa-solid fa-arrow-left"></i> Retour</a>
    </div>
    
    <?php if ($succes): ?>
        <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?= htmlspecialchars($succes) ?></div>
    <?php endif; ?>
    <?php if ($erreur): ?>
        <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <form method="POST" action="profil.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrfToken()) ?>">
        <input type="hidden" name="action" value="update_profil">
        
        <div class="avatar-box">
            <div class="avatar">
                <?php if (!empty($utilisateur['avatar'])): ?>
                    <img src="uploads/avatars/<?= htmlspecialchars($utilisateur['avatar']) ?>" alt="Avatar">
                <?php else: ?>
                    <i class="fa-solid fa-user"></i>
                <?php endif; ?>
            </div>
            <div>
                <h3 style="margin: 0 0 5px 0;"><?= htmlspecialchars($utilisateur['login']) ?></h3>
                <span style="background: var(--mint); color: #065f46; padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 700; text-transform: uppercase;">
                    <?= htmlspecialchars($utilisateur['role']) ?>
                </span>
            </div>
        </div>

        <div class="form-group">
            <label>Changer la photo de profil (JPG, PNG - Max 2Mo)</label>
            <input type="file" name="avatar" accept="image/png, image/jpeg, image/jpg">
        </div>
        
        <div class="form-group">
            <label>Identifiant</label>
            <input type="text" name="login" value="<?= htmlspecialchars($utilisateur['login']) ?>" required>
        </div>
        <div class="form-group">
            <label>Rôle (Non modifiable)</label>
            <input type="text" value="<?= htmlspecialchars($utilisateur['role']) ?>" readonly>
        </div>
        
        <button type="submit" class="btn-save"><i class="fa-solid fa-floppy-disk"></i> Enregistrer les modifications</button>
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