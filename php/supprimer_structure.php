<?php
require 'config.php';
require 'auth.php';

// 1. Réservé à l'administrateur
if (!estAdmin()) {
    http_response_code(403);
    die("Accès refusé.");
}

// 2. POST obligatoire + jeton CSRF
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . urlRetour());
    exit;
}
verifierCsrf();

$id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    $_SESSION['message_succes'] = "Identifiant de structure invalide.";
    header('Location: ' . urlRetour());
    exit;
}

try {
    // 3. On relit la structure en base (pour le message et l'historique)
    $st = $pdo->prepare("SELECT nom, type, quartier FROM structure_sanitaire WHERE id = :id");
    $st->execute([':id' => $id]);
    $s = $st->fetch();

    if (!$s) {
        $_SESSION['message_succes'] = "Structure introuvable : elle a peut-être déjà été supprimée.";
    } else {
        try {
            $pdo->beginTransaction();
            $del = $pdo->prepare("DELETE FROM structure_sanitaire WHERE id = :id");
            $del->execute([':id' => $id]);
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            // 23503 = clé étrangère : des signalements sont rattachés à cette structure
            if ($e->getCode() === '23503') {
                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM signalements WHERE structure_id = :id")->execute([':id' => $id]);
                $pdo->prepare("DELETE FROM structure_sanitaire WHERE id = :id")->execute([':id' => $id]);
                $pdo->commit();
            } else {
                throw $e;
            }
        }

        logAction($pdo, 'Structure supprimée', "ID $id : " . $s['nom'] . " (" . $s['type'] . ", " . $s['quartier'] . ")");
        $_SESSION['message_succes'] = "La structure « " . $s['nom'] . " » a été supprimée définitivement.";
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log('supprimer_structure : ' . $e->getMessage());
    $_SESSION['message_succes'] = "Erreur : la structure n'a pas pu être supprimée.";
}

header('Location: ' . urlRetour());
exit;