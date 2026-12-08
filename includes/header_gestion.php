<?php
// En-tête commun aux pages gestionnaire (gestion.php, garde.php)
// Variables attendues : $pageActive ('gestion' | 'garde'), $sousTitre
$pageActive = $pageActive ?? '';
$sousTitre  = $sousTitre ?? 'Espace gestionnaire';
?>
<header class="header">
    <a href="<?= estAdmin() ? 'admin.php' : 'gestionnaire.php' ?>" class="logo">
        <img src="images/logo.png" alt="Logo Santé Thiès">
        <span>SANTÉ THIÈS<small><?= htmlspecialchars($sousTitre, ENT_QUOTES) ?></small></span>
    </a>
    <nav class="header-nav">
        <a href="<?= estAdmin() ? 'admin.php' : 'gestionnaire.php' ?>"><i class="fa-solid fa-arrow-left"></i> Retour</a>
        <a href="gestion.php" class="<?= $pageActive === 'gestion' ? 'actif' : '' ?>"><i class="fa-solid fa-list-check"></i> Structures</a>
        <a href="garde.php" class="<?= $pageActive === 'garde' ? 'actif' : '' ?>"><i class="fa-solid fa-moon"></i> Pharmacies de garde</a>
        <a href="index.html"><i class="fa-solid fa-map-location-dot"></i> Carte</a>
        <?php if (estAdmin()): ?><a href="admin.php"><i class="fa-solid fa-gauge"></i> Administration</a><?php endif; ?>
        <a href="logout.php" class="deconnexion"><i class="fa-solid fa-arrow-right-from-bracket"></i> Déconnexion</a>
    </nav>
</header>