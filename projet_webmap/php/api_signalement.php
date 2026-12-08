<?php
// Enregistre un signalement envoyé par un visiteur.
//  - mode « simple » (fenêtre de la carte) : structure_id + motif + message (+ contact)
//  - mode « complet » (page signaler.php, formulaire=complet) : titre, urgence, localisation,
//    pièces jointes (JPG, PNG, PDF) et certification.
require 'config.php';
require 'signalement_schema.php';

header('Content-Type: application/json; charset=utf-8');

function refus($code, $msg) {
    http_response_code($code);
    echo json_encode(['erreur' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    refus(405, "Méthode POST requise.");
}

// Corps trop gros : PHP vide alors $_POST et $_FILES sans prévenir
if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    refus(413, "Les fichiers envoyés sont trop volumineux (3 fichiers de 5 Mo maximum).");
}

function champ($cle) {
    $v = $_POST[$cle] ?? '';
    return is_string($v) ? trim($v) : '';
}

// Piège anti-robot : le champ « site » est caché pour les humains
if (champ('site') !== '') {
    echo json_encode(['succes' => true]);
    exit;
}

const LIMITE_PAR_HEURE = 5;
const MAX_PIECES       = 3;
const MAX_OCTETS_PIECE = 5 * 1024 * 1024;
const DOSSIER_PIECES   = __DIR__ . '/../uploads/signalements';

$motifs = [
    'position', 'fermee', 'info_incorrecte', 'info_manquante', 'autre',
    'medicaments', 'personnel', 'equipements', 'hygiene', 'attente', 'accueil', 'tarifs'
];
$urgences = ['faible', 'moyen', 'eleve'];

$complet = (champ('formulaire') === 'complet');
$id      = champ('structure_id') === '' ? null : filter_var(champ('structure_id'), FILTER_VALIDATE_INT);
$motif   = champ('motif');
$titre   = champ('titre');
$message = champ('message');
$contact = champ('contact');
$urgence = champ('urgence') ?: 'moyen';
$commune = champ('commune');
$quartier = champ('quartier');
$lat     = champ('latitude');
$lng     = champ('longitude');

if ($id === false || ($id !== null && $id < 1))            { refus(400, "Structure invalide."); }
if (!$complet && $id === null)                             { refus(400, "Structure invalide."); }
if (!in_array($motif, $motifs, true))                      { refus(400, "Veuillez choisir un type de problème."); }
if (mb_strlen($message) < 5 || mb_strlen($message) > 1000) { refus(400, "La description doit contenir entre 5 et 1000 caractères."); }
if (mb_strlen($contact) > 150)                             { refus(400, "Contact trop long (150 caractères maximum)."); }

if ($complet) {
    if (mb_strlen($titre) < 5 || mb_strlen($titre) > 150)  { refus(400, "Le titre doit contenir entre 5 et 150 caractères."); }
    if (!in_array($urgence, $urgences, true))              { refus(400, "Niveau d'urgence invalide."); }
    if (mb_strlen($commune) > 100 || mb_strlen($quartier) > 100) { refus(400, "Commune ou quartier invalide."); }
    if (champ('certifie') !== '1')                         { refus(400, "Vous devez certifier l'exactitude des informations."); }

    if ($lat !== '' || $lng !== '') {
        if (!is_numeric($lat) || !is_numeric($lng))        { refus(400, "Coordonnées invalides."); }
        $lat = (float)$lat; $lng = (float)$lng;
        // Cadre large autour du Sénégal
        if ($lat < 12.0 || $lat > 16.9 || $lng < -17.8 || $lng > -11.3) {
            refus(400, "Le point choisi est en dehors du Sénégal.");
        }
    } else {
        $lat = $lng = null;
    }
    if ($id === null && $commune === '' && $lat === null) {
        refus(400, "Indiquez au moins une commune, une structure ou un point sur la carte.");
    }
} else {
    $titre = ''; $urgence = null; $commune = $quartier = ''; $lat = $lng = null;
}

/* ---------- Pièces jointes : tout est vérifié avant d'enregistrer quoi que ce soit ---------- */
$autorises = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
$aEnvoyer  = [];   // [tmp, extension, nom d'origine]

if ($complet && isset($_FILES['pieces'])) {
    $f = $_FILES['pieces'];
    $noms = is_array($f['name']) ? $f['name'] : [$f['name']];
    $n = count($noms);
    for ($i = 0; $i < $n; $i++) {
        $err = is_array($f['error']) ? $f['error'][$i] : $f['error'];
        if ($err === UPLOAD_ERR_NO_FILE) { continue; }
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) { refus(400, "Un fichier dépasse 5 Mo."); }
        if ($err !== UPLOAD_ERR_OK) { refus(400, "Erreur lors de l'envoi d'un fichier."); }

        $tmp  = is_array($f['tmp_name']) ? $f['tmp_name'][$i] : $f['tmp_name'];
        $size = is_array($f['size'])     ? $f['size'][$i]     : $f['size'];
        $orig = is_array($f['name'])     ? $f['name'][$i]     : $f['name'];

        if (count($aEnvoyer) >= MAX_PIECES)               { refus(400, "3 fichiers au maximum."); }
        if (!is_uploaded_file($tmp))                      { refus(400, "Fichier invalide."); }
        if ($size > MAX_OCTETS_PIECE)                     { refus(400, "Chaque fichier doit faire 5 Mo au maximum."); }

        // Type réel du fichier (on ne se fie ni au nom ni au type annoncé par le navigateur)
        $mime = class_exists('finfo') ? (new finfo(FILEINFO_MIME_TYPE))->file($tmp) : '';
        if (!isset($autorises[$mime]))                    { refus(400, "Formats acceptés : JPG, PNG ou PDF."); }
        if ($mime !== 'application/pdf' && @getimagesize($tmp) === false) { refus(400, "Image invalide."); }

        $orig = preg_replace('/[^\p{L}\p{N}\.\-_ ()]/u', '', basename((string)$orig));
        $aEnvoyer[] = [$tmp, $autorises[$mime], mb_substr($orig, 0, 80)];
    }
}

