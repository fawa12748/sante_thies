<?php
require 'config.php';
date_default_timezone_set('Africa/Dakar');
header('Content-Type: application/json; charset=utf-8');

// Condition : on ne compte que les structures actives (non désactivées par l'admin)
$ACTIF = "COALESCE(s.statut::text, 'true') IN ('true', 't', '1')";

// Lit un filtre : null si vide ou "*" (ou si le paramètre n'est pas une chaîne)
function filtre($cle) {
    $v = $_GET[$cle] ?? '';
    if (!is_string($v)) { return null; }
    $v = trim($v);
    return ($v === '' || $v === '*') ? null : $v;
}

$type     = filtre('type');
$commune  = filtre('commune');
$quartier = filtre('quartier');
$milieu   = filtre('milieu');
$nom      = filtre('nom');
$motif    = $nom !== null ? '%' . addcslashes($nom, '%_\\') . '%' : null;

try {
    /* ---------- 1. Quartiers de la zone + nombre de structures (LEFT JOIN + ST_Within) ---------- */
    $jointure = "ST_Within(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326)) AND $ACTIF";
    $params = [];
    if ($type !== null)  { $jointure .= " AND s.type = :type";   $params[':type'] = $type; }
    if ($motif !== null) { $jointure .= " AND s.nom ILIKE :nom"; $params[':nom'] = $motif; }

    $ou = [];
    if ($commune !== null)  { $ou[] = "q.commune = :commune";   $params[':commune'] = $commune; }
    if ($quartier !== null) { $ou[] = "q.quartier = :quartier"; $params[':quartier'] = $quartier; }
    if ($milieu !== null)   { $ou[] = "q.milieu = :milieu";     $params[':milieu'] = $milieu; }

    $sql = "SELECT q.quartier, q.commune, q.milieu, COUNT(s.id) AS nb,
                   ST_Area(ST_Transform(q.geom, 4326)::geography) / 1000000.0 AS km2
            FROM quartiers q
            LEFT JOIN structure_sanitaire s ON $jointure"
         . ($ou ? " WHERE " . implode(" AND ", $ou) : "")
         . " GROUP BY q.id, q.quartier, q.commune, q.milieu, q.geom
             ORDER BY nb DESC, q.quartier";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $classement = $st->fetchAll();

    /* ---------- 2. Liste des structures filtrées (actives uniquement) ---------- */
    $cond = [$ACTIF];
    $p2 = [];
    if ($type !== null)     { $cond[] = "s.type = :type";         $p2[':type'] = $type; }
    if ($commune !== null)  { $cond[] = "s.commune = :commune";   $p2[':commune'] = $commune; }
    if ($quartier !== null) { $cond[] = "s.quartier = :quartier"; $p2[':quartier'] = $quartier; }
    if ($milieu !== null)   { $cond[] = "q.milieu = :milieu";     $p2[':milieu'] = $milieu; }
    if ($motif !== null)    { $cond[] = "s.nom ILIKE :nom";       $p2[':nom'] = $motif; }

    $sql2 = "SELECT DISTINCT ON (s.id)
                    s.id, s.nom, s.type, s.quartier, s.commune, q.milieu,
                    ROUND(CAST(ST_Y(ST_Transform(s.geom, 4326)) AS numeric), 6) AS lat,
                    ROUND(CAST(ST_X(ST_Transform(s.geom, 4326)) AS numeric), 6) AS lng
             FROM structure_sanitaire s
             LEFT JOIN quartiers q
                    ON ST_Within(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326))
             WHERE " . implode(" AND ", $cond) . "
             ORDER BY s.id";
    $st2 = $pdo->prepare($sql2);
    $st2->execute($p2);
    $structures = $st2->fetchAll();

    /* ---------- 3. Indicateurs calculés ---------- */
    $nbQuartiers = count($classement);
    $couverts = 0; $surface = 0.0; $bien = 0; $faible = 0; $non = 0;
    foreach ($classement as &$c) {
        $c['nb'] = (int)$c['nb'];
        $c['km2'] = (float)$c['km2'];
        $surface += $c['km2'];
        if ($c['nb'] >= 3)      { $bien++; }
        elseif ($c['nb'] >= 1)  { $faible++; }
        else                    { $non++; }
        if ($c['nb'] > 0) { $couverts++; }
    }
    unset($c);

    $total = count($structures);
    $parType = []; $parCommune = []; $parMilieu = []; $communes = [];
    foreach ($structures as &$s) {
        $s['id']  = (int)$s['id'];
        $s['lat'] = (float)$s['lat'];
        $s['lng'] = (float)$s['lng'];
        $parType[$s['type']] = ($parType[$s['type']] ?? 0) + 1;
        $cle = $s['commune'] . '|' . $s['type'];
        $parCommune[$cle] = ($parCommune[$cle] ?? 0) + 1;
        $m = $s['milieu'] ?? 'Non renseigné';
        $parMilieu[$m] = ($parMilieu[$m] ?? 0) + 1;
        $communes[$s['commune']] = true;
    }
    unset($s);

    arsort($parType);
    $listeType = [];
    foreach ($parType as $t => $n) { $listeType[] = ["type" => $t, "nb" => $n]; }

    $listeCommune = [];
    foreach ($parCommune as $cle => $n) {
        list($co, $ty) = explode('|', $cle, 2);
        $listeCommune[] = ["commune" => $co, "type" => $ty, "nb" => $n];
    }
    $listeMilieu = [];
    foreach ($parMilieu as $m => $n) { $listeMilieu[] = ["milieu" => $m, "nb" => $n]; }

    $max = $nbQuartiers && $classement[0]['nb'] > 0
         ? ["quartier" => $classement[0]['quartier'], "commune" => $classement[0]['commune'], "nb" => $classement[0]['nb']]
         : null;
    $dominant = $listeType
         ? ["type" => $listeType[0]['type'], "nb" => $listeType[0]['nb'], "pct" => round(100 * $listeType[0]['nb'] / max(1, $total), 1)]
         : null;

    echo json_encode([
        "maj"               => date('c'),
        "total_structures"  => $total,
        "total_quartiers"   => $nbQuartiers,
        "quartiers_couverts"=> $couverts,
        "taux_couverture"   => $nbQuartiers ? round(100 * $couverts / $nbQuartiers, 1) : 0,
        "total_types"       => count($parType),
        "total_communes"    => count($communes),
        "moyenne_quartier"  => $nbQuartiers ? round($total / $nbQuartiers, 2) : 0,
        "surface_km2"       => round($surface, 2),
        "densite"           => $surface > 0 ? round($total / $surface, 2) : 0,
        "quartier_max"      => $max,
        "type_dominant"     => $dominant,
        "par_type"          => $listeType,
        "par_commune"       => $listeCommune,
        "par_milieu"        => $listeMilieu,
        "couverture"        => ["bien_equipes" => $bien, "faiblement_equipes" => $faible, "non_equipes" => $non],
        "classement"        => array_map(function ($c) {
                                   return ["quartier" => $c['quartier'], "commune" => $c['commune'], "nb" => $c['nb']];
                               }, $classement),
        "structures"        => $structures
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    error_log('api_stats : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(["erreur" => "Erreur lors du calcul des statistiques."], JSON_UNESCAPED_UNICODE);
}