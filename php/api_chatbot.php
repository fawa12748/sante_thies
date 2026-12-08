<?php
// Chatbot « Santé Thiès » : répond UNIQUEMENT aux questions sur l'application et ses données.
// Aucune IA externe : les réponses viennent de règles + de la base de données du projet.
require 'config.php';
require_once __DIR__ . '/chatbot_fuzzi.php';
date_default_timezone_set('Africa/Dakar');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$ACTIF = "COALESCE(s.statut::text, 'true') IN ('true', 't', '1')";
$JOURS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

function rep($texte, $liens = [], $sugg = [], $extra = []) {
    echo json_encode(array_merge(['texte' => $texte, 'liens' => $liens, 'suggestions' => $sugg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}
/* Minuscules, sans accents, sans ponctuation */
function norm($s) {
    $s = mb_strtolower((string)$s, 'UTF-8');
    $s = strtr($s, ['à'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','œ'=>'oe','’'=>' ',"'"=>' ']);
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $s));
}
/* Normalise puis retire le « s » / « x » final de chaque mot (pluriels) */
function stem($s) {
    static $cache = [];
    if (isset($cache[$s])) { return $cache[$s]; }
    $mots = array_filter(explode(' ', norm($s)), 'strlen');
    foreach ($mots as &$m) { if (strlen($m) > 3 && in_array(substr($m, -1), ['s', 'x'], true)) { $m = substr($m, 0, -1); } }
    unset($m);
    return $cache[$s] = implode(' ', $mots);
}
/* Distance d'édition (Damerau-Levenshtein) : une lettre ajoutée, oubliée, changée ou deux lettres inversées = 1 faute */
function distance($a, $b) {
    $la = strlen($a); $lb = strlen($b);
    if (abs($la - $lb) > 2) { return 3; }
    $d = [];
    for ($i = 0; $i <= $la; $i++) { $d[$i][0] = $i; }
    for ($j = 0; $j <= $lb; $j++) { $d[0][$j] = $j; }
    for ($i = 1; $i <= $la; $i++) {
        for ($j = 1; $j <= $lb; $j++) {
            $c = ($a[$i - 1] === $b[$j - 1]) ? 0 : 1;
            $d[$i][$j] = min($d[$i - 1][$j] + 1, $d[$i][$j - 1] + 1, $d[$i - 1][$j - 1] + $c);
            if ($i > 1 && $j > 1 && $a[$i - 1] === $b[$j - 2] && $a[$i - 2] === $b[$j - 1]) { $d[$i][$j] = min($d[$i][$j], $d[$i - 2][$j - 2] + 1); }
        }
    }
    return $d[$la][$lb];
}
/* Le mot tapé ressemble-t-il au mot connu ? (mots de 5 lettres et plus, même première lettre, 1 faute ; 2 fautes pour 8 lettres et plus) */
/* Réduit les lettres répétées : « hoptitalll » -> « hoptital » */
function reduire($m) { return preg_replace('/(.)\1+/', '$1', $m); }
function mot_proche($tape, $ref) {
    if ($tape === $ref) { return true; }
    $l = strlen($ref);
    if ($l < 5 || strlen($tape) < 4 || $tape[0] !== $ref[0]) { return false; }
    $t2 = reduire($tape); $r2 = reduire($ref);
    if ($t2 === $r2) { return true; }
    return distance($t2, $r2) <= ($l >= 8 ? 2 : 1);
}
/* Le message contient-il cette expression ? Exact d'abord, puis en tolérant les fautes de frappe */
function contient($txtStem, $phrase) {
    $p = stem($phrase);
    if ($p === '') { return false; }
    if (strpos(' ' . $txtStem . ' ', ' ' . $p . ' ') !== false) { return true; }
    $pm = explode(' ', $p); $tm = explode(' ', $txtStem); $n = count($pm);
    for ($i = 0; $i + $n <= count($tm); $i++) {
        $ok = true;
        for ($k = 0; $k < $n; $k++) { if (!mot_proche($tm[$i + $k], $pm[$k])) { $ok = false; break; } }
        if ($ok) { return true; }
    }
    return false;
}
function a($txtStem, $mots) { foreach ($mots as $m) { if (contient($txtStem, $m)) { return true; } } return false; }
function vrai($v) { return in_array(strtolower((string)$v), ['true', 't', '1'], true); }

$donnees = json_decode(file_get_contents('php://input'), true);
$message = is_array($donnees) ? trim((string)($donnees['message'] ?? '')) : '';
if ($message === '') { rep("Posez-moi une question sur l'application Santé Thiès."); }
if (mb_strlen($message) > 300) { $message = mb_substr($message, 0, 300); }
$M = stem($message);
$demandeDest = is_array($donnees) && !empty($donnees['destination']);
$lat0 = (is_array($donnees) && isset($donnees['lat']) && is_numeric($donnees['lat'])) ? (float)$donnees['lat'] : null;
$lng0 = (is_array($donnees) && isset($donnees['lng']) && is_numeric($donnees['lng'])) ? (float)$donnees['lng'] : null;
function distM($la1, $ln1, $la2, $ln2) {
    $r = 6371000; $p1 = deg2rad($la1); $p2 = deg2rad($la2);
    $a = sin(($p2 - $p1) / 2) ** 2 + cos($p1) * cos($p2) * sin(deg2rad($ln2 - $ln1) / 2) ** 2;
    return 2 * $r * asin(min(1, sqrt($a)));
}

$SUGG = ['Visite guidée', 'Aller à l\'hôpital le plus proche', 'Pharmacies de garde', 'Combien de structures ?'];
$heure = (int)date('G');
$salut = ($heure >= 18 || $heure < 5) ? 'Bonsoir' : 'Bonjour';
function choix($liste) { return $liste[array_rand($liste)]; }

try {
    /* ---------- Données de référence (petites tables, chargées en mémoire) ---------- */
    $structures = $pdo->query("SELECT s.id, s.type, s.nom, s.commune, s.quartier, ST_Y(ST_Transform(s.geom, 4326)) AS lat, ST_X(ST_Transform(s.geom, 4326)) AS lng FROM structure_sanitaire s WHERE $ACTIF ORDER BY s.nom")->fetchAll();
    $quartiers = $pdo->query("SELECT quartier, commune FROM quartiers ORDER BY quartier")->fetchAll();
    $types = array_values(array_filter(array_unique(array_column($structures, 'type'))));
    $communes = array_values(array_filter(array_unique(array_column($quartiers, 'commune'))));
    /* Correction des fautes de frappe avant l'analyse du message (ne doit jamais bloquer le chatbot) */
    try { $notesCorr = []; $M = cb_corriger_message($M, cb_lexique($structures, $quartiers, $communes, []), $notesCorr); } catch (Throwable $e) { error_log('chatbot_fuzzi : ' . $e->getMessage()); }

    /* Quartier cité dans le message (le nom le plus long l'emporte) */
    $qTrouve = null; $lg = 0;
    foreach ($quartiers as $q) { $n = stem($q['quartier']); if (strlen($n) > 2 && contient($M, $q['quartier']) && strlen($n) > $lg) { $qTrouve = $q['quartier']; $lg = strlen($n); } }
    /* Commune citée */
    $cTrouve = null; $lg = 0;
    foreach ($communes as $c) { $n = stem($c); if (strlen($n) > 2 && contient($M, $c) && strlen($n) > $lg) { $cTrouve = $c; $lg = strlen($n); } }
    /* Type de structure cité */
    $tTrouve = null;
    foreach ($types as $t) { if (contient($M, $t)) { $tTrouve = $t; break; } }
    if (!$tTrouve) {
        $alias = ['hopital' => 'Hôpital', 'pharmacie' => 'Pharmacie', 'clinique' => 'Clinique', 'poste de sante' => 'Poste de santé', 'centre de sante' => 'Centre de santé', 'cabinet' => 'Cabinet'];
        foreach ($alias as $mot => $lib) { if (contient($M, $mot)) { foreach ($types as $t) { if (stem($t) === stem($lib)) { $tTrouve = $t; break 2; } } } }
    }
    /* Structure citée par son nom (tous ses mots significatifs présents dans le message) */
    $generiques = ['hopital', 'centre', 'sante', 'poste', 'clinique', 'pharmacie', 'cabinet', 'de', 'du', 'des', 'la', 'le', 'les', 'et', 'thie', 'thies', 'maternite', 'dispensaire'];
    $sTrouve = null; $best = 0;
    foreach ($structures as $s) {
        $sig = array_values(array_filter(explode(' ', stem($s['nom'])), function ($w) use ($generiques) { return strlen($w) >= 3 && !in_array($w, $generiques, true); }));
        if (!$sig) { continue; }
        $ok = true; foreach ($sig as $w) { if (!contient($M, $w)) { $ok = false; break; } }
        if ($ok && count($sig) > $best) { $best = count($sig); $sTrouve = $s; }
    }

    /* ---------- 0. Destination demandée pour le guidage (itinéraire) ---------- */
    if ($demandeDest) {
        if ($sTrouve) { $cands = [$sTrouve]; }
        elseif ($tTrouve || $qTrouve || $cTrouve) {
            $cands = array_values(array_filter($structures, function ($s) use ($tTrouve, $qTrouve, $cTrouve) {
                return (!$tTrouve || $s['type'] === $tTrouve) && (!$qTrouve || $s['quartier'] === $qTrouve) && (!$cTrouve || $qTrouve || $s['commune'] === $cTrouve);
            }));
        } else { $cands = []; }
        $cands = array_values(array_filter($cands, function ($s) { return $s['lat'] !== null && $s['lng'] !== null; }));
        /* Qualificatif précisé (régional, central, principal...), même avec une faute de frappe : on ne choisit pas "le plus proche" au hasard */
        if (!$sTrouve && $cands) {
            $qualifs = ['regional' => 'region', 'central' => 'central', 'principal' => 'principal', 'national' => 'national', 'departemental' => 'departement', 'universitaire' => 'universitaire', 'militaire' => 'militaire', 'prefectoral' => 'prefectoral'];
            $qf = null;
            foreach (explode(' ', $M) as $mot) {
                if (strlen($mot) < 5) { continue; }
                foreach ($qualifs as $plein => $racine) {
                    $mot2 = preg_replace('/e$/', '', $mot); $plein2 = $plein;
                    if (levenshtein($mot2, $plein2) <= 2 || strpos($mot2, $racine) === 0) { $qf = [$plein, $racine]; break 2; }
                }
            }
            if ($qf) {
                $filtre = array_values(array_filter($cands, function ($s) use ($qf) { return strpos(stem($s['nom']), $qf[1]) !== false; }));
                if ($filtre) { $cands = $filtre; }
                else {
                    $noms = array_map(function ($s) { return $s['nom']; }, array_slice($cands, 0, 8));
                    rep("Aucune structure de la base ne porte le mot « " . $qf[0] . " ». Voici les structures de ce type : " . implode(', ', $noms) . ". Dites-moi laquelle (par son nom) et je vous guide.");
                }
            }
        }
        if (!$cands) { rep("Je n'ai pas trouvé la destination. Dites par exemple : « Guide-moi vers l'hôpital le plus proche » ou « Je veux aller à la pharmacie [nom] ».", [], ['Aller à l\'hôpital le plus proche', 'Aller à la pharmacie la plus proche']); }
        if ($lat0 !== null && $lng0 !== null) { usort($cands, function ($a, $b) use ($lat0, $lng0) { return distM($lat0, $lng0, (float)$a['lat'], (float)$a['lng']) <=> distM($lat0, $lng0, (float)$b['lat'], (float)$b['lng']); }); }
        elseif (count($cands) > 1) {
            $noms = array_map(function ($s) { return $s['nom']; }, array_slice($cands, 0, 6));
            rep("Plusieurs structures correspondent : " . implode(', ', $noms) . ". Précisez laquelle (ou autorisez la localisation pour que je choisisse la plus proche).");
        }
        $d = $cands[0];
        rep('Destination : ' . $d['nom'] . ' (' . $d['type'] . ($d['quartier'] ? ', ' . $d['quartier'] : '') . ').', [], [],
            ['action' => 'itineraire', 'dest' => ['nom' => $d['nom'], 'type' => $d['type'], 'quartier' => $d['quartier'], 'lat' => (float)$d['lat'], 'lng' => (float)$d['lng']]]);
    }

    /* ---------- 1. Salutations ---------- */
    if (a($M, ['bonjour', 'bonsoir', 'salut', 'hello', 'salam', 'coucou']) && strlen($M) < 25) {
        rep($salut . " ! Je suis l'assistant de Santé Thiès. Je peux vous renseigner sur les structures de santé, les pharmacies de garde, les horaires, les spécialités et l'utilisation de l'application.", [], $SUGG);
    }
    if (a($M, ['merci', 'au revoir', 'a bientot']) && strlen($M) < 30) { rep("Avec plaisir ! N'hésitez pas si vous avez d'autres questions sur l'application.", [], $SUGG); }
    if (strlen($M) < 20 && a($M, ['ca va', 'comment vas tu', 'comment allez vous', 'tu vas bien', 'vous allez bien', 'la forme'])) {
        rep(choix(["Ça va très bien, merci ! Et vous ? Dites-moi ce que vous cherchez sur Santé Thiès.", "Très bien, merci de demander ! Comment puis-je vous aider ?", "Tout va bien de mon côté. Que voulez-vous savoir sur les structures de santé ?"]), [], $SUGG);
    }
    if (a($M, ['qui es tu', 'tu es qui', 'qui etes vous', 'ton nom', 'ton prenom', 'comment tu t appelle', 'comment t appelle tu', 'tu es un robot', 'es tu un robot', 'tu es une ia', 'qui t a cree', 'qui t a fait'])) {
        rep("Je suis l'assistant virtuel de Santé Thiès. Je réponds aux questions sur les structures de santé, les pharmacies de garde, les horaires, les spécialités, la carte et les signalements. Je comprends même quand il y a des fautes de frappe.", [], $SUGG);
    }
    if (strlen($M) < 16 && a($M, ['ok', 'd accord', 'daccord', 'oui', 'non', 'super', 'parfait', 'cool', 'genial', 'bien', 'compris', 'entendu'])) {
        rep(choix(["D'accord ! Que souhaitez-vous savoir ?", "Très bien. Je suis là si vous avez une autre question.", "Parfait ! Dites-moi ce que vous cherchez."]), [], $SUGG);
    }
    if (strlen($M) < 30 && a($M, ['bravo', 'felicitation', 'bien joue', 'excellent', 'tu es fort', 'tu es genial'])) {
        rep("Merci, ça me fait plaisir ! Je reste à votre disposition pour toute question sur l'application.", [], $SUGG);
    }
    if (strlen($M) < 30 && a($M, ['nul', 'stupide', 'idiot', 'tu ne comprends rien', 'ca ne marche pas', 'tu es bete'])) {
        rep("Désolé si je n'ai pas bien répondu. Essayez avec quelques mots-clés (par exemple « pharmacie de garde » ou « hôpital Thiès Nord »), ou signalez le problème via la page « Signaler un problème ».", [['label' => 'Signaler un problème', 'url' => 'signaler.php']], $SUGG);
    }
    if (a($M, ['aide', 'help', 'que peux tu', 'que sais tu', 'que pouvez vous', 'tu peux faire'])) {
        rep("Je peux répondre sur :\n• les pharmacies de garde en ce moment\n• les structures de santé par type ou par quartier\n• les horaires et la disponibilité d'une structure\n• les spécialités et services\n• les statistiques (nombre de structures, quartiers sans structure)\n• l'utilisation de la carte, le signalement d'erreurs, la connexion et le contact\nDites « visite guidée » pour une présentation audio, ou « guide-moi vers l'hôpital le plus proche » pour être guidé pas à pas.", [], $SUGG);
    }

    /* ---------- 2. Une structure précise : horaires / fiche ---------- */
    if ($sTrouve) {
        $jourN = (int)date('N');
        $st = $pdo->prepare("SELECT jour, ouvert, to_char(ouverture, 'HH24:MI') AS o, to_char(fermeture, 'HH24:MI') AS f FROM horaire WHERE structure_id = :id ORDER BY jour");
        $hor = [];
        try { $st->execute([':id' => $sTrouve['id']]); $hor = $st->fetchAll(); } catch (PDOException $e) { $hor = []; }
        $txt = $sTrouve['nom'] . ' — ' . $sTrouve['type'] . ($sTrouve['quartier'] ? ', quartier ' . $sTrouve['quartier'] : '') . ($sTrouve['commune'] ? ' (' . $sTrouve['commune'] . ')' : '') . '.';
        if (a($M, ['horaire', 'ouvert', 'ouvre', 'ferme', 'heure', 'ouverture', 'fermeture', 'aujourd hui', 'maintenant'])) {
            if (!$hor) { $txt .= "\nLes horaires de cette structure ne sont pas encore renseignés."; }
            else {
                $txt .= "\nHoraires :";
                foreach ($hor as $h) {
                    $ligne = vrai($h['ouvert']) ? ($h['o'] . ' – ' . $h['f']) : 'Fermé';
                    $txt .= "\n• " . $JOURS[(int)$h['jour']] . ' : ' . $ligne . ((int)$h['jour'] === $jourN ? '  ← aujourd\'hui' : '');
                }
            }
        } else {
            $txt .= "\nVous pouvez me demander ses horaires, ou la localiser sur la carte.";
        }
        rep($txt, [['label' => 'Voir la carte', 'url' => 'index.html'], ['label' => 'Horaires et spécialités', 'url' => 'specialites.php']], ['Pharmacies de garde', 'Comment utiliser la carte ?']);
    }

    /* ---------- 3. Pharmacies de garde ---------- */
    if (a($M, ['garde', 'de garde', 'pharmacie de nuit', 'pharmacie ouverte'])) {
        require_once 'garde_schema.php'; assurerTablesGarde($pdo);
        $st = $pdo->query("SELECT s.nom, s.quartier, s.commune, g.telephone, to_char(g.fin AT TIME ZONE 'Africa/Dakar', 'DD/MM HH24:MI') AS fin
            FROM garde_pharmacie g JOIN structure_sanitaire s ON s.id = g.structure_id
            WHERE s.type = 'Pharmacie' AND $ACTIF AND g.debut <= now() AND g.fin > now()
              AND NOT EXISTS (SELECT 1 FROM garde_empechement e WHERE e.structure_id = s.id AND e.statut = 'confirme' AND e.debut <= now() AND e.fin > now())
            ORDER BY s.nom LIMIT 8");
        $l = $st->fetchAll();
        if (!$l) { rep("Aucune pharmacie de garde n'est enregistrée pour le moment. Consultez la page des pharmacies de garde pour le planning.", [['label' => 'Pharmacies de garde', 'url' => 'accueil.html#garde']], $SUGG); }
        $txt = count($l) . " pharmacie(s) de garde en ce moment :";
        foreach ($l as $p) { $txt .= "\n• " . $p['nom'] . ($p['quartier'] ? ' (' . $p['quartier'] . ')' : '') . ($p['telephone'] ? ' — ' . $p['telephone'] : '') . ' — jusqu\'au ' . $p['fin']; }
        rep($txt, [['label' => 'Voir sur la carte', 'url' => 'accueil.html#garde']], ['Combien de structures ?', 'Comment signaler une erreur ?']);
    }

    /* ---------- 4. Quartiers sans structure ---------- */
    if (a($M, ['sans structure', 'aucune structure', 'pas de structure', 'quartier sans', 'zone blanche', 'manque de structure'])) {
        $st = $pdo->query("SELECT q.quartier FROM quartiers q LEFT JOIN structure_sanitaire s ON ST_Within(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326)) AND $ACTIF WHERE s.id IS NULL ORDER BY q.quartier");
        $l = array_column($st->fetchAll(), 'quartier'); $n = count($l);
        if (!$n) { rep("Tous les quartiers ont au moins une structure de santé active."); }
        rep($n . " quartier(s) n'ont aucune structure sanitaire active :\n" . implode(', ', array_slice($l, 0, 12)) . ($n > 12 ? ' … et ' . ($n - 12) . ' autre(s).' : ''), [['label' => 'Les voir sur la carte', 'url' => 'index.html?analyse=sans_structure']], ['Combien de structures ?']);
    }

    /* ---------- 5. Statistiques ---------- */
    if (a($M, ['combien', 'nombre', 'total', 'statistique', 'chiffre'])) {
        $nb = 0; $par = [];
        foreach ($structures as $s) {
            if ($qTrouve && $s['quartier'] !== $qTrouve) { continue; }
            if ($cTrouve && !$qTrouve && $s['commune'] !== $cTrouve) { continue; }
            if ($tTrouve && $s['type'] !== $tTrouve) { continue; }
            $nb++; $par[$s['type']] = ($par[$s['type']] ?? 0) + 1;
        }
        $zone = $qTrouve ? ' dans le quartier ' . $qTrouve : ($cTrouve ? ' dans la commune ' . $cTrouve : '');
        $txt = $nb . ' structure(s)' . ($tTrouve ? ' de type ' . $tTrouve : ' de santé active(s)') . $zone . '.';
        if (!$tTrouve && count($par) > 1) { arsort($par); $txt .= "\nRépartition :"; foreach ($par as $t => $c) { $txt .= "\n• " . $t . ' : ' . $c; } }
        if (!$qTrouve && !$cTrouve && !$tTrouve) { $txt .= "\nLa base compte " . count($quartiers) . " quartiers."; }
        rep($txt, [['label' => 'Tableau de bord', 'url' => 'accueil.html#dashboard']], ['Quartiers sans structure', 'Pharmacies de garde']);
    }

    /* ---------- 6. Liste de structures par type / quartier / commune ---------- */
    if ($tTrouve || $qTrouve || $cTrouve) {
        $l = array_values(array_filter($structures, function ($s) use ($tTrouve, $qTrouve, $cTrouve) {
            return (!$tTrouve || $s['type'] === $tTrouve) && (!$qTrouve || $s['quartier'] === $qTrouve) && (!$cTrouve || $qTrouve || $s['commune'] === $cTrouve);
        }));
        $zone = $qTrouve ? ' à ' . $qTrouve : ($cTrouve ? ' dans la commune ' . $cTrouve : '');
        if (!$l) { rep("Aucune structure " . ($tTrouve ? '(' . $tTrouve . ') ' : '') . "trouvée" . $zone . ".", [['label' => 'Ouvrir la carte', 'url' => 'index.html']], $SUGG); }
        $txt = count($l) . ' structure(s) ' . ($tTrouve ? '(' . $tTrouve . ') ' : '') . 'trouvée(s)' . $zone . " :";
        foreach (array_slice($l, 0, 8) as $s) { $txt .= "\n• " . $s['nom'] . (!$tTrouve ? ' — ' . $s['type'] : '') . (!$qTrouve && $s['quartier'] ? ' (' . $s['quartier'] . ')' : ''); }
        if (count($l) > 8) { $txt .= "\n… et " . (count($l) - 8) . " autre(s). Précisez un quartier ou utilisez les filtres de la carte."; }
        rep($txt, [['label' => 'Voir sur la carte', 'url' => 'index.html']], ['Pharmacies de garde', 'Combien de structures ?']);
    }

    /* ---------- 7. Spécialités et services ---------- */
    if (a($M, ['specialite', 'service', 'horaire', 'urgence', 'consultation', 'maternite', 'analyse medicale', 'radiologie', 'dentiste', 'pediatrie'])) {
        $services = $pdo->query("SELECT id, nom, urgence FROM service ORDER BY nom")->fetchAll();
        $svc = null; $lg = 0;
        foreach ($services as $sv) { $n = stem($sv['nom']); if (strlen($n) > 2 && contient($M, $sv['nom']) && strlen($n) > $lg) { $svc = $sv; $lg = strlen($n); } }
        if ($svc) {
            $st = $pdo->prepare("SELECT s.nom, s.quartier FROM structure_service ss JOIN service sv ON sv.id = ss.service_id JOIN structure_sanitaire s ON s.id = ss.structure_id
                WHERE sv.id = :id AND COALESCE(ss.disponible::text, 'true') IN ('true','t','1') AND $ACTIF ORDER BY s.nom");
            $st->execute([':id' => $svc['id']]); $l = $st->fetchAll();
            if (!$l) { rep("Aucune structure n'a encore déclaré le service « " . $svc['nom'] . " »."); }
            $txt = count($l) . " structure(s) proposent « " . $svc['nom'] . " » :";
            foreach (array_slice($l, 0, 8) as $s) { $txt .= "\n• " . $s['nom'] . ($s['quartier'] ? ' (' . $s['quartier'] . ')' : ''); }
            if (count($l) > 8) { $txt .= "\n… et " . (count($l) - 8) . " autre(s)."; }
            rep($txt, [['label' => 'Horaires et spécialités', 'url' => 'specialites.php']]);
        }
        $noms = array_slice(array_column($services, 'nom'), 0, 10);
        rep("La page « Horaires et spécialités » permet de chercher une structure par service et de voir si elle est ouverte." . ($noms ? "\nExemples de services : " . implode(', ', $noms) . '.' : ''), [['label' => 'Horaires et spécialités', 'url' => 'specialites.php']], $SUGG);
    }

    /* ---------- 8. Signalement et suivi ---------- */
    if (a($M, ['signaler', 'signalement', 'erreur', 'incorrect', 'probleme', 'reclamation', 'suivi', 'suivre'])) {
        rep("Pour signaler un problème (position erronée, structure fermée, information manquante…), ouvrez « Signaler un problème », décrivez-le et envoyez. Vous pouvez suivre le traitement de votre signalement dans « Suivi des signalements » : la réponse de l'équipe s'y affiche dès qu'un agent l'a traité.", [['label' => 'Signaler un problème', 'url' => 'signaler.php'], ['label' => 'Suivi des signalements', 'url' => 'suivi.php']]);
    }

    /* ---------- 9. Contact ---------- */
    if (a($M, ['contact', 'joindre', 'ecrire', 'email', 'mail', 'telephone de l', 'equipe'])) {
        rep("Vous pouvez écrire à l'équipe via le formulaire de contact : renseignez votre nom, e-mail, sujet et message.", [['label' => 'Page Contact', 'url' => 'contact.php']]);
    }

    /* ---------- 10. Compte, connexion, rôles ---------- */
    if (a($M, ['connexion', 'connecter', 'login', 'mot de passe', 'compte', 'gestionnaire', 'administrateur', 'admin', 'inscription', 'deconnexion'])) {
        rep("La consultation de la carte est libre. Les comptes servent à gérer l'application :\n• Gestionnaire : met à jour les structures, envoie des demandes à l'administrateur et les suit dans « Mon espace ».\n• Administrateur : gère les structures, quartiers, utilisateurs, pharmacies de garde, actualités, signalements et messages.\nConnectez-vous avec votre identifiant et votre mot de passe.", [['label' => 'Se connecter', 'url' => 'login.php']]);
    }

    /* ---------- 11. Utilisation de la carte et des analyses ---------- */
    if (a($M, ['carte', 'filtre', 'recherche', 'rechercher', 'rayon', 'plus proche', 'proche', 'itineraire', 'trajet', 'position', 'localiser', 'analyse', 'exporter', 'export'])) {
        rep("Sur la carte interactive :\n• Onglet Filtres : filtrez par type, commune, quartier ou milieu.\n• Onglet Analyses : quartiers sans structure, structures dans un rayon, les plus proches de vous avec itinéraire, répartition par type.\n• Cliquez sur un marqueur pour voir la fiche de la structure.\n• Vous pouvez aussi exporter la carte.", [['label' => 'Ouvrir la carte', 'url' => 'index.html']], ['Pharmacies de garde', 'Quartiers sans structure']);
    }

    /* ---------- 12. À propos ---------- */
    if (a($M, ['a propos', 'c est quoi', 'presentation', 'objectif', 'application', 'plateforme', 'sante thies', 'projet'])) {
        rep("Santé Thiès est une application de cartographie des structures de santé de la région de Thiès : elle permet de localiser hôpitaux, centres, postes de santé et pharmacies, de connaître les horaires, les pharmacies de garde, et d'analyser la couverture sanitaire par quartier.", [['label' => 'À propos', 'url' => 'apropos.php'], ['label' => 'Ouvrir la carte', 'url' => 'index.html']], $SUGG);
    }
} catch (PDOException $e) {
    error_log('api_chatbot : ' . $e->getMessage());
    rep("Je rencontre un problème technique pour lire les données. Réessayez dans un instant.");
}

/* ---------- Message non compris : on propose les sujets les plus proches, sans refuser sèchement ---------- */
$VOCAB = [
    'garde' => 'Pharmacies de garde', 'pharmacie' => 'Pharmacies', 'hopital' => 'Hôpitaux', 'clinique' => 'Cliniques',
    'maternite' => 'Maternités', 'dispensaire' => 'Dispensaires', 'poste' => 'Postes de santé', 'centre' => 'Centres de santé',
    'horaire' => 'Horaires des structures', 'specialite' => 'Spécialités et services', 'urgence' => 'Urgences', 'service' => 'Services proposés',
    'signaler' => 'Comment signaler une erreur ?', 'signalement' => 'Comment suivre un signalement ?', 'suivi' => 'Comment suivre un signalement ?',
    'carte' => 'Comment utiliser la carte ?', 'filtre' => 'Comment utiliser les filtres ?', 'analyse' => 'Comment utiliser la carte ?',
    'contact' => 'Comment contacter l\'équipe ?', 'connexion' => 'Comment me connecter ?', 'quartier' => 'Quartiers sans structure',
    'combien' => 'Combien de structures ?', 'itineraire' => 'Aller à l\'hôpital le plus proche', 'visite' => 'Visite guidée',
    'statistique' => 'Combien de structures ?', 'application' => 'C\'est quoi Santé Thiès ?'
];
$proposes = []; $motsInconnus = [];
foreach (array_filter(explode(' ', $M), function ($w) { return strlen($w) >= 4; }) as $mot) {
    $meilleur = null; $dm = 9;
    foreach ($VOCAB as $ref => $q) {
        $d = distance(reduire($mot), reduire($ref));
        if ($d <= 2 && $d < $dm) { $dm = $d; $meilleur = $q; }
    }
    if ($meilleur !== null && $dm > 0) { $proposes[$meilleur] = true; }
    elseif ($meilleur === null) { $motsInconnus[] = $mot; }
}
$proposes = array_slice(array_keys($proposes), 0, 3);
if ($proposes) {
    rep("Je n'ai pas bien compris votre message, peut-être à cause d'une faute de frappe. Vouliez-vous parler de l'un de ces sujets ?", [], array_merge($proposes, ['Aide']));
}
rep("Je n'ai pas trouvé de réponse précise à cela. Je réponds aux questions sur Santé Thiès : structures de santé, pharmacies de garde, horaires, spécialités, utilisation de la carte, signalements et compte. Essayez avec quelques mots-clés, par exemple « pharmacie de garde », « hôpital à Thiès Nord » ou « comment signaler une erreur ».", [], $SUGG);