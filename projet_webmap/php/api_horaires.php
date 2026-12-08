<?php
/*
 * API publique : spécialités médicales, horaires et état d'ouverture.
 *   ?action=specialites                      liste des spécialités avec le nombre de structures
 *   ?action=rechercher&service=X&ouvert=1    structures (GeoJSON), éventuellement seulement celles
 *                                            déclarées ouvertes aujourd'hui, avec la spécialité X
 *   ?action=horaires&id=N                    horaires de la semaine et services d'une structure
 * L'état « ouvert / fermé » est communiqué par l'administration (table ouverture_etat) et vaut
 * pour la journée en cours (heure de Dakar). Les horaires habituels (table horaire) sont indicatifs.
 * Requêtes préparées PDO uniquement.
 */
require 'config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$JOURS  = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];
$ACTIF  = "COALESCE(s.statut::text, 'true') IN ('true', 't', '1')";
$action = $_GET['action'] ?? '';

function sortir($donnees, $code = 200) {
    http_response_code($code);
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}
function tableExiste($pdo, $nom) {
    $st = $pdo->prepare('SELECT to_regclass(:n) IS NOT NULL');
    $st->execute([':n' => $nom]);
    return vrai($st->fetchColumn());
}
function vrai($v) { return $v === true || $v === 't' || $v === 'true' || $v === 1 || $v === '1'; }

// 'ouvert' | 'ferme' | 'inconnu'
function codeEtat($r) {
    if (!vrai($r['etat_communique'])) { return 'inconnu'; }
    return vrai($r['etat_ouvert']) ? 'ouvert' : 'ferme';
}

function texteStatut($r) {
    $code = codeEtat($r);
    if ($code === 'inconnu') { return 'Ouverture non communiquée'; }
    if (($r['etat_source'] ?? '') === 'horaires') {
        return $code === 'ouvert' ? 'Ouvert maintenant (selon les horaires)' : 'Fermé actuellement (selon les horaires)';
    }
    $txt = ($code === 'ouvert' ? 'Ouvert' : 'Fermé') . ' (communiqué à ' . $r['etat_heure'] . ')';
    if (!empty($r['etat_note'])) { $txt .= ' · ' . $r['etat_note']; }
    return $txt;
}

// Structures actives avec l'état d'ouverture déclaré aujourd'hui et l'horaire habituel du jour
function chercher($pdo, $actif, $id, $service, $ouvertSeul) {
    $where = [$actif];
    $p = [];
    if ($id)      { $where[] = 's.id = :id'; $p[':id'] = $id; }
    if ($service !== '') {
        $where[] = "EXISTS (SELECT 1 FROM structure_service ss JOIN service sv ON sv.id = ss.service_id
                            WHERE ss.structure_id = s.id AND ss.disponible AND sv.nom = :service)";
        $p[':service'] = $service;
    }
    $joinHc = tableExiste($pdo, 'horaire_communique')
        ? 'LEFT JOIN horaire_communique hc ON hc.structure_id = s.id'
        : 'LEFT JOIN (SELECT NULL::int AS structure_id) hc ON FALSE';
    $joinEo = tableExiste($pdo, 'ouverture_etat')
        ? "LEFT JOIN ouverture_etat eo ON eo.structure_id = s.id AND (eo.maj AT TIME ZONE 'Africa/Dakar')::date = m.t::date"
        : 'LEFT JOIN (SELECT NULL::int AS structure_id, NULL::boolean AS ouvert, NULL::text AS note, NULL::timestamptz AS maj) eo ON FALSE';
    $sql = "WITH m AS (SELECT (now() AT TIME ZONE 'Africa/Dakar') AS t),
        base AS (
          SELECT s.id, s.nom, s.type, s.commune, s.quartier, s.geom,
                 h.jour, h.ouvert AS jour_ouvert,
                 to_char(h.ouverture, 'HH24:MI') AS ouverture, to_char(h.fermeture, 'HH24:MI') AS fermeture,
                 (eo.structure_id IS NOT NULL OR (hc.structure_id IS NOT NULL AND h.jour IS NOT NULL)) AS etat_communique,
                 CASE WHEN eo.structure_id IS NOT NULL THEN eo.ouvert
                      WHEN hc.structure_id IS NOT NULL AND h.jour IS NOT NULL THEN
                           COALESCE(h.ouvert AND h.ouverture IS NOT NULL AND h.fermeture IS NOT NULL AND
                                    (CASE WHEN h.ouverture <= h.fermeture
                                          THEN m.t::time >= h.ouverture AND m.t::time <= h.fermeture
                                          ELSE m.t::time >= h.ouverture OR m.t::time <= h.fermeture END), FALSE)
                      ELSE FALSE END AS etat_ouvert,
                 CASE WHEN eo.structure_id IS NOT NULL THEN 'declare' ELSE 'horaires' END AS etat_source,
                 eo.note AS etat_note,
                 to_char(eo.maj AT TIME ZONE 'Africa/Dakar', 'HH24:MI') AS etat_heure
          FROM structure_sanitaire s
          CROSS JOIN m
          LEFT JOIN horaire h ON h.structure_id = s.id AND h.jour = EXTRACT(ISODOW FROM m.t)::int
          $joinHc
          $joinEo
          WHERE " . implode(' AND ', $where) . "
        )
        SELECT base.*, ST_AsGeoJSON(ST_Transform(base.geom, 4326)) AS geojson,
               (SELECT string_agg(sv.nom, ', ' ORDER BY sv.nom)
                  FROM structure_service ss JOIN service sv ON sv.id = ss.service_id
                 WHERE ss.structure_id = base.id AND ss.disponible) AS services
        FROM base " . ($ouvertSeul ? 'WHERE etat_communique AND etat_ouvert' : '') . "
        ORDER BY CASE WHEN etat_communique AND etat_ouvert THEN 0
                      WHEN etat_communique THEN 1
                      ELSE 2 END,
                 nom";
    $st = $pdo->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

