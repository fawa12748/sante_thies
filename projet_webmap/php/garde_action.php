<?php
// Actions sur le planning de garde : ajouter, terminer, supprimer (gestionnaire ou admin)
require 'config.php';
require 'auth.php';
require 'garde_schema.php';
date_default_timezone_set('Africa/Dakar');

if (!estGestionnaire()) {
    http_response_code(403);
    die("Accès refusé.");
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../garde.php');
    exit;
}
verifierCsrf();
assurerTablesGarde($pdo);

function champ($cle) {
    $v = $_POST[$cle] ?? '';
    return is_string($v) ? trim($v) : '';
}
function retour($message) {
    $_SESSION['message_succes'] = $message;
    header('Location: ../garde.php');
    exit;
}
// "2026-11-29T20:00" (heure de Dakar) -> objet date, ou null si invalide
function lireDate($valeur) {
    $d = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $valeur, new DateTimeZone('Africa/Dakar'));
    return $d ?: null;
}

$op = champ('op');

// Un gestionnaire n'agit que sur les pharmacies qui lui sont affectées
function pharmacieAutorisee($pdo, $structureId) {
    return true; // gestionnaire unique : toutes les pharmacies
}
function gardeAutorisee($pdo, $gardeId) {
    $q = $pdo->prepare("SELECT structure_id FROM garde_pharmacie WHERE id = :id");
    $q->execute([':id' => $gardeId]);
    $sid = $q->fetchColumn();
    return $sid !== false && pharmacieAutorisee($pdo, (int)$sid);
}

