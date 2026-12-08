<?php
// Créer, modifier, publier/masquer ou supprimer une actualité (réservé à l'administrateur)
require 'config.php';
require 'auth.php';
require __DIR__ . '/actualites_medias.php';

if (!estAdmin()) {
    http_response_code(403);
    die("Accès refusé.");
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin_actualites.php');
    exit;
}

function retour($message) {
    $_SESSION['message_succes'] = $message;
    header('Location: ../admin_actualites.php');
    exit;
}

// Envoi plus gros que post_max_size : PHP vide alors $_POST et $_FILES
if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    retour("Erreur : les fichiers envoyés dépassent la taille maximale du serveur (post_max_size = " . ini_get('post_max_size') . "). Rien n'a été enregistré.");
}

verifierCsrf();

$categories = ['vaccination', 'depistage', 'sensibilisation', 'information'];

function champ($cle, $max) {
    $v = $_POST[$cle] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

$action = $_POST['action'] ?? '';
$id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);

try {
    if ($action === 'creer' || $action === 'modifier') {
        $titre   = champ('titre', 200);
        $cat     = champ('categorie', 30);
        $contenu = champ('contenu', 3000);
        $lieu    = champ('lieu', 200);
        $dateTxt = champ('date_evenement', 10);
        $publie  = isset($_POST['publie']) ? 'true' : 'false';

        if ($titre === '' || $contenu === '' || !in_array($cat, $categories, true)) {
            retour("Erreur : le titre, la catégorie et le contenu sont obligatoires.");
        }

        $date = null;
        if ($dateTxt !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $dateTxt);
            if (!$d || $d->format('Y-m-d') !== $dateTxt) { retour("Erreur : date d'événement invalide."); }
            $date = $dateTxt;
        }

        $structure = filter_var($_POST['structure_id'] ?? '', FILTER_VALIDATE_INT);
        if ($structure && $structure > 0) {
            $ok = $pdo->prepare("SELECT 1 FROM structure_sanitaire WHERE id = :id");
            $ok->execute([':id' => $structure]);
            if (!$ok->fetchColumn()) { $structure = null; }
        } else {
            $structure = null;
        }

        $params = [
            ':titre' => $titre, ':cat' => $cat, ':contenu' => $contenu, ':lieu' => $lieu !== '' ? $lieu : null,
            ':structure' => $structure, ':date' => $date, ':publie' => $publie
        ];

        assurerTableMedias($pdo);
        $erreursMedias = [];

        if ($action === 'creer') {
            $st = $pdo->prepare("INSERT INTO actualites (titre, categorie, contenu, lieu, structure_id, date_evenement, publie)
                                 VALUES (:titre, :cat, :contenu, :lieu, :structure, :date, :publie) RETURNING id");
            $st->execute($params);
            $nouvelId = (int)$st->fetchColumn();
            $nb = enregistrerMedias($pdo, $nouvelId, $erreursMedias);
            logAction($pdo, 'Actualité créée', $titre . ($nb ? " ($nb fichier(s))" : ''));
            $msg = "L'actualité « $titre » a été créée.";
        } else {
            if (!$id || $id < 1) { retour("Erreur : actualité introuvable."); }
            $params[':id'] = $id;
            $pdo->prepare("UPDATE actualites SET titre = :titre, categorie = :cat, contenu = :contenu, lieu = :lieu,
                                  structure_id = :structure, date_evenement = :date, publie = :publie WHERE id = :id")->execute($params);

            $aRetirer = (isset($_POST['suppr_medias']) && is_array($_POST['suppr_medias'])) ? $_POST['suppr_medias'] : [];
            $retires = supprimerMedias($pdo, $id, $aRetirer);
            $nb = enregistrerMedias($pdo, $id, $erreursMedias);
            logAction($pdo, 'Actualité modifiée', "ID $id : $titre" . ($nb ? " (+$nb fichier(s))" : '') . ($retires ? " (-$retires fichier(s))" : ''));
            $msg = "L'actualité « $titre » a été modifiée.";
        }

        if ($nb > 0) { $msg .= " $nb fichier(s) ajouté(s)."; }
        if ($erreursMedias) { $msg .= " Attention : " . implode(' ', $erreursMedias); }
        retour($msg);
    }

    if (!$id || $id < 1) { retour("Erreur : actualité introuvable."); }

    if ($action === 'basculer') {
        $st = $pdo->prepare("UPDATE actualites SET publie = NOT publie WHERE id = :id RETURNING titre, publie");
        $st->execute([':id' => $id]);
        $r = $st->fetch();
        if (!$r) { retour("Erreur : actualité introuvable."); }
        $etat = ($r['publie'] === true || $r['publie'] === 't' || $r['publie'] === '1') ? 'publiée' : 'masquée';
        logAction($pdo, 'Actualité ' . $etat, "ID $id : " . $r['titre']);
        retour("L'actualité « " . $r['titre'] . " » est maintenant $etat.");
    }

    if ($action === 'supprimer') {
        $fichiers = [];
        try { $fichiers = fichiersActualite($pdo, $id); } catch (PDOException $e) { }
        $st = $pdo->prepare("DELETE FROM actualites WHERE id = :id RETURNING titre");
        $st->execute([':id' => $id]);
        $r = $st->fetch();
        if (!$r) { retour("Erreur : actualité introuvable."); }
        effacerFichiers($fichiers);
        logAction($pdo, 'Actualité supprimée', "ID $id : " . $r['titre']);
        retour("L'actualité « " . $r['titre'] . " » a été supprimée.");
    }

    retour("Action inconnue.");
} catch (PDOException $e) {
    error_log('actualite_action : ' . $e->getMessage());
    retour("Erreur : l'opération a échoué (la table « actualites » existe-t-elle ?).");
}