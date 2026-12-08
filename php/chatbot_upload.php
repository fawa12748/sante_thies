<?php
/* Chatbot « Santé Thiès » : réception d'un fichier (JPG, PNG, WEBP, PDF, TXT, DOCX) et lecture de son texte.
   Réponse JSON attendue par js/chatbot.js : { ok, texte, liens, nom, url, type, extrait } */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function repu($ok, $texte, $extra = []) {
    echo json_encode(array_merge(['ok' => $ok, 'texte' => $texte, 'liens' => []], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

/* shell_exec est-il utilisable sur ce serveur ? */
function cb_shell_ok() {
    if (!function_exists('shell_exec')) { return false; }
    $interdites = array_map('trim', explode(',', (string)ini_get('disable_functions')));
    return !in_array('shell_exec', $interdites, true);
}

/* Remet un texte en UTF-8 propre et le nettoie */
function cb_nettoyer($t) {
    $t = (string)$t;
    if (!mb_check_encoding($t, 'UTF-8')) { $t = mb_convert_encoding($t, 'UTF-8', 'ISO-8859-1'); }
    $t = preg_replace('/[^\P{C}\n\t]+/u', ' ', $t);
    $t = preg_replace('/[ \t]+/', ' ', $t);
    $t = preg_replace('/\s*\n\s*/', "\n", $t);
    return trim($t);
}

function cb_lire_txt($chemin) {
    return cb_nettoyer(file_get_contents($chemin, false, null, 0, 300000));
}

function cb_lire_docx($chemin) {
    if (!class_exists('ZipArchive')) { return ''; }
    $zip = new ZipArchive();
    if ($zip->open($chemin) !== true) { return ''; }
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    if ($xml === false) { return ''; }
    $xml = preg_replace('/<\/w:p>/', "\n", $xml);
    $xml = preg_replace('/<w:tab\/>/', ' ', $xml);
    $t = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    return cb_nettoyer($t);
}

function cb_lire_pdf($chemin) {
    /* 1) pdftotext s'il est installé (meilleur résultat) */
    if (cb_shell_ok()) {
        $sortie = @shell_exec('pdftotext -enc UTF-8 -l 10 ' . escapeshellarg($chemin) . ' - 2>&1');
        if (is_string($sortie) && trim($sortie) !== '' && stripos($sortie, 'not found') === false && stripos($sortie, 'not recognized') === false) {
            return cb_nettoyer($sortie);
        }
    }
    /* 2) lecture simplifiée des flux de texte du PDF (PDF classiques non scannés) */
    $brut = file_get_contents($chemin, false, null, 0, 5000000);
    if ($brut === false || strpos($brut, '%PDF') !== 0) { return ''; }
    $texte = '';
    if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $brut, $flux)) {
        foreach ($flux[1] as $f) {
            $d = @gzuncompress($f);
            if ($d === false) { $d = @gzinflate(substr($f, 2)); }
            if ($d === false) { $d = $f; }
            if (strpos($d, 'BT') === false) { continue; }
            if (preg_match_all('/BT(.*?)ET/s', $d, $blocs)) {
                foreach ($blocs[1] as $b) {
                    if (preg_match_all('/\(((?:\\\\.|[^\\\\)])*)\)\s*Tj|\[((?:\\\\.|[^\]])*)\]\s*TJ/s', $b, $m, PREG_SET_ORDER)) {
                        foreach ($m as $x) {
                            $seg = isset($x[2]) && $x[2] !== '' ? $x[2] : $x[1];
                            if (isset($x[2]) && $x[2] !== '') {
                                preg_match_all('/\(((?:\\\\.|[^\\\\)])*)\)/s', $seg, $parts);
                                $seg = implode('', $parts[1]);
                            }
                            $seg = preg_replace_callback('/\\\\([0-7]{3})/', function ($o) { return chr(octdec($o[1])); }, $seg);
                            $seg = str_replace(['\\(', '\\)', '\\\\', '\\n', '\\r', '\\t'], ['(', ')', '\\', ' ', ' ', ' '], $seg);
                            $texte .= $seg . ' ';
                        }
                    }
                }
            }
        }
    }
    $texte = cb_nettoyer(mb_convert_encoding($texte, 'UTF-8', 'ISO-8859-1'));
    /* texte exploitable seulement s'il contient assez de lettres */
    $lettres = preg_match_all('/\p{L}/u', $texte);
    return ($lettres >= 20 && $lettres / max(1, mb_strlen($texte)) > 0.5) ? $texte : '';
}

function cb_lire_image($chemin) {
    if (!cb_shell_ok()) { return ''; }
    $sortie = @shell_exec('tesseract ' . escapeshellarg($chemin) . ' stdout -l fra 2>&1');
    if (!is_string($sortie)) { return ''; }
    if (stripos($sortie, 'not found') !== false || stripos($sortie, 'not recognized') !== false || stripos($sortie, 'error') !== false) { return ''; }
    return cb_nettoyer($sortie);
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { repu(false, "Méthode non autorisée."); }
    if (empty($_FILES['fichier'])) {
        repu(false, "Aucun fichier reçu. Il est peut-être trop volumineux pour le serveur (limite actuelle : " . ini_get('upload_max_filesize') . ").");
    }
    $f = $_FILES['fichier'];
    $err = (int)($f['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) { repu(false, "Fichier trop volumineux (5 Mo maximum)."); }
    if ($err !== UPLOAD_ERR_OK) { repu(false, "L'envoi du fichier a échoué (code $err). Réessayez."); }
    if ($f['size'] > 5 * 1024 * 1024) { repu(false, "Fichier trop volumineux (5 Mo maximum)."); }

    $nomOrigine = basename((string)$f['name']);
    $ext = strtolower(pathinfo($nomOrigine, PATHINFO_EXTENSION));
    $permis = ['jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'webp' => ['image/webp'],
        'pdf' => ['application/pdf'], 'txt' => ['text/plain'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream']];
    if (!isset($permis[$ext])) { repu(false, "Type de fichier non accepté. Formats : JPG, PNG, WEBP, PDF, TXT, DOCX."); }

    /* Vérifie le vrai type du fichier (et pas seulement son extension) */
    $mime = '';
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = (string)finfo_file($fi, $f['tmp_name']);
        finfo_close($fi);
    }
    if ($mime !== '') {
        $bon = in_array($mime, $permis[$ext], true) || ($ext === 'txt' && strpos($mime, 'text/') === 0);
        if (!$bon) { repu(false, "Le contenu du fichier ne correspond pas à son extension (." . $ext . ")."); }
    }

    /* Enregistrement sous un nom aléatoire, dans un dossier où rien ne s'exécute */
    $dossier = __DIR__ . '/../uploads/chatbot';
    if (!is_dir($dossier) && !@mkdir($dossier, 0755, true)) { repu(false, "Impossible de créer le dossier d'envoi sur le serveur."); }
    $ht = $dossier . '/.htaccess';
    if (!file_exists($ht)) {
        @file_put_contents($ht, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|php5|php7)$\">\n  Require all denied\n</FilesMatch>\n");
    }
    $nomServeur = bin2hex(random_bytes(12)) . '.' . $ext;
    $chemin = $dossier . '/' . $nomServeur;
    if (!move_uploaded_file($f['tmp_name'], $chemin)) { repu(false, "Le fichier n'a pas pu être enregistré sur le serveur (droits d'écriture du dossier uploads/chatbot)."); }

    $url = 'uploads/chatbot/' . $nomServeur;
    $type = $mime !== '' ? $mime : ($ext === 'pdf' ? 'application/pdf' : ($ext === 'txt' ? 'text/plain' : ($ext === 'docx' ? 'application/octet-stream' : 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext))));

    /* Lecture du contenu */
    $contenu = '';
    if ($ext === 'txt') { $contenu = cb_lire_txt($chemin); }
    elseif ($ext === 'docx') { $contenu = cb_lire_docx($chemin); }
    elseif ($ext === 'pdf') { $contenu = cb_lire_pdf($chemin); }
    else { $contenu = cb_lire_image($chemin); }

    $base = ['nom' => $nomOrigine, 'url' => $url, 'type' => $type];

    if ($contenu === '') {
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            repu(true, "J'ai bien reçu l'image « " . $nomOrigine . " ». Je ne peux pas en lire le texte sur ce serveur (la reconnaissance de texte sur image n'est pas installée). Écrivez-moi votre question et je vous répondrai.", $base);
        }
        repu(true, "J'ai bien reçu « " . $nomOrigine . " », mais je n'ai trouvé aucun texte lisible dedans" . ($ext === 'pdf' ? " (PDF scanné ou protégé ?)" : "") . ". Écrivez-moi votre question et je vous répondrai.", $base);
    }

    $nbMots = count(preg_split('/\s+/u', $contenu, -1, PREG_SPLIT_NO_EMPTY));
    $debut = mb_substr($contenu, 0, 350);
    if (mb_strlen($contenu) > 350) { $debut .= '…'; }
    $texte = "J'ai lu « " . $nomOrigine . " » (" . $nbMots . " mot" . ($nbMots > 1 ? 's' : '') . ").\nDébut du contenu : " . $debut;

    /* Si le fichier contient une courte question, le chatbot y répond directement */
    $extrait = null;
    $court = preg_replace('/\s+/u', ' ', $contenu);
    if (mb_strlen($court) <= 200) { $extrait = $court; }
    else { $texte .= "\nPosez-moi maintenant votre question sur l'application Santé Thiès."; }

    repu(true, $texte, array_merge($base, ['extrait' => $extrait]));
} catch (Throwable $e) {
    error_log('chatbot_upload : ' . $e->getMessage());
    repu(false, "Erreur technique pendant la lecture du fichier. Réessayez dans un instant.");
}