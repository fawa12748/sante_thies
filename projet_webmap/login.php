<?php
require 'php/config.php';
require 'php/auth.php';

// Si l'utilisateur est déjà connecté, on le redirige vers le tableau de bord
if (estConnecte()) {
    header('Location: ' . (estAdmin() ? 'admin.php' : 'gestionnaire.php'));
    exit;
}

$erreur = '';

// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $mdp = $_POST['password'] ?? '';

    // Anti force brute : 5 échecs => blocage de 60 secondes (par session)
    $bloque = ($_SESSION['login_bloque_jusqua'] ?? 0) > time();

    if ($bloque) {
        $erreur = "Trop de tentatives. Réessayez dans une minute.";
    } elseif ($login !== '' && $mdp !== '') {
        // Requête préparée (sécurité)
        $st = $pdo->prepare("SELECT id, login, mot_de_passe, role FROM utilisateurs WHERE login = :login");
        $st->execute([':login' => $login]);
        $utilisateur = $st->fetch();

        if ($utilisateur && password_verify($mdp, $utilisateur['mot_de_passe'])) {
            // Connexion réussie
            $_SESSION['utilisateur'] = $utilisateur['login'];
            $_SESSION['role'] = $utilisateur['role'];
            session_regenerate_id(true);
            header('Location: ' . ($utilisateur['role'] === 'admin' ? 'admin.php' : 'gestionnaire.php'));
            exit;
        } else {
            $_SESSION['login_echecs'] = ($_SESSION['login_echecs'] ?? 0) + 1;
            if ($_SESSION['login_echecs'] >= 5) {
                $_SESSION['login_bloque_jusqua'] = time() + 60;
                $_SESSION['login_echecs'] = 0;
            }
            usleep(400000);
            $erreur = "Identifiant ou mot de passe incorrect.";
        }
    } else {
        $erreur = "Veuillez remplir tous les champs.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Santé Thiès</title>
    
    <!-- Polices -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --navy: #061d28;
            --teal: #059669;
            --ink: #0f172a;
            --muted: #475569;
            --bg: #f1f5f9;
            --white: #ffffff;
            --border: #cbd5e1;
            --red: #c0392b;
            --shadow-lg: 0 24px 50px rgba(15,23,42,.18);
            --titre: 'Outfit', sans-serif;
            --corps: 'Inter', sans-serif;
        }

        * { box-sizing: border-box; }
        
        body {
            font-family: var(--corps);
            /* Fond dégradé subtil pour rappeler la carte */
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            display: flex; align-items: center; justify-content: center;
            min-height: 100vh; margin: 0; padding: 20px;
        }

        .login-card {
            background: var(--white);
            padding: 45px 40px;
            border-radius: 24px;
            box-shadow: var(--shadow-lg);
            max-width: 420px; width: 100%;
            border: 1px solid rgba(255,255,255,0.5);
            position: relative;
            overflow: hidden;
        }

        /* Liseré décoratif en haut */
        .login-card::before {
            content: "";
            position: absolute; top: 0; left: 0; width: 100%; height: 6px;
            background: linear-gradient(90deg, var(--teal), #0d9488);
        }

        /* Logo & Titre */
        .logo-container {
            text-align: center;
            margin-bottom: 25px;
        }
        .logo-icon {
            width: 60px; height: 60px;
            background: linear-gradient(135deg, #059669, #0f766e);
            color: white;
            border-radius: 16px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 15px;
            box-shadow: 0 8px 16px rgba(5,150,105,0.25);
        }
        h1 {
            font-family: var(--titre);
            color: var(--ink);
            margin: 0 0 8px;
            font-size: 1.6rem;
            letter-spacing: -0.5px;
        }
        .subtitle {
            color: var(--muted);
            font-size: 0.9rem;
            margin: 0;
        }

        /* Messages d'erreur */
        .alert-error {
            background: #fdecea;
            color: var(--red);
            padding: 12px;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            text-align: center;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }

        /* Champs de formulaire */
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--ink);
            margin-bottom: 8px;
        }
        
        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-wrapper i {
            position: absolute;
            left: 16px;
            color: var(--muted);
            font-size: 1rem;
            pointer-events: none;
            transition: color 0.2s;
        }
        .input-wrapper input {
            width: 100%;
            padding: 14px 16px 14px 45px;
            border: 1.5px solid var(--border);
            border-radius: 12px;
            font-family: var(--corps);
            font-size: 0.95rem;
            color: var(--ink);
            background: #f8fafc;
            transition: all 0.2s;
            outline: none;
        }
        .input-wrapper input:focus {
            border-color: var(--teal);
            background: var(--white);
            box-shadow: 0 0 0 4px rgba(5,150,105,0.12);
        }
        .input-wrapper input:focus + i,
        .input-wrapper input:focus ~ i {
            color: var(--teal);
        }

        /* Bouton */
        .btn-submit {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(90deg, #059669, #0d9488);
            color: white;
            font-family: var(--titre);
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s;
            box-shadow: 0 8px 20px rgba(5,150,105,0.25);
            margin-top: 10px;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(5,150,105,0.35);
        }

        /* Lien retour */
        .back-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 25px;
            color: var(--muted);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            transition: color 0.2s;
        }
        .back-link:hover {
            color: var(--teal);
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

    <div class="login-card">
        
        <div class="logo-container">
            <div class="logo-icon">
                <i class="fa-solid fa-map-location-dot"></i>
            </div>
            <h1>Connexion</h1>
            <p class="subtitle">Espace réservé aux administrateurs et gestionnaires</p>
        </div>

        <?php if ($erreur): ?>
            <div class="alert-error">
                <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($erreur) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label for="login">Identifiant ou Email</label>
                <div class="input-wrapper">
                    <input type="text" id="login" name="login" required placeholder="Ex: admin" autocomplete="username">
                    <i class="fa-regular fa-user"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" required placeholder="••••••••" autocomplete="current-password">
                    <i class="fa-solid fa-lock"></i>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                Se connecter
            </button>
        </form>

        <a href="index.html" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Retour à la carte
        </a>

    </div>

<script src="js/chatbot.js?v=3" defer></script>

</body>
</html>