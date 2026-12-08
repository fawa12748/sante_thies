<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? 'comptage';

// Condition : on ne compte que les structures actives (non désactivées par l'admin)
$ACTIF = "COALESCE(s.statut::text, 'true') IN ('true', 't', '1')";

// Lit un paramètre GET en s'assurant que c'est bien une chaîne ('*' = pas de filtre)
function param($cle, $defaut = '*') {
    $v = $_GET[$cle] ?? $defaut;
    return is_string($v) ? $v : $defaut;
}

// Arrête avec une erreur JSON propre
function erreur($code, $msg) {
    http_response_code($code);
    echo json_encode(["erreur" => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

// Lit longitude / latitude et vérifie qu'elles sont valides
function lireLngLat() {
    $lng = filter_var(param('lng', ''), FILTER_VALIDATE_FLOAT);
    $lat = filter_var(param('lat', ''), FILTER_VALIDATE_FLOAT);
    if ($lng === false || $lat === false || $lng < -180 || $lng > 180 || $lat < -90 || $lat > 90) {
        erreur(400, "Paramètres lng et lat invalides.");
    }
    return [$lng, $lat];
}

// Envoie une requête SQL (colonne "geometry" obligatoire) en GeoJSON
function sortieGeoJSON($st) {
    $features = [];
    foreach ($st as $row) {
        $geom = json_decode($row['geometry']);
        unset($row['geometry']);
        // La distance est renvoyée comme un nombre (et non comme du texte)
        if (isset($row['distance_m'])) {
            $row['distance_m'] = (int) $row['distance_m'];
        }
        $features[] = ["type" => "Feature", "properties" => $row, "geometry" => $geom];
    }
    echo json_encode(["type" => "FeatureCollection", "features" => $features], JSON_UNESCAPED_UNICODE);
}

function sortieJSON($st) {
    echo json_encode($st->fetchAll(), JSON_UNESCAPED_UNICODE);
}

try {

    /* 1. COMPTAGE par quartier : LEFT JOIN + ST_Within + COUNT + GROUP BY */
    if ($action === 'comptage') {
        $joinCond = "ST_Within(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326)) AND $ACTIF";
        $where = [];
        $params = [];

        $type = param('type');
        if ($type !== '' && $type !== '*') {
            $joinCond .= " AND s.type = :type";
            $params[':type'] = $type;
        }
        $commune = param('commune');
        if ($commune !== '' && $commune !== '*') {
            $where[] = "q.commune = :commune";
            $params[':commune'] = $commune;
        }
        $quartier = param('quartier');
        if ($quartier !== '' && $quartier !== '*') {
            $where[] = "q.quartier = :quartier";
            $params[':quartier'] = $quartier;
        }
        $milieu = param('milieu');
        if ($milieu !== '' && $milieu !== '*') {
            $where[] = "q.milieu = :milieu";
            $params[':milieu'] = $milieu;
        }

        $sql = "SELECT q.id, q.departement, q.commune, q.quartier, q.milieu, q.cav,
                       COUNT(s.id) AS nb_structures,
                       ST_AsGeoJSON(ST_Transform(q.geom, 4326)) AS geometry
                FROM quartiers q
                LEFT JOIN structure_sanitaire s ON $joinCond";
        if ($where) { $sql .= " WHERE " . implode(" AND ", $where); }
        $sql .= " GROUP BY q.id, q.departement, q.commune, q.quartier, q.milieu, q.cav, q.geom";

        $st = $pdo->prepare($sql);
        $st->execute($params);
        sortieGeoJSON($st);
    }

    /* FICHE TERRITORIALE d'un quartier : COUNT + GROUP BY par type, ST_Within, plus proche structure */
    elseif ($action === 'fiche') {
        $id = filter_var(param('id', ''), FILTER_VALIDATE_INT);
        if (!$id) { erreur(400, "Paramètre id invalide."); }

        $st = $pdo->prepare("SELECT q.quartier, q.commune, q.milieu,
                    ROUND((ST_Area(ST_Transform(q.geom, 4326)::geography) / 1000000)::numeric, 2) AS surface_km2
                FROM quartiers q WHERE q.id = :id");
        $st->execute([':id' => $id]);
        $info = $st->fetch(PDO::FETCH_ASSOC);
        if (!$info) { erreur(404, "Quartier introuvable."); }

        $st = $pdo->prepare("SELECT s.type, COUNT(*) AS nb
                FROM quartiers q
                JOIN structure_sanitaire s ON ST_Within(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326))
                WHERE q.id = :id AND $ACTIF
                GROUP BY s.type ORDER BY nb DESC, s.type");
        $st->execute([':id' => $id]);
        $rep = []; $total = 0; $pc = 0; $ch = 0;
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $n = (int)$r['nb']; $total += $n;
            $rep[] = ['type' => $r['type'], 'nb' => $n];
            if (preg_match('/h.?pital|clinique/iu', (string)$r['type'])) { $ch += $n; }
            elseif (preg_match('/centre|poste/iu', (string)$r['type'])) { $pc += $n; }
        }

        $st = $pdo->prepare("SELECT s.nom, s.type,
                    ROUND(ST_Distance(p.pt::geography, ST_Transform(s.geom, 4326)::geography)::numeric) AS distance_m
                FROM quartiers q
                CROSS JOIN LATERAL (SELECT ST_PointOnSurface(ST_Transform(q.geom, 4326)) AS pt) p
                CROSS JOIN structure_sanitaire s
                WHERE q.id = :id AND $ACTIF
                ORDER BY ST_Transform(s.geom, 4326) <-> p.pt LIMIT 1");
        $st->execute([':id' => $id]);
        $pp = $st->fetch(PDO::FETCH_ASSOC);
        if ($pp) { $pp['distance_m'] = (int)$pp['distance_m']; }

        echo json_encode([
            'id' => $id, 'quartier' => $info['quartier'], 'commune' => $info['commune'], 'milieu' => $info['milieu'],
            'surface_km2' => $info['surface_km2'] !== null ? (float)$info['surface_km2'] : null,
            'total' => $total, 'nb_types' => count($rep), 'postes_centres' => $pc, 'cliniques_hopitaux' => $ch,
            'repartition' => $rep, 'plus_proche' => $pp ?: null
        ], JSON_UNESCAPED_UNICODE);
    }

    /* 2. NOMBRE par quartier ET par type : COUNT + GROUP BY (option : un seul quartier) */
    elseif ($action === 'par_type') {
        $sql = "SELECT q.quartier, s.type, COUNT(*) AS nb
                FROM structure_sanitaire s
                JOIN quartiers q
                  ON ST_Within(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326))
                WHERE $ACTIF";
        $params = [];
        $quartier = param('quartier');
        if ($quartier !== '' && $quartier !== '*') {
            $sql .= " AND q.quartier = :quartier";
            $params[':quartier'] = $quartier;
        }
        $sql .= " GROUP BY q.quartier, s.type
                  ORDER BY q.quartier, s.type";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        sortieJSON($st);
    }

    /* 3. QUARTIERS SANS STRUCTURE : LEFT JOIN + IS NULL (option : d'un type donné) */
    elseif ($action === 'sans_structure') {
        // La condition "structure active" est dans le ON (et non dans le WHERE),
        // sinon un quartier n'ayant que des structures désactivées serait perdu.
        $joinCond = "ST_Within(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326)) AND $ACTIF";
        $params = [];
        $type = param('type');
        if ($type !== '' && $type !== '*') {
            $joinCond .= " AND s.type = :type";
            $params[':type'] = $type;
        }
        $sql = "SELECT q.id, q.departement, q.commune, q.quartier, q.milieu, q.cav,
                       ST_AsGeoJSON(ST_Transform(q.geom, 4326)) AS geometry
                FROM quartiers q
                LEFT JOIN structure_sanitaire s ON $joinCond
                WHERE s.id IS NULL";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        sortieGeoJSON($st);
    }

    /* 4. STRUCTURES D'UN QUARTIER : ST_Intersects */
    elseif ($action === 'dans_quartier') {
        $sql = "SELECT s.id, s.type, s.nom, s.commune, s.quartier,
                       ST_AsGeoJSON(ST_Transform(s.geom, 4326)) AS geometry
                FROM structure_sanitaire s
                JOIN quartiers q
                  ON ST_Intersects(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326))
                WHERE q.quartier = :quartier AND $ACTIF";
        $st = $pdo->prepare($sql);
        $st->execute([':quartier' => param('quartier', '')]);
        sortieGeoJSON($st);
    }

    /* 5. DANS UN RAYON autour d'un point : ST_DWithin + ST_Distance */
    elseif ($action === 'rayon') {
        [$lng, $lat] = lireLngLat();
        $rayon = filter_var(param('rayon', '500'), FILTER_VALIDATE_FLOAT);
        if ($rayon === false || $rayon <= 0) { erreur(400, "Rayon invalide."); }
        $rayon = min($rayon, 50000); // plafond : 50 km

        $sql = "SELECT s.id, s.type, s.nom, s.commune, s.quartier,
                       ROUND(ST_Distance(
                           ST_Transform(s.geom, 4326)::geography,
                           ST_SetSRID(ST_MakePoint(CAST(:lng AS double precision), CAST(:lat AS double precision)), 4326)::geography
                       )::numeric) AS distance_m,
                       ST_AsGeoJSON(ST_Transform(s.geom, 4326)) AS geometry
                FROM structure_sanitaire s
                WHERE $ACTIF
                  AND ST_DWithin(
                      ST_Transform(s.geom, 4326)::geography,
                      ST_SetSRID(ST_MakePoint(CAST(:lng AS double precision), CAST(:lat AS double precision)), 4326)::geography,
                      CAST(:rayon AS double precision))
                ORDER BY distance_m";
        $st = $pdo->prepare($sql);
        $st->execute([':lng' => $lng, ':lat' => $lat, ':rayon' => $rayon]);
        sortieGeoJSON($st);
    }

    /* 6. LES PLUS PROCHES d'une position : ST_Distance */
    elseif ($action === 'proches') {
        [$lng, $lat] = lireLngLat();

        $sql = "SELECT s.id, s.type, s.nom, s.commune, s.quartier,
                       ROUND(ST_Distance(
                           ST_Transform(s.geom, 4326)::geography,
                           ST_SetSRID(ST_MakePoint(CAST(:lng AS double precision), CAST(:lat AS double precision)), 4326)::geography
                       )::numeric) AS distance_m,
                       ST_AsGeoJSON(ST_Transform(s.geom, 4326)) AS geometry
                FROM structure_sanitaire s
                WHERE $ACTIF";
        $params = [':lng' => $lng, ':lat' => $lat];

        $type = param('type');
        if ($type !== '' && $type !== '*') {
            $sql .= " AND s.type = :type";
            $params[':type'] = $type;
        }
        $limite = max(1, min(20, (int) param('limite', '5')));
        $sql .= " ORDER BY distance_m LIMIT " . $limite;

        $st = $pdo->prepare($sql);
        $st->execute($params);
        sortieGeoJSON($st);
    }

    /* 7. COUVERTURE ET ZONES PRIORITAIRES : COUNT + ST_Within + ST_Distance (LATERAL) */
    elseif ($action === 'priorites') {
        $type = param('type');
        $c1 = $ACTIF;
        $c2 = $ACTIF;
        $params = [];
        if ($type !== '' && $type !== '*') {
            $c1 .= " AND s.type = :t1";
            $c2 .= " AND s.type = :t2";
            $params = [':t1' => $type, ':t2' => $type];
        }

        // Pour chaque quartier : nombre de structures, puis la structure active la plus proche
        // du point intérieur du quartier (ST_PointOnSurface, toujours à l'intérieur du polygone).
        $sql = "WITH q4 AS (
                    SELECT id, commune, quartier, milieu, ST_Transform(geom, 4326) AS g
                    FROM quartiers
                )
                SELECT q.id, q.commune, q.quartier, q.milieu,
                       c.nb AS nb_structures,
                       ROUND(d.dist::numeric) AS distance_m,
                       d.nom AS plus_proche,
                       ST_X(p.pt) AS dep_lng, ST_Y(p.pt) AS dep_lat,
                       d.lng AS arr_lng, d.lat AS arr_lat,
                       ST_AsGeoJSON(q.g) AS geometry
                FROM q4 q
                CROSS JOIN LATERAL (SELECT ST_PointOnSurface(q.g) AS pt) p
                CROSS JOIN LATERAL (
                    SELECT COUNT(*) AS nb
                    FROM structure_sanitaire s
                    WHERE ST_Within(ST_Transform(s.geom, 4326), q.g) AND $c1
                ) c
                LEFT JOIN LATERAL (
                    SELECT s.nom,
                           ST_X(ST_Transform(s.geom, 4326)) AS lng,
                           ST_Y(ST_Transform(s.geom, 4326)) AS lat,
                           ST_Distance(p.pt::geography, ST_Transform(s.geom, 4326)::geography) AS dist
                    FROM structure_sanitaire s
                    WHERE $c2
                    ORDER BY ST_Transform(s.geom, 4326) <-> p.pt
                    LIMIT 1
                ) d ON true
                ORDER BY d.dist DESC NULLS LAST";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        sortieGeoJSON($st);
    }

    else {
        erreur(400, "Action inconnue : comptage, par_type, sans_structure, dans_quartier, rayon, proches ou priorites.");
    }

} catch (PDOException $e) {
    error_log('api_analyses : ' . $e->getMessage());
    erreur(500, "Erreur lors de l'analyse spatiale.");
}