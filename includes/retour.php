<?php
// Bouton « Retour » flottant, à inclure juste après <body>
// Avant l'include, on peut définir $retourVers (sinon : choisi selon le rôle).
if (!isset($retourVers)) {
    if (function_exists('estAdmin') && estAdmin())              { $retourVers = 'admin.php'; }
    elseif (function_exists('estConnecte') && estConnecte())    { $retourVers = 'gestionnaire.php'; }
    else                                                        { $retourVers = 'index.html'; }
}
?>
<a href="<?= htmlspecialchars($retourVers, ENT_QUOTES) ?>" class="btn-retour-flottant"><i class="fa-solid fa-arrow-left"></i> Retour</a>
<style>
.btn-retour-flottant{position:fixed;top:14px;right:18px;z-index:2000;display:inline-flex;align-items:center;gap:8px;
  background:#fff;color:#0f172a;border:1px solid #cbd5e1;border-radius:10px;padding:9px 16px;text-decoration:none;
  font:600 .9rem 'Inter',system-ui,sans-serif;box-shadow:0 4px 14px rgba(15,23,42,.15)}
.btn-retour-flottant:hover{background:#f1f5f9;color:#059669;border-color:#059669}
</style>