try {
    /* ---- Ajouter une garde ---- */
    if ($op === 'ajouter') {
        $id    = filter_var(champ('structure_id'), FILTER_VALIDATE_INT);
        $debut = lireDate(champ('debut'));
        $fin   = lireDate(champ('fin'));
        $tel   = champ('telephone');

        if (!$id || $id < 1)            { retour("Pharmacie invalide."); }
        if (!$debut || !$fin)           { retour("Dates invalides : début et fin sont obligatoires."); }
        if ($fin <= $debut)             { retour("La fin de la garde doit être après son début."); }
        if ($fin->getTimestamp() - $debut->getTimestamp() > 31 * 86400) {
            retour("Une garde ne peut pas dépasser 31 jours.");
        }
        if ($tel !== '' && !preg_match('/^[0-9+\s().-]{6,30}$/', $tel)) {
            retour("Numéro de téléphone invalide.");
        }

        $ph = $pdo->prepare("SELECT nom FROM structure_sanitaire WHERE id = :id AND type = 'Pharmacie'");
        $ph->execute([':id' => $id]);
        $nom = $ph->fetchColumn();
        if ($nom === false) { retour("Cette structure n'est pas une pharmacie."); }
        if (!pharmacieAutorisee($pdo, $id)) { retour("Cette pharmacie ne vous est pas affectée."); }

        // Pas de chevauchement pour une même pharmacie
        $ch = $pdo->prepare("SELECT 1 FROM garde_pharmacie
                             WHERE structure_id = :id
                               AND debut < CAST(:fin AS timestamptz) AND fin > CAST(:debut AS timestamptz)
                             LIMIT 1");
        $ch->execute([':id' => $id, ':debut' => $debut->format('c'), ':fin' => $fin->format('c')]);
        if ($ch->fetchColumn()) { retour("Cette pharmacie a déjà une garde qui chevauche cette période."); }

        $ins = $pdo->prepare("INSERT INTO garde_pharmacie (structure_id, debut, fin, telephone, cree_par)
                              VALUES (:id, CAST(:debut AS timestamptz), CAST(:fin AS timestamptz), :tel, :par)");
        $ins->execute([
            ':id' => $id, ':debut' => $debut->format('c'), ':fin' => $fin->format('c'),
            ':tel' => ($tel === '' ? null : $tel), ':par' => $_SESSION['utilisateur']
        ]);
        logAction($pdo, 'Garde ajoutée', "Pharmacie ID $id : " . $debut->format('d/m/Y H:i') . " → " . $fin->format('d/m/Y H:i'));
        retour("Garde enregistrée pour « " . $nom . " ».");
    }

    /* ---- Publier le calendrier : plusieurs pharmacies pour une même période ---- */
    elseif ($op === 'calendrier') {
        $ids   = $_POST['structure_ids'] ?? [];
        $debut = lireDate(champ('debut'));
        $fin   = lireDate(champ('fin'));
        if (!is_array($ids) || !$ids)   { retour("Cochez au moins une pharmacie."); }
        if (!$debut || !$fin)           { retour("Dates invalides : début et fin sont obligatoires."); }
        if ($fin <= $debut)             { retour("La fin de la garde doit être après son début."); }
        if ($fin->getTimestamp() - $debut->getTimestamp() > 31 * 86400) { retour("Une garde ne peut pas dépasser 31 jours."); }

        $ph  = $pdo->prepare("SELECT nom FROM structure_sanitaire WHERE id = :id AND type = 'Pharmacie'");
        $ch  = $pdo->prepare("SELECT 1 FROM garde_pharmacie WHERE structure_id = :id
                              AND debut < CAST(:fin AS timestamptz) AND fin > CAST(:debut AS timestamptz) LIMIT 1");
        $ins = $pdo->prepare("INSERT INTO garde_pharmacie (structure_id, debut, fin, telephone, cree_par)
                              VALUES (:id, CAST(:debut AS timestamptz), CAST(:fin AS timestamptz), NULL, :par)");
        $ok = 0; $ignorees = 0;
        $pdo->beginTransaction();
        foreach (array_unique($ids) as $brut) {
            $id = filter_var($brut, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) { $ignorees++; continue; }
            $ph->execute([':id' => $id]);
            if ($ph->fetchColumn() === false) { $ignorees++; continue; }
            $ch->execute([':id' => $id, ':debut' => $debut->format('c'), ':fin' => $fin->format('c')]);
            if ($ch->fetchColumn()) { $ignorees++; continue; }
            $ins->execute([':id' => $id, ':debut' => $debut->format('c'), ':fin' => $fin->format('c'), ':par' => $_SESSION['utilisateur']]);
            $ok++;
        }
        $pdo->commit();
        logAction($pdo, 'Calendrier de garde publié', "$ok pharmacie(s) : " . $debut->format('d/m/Y H:i') . " → " . $fin->format('d/m/Y H:i'));
        retour("Calendrier publié : $ok pharmacie(s) ajoutée(s)" . ($ignorees ? ", $ignorees ignorée(s) (déjà de garde sur cette période ou invalide)." : "."));
    }

    /* ---- Déclarer un empêchement : la pharmacie ne pourra pas ouvrir de H1 à H2 ---- */
    elseif ($op === 'empechement') {
        $id    = filter_var(champ('structure_id'), FILTER_VALIDATE_INT);
        $debut = lireDate(champ('debut'));
        $fin   = lireDate(champ('fin'));
        $motif = champ('motif');
        if (!$id || $id < 1)   { retour("Pharmacie invalide."); }
        if (!$debut || !$fin)  { retour("Dates invalides : début et fin sont obligatoires."); }
        if ($fin <= $debut)    { retour("La fin de l'empêchement doit être après son début."); }
        if ($fin->getTimestamp() - $debut->getTimestamp() > 31 * 86400) { retour("Un empêchement ne peut pas dépasser 31 jours."); }
        if ($motif === '' || mb_strlen($motif) > 200) { retour("Le motif est obligatoire (200 caractères maximum)."); }

        $ph = $pdo->prepare("SELECT nom FROM structure_sanitaire WHERE id = :id AND type = 'Pharmacie'");
        $ph->execute([':id' => $id]);
        $nom = $ph->fetchColumn();
        if ($nom === false) { retour("Cette structure n'est pas une pharmacie."); }

        // Pas deux empêchements (en attente ou confirmés) qui se chevauchent pour la même pharmacie
        $ch = $pdo->prepare("SELECT 1 FROM garde_empechement WHERE structure_id = :id AND statut IN ('en_attente','confirme')
                             AND debut < CAST(:fin AS timestamptz) AND fin > CAST(:debut AS timestamptz) LIMIT 1");
        $ch->execute([':id' => $id, ':debut' => $debut->format('c'), ':fin' => $fin->format('c')]);
        if ($ch->fetchColumn()) { retour("Un empêchement existe déjà pour cette pharmacie sur cette période."); }

        // L'administrateur publie directement ; le gestionnaire envoie une demande à valider
        $statut = estAdmin() ? 'confirme' : 'en_attente';
        $ins = $pdo->prepare("INSERT INTO garde_empechement (structure_id, debut, fin, motif, statut, declare_par, traite_par)
                              VALUES (:id, CAST(:debut AS timestamptz), CAST(:fin AS timestamptz), :motif, :st, :par, :trait)");
        $ins->execute([':id' => $id, ':debut' => $debut->format('c'), ':fin' => $fin->format('c'), ':motif' => $motif,
                       ':st' => $statut, ':par' => $_SESSION['utilisateur'], ':trait' => ($statut === 'confirme' ? $_SESSION['utilisateur'] : null)]);
        logAction($pdo, 'Empêchement déclaré', "Pharmacie ID $id : " . $debut->format('d/m/Y H:i') . " → " . $fin->format('d/m/Y H:i') . " ($statut)");
        retour($statut === 'confirme'
            ? "Empêchement publié : « $nom » est indiquée indisponible sur cette période."
            : "Empêchement envoyé à l'administrateur pour validation.");
    }

    /* ---- L'administrateur confirme ou refuse un empêchement en attente ---- */
    elseif ($op === 'emp_confirmer' || $op === 'emp_refuser') {
        if (!estAdmin()) { retour("Action réservée à l'administrateur."); }
        $eid = filter_var(champ('id'), FILTER_VALIDATE_INT);
        if (!$eid || $eid < 1) { retour("Empêchement invalide."); }
        $nouveau = ($op === 'emp_confirmer') ? 'confirme' : 'refuse';
        $up = $pdo->prepare("UPDATE garde_empechement SET statut = :st, traite_par = :par WHERE id = :id AND statut = 'en_attente'");
        $up->execute([':st' => $nouveau, ':par' => $_SESSION['utilisateur'], ':id' => $eid]);
        if ($up->rowCount() === 0) { retour("Cet empêchement a déjà été traité."); }
        logAction($pdo, $nouveau === 'confirme' ? 'Empêchement confirmé' : 'Empêchement refusé', "Empêchement ID $eid");
        retour($nouveau === 'confirme' ? "Empêchement confirmé : il est maintenant visible du public." : "Empêchement refusé.");
    }

    /* ---- Supprimer un empêchement (admin : tous ; gestionnaire : ses demandes en attente) ---- */
    elseif ($op === 'emp_supprimer') {
        $eid = filter_var(champ('id'), FILTER_VALIDATE_INT);
        if (!$eid || $eid < 1) { retour("Empêchement invalide."); }
        if (estAdmin()) {
            $del = $pdo->prepare("DELETE FROM garde_empechement WHERE id = :id");
            $del->execute([':id' => $eid]);
        } else {
            $del = $pdo->prepare("DELETE FROM garde_empechement WHERE id = :id AND statut = 'en_attente' AND declare_par = :par");
            $del->execute([':id' => $eid, ':par' => $_SESSION['utilisateur']]);
        }
        if ($del->rowCount() === 0) { retour("Suppression impossible : empêchement introuvable ou déjà traité."); }
        logAction($pdo, 'Empêchement supprimé', "Empêchement ID $eid");
        retour("Empêchement supprimé.");
    }

    /* ---- Terminer une garde en cours maintenant ---- */
    elseif ($op === 'terminer') {
        $gid = filter_var(champ('id'), FILTER_VALIDATE_INT);
        if (!$gid || $gid < 1) { retour("Garde invalide."); }
        if (!gardeAutorisee($pdo, $gid)) { retour("Cette garde ne concerne pas l'une de vos pharmacies."); }
        $up = $pdo->prepare("UPDATE garde_pharmacie SET fin = now() WHERE id = :id AND debut <= now() AND fin > now()");
        $up->execute([':id' => $gid]);
        if ($up->rowCount() === 0) { retour("Cette garde n'est plus en cours."); }
        logAction($pdo, 'Garde terminée', "Garde ID $gid");
        retour("La garde a été terminée.");
    }

    /* ---- Supprimer une garde ---- */
    elseif ($op === 'supprimer') {
        $gid = filter_var(champ('id'), FILTER_VALIDATE_INT);
        if (!$gid || $gid < 1) { retour("Garde invalide."); }
        if (!gardeAutorisee($pdo, $gid)) { retour("Cette garde ne concerne pas l'une de vos pharmacies."); }
        $del = $pdo->prepare("DELETE FROM garde_pharmacie WHERE id = :id");
        $del->execute([':id' => $gid]);
        logAction($pdo, 'Garde supprimée', "Garde ID $gid");
        retour($del->rowCount() ? "La garde a été supprimée." : "Garde introuvable.");
    }

    else {
        retour("Action inconnue.");
    }

} catch (PDOException $e) {
    error_log('garde_action : ' . $e->getMessage());
    retour("Erreur : l'opération n'a pas pu être enregistrée.");
}