try {
    if ($action === 'specialites') {
        $rows = $pdo->query("SELECT sv.nom, COUNT(DISTINCT s.id) FILTER (WHERE ss.disponible AND $ACTIF) AS nb
                             FROM service sv
                             LEFT JOIN structure_service ss ON ss.service_id = sv.id
                             LEFT JOIN structure_sanitaire s ON s.id = ss.structure_id
                             GROUP BY sv.id, sv.nom ORDER BY nb DESC, sv.nom")->fetchAll();
        sortir($rows);
    }

    if ($action === 'rechercher') {
        $service = trim((string)($_GET['service'] ?? ''));
        if (mb_strlen($service) > 80) { sortir(['erreur' => 'Spécialité invalide.'], 400); }
        $ouvert = ($_GET['ouvert'] ?? '0') === '1';
        $features = [];
        foreach (chercher($pdo, $ACTIF, null, $service, $ouvert) as $r) {
            $code = codeEtat($r);
            $features[] = [
                'type' => 'Feature',
                'geometry' => json_decode($r['geojson']),
                'properties' => [
                    'id' => (int)$r['id'], 'nom' => $r['nom'], 'type' => $r['type'],
                    'commune' => $r['commune'], 'quartier' => $r['quartier'],
                    'services' => $r['services'],
                    'etat' => $code,
                    'ouvert_maintenant' => ($code === 'ouvert'),
                    'statut_texte' => texteStatut($r),
                    'horaire_jour' => ($r['jour'] !== null && vrai($r['jour_ouvert'])) ? ($r['ouverture'] . ' – ' . $r['fermeture']) : null,
                ],
            ];
        }
        sortir(['type' => 'FeatureCollection', 'features' => $features]);
    }

    if ($action === 'horaires') {
        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        if (!$id) { sortir(['erreur' => 'Structure invalide.'], 400); }
        $liste = chercher($pdo, $ACTIF, $id, '', false);
        if (!$liste) { sortir(['erreur' => 'Structure introuvable.'], 404); }
        $r = $liste[0];
        $code = codeEtat($r);

        $st = $pdo->prepare("SELECT jour, ouvert, to_char(ouverture, 'HH24:MI') AS o, to_char(fermeture, 'HH24:MI') AS f
                             FROM horaire WHERE structure_id = :id ORDER BY jour");
        $st->execute([':id' => $id]);
        $semaine = [];
        foreach ($st->fetchAll() as $h) {
            $semaine[] = ['jour' => (int)$h['jour'], 'libelle' => $JOURS[(int)$h['jour']], 'ouvert' => vrai($h['ouvert']),
                          'ouverture' => $h['o'], 'fermeture' => $h['f']];
        }

        $st = $pdo->prepare("SELECT sv.nom, ss.disponible FROM structure_service ss
                             JOIN service sv ON sv.id = ss.service_id WHERE ss.structure_id = :id ORDER BY sv.nom");
        $st->execute([':id' => $id]);
        $services = [];
        foreach ($st->fetchAll() as $sv) { $services[] = ['nom' => $sv['nom'], 'disponible' => vrai($sv['disponible'])]; }

        sortir([
            'nom' => $r['nom'], 'type' => $r['type'],
            'aujourdhui' => $r['jour'] !== null ? (int)$r['jour'] : null,
            'etat' => $code,
            'ouvert_maintenant' => ($code === 'ouvert'),
            'statut_texte' => texteStatut($r),
            'semaine' => $semaine, 'services' => $services,
        ]);
    }

    sortir(['erreur' => 'Action inconnue.'], 400);
} catch (PDOException $e) {
    error_log('api_horaires : ' . $e->getMessage());
    $manque = ($e->getCode() === '42P01');
    sortir(['erreur' => $manque ? "Tables manquantes : exécutez horaires.sql, ouverture_etat.sql et horaire_communique.sql dans pgAdmin." : 'Erreur serveur.'], 500);
}