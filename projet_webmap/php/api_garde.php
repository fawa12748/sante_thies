<?php
// API publique : pharmacies de garde (calculées avec l'heure du serveur, donc "en temps réel")
require 'config.php';
require 'garde_schema.php';
date_default_timezone_set('Africa/Dakar');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$ACTIF = "COALESCE(s.statut::text, 'true') IN ('true', 't', '1')";
$action = $_GET['action'] ?? 'en_cours';
if (!is_string($action)) { $action = 'en_cours'; }

function erreur($code, $msg) {
    http_response_code($code);
    echo json_encode(["erreur" => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    assurerTablesGarde($pdo);
    // Heure du serveur de base de données (secondes) : sert de référence au navigateur
    $maj = (int) $pdo->query("SELECT EXTRACT(EPOCH FROM now())::bigint")->fetchColumn();

    /* 1. Pharmacies de garde MAINTENANT (option : tri par distance avec ST_Distance) */
    if ($action === 'en_cours') {
        $params = [];
        $distance = "NULL::numeric";

        if (isset($_GET['lat']) || isset($_GET['lng'])) {
            $lat = filter_var($_GET['lat'] ?? '', FILTER_VALIDATE_FLOAT);
            $lng = filter_var($_GET['lng'] ?? '', FILTER_VALIDATE_FLOAT);
            if ($lat === false || $lng === false || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                erreur(400, "Paramètres lat et lng invalides.");
            }
            $distance = "ROUND(ST_Distance(
                            ST_Transform(s.geom, 4326)::geography,
                            ST_SetSRID(ST_MakePoint(CAST(:lng AS double precision), CAST(:lat AS double precision)), 4326)::geography
                         )::numeric)";
            $params = [':lng' => $lng, ':lat' => $lat];
        }

        $sql = "SELECT s.id, s.nom, s.commune, s.quartier, g.telephone,
                       EXTRACT(EPOCH FROM g.debut)::bigint AS debut,
                       EXTRACT(EPOCH FROM g.fin)::bigint   AS fin,
                       $distance AS distance_m,
                       ST_AsGeoJSON(ST_Transform(s.geom, 4326)) AS geometry
                FROM garde_pharmacie g
                JOIN structure_sanitaire s ON s.id = g.structure_id
                WHERE s.type = 'Pharmacie'
                  AND $ACTIF
                  AND g.debut <= now() AND g.fin > now()
                  AND NOT EXISTS (SELECT 1 FROM garde_empechement e
                                  WHERE e.structure_id = s.id AND e.statut = 'confirme'
                                    AND e.debut <= now() AND e.fin > now())
                ORDER BY distance_m ASC NULLS LAST, s.nom ASC";
        $st = $pdo->prepare($sql);
        $st->execute($params);

        $features = [];
        foreach ($st as $row) {
            $geom = json_decode($row['geometry']);
            unset($row['geometry']);
            $row['id']         = (int) $row['id'];
            $row['debut']      = (int) $row['debut'];
            $row['fin']        = (int) $row['fin'];
            $row['distance_m'] = $row['distance_m'] === null ? null : (int) $row['distance_m'];
            $features[] = ["type" => "Feature", "properties" => $row, "geometry" => $geom];
        }
        echo json_encode(["type" => "FeatureCollection", "maj" => $maj, "features" => $features], JSON_UNESCAPED_UNICODE);
    }

    /* 2. Gardes à venir (7 prochains jours) */
    elseif ($action === 'prochaines') {
        $sql = "SELECT s.id, s.nom, s.quartier, g.telephone,
                       EXTRACT(EPOCH FROM g.debut)::bigint AS debut,
                       EXTRACT(EPOCH FROM g.fin)::bigint   AS fin
                FROM garde_pharmacie g
                JOIN structure_sanitaire s ON s.id = g.structure_id
                WHERE s.type = 'Pharmacie' AND $ACTIF
                  AND g.debut > now() AND g.debut < now() + interval '7 days'
                ORDER BY g.debut, s.nom
                LIMIT 50";
        $rows = $pdo->query($sql)->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id']; $r['debut'] = (int) $r['debut']; $r['fin'] = (int) $r['fin'];
        }
        unset($r);
        echo json_encode(["maj" => $maj, "gardes" => $rows], JSON_UNESCAPED_UNICODE);
    }

    else {
        erreur(400, "Action inconnue : en_cours ou prochaines.");
    }

} catch (PDOException $e) {
    error_log('api_garde : ' . $e->getMessage());
    // 42P01 = table inexistante : le script sql/garde_pharmacie.sql n'a pas été exécuté
    erreur(500, $e->getCode() === '42P01' ? "Table garde_pharmacie absente." : "Erreur lors de la lecture des gardes.");
}