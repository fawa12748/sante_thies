<?php
require 'config.php';
require 'auth.php';

header('Content-Type: application/json; charset=utf-8');
exigerConnexion(true);

// Rôles autorisés à ajouter (adaptez à la colonne "role" de la table utilisateurs)
$rolesAutorises = ['admin'];

function refus($code, $msg) {
    http_response_code($code);
    echo json_encode(["erreur" => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') refus(405, "Méthode POST requise");

if (!in_array($_SESSION['role'] ?? '', $rolesAutorises, true)) {
    refus(403, "Droits insuffisants pour ajouter une structure.");
}

// Protection CSRF
if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    refus(403, "Session invalide, rechargez la page.");
}

$types = ['Hopital', 'Centre de santé', 'Poste de santé', 'Clinique', 'Pharmacie'];
$nom   = trim($_POST['nom'] ?? '');
$type  = $_POST['type'] ?? '';
$lat   = filter_var($_POST['lat'] ?? '', FILTER_VALIDATE_FLOAT);
$lng   = filter_var($_POST['lng'] ?? '', FILTER_VALIDATE_FLOAT);

if ($nom === '' || mb_strlen($nom) > 150 || !in_array($type, $types, true)
    || $lat === false || $lng === false
    || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    refus(400, "Données invalides : nom, type et position sont obligatoires.");
}

$sql = "INSERT INTO structure_sanitaire
            (id, type, nom, departem, longitude, latitude, commune, quartier, type_milieu, geom)
        SELECT (SELECT COALESCE(MAX(id), 0) + 1 FROM structure_sanitaire),
               CAST(:type AS text), CAST(:nom AS text), q.departement,
               CAST(:lng AS double precision), CAST(:lat AS double precision),
               q.commune, q.quartier, 'Urbain',
               ST_Transform(
                   ST_SetSRID(ST_MakePoint(CAST(:lng AS double precision), CAST(:lat AS double precision)), 4326),
                   Find_SRID('public', 'structure_sanitaire', 'geom'))
        FROM quartiers q
        WHERE ST_Within(
                  ST_SetSRID(ST_MakePoint(CAST(:lng AS double precision), CAST(:lat AS double precision)), 4326),
                  ST_Transform(q.geom, 4326))
        LIMIT 1
        RETURNING id, commune, quartier";

try {
    $pdo->beginTransaction();
    // Évite deux ids identiques si deux ajouts arrivent en même temps
    $pdo->exec('LOCK TABLE structure_sanitaire IN SHARE ROW EXCLUSIVE MODE');

    $st = $pdo->prepare($sql);
    $st->execute([':type' => $type, ':nom' => $nom, ':lng' => $lng, ':lat' => $lat]);
    $res = $st->fetch();

    if (!$res) {
        $pdo->rollBack();
        refus(422, "Ce point n'est dans aucun quartier de Thiès.");
    }
    $pdo->commit();
    echo json_encode(["succes" => true, "structure" => $res]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('api_ajout : ' . $e->getMessage());
    refus(500, "Erreur lors de l'enregistrement.");
}