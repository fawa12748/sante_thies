<?php
// Liste publique des actualités publiées (JSON).
// Paramètres facultatifs : categorie, q (recherche), limite (1 à 50)
require 'config.php';
require __DIR__ . '/actualites_medias.php';
header('Content-Type: application/json; charset=utf-8');

$categories = ['vaccination', 'depistage', 'sensibilisation', 'information'];
$cond   = ['a.publie = TRUE'];
$params = [];

$cat = $_GET['categorie'] ?? '';
if (is_string($cat) && in_array($cat, $categories, true)) {
    $cond[] = 'a.categorie = :cat';
    $params[':cat'] = $cat;
}

$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
if ($q !== '') {
    $cond[] = '(a.titre ILIKE :q OR a.contenu ILIKE :q OR a.lieu ILIKE :q)';
    $params[':q'] = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
}

$limite = filter_var($_GET['limite'] ?? 50, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 50, 'default' => 50]]);

try {
    $sql = "SELECT a.id, a.titre, a.categorie, a.contenu, a.lieu,
                   a.date_evenement::text AS date_evenement,
                   to_char(a.date_publication AT TIME ZONE 'Africa/Dakar', 'YYYY-MM-DD') AS publie_le,
                   s.nom AS structure_nom
            FROM actualites a
            LEFT JOIN structure_sanitaire s ON s.id = a.structure_id
            WHERE " . implode(' AND ', $cond) . "
            ORDER BY a.date_publication DESC, a.id DESC
            LIMIT " . (int)$limite;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $liste = $st->fetchAll(PDO::FETCH_ASSOC);

    // Images et vidéos de chaque actualité
    $medias = mediasDesActualites($pdo, array_column($liste, 'id'));
    foreach ($liste as &$ligne) { $ligne['medias'] = $medias[(int)$ligne['id']] ?? []; }
    unset($ligne);

    echo json_encode(['actualites' => $liste], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('api_actualites : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['erreur' => 'Actualités momentanément indisponibles.'], JSON_UNESCAPED_UNICODE);
}