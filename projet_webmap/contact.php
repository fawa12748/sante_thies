<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contact - Santé Thiès</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --navy: #061d28; --teal: #059669; --mint: #d1fae5; --bg: #f1f5f9;
            --white: #ffffff; --border: #cbd5e1; --ink: #0f172a; --muted: #475569;
            --titre: 'Outfit', sans-serif; --corps: 'Inter', sans-serif;
            --shadow-md: 0 12px 32px -8px rgba(15,23,42,.14);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: var(--corps); background: var(--bg); color: var(--ink); }
        
        .header { background: var(--navy); color: white; padding: 15px 0; box-shadow: var(--shadow-md); }
        .nav { max-width: 1200px; margin: auto; display: flex; justify-content: space-between; align-items: center; padding: 0 20px; }
        .logo { display: flex; align-items: center; gap: 12px; font-weight: 800; font-size: 1.2rem; color: white; text-decoration: none; font-family: var(--titre); }
        .logo-icon { width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; background: white; padding: 3px; box-shadow: 0 4px 10px rgba(0,0,0,0.2); }
        .logo-icon img { width: 100%; height: 100%; object-fit: contain; border-radius: 10px; }
        .logo small { display: block; color: #94a3b8; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .nav-links a { color: #cbd5e1; text-decoration: none; font-weight: 600; font-size: 0.9rem; margin-left: 20px; transition: 0.2s; }
        .nav-links a:hover { color: white; }

        .container { max-width: 1000px; margin: 50px auto; padding: 0 20px; }
        .contact-wrapper { display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; background: var(--white); border-radius: 24px; overflow: hidden; box-shadow: var(--shadow-md); }
        
        .contact-info { background: var(--navy); color: white; padding: 40px; }
        .contact-info h2 { font-family: var(--titre); font-size: 1.8rem; margin-bottom: 20px; }
        .contact-info p { color: #94a3b8; line-height: 1.6; margin-bottom: 30px; }
        .info-item { display: flex; align-items: flex-start; gap: 15px; margin-bottom: 25px; }
        .info-item i { font-size: 1.2rem; color: var(--teal); margin-top: 4px; }
        .info-item div strong { display: block; font-size: 1rem; margin-bottom: 2px; }
        .info-item div span { color: #cbd5e1; font-size: 0.9rem; }

        .contact-form { padding: 40px; }
        .contact-form h2 { font-family: var(--titre); font-size: 1.5rem; margin-bottom: 25px; color: var(--ink); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; font-size: 0.9rem; margin-bottom: 8px; color: var(--muted); }
        .form-group input, .form-group textarea {
            width: 100%; padding: 14px; border: 1px solid var(--border); border-radius: 10px;
            font-family: var(--corps); font-size: 0.95rem; outline: none; transition: 0.2s;
        }
        .form-group input:focus, .form-group textarea:focus { border-color: var(--teal); box-shadow: 0 0 0 3px rgba(5,150,105,0.1); }
        .form-group textarea { resize: vertical; min-height: 120px; }
        .btn-submit {
            background: var(--teal); color: white; border: none; padding: 14px 24px;
            border-radius: 10px; font-weight: 700; font-family: var(--corps); font-size: 1rem;
            cursor: pointer; width: 100%; transition: 0.2s; display: flex; justify-content: center; align-items: center; gap: 8px;
        }
        .btn-submit:hover { background: #047857; transform: translateY(-2px); }
        
        .message-alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; display: none; font-weight: 600; text-align: center; }
        .message-alert.succes { display: block; background: var(--mint); color: #065f46; border: 1px solid #a7f3d0; }
        .message-alert.erreur { display: block; background: #fdecea; color: #c0392b; border: 1px solid #f5c6cb; }

        @media (max-width: 768px) {
            .contact-wrapper { grid-template-columns: 1fr; }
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
<?php $retourVers = 'index.html'; require __DIR__ . '/includes/retour.php'; ?>

<header class="header">
    <div class="nav">
        <a href="accueil.html" class="logo">
            <span class="logo-icon"><img src="images/logo.png" alt="Logo"></span>
            <span>SANTÉ THIÈS<small>Nous contacter</small></span>
        </a>
        <div class="nav-links">
            <a href="accueil.html">Accueil</a>
            <a href="index.html">Carte</a>
        </div>
    </div>
</header>

<div class="container">
    <div class="contact-wrapper">
        <div class="contact-info">
            <h2>Contactez-nous</h2>
            <p>Une question sur le Géoportail Sanitaire, une suggestion, ou vous souhaitez signaler un problème majeur ? Écrivez-nous.</p>
            
            <div class="info-item">
                <i class="fa-solid fa-location-dot"></i>
                <div><strong>Adresse</strong><span>Ville de Thiès, Sénégal</span></div>
            </div>
            <div class="info-item">
                <i class="fa-solid fa-phone"></i>
                <div><strong>Téléphone</strong><span>+221 33 000 00 00</span></div>
            </div>
            <div class="info-item">
                <i class="fa-solid fa-envelope"></i>
                <div><strong>E-mail</strong><span>contact@santethies.sn</span></div>
            </div>
        </div>

        <div class="contact-form">
            <h2>Envoyez un message</h2>
            <div id="alertBox" class="message-alert"></div>
            
            <form id="contactForm">
                <div class="form-group">
                    <label for="nom">Nom complet</label>
                    <input type="text" id="nom" required placeholder="Votre nom">
                </div>
                <div class="form-group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" required placeholder="vous@exemple.com">
                </div>
                <div class="form-group">
                    <label for="sujet">Sujet</label>
                    <input type="text" id="sujet" required placeholder="L'objet de votre message">
                </div>
                <div class="form-group">
                    <label for="message">Message</label>
                    <textarea id="message" required placeholder="Écrivez votre message ici..."></textarea>
                </div>
                <button type="submit" class="btn-submit" id="btnEnvoyer">
                    <i class="fa-solid fa-paper-plane"></i> Envoyer le message
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('contactForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const btn = document.getElementById('btnEnvoyer');
    const alertBox = document.getElementById('alertBox');
    
    // Réinitialiser l'alerte
    alertBox.className = 'message-alert';
    alertBox.style.display = 'none';
    
    // Changer l'état du bouton
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Envoi en cours...';

    // Récupérer les données
    const data = {
        nom: document.getElementById('nom').value,
        email: document.getElementById('email').value,
        sujet: document.getElementById('sujet').value,
        message: document.getElementById('message').value
    };

    // Envoyer au serveur
    fetch('php/api_contact.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Erreur réseau : ' + response.status);
        }
        return response.json();
    })
    .then(result => {
        if (result.succes) {
            alertBox.className = 'message-alert succes';
            alertBox.innerHTML = '<i class="fa-solid fa-circle-check"></i> ' + result.succes;
            document.getElementById('contactForm').reset();
        } else {
            alertBox.className = 'message-alert erreur';
            alertBox.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> ' + (result.erreur || 'Erreur inconnue');
        }
    })
    .catch(err => {
        alertBox.className = 'message-alert erreur';
        alertBox.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> Impossible de contacter le serveur. Vérifiez que le fichier api_contact.php existe.';
        console.error(err);
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Envoyer le message';
    });
});
</script>
<script src="js/chatbot.js?v=3" defer></script>
</body>
</html>