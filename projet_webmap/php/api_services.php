<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');

$ACTIF  = "COALESCE(s.statut::text, 'true') IN ('true', 't', '1')";
$GEOM   = "ST_AsGeoJSON(ST_Transform(s.geom, 4326)) AS geometry";
$SERVICES = "(SELECT STRING_AGG(v2.nom || CASE WHEN ss2.disponible THEN '' ELSE ' (indisponible)' END, ', ' ORDER BY v2.nom)
              FROM structure_service ss2 JOIN service v2 ON v2.id = ss2.service_id
              WHERE ss2.structure_id = s.id) AS services";

function param($cle, $defaut = '') { $v = $_GET[$cle] ?? $defaut; return is_string($v) ? $v : $defaut; }
function erreur($code, $msg) {
    http_response_code($code);
    echo json_encode(["erreur" => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}
function sortieGeoJSON($st) {
    $features = [];
    foreach ($st as $row) {
        $geom = json_decode($row['geometry']);
        unset($row['geometry']);
        $features[] = ["type" => "Feature", "properties" => $row, "geometry" => $geom];
    }
    echo json_encode(["type" => "FeatureCollection", "features" => $features], JSON_UNESCAPED_UNICODE);
}

$action = param('action');

try {
    /* Liste des services (menu déroulant) */
    if ($action === 'liste_services') {
        echo json_encode($pdo->query("SELECT nom, urgence FROM service ORDER BY nom")->fetchAll(), JSON_UNESCAPED_UNICODE);
    }

    /* 01 + 04 : structures proposant un service (option : seulement s'il est disponible) */
    elseif ($action === 'structures') {
        $service = param('service');
        if ($service === '') { erreur(400, "Paramètre service manquant."); }
        $sql = "SELECT s.id, s.nom, s.type, s.commune, s.quartier, $SERVICES, $GEOM
                FROM structure_sanitaire s
                JOIN structure_service ss ON ss.structure_id = s.id
                JOIN service sv ON sv.id = ss.service_id
                WHERE $ACTIF AND sv.nom = :service";
        if (param('disponible') === '1') { $sql .= " AND ss.disponible"; }
        $st = $pdo->prepare($sql . " ORDER BY s.nom");
        $st->execute([':service' => $service]);
        sortieGeoJSON($st);
    }

    /* 02 : structures avec un service d'urgence disponible */
    elseif ($action === 'urgences') {
        $sql = "SELECT DISTINCT ON (s.id) s.id, s.nom, s.type, s.commune, s.quartier, $SERVICES, $GEOM
                FROM structure_sanitaire s
                JOIN structure_service ss ON ss.structure_id = s.id AND ss.disponible
                JOIN service sv ON sv.id = ss.service_id AND sv.urgence
                WHERE $ACTIF
                ORDER BY s.id";
        sortieGeoJSON($pdo->query($sql));
    }

    /* 03 : pharmacies de garde à une date donnée (aujourd'hui par défaut) */
    elseif ($action === 'gardes') {
        $date = param('date', date('Y-m-d'));
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) { erreur(400, "Date invalide (format AAAA-MM-JJ)."); }
        $sql = "SELECT DISTINCT ON (s.id) s.id, s.nom, s.type, s.commune, s.quartier,
                       g.date_debut, g.date_fin, $GEOM
                FROM structure_sanitaire s
                JOIN garde g ON g.structure_id = s.id
                WHERE $ACTIF AND s.type = 'Pharmacie'
                  AND CAST(:date AS date) BETWEEN g.date_debut AND g.date_fin
                ORDER BY s.id, g.date_fin DESC";
        $st = $pdo->prepare($sql);
        $st->execute([':date' => $date]);
        sortieGeoJSON($st);
    }

    /* 09 : campagnes de vaccination et de dépistage en cours ou à venir */
    elseif ($action === 'campagnes') {
        $sql = "SELECT c.id, c.titre, c.type AS type_campagne, c.date_debut, c.date_fin, c.description,
                       s.nom, s.type, s.commune, s.quartier, $GEOM
                FROM campagne c
                JOIN structure_sanitaire s ON s.id = c.structure_id
                WHERE $ACTIF AND c.date_fin >= CURRENT_DATE
                ORDER BY c.date_debut";
        sortieGeoJSON($pdo->query($sql));
    }

    else {
        erreur(400, "Action inconnue : liste_services, structures, urgences, gardes ou campagnes.");
    }
} catch (PDOException $e) {
    error_log('api_services : ' . $e->getMessage());
    erreur(500, "Erreur : les tables de services existent-elles ? Exécutez services.sql.");
}