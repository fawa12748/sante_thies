<?php
require 'config.php';
require 'auth.php';

if (!estAdmin()) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin.php');
    exit;
}

verifierCsrf();

// Lit un champ POST en s'assurant que c'est bien une chaîne
function champ($cle) {
    $v = $_POST[$cle] ?? '';
    return is_string($v) ? $v : '';
}

$types_ok = ['Hopital', 'Centre de santé', 'Poste de santé', 'Clinique', 'Pharmacie'];

$id   = filter_var(champ('id'), FILTER_VALIDATE_INT);
$nom  = trim(champ('nom'));
$type = champ('type');

if ($id === false || $id < 1) {
    header('Location: ../admin.php');
    exit;
}

// Données invalides : retour au formulaire avec un message
if ($nom === '' || mb_strlen($nom) > 150 || !in_array($type, $types_ok, true)) {
    header('Location: ../modifier.php?id=' . $id . '&erreur=1');
    exit;
}

// Le quartier et la commune ne sont volontairement pas modifiables ici :
// ils dépendent de la position géographique (voir modifier.php).
try {
    $st = $pdo->prepare("UPDATE structure_sanitaire SET nom = :nom, type = :type WHERE id = :id");
    $st->execute([':nom' => $nom, ':type' => $type, ':id' => $id]);
    $_SESSION['message_succes'] = "La structure a été modifiée avec succès.";
} catch (PDOException $e) {
    error_log('update_structure : ' . $e->getMessage());
    $_SESSION['message_succes'] = "Erreur : la modification n'a pas pu être enregistrée.";
}

header('Location: ../admin.php');
exit;
?>