try {
    assurerSchemaSignalements($pdo);
    assurerSchemaFormulaire($pdo);

    // Limite d'envois par adresse IP (anti-spam)
    $ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|webmap-signalement');
    $q = $pdo->prepare("SELECT COUNT(*) FROM signalements WHERE ip_hash = :h AND cree_le > now() - interval '1 hour'");
    $q->execute([':h' => $ipHash]);
    if ((int)$q->fetchColumn() >= LIMITE_PAR_HEURE) {
        refus(429, "Trop de signalements envoyés depuis votre connexion. Réessayez dans une heure.");
    }

    $nom = null;
    if ($id !== null) {
        $st = $pdo->prepare("SELECT nom FROM structure_sanitaire WHERE id = :id");
        $st->execute([':id' => $id]);
        $nom = $st->fetchColumn();
        if ($nom === false) { refus(404, "Structure introuvable."); }
    }

    // Enregistrement des fichiers (noms aléatoires)
    $pieces = [];
    if ($aEnvoyer) {
        if (!is_dir(DOSSIER_PIECES)) { @mkdir(DOSSIER_PIECES, 0755, true); }
        foreach ($aEnvoyer as [$tmp, $ext, $orig]) {
            $nomFichier = bin2hex(random_bytes(12)) . '.' . $ext;
            if (!move_uploaded_file($tmp, DOSSIER_PIECES . '/' . $nomFichier)) {
                foreach ($pieces as $p) { @unlink(DOSSIER_PIECES . '/' . $p['f']); }
                refus(500, "Impossible d'enregistrer les fichiers.");
            }
            $pieces[] = ['f' => $nomFichier, 'n' => $orig];
        }
    }

    // Numéro de suivi unique (on réessaie si, très rarement, il existe déjà)
    $ins = $pdo->prepare("INSERT INTO signalements
            (structure_id, structure_nom, motif, message, contact, statut, numero,
             titre, urgence, commune, quartier, latitude, longitude, ip_hash, pieces)
        VALUES (:id, :nom, :motif, :message, :contact, 'nouveau', :numero,
             :titre, :urgence, :commune, :quartier, :lat, :lng, :ip, :pieces)");
    $numero = null;
    for ($essai = 0; $essai < 5 && $numero === null; $essai++) {
        $candidat = genererNumeroSignalement();
        try {
            $ins->execute([
                ':id' => $id, ':nom' => $nom, ':motif' => $motif, ':message' => $message,
                ':contact' => $contact, ':numero' => $candidat,
                ':titre' => $titre !== '' ? $titre : null,
                ':urgence' => $urgence,
                ':commune' => $commune !== '' ? $commune : null,
                ':quartier' => $quartier !== '' ? $quartier : null,
                ':lat' => $lat, ':lng' => $lng, ':ip' => $ipHash,
                ':pieces' => $pieces ? json_encode($pieces, JSON_UNESCAPED_UNICODE) : null
            ]);
            $numero = $candidat;
        } catch (PDOException $e) {
            if ($e->getCode() !== '23505') { throw $e; }   // 23505 = numéro déjà pris : on retente
        }
    }
    if ($numero === null) {
        foreach ($pieces as $p) { @unlink(DOSSIER_PIECES . '/' . $p['f']); }
        refus(500, "Impossible de générer le numéro de suivi, veuillez réessayer.");
    }

    echo json_encode(['succes' => true, 'numero' => $numero], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    foreach (($pieces ?? []) as $p) { @unlink(DOSSIER_PIECES . '/' . $p['f']); }
    error_log('api_signalement : ' . $e->getMessage());
    refus(500, "Erreur lors de l'enregistrement du signalement.");
}